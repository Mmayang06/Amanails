<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'category_label',
        'service_type',
        'price',
        'max_price',
        'unit',
        'duration',
        'nail_shape',
        'image',
        'uploaded_by',
        'uploader_role',
        'description',
        'likes',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'max_price' => 'integer',
        'duration' => 'integer',
        'likes' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Format harga pricelist dalam Rupiah (termasuk rentang harga jika ada) dan satuan Jari/Pcs.
     */
    public function getFormattedAddonPriceAttribute(): string
    {
        $unitLabel = $this->unit ?: 'Jari';
        $minFormatted = 'Rp '.number_format($this->price, 0, ',', '.');

        if ($this->max_price && $this->max_price > $this->price) {
            $maxFormatted = 'Rp '.number_format($this->max_price, 0, ',', '.');

            return $minFormatted.' - '.$maxFormatted.' / '.$unitLabel;
        }

        return $minFormatted.' / '.$unitLabel;
    }

    /**
     * Accessor URL gambar melalui storage link.
     */
    public function getImageUrlAttribute(): string
    {
        if (! $this->image) {
            return asset('img/gallery-1.jpg');
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (file_exists(public_path($this->image))) {
            return asset($this->image);
        }

        if (file_exists(storage_path('app/public/'.$this->image))) {
            return asset('storage/'.$this->image);
        }

        // Fallback untuk data seeder berawalan 'nails/...' agar tetap terbaca dari public/img/
        $fallbackImg = 'img/'.basename($this->image);
        if (file_exists(public_path($fallbackImg))) {
            return asset($fallbackImg);
        }

        return asset('img/gallery-1.jpg');
    }
}
