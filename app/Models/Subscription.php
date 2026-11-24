<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    /** Status, dates and review fields are only changed through SubscriptionService. */
    protected $fillable = ['payer_name', 'transfer_ref', 'admin_note'];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeStatus(Builder $query, SubscriptionStatus $status): void
    {
        $query->where('status', $status->value);
    }

    public function scopeCurrentlyActive(Builder $query): void
    {
        $query->where('status', SubscriptionStatus::Active->value)->where('ends_at', '>', now());
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatus::Pending;
    }

    public function receiptUrl(): ?string
    {
        return $this->receipt_path ? route('admin.receipts.show', $this) : null;
    }
}
