<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingHistory extends Model
{
    protected $fillable = [
        'subscription_id',
        'stripe_invoice_id',
        'stripe_payment_intent_id',
        'amount',
        'currency',
        'status',
        'billing_date',
        'due_date',
        'paid_at',
        'invoice_data',
        'payment_data',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'billing_date' => 'datetime',
        'due_date' => 'datetime',
        'paid_at' => 'datetime',
        'invoice_data' => 'array',
        'payment_data' => 'array',
    ];

    /**
     * Get the subscription that owns the billing history
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the payments for this billing history
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Scope for paid billing histories
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope for pending billing histories
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for failed billing histories
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
