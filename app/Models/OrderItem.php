<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name_snapshot',
        'variant_name_snapshot',
        'temperature_snapshot',
        'sugar_snapshot',
        'unit_price_snapshot',
        'quantity',
        'subtotal',
        'customer_notes',
        'item_status',
        'problem_reason',
        'replaced_by_item_id',
    ];

    protected $casts = [
        'unit_price_snapshot' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(OrderItemOption::class);
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'replaced_by_item_id');
    }

    public function getItemStatusLabelAttribute(): string
    {
        return match ($this->item_status) {
            'queued' => 'Antrean',
            'preparing' => 'Sedang Dibuat',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'needs_customer_confirmation' => 'Perlu Konfirmasi Pelanggan',
            'replacement_pending' => 'Menunggu Penggantian',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->item_status),
        };
    }
}
