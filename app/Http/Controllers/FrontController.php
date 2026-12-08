<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\BookingSetting;
use App\Models\BlockedDate;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;

class FrontController extends Controller
{
    public function __construct() {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function home() {
        return view('home');
    }

    public function menu(Request $request) {
        $query = \App\Models\Menu::query()->where('is_active', true);

        $search      = trim((string) $request->input('search', ''));
        $category    = $request->input('category', 'all');
        $subcategory = $request->input('subcategory', 'all');
        $minPrice    = $request->input('min_price');
        $maxPrice    = $request->input('max_price');
        $sort        = $request->input('sort', 'default');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($category === 'makanan_utama' || $category === 'makanan') {
            $query->where('category', '!=', 'snack');
        } elseif ($category === 'snack') {
            $query->where('category', 'snack');
        }

        if ($subcategory !== 'all' && is_numeric($subcategory)) {
            $query->where('menu_category_id', (int) $subcategory);
        }

        if ($minPrice !== null && $minPrice !== '' && is_numeric($minPrice)) {
            $query->where('price', '>=', (int) $minPrice);
        }
        if ($maxPrice !== null && $maxPrice !== '' && is_numeric($maxPrice)) {
            $query->where('price', '<=', (int) $maxPrice);
        }

        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'popularity') {
            $query->orderByDesc('popularity_score');
        } else {
            $query->orderBy('id', 'asc');
        }

        $menus = $query->paginate(12)->withQueryString();

        $parentCategories = \Illuminate\Support\Facades\Schema::hasTable('menu_categories')
            ? \App\Models\MenuCategory::with(['children' => fn($q) => $q->where('is_active', true)])
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
            : collect();

        $counts = [
            'all'     => \App\Models\Menu::where('is_active', true)->count(),
            'makanan' => \App\Models\Menu::where('is_active', true)->where('category', '!=', 'snack')->count(),
            'snack'   => \App\Models\Menu::where('is_active', true)->where('category', 'snack')->count(),
        ];

        return view('menu', compact(
            'menus', 'parentCategories', 'counts',
            'search', 'category', 'subcategory', 'minPrice', 'maxPrice', 'sort'
        ));
    }

    /**
     * FIX #1: Menu detail sekarang diambil dari database, bukan hardcoded.
     */
    public function menuDetail($id) {
        $menu = Menu::findOrFail($id);

        // Rekomendasi: kategori sama, exclude menu saat ini, ambil 3
        $recommendations = Menu::where('category', $menu->category)
            ->where('id', '!=', $menu->id)
            ->take(3)
            ->get();

        // Jika rekomendasi kurang dari 3, tambahkan dari kategori lain
        if ($recommendations->count() < 3) {
            $needed = 3 - $recommendations->count();
            $extra = Menu::where('id', '!=', $menu->id)
                ->whereNotIn('id', $recommendations->pluck('id'))
                ->take($needed)
                ->get();
            $recommendations = $recommendations->merge($extra);
        }

        return view('menu-detail', compact('menu', 'recommendations'));
    }

    public function checkout() {
        $clientKey = config('midtrans.client_key');
        $adminWa   = config('midtrans.admin_wa_number', '6287731932494');
        $snapUrl   = config('midtrans.snap_url');
        return view('checkout', compact('clientKey', 'adminWa', 'snapUrl'));
    }

