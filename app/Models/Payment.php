<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\LogsActivity;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invoice_number', 'amount', 'currency', 'status', 'bkash_payment_id',
    'trx_id', 'customer_msisdn', 'failure_reason', 'paid_at',
    'method', 'collector_id', 'recorded_by_id', 'receipt_no', 'note',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUlids, LogsActivity;

    /**
     * Only the public id is a ULID; the primary key stays an auto-increment.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Collector, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /**
     * @return HasMany<BkashApiLog, $this>
     */
    public function apiLogs(): HasMany
    {
        return $this->hasMany(BkashApiLog::class);
    }

    /**
     * Offline payments are logged fully. Online bKash attempts go through many automatic
     * steps; only the moment one completes is worth a log entry.
     */
    public function shouldLogActivity(string $event): bool
    {
        if ($this->isOffline()) {
            return true;
        }

        return $event === 'updated' && $this->wasChanged('status') && $this->isCompleted();
    }

    protected function activityDescription(string $event, array $changes): string
    {
        $method = $this->method?->englishLabel() ?? 'Payment';

        return match (true) {
            ! $this->isOffline() => 'bKash payment completed'.($this->trx_id ? ' (TrxID '.$this->trx_id.')' : ''),
            $event === 'created' => "Offline payment recorded ({$method})",
            $event === 'deleted' => "Offline payment undone ({$method})",
            default => "Offline payment updated ({$method})",
        };
    }

    public function activityLabel(): string
    {
        $registration = $this->registration;

        return trim(($registration?->reg_no ?? 'Payment').' · ৳'.number_format((float) $this->amount).' · '.($this->trx_id ?? $this->receipt_no ?? $this->invoice_number), ' ·');
    }

    public function isOffline(): bool
    {
        // A freshly created gateway payment may not have the column default loaded yet.
        return ($this->method ?? PaymentMethod::BkashGateway) !== PaymentMethod::BkashGateway;
    }

    public function isCompleted(): bool
    {
        return $this->status === PaymentStatus::Completed;
    }
}
