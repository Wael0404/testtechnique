<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_name',
        'currency',
        'status',
        'issued_at',
        'due_at',
        'discount_rate',
        'subtotal',
        'discount_total',
        'total_due',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'discount_rate' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'total_due' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function calculateTotals(): void
    {
        $subtotal = $this->items->sum('total');
        $discountTotal = $subtotal * ($this->discount_rate / 100);
        $totalDue = $subtotal - $discountTotal;

        $this->update([
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'total_due' => $totalDue,
        ]);
    }
}