    public function processCheckout(Request $request) {
        $data = $request->validate([
            'customer_name'        => 'required|string|max:255',
            'customer_wa'          => 'required|string|max:20',
            'event_date'           => 'required|date',
            'address'              => 'required|string',
            'notes'                => 'nullable|string',
            'payment_scheme'       => 'required|in:0.3,0.5,1',
            'total_amount'         => 'required|numeric|min:1',
            'dp_amount'            => 'required|numeric|min:1',
            'items'                => 'required|array|min:1',
            'items.*.id'           => 'required',
            'items.*.name'         => 'required|string|max:255',
            'items.*.qty'          => 'required|integer|min:1|max:5000',
            'items.*.price'        => 'required|numeric|min:1',
            'items.*.type'         => 'nullable|string|max:30',
            'items.*.component_ids'=> 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            // === BOOKING CALENDAR VALIDATION ===
            $eventDateOnly = \Carbon\Carbon::parse($data['event_date'])->format('Y-m-d');
            $minAdvanceDays = (int) BookingSetting::getValue('min_advance_days', 3);
            $maxPerDay = (int) BookingSetting::getValue('max_orders_per_day', 100);

            // Check: tanggal terlalu mendadak
            $earliestAllowed = \Carbon\Carbon::today()->addDays($minAdvanceDays);
            if (\Carbon\Carbon::parse($eventDateOnly)->lt($earliestAllowed)) {
                return response()->json([
                    'success' => false,
                    'message' => "Pemesanan minimal {$minAdvanceDays} hari sebelum acara. Tanggal paling awal yang tersedia: " . $earliestAllowed->format('d M Y'),
                ], 422);
            }

            // Check: tanggal diblokir
            $isBlocked = BlockedDate::where('date', $eventDateOnly)->first();
            if ($isBlocked) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tanggal ' . \Carbon\Carbon::parse($eventDateOnly)->format('d M Y') . ' tidak tersedia: ' . ($isBlocked->reason ?? 'Diblokir oleh admin'),
                ], 422);
            }

            // Hitung total porsi yang diminta
            $requestedPortions = 0;
            foreach ($data['items'] as $item) {
                $requestedPortions += $item['qty'];
            }

            // Check: kapasitas penuh
            $existingPortions = \App\Models\OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
                ->whereIn('orders.status', ['pending', 'paid', 'cooking', 'shipping', 'completed'])
                ->whereDate('orders.event_date', $eventDateOnly)
                ->sum('order_items.qty');
                
            if ($existingPortions + $requestedPortions > $maxPerDay) {
                $sisa = max(0, $maxPerDay - $existingPortions);
                return response()->json([
                    'success' => false,
                    'message' => 'Kuota untuk tanggal ' . \Carbon\Carbon::parse($eventDateOnly)->format('d M Y') . ' sisa ' . $sisa . ' porsi (Batas ' . $maxPerDay . ' porsi/hari). Pesanan Anda: ' . $requestedPortions . ' porsi.',
                ], 422);
            }
            // === END BOOKING CALENDAR VALIDATION ===

            // === VERIFIKASI HARGA DI SERVER (ANTI PRICE TAMPERING) ===
            $verifiedItems = [];
            $serverTotalAmount = 0;

