@extends('layouts.app')

@section('custom_scripts')
<script type="text/javascript"
    src="{{ $snapUrl ?? 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ $clientKey }}"></script>
@endsection

@section('content')
<section class="py-8 sm:py-14 bg-[#fafaf9] min-h-screen">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl">
        <div class="mb-6 sm:mb-10 text-center lg:text-left">
            <span class="text-[11px] font-bold uppercase tracking-widest text-primary block mb-1.5">Checkout &amp; Pembayaran</span>
            <h1 class="text-2xl sm:text-4xl font-serif font-bold text-slate-900 tracking-tight">Selesaikan Pesanan Anda</h1>
            <p class="text-slate-500 mt-1.5 text-xs sm:text-base">Lengkapi data pemesan, pilih tanggal acara, dan atur skema pembayaran.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
            
            <!-- KIRI: Form Pengiriman -->
            <div class="lg:col-span-7">
                <div class="bg-white rounded-2xl sm:rounded-3xl shadow-[0_6px_28px_rgba(15,23,42,0.04)] p-5 sm:p-7 lg:p-8 border border-slate-200/70">
                    <div class="mb-5 sm:mb-6 border-b border-slate-100 pb-4 flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-primary flex items-center justify-center text-sm shrink-0 border border-amber-200/60">
                            <i class="fa-solid fa-clipboard-list"></i>
                        </span>
                        <div>
                            <h2 class="text-base sm:text-lg font-serif font-bold text-slate-900">Detail Pemesan &amp; Acara</h2>
                            <p class="text-[11px] text-slate-400">Pastikan nomor WhatsApp aktif untuk konfirmasi pesanan.</p>
                        </div>
                    </div>
                    
                    <form id="checkout-form" class="space-y-4 sm:space-y-5">
                        <!-- Nama & WhatsApp -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Nama Lengkap <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" id="customerName" required 
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/15 focus:border-primary transition-all outline-none text-sm text-slate-900" 
                                    placeholder="Cth: Budi Santoso">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Nomor WhatsApp <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                        <i class="fa-brands fa-whatsapp text-slate-400 text-sm"></i>
                                    </div>
                                    <input type="tel" id="customerWa" required 
                                        class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/15 focus:border-primary transition-all outline-none text-sm text-slate-900 tabular-nums" 
                                        placeholder="081234567890">
                                </div>
                            </div>
                        </div>
                        
                        
                        <!-- ===== KALENDER BOOKING INTERAKTIF ===== -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tanggal Acara <span class="text-rose-500">*</span>
                            </label>
                            <!-- Selected Date Display -->
                            <div id="selected-date-display" class="hidden mb-2.5 bg-amber-50/80 border border-amber-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-calendar-check text-primary text-sm"></i>
                                    <span id="selected-date-text" class="font-bold text-slate-900 text-xs sm:text-sm"></span>
                                </div>
                                <button type="button" onclick="clearSelectedDate()" class="text-slate-400 hover:text-rose-500 transition text-xs">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <input type="hidden" id="pickupDate" required>
                            
                            <!-- Calendar Widget -->
                            <div class="bg-slate-50/60 rounded-2xl border border-slate-200/80 overflow-hidden">
                                <!-- Calendar Header -->
                                <div class="flex items-center justify-between px-4 py-2.5 bg-white border-b border-slate-100">
                                    <button type="button" onclick="calChangeMonth(-1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-amber-50 text-slate-500 hover:text-primary flex items-center justify-center transition active:scale-90">
                                        <i class="fa-solid fa-chevron-left text-xs"></i>
                                    </button>
                                    <span id="cal-month-label" class="text-xs sm:text-sm font-bold text-slate-800"></span>
                                    <button type="button" onclick="calChangeMonth(1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-amber-50 text-slate-500 hover:text-primary flex items-center justify-center transition active:scale-90">
                                        <i class="fa-solid fa-chevron-right text-xs"></i>
                                    </button>
                                </div>
                                <!-- Day Headers -->
                                <div class="grid grid-cols-7 gap-1 px-3 pt-2.5">
                                    <div class="text-center text-[10px] font-bold text-rose-400 py-1">Min</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Sen</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Sel</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Rab</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Kam</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Jum</div>
                                    <div class="text-center text-[10px] font-bold text-slate-400 py-1">Sab</div>
                                </div>
                                <!-- Calendar Grid -->
                                <div class="grid grid-cols-7 gap-1 p-3" id="checkout-calendar-grid">
                                    <!-- JS fills this -->
                                </div>
                                <!-- Legenda Mini -->
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2.5 bg-white border-t border-slate-100">
                                    <span class="flex items-center gap-1.5 text-[10px] text-slate-500"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>Tersedia</span>
                                    <span class="flex items-center gap-1.5 text-[10px] text-slate-500"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Hampir Penuh</span>
                                    <span class="flex items-center gap-1.5 text-[10px] text-slate-500"><span class="w-2 h-2 rounded-full bg-rose-400"></span>Penuh</span>
                                    <span class="flex items-center gap-1.5 text-[10px] text-slate-500"><span class="w-2 h-2 rounded-full bg-slate-600"></span>Tidak Tersedia</span>
                                </div>
                            </div>
                            <!-- Date Validation Message -->
                            <p id="date-validation-msg" class="hidden text-rose-500 text-xs font-medium mt-2 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span id="date-validation-text"></span>
                            </p>
                        </div>
                        <!-- ===== END KALENDER BOOKING ===== -->

                        <!-- Jam Acara -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jam Acara <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" id="pickupTime" required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/15 focus:border-primary transition-all outline-none text-slate-800 text-sm">
                        </div>

                        <!-- Alamat -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alamat Pengiriman <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="customerAddress" rows="3" required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/15 focus:border-primary transition-all outline-none resize-none text-sm text-slate-900" 
                                placeholder="Isi alamat lengkap dengan RT/RW... (Tulis 'Ambil di tempat' bila tidak dikirim)"></textarea>
                        </div>

                        <!-- Catatan -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea id="customerNotes" rows="2" 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/15 focus:border-primary transition-all outline-none resize-none text-sm text-slate-900" 
                                placeholder="Pesan khusus untuk dapur atau kurir..."></textarea>
                        </div>
                    </form>
                </div>
            </div>

            <!-- KANAN: Ringkasan Keranjang -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl sm:rounded-3xl shadow-[0_6px_28px_rgba(15,23,42,0.04)] p-5 sm:p-7 border border-slate-200/70 lg:sticky lg:top-6">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                        <h3 class="text-base sm:text-lg font-serif font-bold text-slate-900 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-basket-shopping"></i>
                            </span>
                            <span>Pesanan Saya</span>
                        </h3>
                        <a href="{{ url('/menu') }}" class="text-xs font-semibold text-primary hover:text-amber-700 transition">+ Tambah Menu</a>
                    </div>
                    
                    <div id="cart-items" class="space-y-2.5 max-h-[280px] overflow-y-auto pr-1 mb-5 custom-scrollbar"></div>

                    <div class="bg-slate-50/80 px-4 py-3.5 rounded-2xl mb-5 border border-slate-200/60 flex justify-between items-center">
                        <span class="text-slate-500 font-medium text-xs sm:text-sm">Total Pesanan</span>
                        <span class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums" id="display-total">Rp 0</span>
                    </div>

                    <!-- Pilihan Skema Pembayaran -->
                    <div class="mb-5">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2.5">
                            Skema Pembayaran
                        </h4>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="dp_scheme" value="0.3" class="peer sr-only" onchange="calculateDP()" checked>
                                <div class="rounded-xl border border-slate-200 px-2 py-2.5 text-center peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white text-slate-700 transition-all bg-white hover:bg-slate-50">
                                    <div class="font-bold text-xs sm:text-sm">DP 30%</div>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="dp_scheme" value="0.5" class="peer sr-only" onchange="calculateDP()">
                                <div class="rounded-xl border border-slate-200 px-2 py-2.5 text-center peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white text-slate-700 transition-all bg-white hover:bg-slate-50">
                                    <div class="font-bold text-xs sm:text-sm">DP 50%</div>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="dp_scheme" value="1" class="peer sr-only" onchange="calculateDP()">
                                <div class="rounded-xl border border-slate-200 px-2 py-2.5 text-center peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white text-slate-700 transition-all bg-white hover:bg-slate-50">
                                    <div class="font-bold text-xs sm:text-sm">Lunas</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Nominal Transfer -->
                    <div class="bg-amber-50/80 border border-amber-200/80 px-4 py-3.5 rounded-2xl mb-5 flex justify-between items-center">
                        <span class="font-semibold text-amber-900 text-xs sm:text-sm">Nominal Bayar Sekarang</span>
                        <span class="text-xl sm:text-2xl font-bold text-primary tabular-nums" id="display-dp">Rp 0</span>
                    </div>

                    <button onclick="processCheckout(this)" class="w-full bg-primary hover:bg-amber-700 text-white font-bold py-3.5 px-6 rounded-full transition-all duration-200 active:scale-[0.99] shadow-[0_8px_20px_rgba(217,119,6,0.25)] flex items-center justify-center text-sm sm:text-base gap-2.5">
                        <i class="fa-regular fa-credit-card"></i>
                        <span id="btn-text">Bayar Sekarang</span>
                    </button>
                    
                    <p class="text-center mt-3.5">
                        <button onclick="clearCart()" class="text-slate-400 hover:text-rose-500 text-xs font-medium transition-colors">Kosongkan Keranjang</button>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Form bayangan untuk CSRF Token jika dibutuhkan oleh fetch -->
