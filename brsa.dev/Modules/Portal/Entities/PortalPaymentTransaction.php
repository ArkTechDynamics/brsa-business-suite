<?php

namespace Modules\Portal\Entities;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Portal\Enums\PaymentStatus;

class PortalPaymentTransaction extends Model
{
    public const PROVIDER_WAVE = 'wave';
    public const PROVIDER_ORANGE = 'orange_money';

    protected $table = 'portal_payment_transactions';

    protected $fillable = [
        'reference', 'provider', 'provider_reference', 'provider_transaction_id',
        'provider_payment_url', 'provider_notif_token', 'customer_id', 'user_id',
        'sale_id', 'amount', 'currency', 'status', 'idempotency_key', 'fingerprint',
        'request_payload', 'response_payload', 'callback_payload', 'failure_reason',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'customer_id' => 'integer',
        'user_id' => 'integer',
        'sale_id' => 'integer',
        'request_payload' => 'array',
        'response_payload' => 'array',
        'callback_payload' => 'array',
        'paid_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function statusEnum(): PaymentStatus
    {
        return PaymentStatus::fromString($this->status);
    }

    public function isFinal(): bool
    {
        return $this->statusEnum()->isFinal();
    }

    public function scopeOwnedBy($query, int $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }

    public function providerLabel(): string
    {
        return match ($this->provider) {
            self::PROVIDER_WAVE => 'Wave',
            self::PROVIDER_ORANGE => 'Orange Money',
            default => (string) $this->provider,
        };
    }
}
