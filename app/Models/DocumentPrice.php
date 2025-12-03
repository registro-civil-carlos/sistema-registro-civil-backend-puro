<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_type',
        'price',
        'active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public static function getPriceForType(string $type): ?float
    {
        $price = self::where('document_type', $type)->active()->first();
        return $price ? $price->price : null;
    }
}
