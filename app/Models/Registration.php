<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'father_name', 'address', 'last_class', 'batch', 'phone',
    'whatsapp', 'profession', 'location', 'photo_path', 'memory', 'volunteer',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, HasUlids;

    public const CLASSES = ['ইবতেদায়ী', 'দাখিল', 'আলিম', 'অন্যান্য'];

    public const LOCATIONS = [
        'এলাকায় (দারোগারহাট ও আশেপাশে)',
        'দেশের অন্য জেলায়',
        'প্রবাসে',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'payment_status' => 'unpaid',
    ];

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
            'volunteer' => 'boolean',
            'payment_status' => RegistrationPaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function completedPayment(): ?Payment
    {
        return $this->payments()->where('status', PaymentStatus::Completed)->oldest('paid_at')->first();
    }

    public function isPaid(): bool
    {
        return $this->payment_status === RegistrationPaymentStatus::Paid;
    }
}
