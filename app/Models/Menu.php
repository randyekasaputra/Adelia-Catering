<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price'            => 'integer',
        'hpp'              => 'integer',
        'calories'         => 'integer',
        'popularity_score' => 'double',
        'utility_score'    => 'double',
        'is_active'        => 'boolean',
        'is_demo'          => 'boolean',
    ];

    /**
     * Harga Pokok Produksi (HPP) aktual yang berlaku.
     * Mengembalikan null jika HPP belum tersedia (tidak mengasumsikan persentase harga jual).
     */
    public function getEffectiveHppAttribute(): ?int
    {
        if ($this->hpp !== null && $this->hpp > 0) {
            return (int) $this->hpp;
        }
        return null;
    }

    /**
     * Keuntungan per porsi (Harga Jual - HPP).
     * Mengembalikan null jika HPP belum tersedia; mengizinkan nilai negatif jika HPP > Harga Jual.
     */
    public function getProfitAttribute(): ?int
    {
        $hpp = $this->effective_hpp;
        if ($hpp === null) {
            return null;
        }
        return (int) $this->price - $hpp;
    }

    /**
     * Persentase margin keuntungan terhadap harga jual.
     */
    public function getProfitMarginPercentAttribute(): ?float
    {
        if ($this->price <= 0 || $this->profit === null) {
            return null;
        }
        return round(($this->profit / $this->price) * 100, 1);
    }

    /**
     * Nilai utilitas gabungan WSM (mengembalikan null jika belum dihitung).
     */
    public function getEffectiveUtilityAttribute(): ?float
    {
        if ($this->utility_score !== null && $this->utility_score > 0) {
            return (float) $this->utility_score;
        }
        return null;
    }

    public function menuCategory()
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function priceHistories()
    {
        return $this->hasMany(MenuPriceHistory::class)->orderByDesc('effective_from');
    }

    public function hppHistories()
    {
        return $this->hasMany(MenuHppHistory::class)->orderByDesc('effective_from');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Relasi ke bobot popularitas & keuntungan historis 3 tahun
     */
    public function weight()
    {
        return $this->hasOne(MenuWeight::class);
    }

    /**
     * Relasi ke riwayat transaksi penjualan 3 tahun
     */
    public function historicalSales()
    {
        return $this->hasMany(HistoricalSale::class);
    }

    /**
     * Relasi ke item paket
     */
    public function packageItems()
    {
        return $this->hasMany(PackageItem::class);
    }

    /**
     * Scope untuk mengambil menu berdasarkan komponen paket
     */
    public function scopeByComponent($query, string $componentType)
    {
        return $query->where('component_type', $componentType);
    }
}
