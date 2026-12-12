<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'image',
        'base_price',
        'availability',
        'has_size',
        'has_temperature',
        'has_sugar',
        'has_options',
        'temperatures',
        'sugar_levels',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'has_size' => 'boolean',
        'has_temperature' => 'boolean',
        'has_sugar' => 'boolean',
        'has_options' => 'boolean',
        'temperatures' => 'array',
        'sugar_levels' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isAvailable(): bool
    {
        return $this->availability === 'available';
    }

    public function isSoldOut(): bool
    {
        return $this->availability === 'sold_out';
    }

    public function isInactive(): bool
    {
        return $this->availability === 'inactive';
    }

    public function getTemperaturesListAttribute(): array
    {
        if (!empty($this->temperatures)) {
            $list = is_array($this->temperatures) ? $this->temperatures : json_decode($this->temperatures, true);
            return array_values(array_filter(array_map(function ($item) {
                return is_array($item) ? ($item['name'] ?? '') : (string)$item;
            }, $list ?: [])));
        }

        return [
            'Dingin (Ice)',
            'Panas (Hot)',
        ];
    }

    public function getSugarLevelsListAttribute(): array
    {
        if (!empty($this->sugar_levels)) {
            $list = is_array($this->sugar_levels) ? $this->sugar_levels : json_decode($this->sugar_levels, true);
            return array_values(array_filter(array_map(function ($item) {
                return is_array($item) ? ($item['name'] ?? '') : (string)$item;
            }, $list ?: [])));
        }

        return [
            'Normal Sugar (100%)',
            'Less Sugar (50%)',
            'No Sugar (0%)',
        ];
    }
}