            foreach ($data['items'] as $item) {
                $qty = (int) $item['qty'];
                $itemType = $item['type'] ?? null;
                $serverUnitPrice = null;
                $validMenuId = null;

                if ($itemType === 'package') {
                    $pkg = \App\Models\CateringPackage::find($item['id']);
                    if ($pkg) {
                        $serverUnitPrice = (int) $pkg->price;
                    }
                } elseif (!empty($item['component_ids']) && is_array($item['component_ids'])) {
                    $compIds = array_filter(array_map('intval', $item['component_ids']));
                    if (!empty($compIds)) {
                        $idCounts = array_count_values($compIds);
                        $menusById = Menu::whereIn('id', array_keys($idCounts))->pluck('price', 'id');
                        $sum = 0;
                        foreach ($idCounts as $cId => $cQty) {
                            if (isset($menusById[$cId])) {
                                $sum += ((int) $menusById[$cId]) * $cQty;
                            }
                        }
                        $serverUnitPrice = $sum;
                    }
                } else {
                    // Cek apakah ID cocok dengan Paket Katering (berdasarkan nama) atau Menu satuan
                    $pkgByName = \App\Models\CateringPackage::where('id', $item['id'])->where('name', $item['name'])->first();
                    if ($pkgByName) {
                        $serverUnitPrice = (int) $pkgByName->price;
                    } else {
                        $menuObj = Menu::find($item['id']);
                        if ($menuObj) {
                            $serverUnitPrice = (int) $menuObj->price;
                            $validMenuId = $menuObj->id;
                        }
                    }
                }

                // Tolak jika item tidak ditemukan di katalog maupun komponen paket
                if ($serverUnitPrice === null || $serverUnitPrice <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Item '{$item['name']}' tidak valid atau tidak ditemukan di katalog resmi.",
                    ], 422);
                }

                $subtotal = $serverUnitPrice * $qty;
                $serverTotalAmount += $subtotal;

                $verifiedItems[] = [
                    'id'        => $item['id'],
                    'menu_id'   => $validMenuId,
                    'name'      => $item['name'],
                    'qty'       => $qty,
                    'price'     => $serverUnitPrice,
                    'subtotal'  => $subtotal,
                ];
            }

            $schemeRatio = (float) $data['payment_scheme'];
            $schemeLabel = "DP 30%";
            if ($schemeRatio == 0.5) $schemeLabel = "DP 50%";
            if ($schemeRatio == 1.0) $schemeLabel = "Lunas (100%)";

            $serverDpAmount = (int) round($serverTotalAmount * $schemeRatio);

            $order = Order::create([
                'customer_name'  => $data['customer_name'],
                'customer_wa'    => $data['customer_wa'],
                'event_date'     => $data['event_date'],
                'address'        => $data['address'],
                'notes'          => $data['notes'] ?? '',
                'payment_scheme' => $schemeLabel,
                'total_amount'   => $serverTotalAmount,
                'dp_amount'      => $serverDpAmount,
                'status'         => 'pending',
            ]);

            $item_details = [];
            foreach ($verifiedItems as $vItem) {
                OrderItem::create([
                    'order_id'  => $order->id,
                    'menu_id'   => $vItem['menu_id'],
                    'menu_name' => $vItem['name'],
                    'qty'       => $vItem['qty'],
                    'price'     => $vItem['price'],
                    'subtotal'  => $vItem['subtotal'],
                ]);

                $item_details[] = [
                    'id'       => $vItem['id'],
                    'price'    => $vItem['price'],
                    'quantity' => $vItem['qty'],
                    'name'     => mb_strimwidth($vItem['name'], 0, 47, '...'),
                ];
            }

            // Jika hanya DP, kirim 1 item DP ke Midtrans agar gross_amount cocok
            if ($serverDpAmount < $serverTotalAmount) {
                $item_details = [[
                    'id'       => 'DP-' . $order->id,
                    'price'    => $serverDpAmount,
                    'quantity' => 1,
                    'name'     => 'Deposit: ' . $schemeLabel,
                ]];
            }

            $params = [
                'transaction_details' => [
                    'order_id'     => 'ORD-' . $order->id . '-' . time(),
                    'gross_amount' => $serverDpAmount,
                ],
                'customer_details' => [
                    'first_name'      => $data['customer_name'],
                    'phone'           => $data['customer_wa'],
                    'shipping_address' => [
                        'first_name' => $data['customer_name'],
                        'phone'      => $data['customer_wa'],
                        'address'    => $data['address'],
                    ],
                ],
                'item_details' => $item_details,
            ];

            $snapToken = Snap::getSnapToken($params);
            
            $order->snap_token = $snapToken;
            $order->save();

            DB::commit();

            return response()->json([
                'success'    => true,
                'order_id'   => $order->id,
                'snap_token' => $snapToken,
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * FIX #2: Sinkronkan status Midtrans → status order yang lengkap.
     * Midtrans status: capture / settlement → 'paid'
     *                  pending            → 'pending'
     *                  deny/expire/cancel → 'cancelled'
     */
    public function paymentNotification(Request $request) {
        // Validasi eksplisit Signature Key SHA-512 resmi Midtrans (Mencegah pemalsuan webhook)
        $orderId      = (string) $request->input('order_id', '');
        $statusCode   = (string) $request->input('status_code', '');
        $grossAmount  = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $serverKey    = (string) config('midtrans.server_key', '');

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if ($signatureKey === '' || !hash_equals($expectedSignature, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $notif = new Notification();

        $transaction        = $notif->transaction_status;
        $type               = $notif->payment_type;
        $order_id_midtrans  = $notif->order_id; // format: ORD-{id}-{timestamp}
        $fraud              = $notif->fraud_status;

        // Ekstrak real order ID
        $parts        = explode('-', $order_id_midtrans);
        $real_order_id = $parts[1] ?? 0;

        $order = Order::find($real_order_id);
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($transaction == 'capture' || $transaction == 'settlement') {
            if ($type == 'credit_card' && $fraud == 'challenge') {
                $order->status = 'pending';
            } else {
                $order->status       = 'paid';
                $order->payment_type = $type;
            }
        } elseif ($transaction == 'pending') {
            $order->status = 'pending';
        } elseif (in_array($transaction, ['deny', 'expire', 'cancel'])) {
            $order->status = 'cancelled';
        }

        $order->save();

        return response()->json(['status' => 'OK']);
    }

    /**
     * Verifikasi langsung status transaksi Midtrans dari callback onSuccess frontend
     * (Berguna saat berjalan di localhost Laragon di mana webhook publik Midtrans belum terjangkau).
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'order_id'          => 'required|integer',
            'midtrans_order_id' => 'nullable|string|max:100',
            'payment_type'      => 'nullable|string|max:50',
        ]);

        $order = Order::find($request->input('order_id'));
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $midtransOrderId = (string) $request->input('midtrans_order_id', '');
        if ($midtransOrderId !== '') {
            // Pastikan midtrans_order_id benar-benar milik order_id yang bersangkutan (format: ORD-{id}-{timestamp})
            if (!preg_match('/^ORD-' . preg_quote((string) $order->id, '/') . '-\d+$/', $midtransOrderId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Midtrans order ID mismatch',
                ], 403);
            }

            try {
                $status = \Midtrans\Transaction::status($midtransOrderId);
                $statusOrderId = (string) ($status->order_id ?? '');
                if ($statusOrderId !== '' && $statusOrderId !== $midtransOrderId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Midtrans order ID mismatch',
                    ], 403);
                }

                if (isset($status->gross_amount)) {
                    $statusGross = (int) round((float) $status->gross_amount);
                    if ($statusGross !== (int) $order->dp_amount) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Payment amount mismatch',
                        ], 403);
                    }
                }

                $txStatus = $status->transaction_status ?? '';
                $fraudStatus = $status->fraud_status ?? '';
                $payType = $status->payment_type ?? $request->input('payment_type');

                if ($txStatus === 'capture' || $txStatus === 'settlement') {
                    if ($payType === 'credit_card' && $fraudStatus === 'challenge') {
                        $order->status = 'pending';
                    } else {
                        $order->status = 'paid';
                        if ($payType) {
                            $order->payment_type = $payType;
                        }
                    }
                    $order->save();
                }
            } catch (\Throwable $e) {
                // Jika API Midtrans tidak terjangkau, jangan gagalkan redirect tracking
            }
        }

        return response()->json([
            'success' => true,
            'status'  => $order->status,
        ]);
    }

    /**
     * Halaman Publik: Lacak Progres & Tahapan Pesanan (Milestone Tracking)
     * Dilindungi verifikasi 4 digit terakhir No. WhatsApp + Data Masking (Anti-IDOR & PII Protection)
     */
    public function tracking(Request $request)
    {
        $search = trim($request->input('search') ?? $request->input('q') ?? '');
        $waLast4 = preg_replace('/\D/', '', (string) $request->input('wa_last4', ''));
        $order = null;
        $orderList = collect();
        $searched = false;
        $verificationError = null;
        $maskedName = '';
        $maskedAddress = '';
        $maskedDriverPhone = '';

        if (!empty($search)) {
            $searched = true;

            // Bersihkan format (hilangkan # atau #ORD- jika ada)
            $cleanInput = preg_replace('/^#?(ORD-)?/i', '', $search);
            $cleanInput = trim($cleanInput);

            // 1. Pencarian menggunakan ID Pesanan (angka pendek 1-6 digit) -> WAJIB verifikasi 4 digit terakhir No. WA
            if (is_numeric($cleanInput) && (int) $cleanInput > 0 && strlen($cleanInput) <= 6) {
                if (strlen($waLast4) !== 4) {
                    $verificationError = 'Demi privasi pelanggan, masukkan 4 digit terakhir nomor WhatsApp yang digunakan saat pemesanan.';
                } else {
                    $candidate = Order::with('items.menu')->find((int) $cleanInput);
                    $orderWaDigits = $candidate ? preg_replace('/\D/', '', (string) $candidate->customer_wa) : '';
                    $expectedLast4 = strlen($orderWaDigits) >= 4 ? substr($orderWaDigits, -4) : '';

                    if ($candidate && $expectedLast4 !== '' && hash_equals($expectedLast4, $waLast4)) {
                        $order = $candidate;
                    } else {
                        $verificationError = 'ID Pesanan tidak ditemukan atau 4 digit terakhir nomor WhatsApp tidak sesuai.';
                    }
                }
            } else {
                // 2. Pencarian menggunakan Nomor WhatsApp Lengkap (minimal 8 digit untuk mencegah enumerasi)
                $digits = preg_replace('/\D/', '', $cleanInput);
                if (strlen($digits) < 8) {
                    $verificationError = 'Masukkan minimal 8 digit nomor WhatsApp lengkap, atau gunakan ID Pesanan beserta 4 digit terakhir nomor WhatsApp.';
                } else {
                    $queryDigits = $digits;
                    if (str_starts_with($queryDigits, '62')) {
                        $queryDigits = '0' . substr($queryDigits, 2);
                    } elseif (str_starts_with($queryDigits, '0')) {
                        $queryDigits = substr($queryDigits, 1);
                    }

                    $orderList = Order::with('items.menu')
                        ->where(function ($q) use ($cleanInput, $queryDigits, $digits) {
                            $q->where('customer_wa', 'LIKE', "%{$cleanInput}%")
                              ->orWhere('customer_wa', 'LIKE', "%{$queryDigits}%")
                              ->orWhere('customer_wa', 'LIKE', "%{$digits}%");
                        })
                        ->orderBy('created_at', 'desc')
                        ->take(10)
                        ->get();

                    if ($orderList->count() === 1) {
                        $order = $orderList->first();
                    }
                }
            }
        }

        if ($order) {
            $maskedName = $this->maskName($order->customer_name);
            $maskedAddress = $this->maskAddress($order->address);
            $maskedDriverPhone = $this->maskPhone($order->driver_phone);
        }

        $adminWa = config('midtrans.admin_wa_number', '6287731932494');

        return view('tracking', compact(
            'order', 'orderList', 'search', 'waLast4', 'searched',
            'verificationError', 'maskedName', 'maskedAddress', 'maskedDriverPhone', 'adminWa'
        ));
    }

    private function maskName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') return '-';
        $parts = preg_split('/\s+/', $name);
        $masked = array_map(function ($word) {
            $len = mb_strlen($word);
            if ($len <= 2) return mb_substr($word, 0, 1) . '*';
            return mb_substr($word, 0, 2) . str_repeat('*', min(5, $len - 2));
        }, $parts);
        return implode(' ', $masked);
    }

    private function maskAddress(?string $address): string
    {
        $address = trim((string) $address);
        if ($address === '') return '-';
        $len = mb_strlen($address);
        if ($len <= 10) return mb_substr($address, 0, 4) . '****';
        return mb_substr($address, 0, 12) . ' **** (Disamarkan demi privasi)';
    }

    private function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') return '';
        $len = strlen($digits);
        if ($len <= 6) return substr($digits, 0, 2) . '****';
        return substr($digits, 0, 4) . '****' . substr($digits, -4);
    }
}