<form id="csrf-form">@csrf</form>

<script>
    let totalAmount = 0;

    function renderCartPage() {
        const cart = getCart(); // Fungsi dari global app layouts
        const cartContainer = document.getElementById('cart-items');
        cartContainer.innerHTML = '';
        totalAmount = 0;

        if (cart.length === 0) {
            cartContainer.innerHTML = `
                <div class="text-center bg-white py-12 rounded-2xl border border-dashed border-gray-300">
                    <div class="w-16 h-16 bg-gray-50 text-gray-300 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fa-solid fa-bag-shopping text-2xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">Keranjang masih kosong.</p>
                    <a href="{{ url('/menu') }}" class="text-primary text-sm font-medium mt-3 inline-block hover:underline">Belanja Dulu</a>
                </div>
            `;
        } else {
            cart.forEach(item => {
                totalAmount += (item.price * item.qty);
                const itemDiv = document.createElement('div');
                itemDiv.className = 'flex justify-between items-center bg-slate-50/70 p-3 rounded-xl border border-slate-200/70 gap-3';
                itemDiv.innerHTML = `
                    <div class="flex-1 min-w-0">
                        <h5 class="font-semibold text-xs sm:text-sm text-slate-900 line-clamp-1">${item.name}</h5>
                        <div class="text-primary text-xs font-bold mt-0.5 tabular-nums">${formatIDR(item.price)}</div>
                    </div>
                    <div class="flex items-center space-x-1.5 bg-white rounded-full p-1 border border-slate-200 shrink-0">
                        <button onclick="updateQtyPage(${item.id}, -1)" class="w-6 h-6 flex items-center justify-center text-slate-500 hover:text-white hover:bg-rose-500 rounded-full transition-colors"><i class="fa-solid fa-minus text-[10px]"></i></button>
                        <input type="number" min="1" value="${item.qty}" onchange="setQtyPage(${item.id}, this.value)" class="text-xs font-bold w-9 text-center text-slate-900 tabular-nums bg-transparent border-none p-0 m-0 focus:ring-0 outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button onclick="updateQtyPage(${item.id}, 1)" class="w-6 h-6 flex items-center justify-center text-slate-500 hover:text-white hover:bg-emerald-500 rounded-full transition-colors"><i class="fa-solid fa-plus text-[10px]"></i></button>
                    </div>
                `;
                cartContainer.appendChild(itemDiv);
            });
        }
        
        document.getElementById('display-total').innerText = formatIDR(totalAmount);
        calculateDP();
    }

    function updateQtyPage(id, change) {
        let cart = getCart();
        let index = cart.findIndex(item => item.id === id);
        if (index !== -1) {
            cart[index].qty += change;
            if (cart[index].qty <= 0) cart.splice(index, 1);
            saveCart(cart);
            renderCartPage();
        }
    }

    function setQtyPage(id, value) {
        let cart = getCart();
        let index = cart.findIndex(item => item.id === id);
        if (index !== -1) {
            let newQty = parseInt(value);
            if (isNaN(newQty) || newQty <= 0) {
                cart.splice(index, 1);
            } else {
                cart[index].qty = newQty;
            }
            saveCart(cart);
            renderCartPage();
        }
    }

    function clearCart() {
        if(confirm('Anda yakin ingin membatalkan semua pesanan?')) {
            saveCart([]);
            renderCartPage();
        }
    }

    function calculateDP() {
        const schemeRadios = document.getElementsByName('dp_scheme');
        let percentage = 0.3; 
        for (let radio of schemeRadios) {
            if (radio.checked) percentage = parseFloat(radio.value);
        }
        document.getElementById('display-dp').innerText = formatIDR(totalAmount * percentage);
    }

    // ================================
    // BOOKING CALENDAR LOGIC
    // ================================
    let bookingCalendarData = {};
    let calMonth = new Date().getMonth();
    let calYear = new Date().getFullYear();
    let selectedDate = null;
    const bulanIndo = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const hariIndoFull = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

    async function loadBookingCalendar() {
        try {
            const res = await fetch('/api/calendar?months=6');
            const json = await res.json();
            bookingCalendarData = json.calendar;
            renderCheckoutCalendar();
        } catch(e) {
            console.error('Gagal memuat kalender:', e);
        }
    }

    function calChangeMonth(dir) {
        calMonth += dir;
        if (calMonth > 11) { calMonth = 0; calYear++; }
        if (calMonth < 0) { calMonth = 11; calYear--; }
        renderCheckoutCalendar();
    }

    function selectDate(dateStr) {
        selectedDate = dateStr;
        document.getElementById('pickupDate').value = dateStr;

        // Show selected date display
        const dateObj = new Date(dateStr + 'T00:00:00');
        const dayName = hariIndoFull[dateObj.getDay()];
        const day = dateObj.getDate();
        const month = bulanIndo[dateObj.getMonth()];
        const year = dateObj.getFullYear();
        
        document.getElementById('selected-date-text').textContent = `${dayName}, ${day} ${month} ${year}`;
        document.getElementById('selected-date-display').classList.remove('hidden');

        // Hide validation message
        document.getElementById('date-validation-msg').classList.add('hidden');

        // Re-render to show selected state
        renderCheckoutCalendar();
    }

    function clearSelectedDate() {
        selectedDate = null;
        document.getElementById('pickupDate').value = '';
        document.getElementById('selected-date-display').classList.add('hidden');
        renderCheckoutCalendar();
    }

    function renderCheckoutCalendar() {
        const grid = document.getElementById('checkout-calendar-grid');
        const label = document.getElementById('cal-month-label');
        grid.innerHTML = '';
        label.textContent = bulanIndo[calMonth] + ' ' + calYear;

        const firstDay = new Date(calYear, calMonth, 1).getDay();
        const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

        // Empty cells for offset
        for (let i = 0; i < firstDay; i++) {
            const empty = document.createElement('div');
            empty.className = 'aspect-square';
            grid.appendChild(empty);
        }

        // Day cells
        for (let day = 1; day <= daysInMonth; day++) {
            const dateStr = `${calYear}-${String(calMonth+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
            const info = bookingCalendarData[dateStr];
            const cell = document.createElement('button');
            cell.type = 'button';
            
            let bgClass = 'bg-white border-gray-200';
            let textClass = 'text-gray-400';
            let isClickable = false;
            let statusDot = '';
            const isSelected = selectedDate === dateStr;

            if (info) {
                switch(info.status) {
                    case 'available':
                        bgClass = 'bg-emerald-50 border-emerald-200 hover:border-emerald-400 hover:bg-emerald-100 hover:shadow-sm';
                        textClass = 'text-emerald-800';
                        isClickable = true;
                        if (info.count > 0) statusDot = `<span class="w-1 h-1 sm:w-1.5 sm:h-1.5 rounded-full bg-emerald-400 absolute bottom-1 left-1/2 -translate-x-1/2"></span>`;
                        break;
                    case 'almost_full':
                        bgClass = 'bg-amber-50 border-amber-300 hover:border-amber-400 hover:bg-amber-100';
                        textClass = 'text-amber-700';
                        isClickable = true;
                        statusDot = `<span class="w-1 h-1 sm:w-1.5 sm:h-1.5 rounded-full bg-amber-400 absolute bottom-1 left-1/2 -translate-x-1/2"></span>`;
                        break;
                    case 'full':
                        bgClass = 'bg-red-50 border-red-200';
                        textClass = 'text-red-400 line-through';
                        statusDot = `<span class="w-1 h-1 sm:w-1.5 sm:h-1.5 rounded-full bg-red-400 absolute bottom-1 left-1/2 -translate-x-1/2"></span>`;
                        break;
                    case 'blocked':
                        bgClass = 'bg-gray-100 border-gray-300';
                        textClass = 'text-gray-300';
                        break;
                    case 'past':
                    case 'too_soon':
                        bgClass = 'bg-gray-50 border-gray-100';
                        textClass = 'text-gray-300';
                        break;
                }
            }

            // Selected state
            if (isSelected) {
                bgClass = 'bg-primary border-primary ring-2 ring-primary/30 shadow-md shadow-primary/20';
                textClass = 'text-white';
                statusDot = '';
            }

            cell.className = `aspect-square rounded-lg sm:rounded-xl border ${bgClass} ${isClickable ? 'cursor-pointer active:scale-90' : 'cursor-not-allowed opacity-60'} flex items-center justify-center relative transition-all duration-200`;
            cell.innerHTML = `<span class="text-[10px] sm:text-xs font-bold ${textClass} leading-none">${day}</span>${statusDot}`;
            cell.disabled = !isClickable;

            if (isClickable) {
                cell.addEventListener('click', () => selectDate(dateStr));
            } else if (info) {
                cell.addEventListener('click', () => {
                    const msgEl = document.getElementById('date-validation-msg');
                    const textEl = document.getElementById('date-validation-text');
                    let msg = '';
                    switch(info.status) {
                        case 'full': msg = `Tanggal ${day} ${bulanIndo[calMonth]} sudah penuh (${info.count}/${info.max} porsi).`; break;
                        case 'blocked': msg = `Tanggal ${day} ${bulanIndo[calMonth]} tidak tersedia${info.reason ? ': ' + info.reason : '.'}`; break;
                        case 'too_soon': msg = 'Pemesanan terlalu mendadak. Silakan pilih tanggal yang lebih jauh.'; break;
                        case 'past': msg = 'Tidak bisa memesan untuk tanggal yang sudah lewat.'; break;
                    }
                    if (msg) {
                        textEl.textContent = msg;
                        msgEl.classList.remove('hidden');
                        setTimeout(() => msgEl.classList.add('hidden'), 5000);
                    }
                });
            }

            grid.appendChild(cell);
        }
    }

    // UPDATE: INTEGRASI BACKEND (with calendar validation)
    async function processCheckout(btn) {
        const cart = getCart();
        if (cart.length === 0) {
            alert('Tidak bisa memproses checkout. Keranjang kosong.');
            return;
        }

        const name = document.getElementById('customerName').value.trim();
        const wa = document.getElementById('customerWa').value.trim();
        const pickupDate = document.getElementById('pickupDate').value;
        const pickupTime = document.getElementById('pickupTime').value;
        const address = document.getElementById('customerAddress').value.trim();
        const notes = document.getElementById('customerNotes').value.trim();

        if (!name || !wa || !pickupDate || !pickupTime || !address) {
            if (!pickupDate) {
                const msgEl = document.getElementById('date-validation-msg');
                const textEl = document.getElementById('date-validation-text');
                textEl.textContent = 'Silakan pilih tanggal acara pada kalender di atas.';
                msgEl.classList.remove('hidden');
                document.getElementById('checkout-calendar-grid').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            alert('Mohon lengkapi seluruh field wajib di Form Pengiriman.');
            return;
        }

        // Kalkulasi nama Hari
        const dateObj = new Date(pickupDate + 'T00:00:00');
        const dayName = hariIndoFull[dateObj.getDay()];

        // Satukan untuk format backend database yyyy-mm-dd hh:ii
        let dbEventDate = `${pickupDate} ${pickupTime}:00`; 

        const schemeRadios = document.getElementsByName('dp_scheme');
        let dpLabel = "DP 30%";
        let dpMultiplier = 0.3;
        
        for (let radio of schemeRadios) {
            if (radio.checked) {
                dpMultiplier = parseFloat(radio.value);
                if (dpMultiplier === 0.3) dpLabel = "DP 30%";
                if (dpMultiplier === 0.5) dpLabel = "DP 50%";
                if (dpMultiplier === 1) dpLabel = "Pelunasan (100%)";
            }
        }

        let dpAmountFixed = totalAmount * dpMultiplier;

        // UI Loading State
        btn.disabled = true;
        document.getElementById('btn-text').innerText = 'Memproses...';

        try {
            // Ambil token CSRF Laravel
            const csrfToken = document.querySelector('form#csrf-form input[name="_token"]').value;

            // Kirim data ke backend untuk disimpan di database Admin
            const response = await fetch('/checkout/process', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    customer_name: name,
                    customer_wa: wa,
                    event_date: dbEventDate,
                    address: address,
                    notes: notes,
                    payment_scheme: dpMultiplier,
                    total_amount: totalAmount,
                    dp_amount: dpAmountFixed,
                    items: cart
                })
            });

            const result = await response.json();

            // Handle booking calendar validation errors (422)
            if (response.status === 422 && !result.success) {
                const msgEl = document.getElementById('date-validation-msg');
                const textEl = document.getElementById('date-validation-text');
                textEl.textContent = result.message;
                msgEl.classList.remove('hidden');
                document.getElementById('checkout-calendar-grid').scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Reload calendar data in case availability changed
                loadBookingCalendar();
                
                btn.disabled = false;
                document.getElementById('btn-text').innerText = 'Bayar Sekarang';
                return;
            }

            if(result.success) {
                // Tampilkan Snap Modal Midtrans
                window.snap.pay(result.snap_token, {
                    onSuccess: async function(paymentResult) {
                        // Sinkronkan status pembayaran langsung ke server lokal (agar di Laragon otomatis berubah jadi 'paid')
                        try {
                            await fetch('/checkout/verify-payment', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    order_id: result.order_id,
                                    midtrans_order_id: paymentResult.order_id || '',
                                    payment_type: paymentResult.payment_type || ''
                                })
                            });
                        } catch (e) {
                            console.warn('Verify payment sync skipped:', e);
                        }

                        // Racik link WA jika pembayaran sukses
                        let waText = `Halo *Adelia Catering Jepara*, saya baru saja membayar pesanan catering:%0A%0A`;
                        waText += `📋 *DATA PEMESAN*%0A`;
                        waText += `No. Order : #ORD-${result.order_id}%0A`;
                        waText += `Nama : ${name}%0A`;
                        waText += `No. WA : ${wa}%0A`;
                        waText += `Hari/Tgl Diambil : ${dayName}, ${pickupDate}%0A`;
                        waText += `Jam Diambil : Pukul ${pickupTime}%0A`;
                        waText += `Alamat : _${address}_%0A`;
                        if (notes) waText += `Catatan : ${notes}%0A`;
                        
                        waText += `%0A🛍️ *DETAIL PESANAN*%0A`;
                        cart.forEach((item, index) => {
                            waText += `${index + 1}. ${item.name} *(x${item.qty})*%0A   Subtotal: ${formatIDR(item.price * item.qty)}%0A`;
                        });

                        waText += `%0A💳 *TELAH DIBAYAR LUNAS/DP:* *${formatIDR(dpAmountFixed)}*%0A%0A`;
                        waText += `Nomor Tanda Terima Midtrans: ${paymentResult.order_id}%0A`;
                        waText += `Pembayaran berhasil via sistem otomatis. Mohon order segera disiapkan. Terima kasih! 🙏`;

                        saveCart([]);
                        window.open(`https://wa.me/{{ $adminWa }}?text=${waText}`, '_blank');
                        const waLast4 = (wa || '').replace(/\D/g, '').slice(-4);
                        // Arahkan langsung ke halaman lacak pesanan dengan verifikasi 4 digit WA
                        window.location.href = '/tracking?search=' + result.order_id + '&wa_last4=' + waLast4;
                    },
                    onPending: function(paymentResult) {
                        alert('Silakan selesaikan instruksi pembayaran Anda.');
                        const waLast4 = (wa || '').replace(/\D/g, '').slice(-4);
                        window.location.href = '/tracking?search=' + result.order_id + '&wa_last4=' + waLast4;
                    },
                    onError: function(paymentResult) {
                        alert('Pembayaran gagal, silakan coba lagi.');
                        btn.disabled = false;
                        document.getElementById('btn-text').innerText = 'Bayar Sekarang';
                    },
                    onClose: function() {
                        alert('Anda menutup layar pembayaran, Anda bisa membayar nanti.');
                        btn.disabled = false;
                        document.getElementById('btn-text').innerText = 'Bayar Sekarang';
                    }
                });

            } else {
                alert('Gagal memproses pesanan: ' + result.message);
                btn.disabled = false;
                document.getElementById('btn-text').innerText = 'Bayar Sekarang';
            }

        } catch (error) {
            console.error(error);
            alert('Terjadi kesalahan jaringan.');
            btn.disabled = false;
            document.getElementById('btn-text').innerText = 'Bayar Sekarang';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderCartPage();
        loadBookingCalendar();
    });
</script>
@endsection

