<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'revision_type',
        'reason',
        'old_total',
        'new_total',
        'difference_amount',
        'details',
        'approved_by_customer',
        'handled_by_user_id',
    ];

    protected $casts = [
        'old_total' => 'decimal:2',
        'new_total' => 'decimal:2',
        'difference_amount' => 'decimal:2',
        'details' => 'array',
        'approved_by_customer' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }
}
