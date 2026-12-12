<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'source',
        'table_id',
        'table_number_snapshot',
        'customer_name',
        'total_amount',
        'status',
        'payment_status',
        'tracking_token',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function activeItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->where('item_status', '!=', 'cancelled');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->orderByDesc('revision_number');
    }

    public function latestReceipt(): HasOne
    {
        return $this->hasOne(Receipt::class)->latestOfMany();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(OrderRevision::class)->orderByDesc('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isPendingPayment(): bool
    {
        return $this->payment_status === 'pending';
    }

    public function hasProblematicItems(): bool
    {
        return $this->items()->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending'])->exists();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending_payment' => 'Menunggu Pembayaran',
            'queued' => 'Dalam Antrean',
            'preparing' => 'Sedang Dibuat',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'pending' => 'Menunggu Pembayaran / Verifikasi',
            'paid' => 'Lunas',
            'cancelled' => 'Dibatalkan',
            'partially_refunded' => 'Sebagian Dikembalikan',
            'refunded' => 'Dikembalikan Penuh',
            default => ucfirst($this->payment_status),
        };
    }
}
