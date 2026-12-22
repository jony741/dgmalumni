<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationSource;
use App\Models\Concerns\LogsActivity;
use App\Services\RegistrationCredentials;
use Database\Factories\RegistrationFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'father_name', 'mother_name', 'gender', 'blood_group', 'address', 'last_class', 'batch', 'phone',
    'whatsapp', 'profession', 'organization_name', 'organization_address', 'location', 'photo_path',
    'source', 'form_no', 'collector_id', 'registered_at', 'notes', 'show_phone_to_batch',
])]
#[Hidden(['password', 'password_encrypted', 'remember_token'])]
class Registration extends Model implements AuthenticatableContract
{
    /** @use HasFactory<RegistrationFactory> */
    use Authenticatable, HasFactory, HasUlids, LogsActivity, SoftDeletes;

    public const CLASSES = ['ইবতেদায়ী', 'দাখিল', 'আলিম', 'অন্যান্য'];

    public const LOCATIONS = [
        'এলাকায় (দারোগারহাট ও আশেপাশে)',
        'দেশের অন্য জেলায়',
        'প্রবাসে',
    ];

    /** Stored value => English label (translated where shown). */
    public const GENDERS = ['male' => 'Male', 'female' => 'Female'];

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const FIRST_BATCH_YEAR = 1980;

    public const LAST_BATCH_YEAR = 2026;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'payment_status' => 'unpaid',
        'source' => 'online',
    ];

    protected static function booted(): void
    {
        // Every registration gets a login password the moment it is created.
        static::creating(function (Registration $registration) {
            $registration->registered_at ??= now();

            if ($registration->password === null) {
                RegistrationCredentials::assignGenerated($registration);
            }
        });

        // Human-readable registration number from the id, e.g. DGM-00042.
        static::created(function (Registration $registration) {
            if ($registration->reg_no === null) {
                $registration->forceFill(['reg_no' => self::formatRegNo($registration->id)])->saveQuietly();
            }
        });
    }

    public static function formatRegNo(int $id): string
    {
        return 'DGM-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Gender choices in the current language, or in the given one (the public site is always Bangla).
     *
     * @return array<string, string>
     */
    public static function genderOptions(?string $locale = null): array
    {
        return array_map(fn (string $label): string => __($label, [], $locale), self::GENDERS);
    }

    /**
     * Batch years an alumnus can choose, newest first.
     *
     * @return array<int, int>
     */
    public static function batchYears(): array
    {
        $years = range(self::LAST_BATCH_YEAR, self::FIRST_BATCH_YEAR);

        return array_combine($years, $years);
    }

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
            'show_phone_to_batch' => 'boolean',
            'payment_status' => RegistrationPaymentStatus::class,
            'source' => RegistrationSource::class,
            'paid_at' => 'datetime',
            'registered_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by_id');
    }

    /**
     * The completed payment (online or offline), for tables and exports.
     *
     * @return HasOne<Payment, $this>
     */
    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', PaymentStatus::Completed);
    }

    public function completedPayment(): ?Payment
    {
        return $this->payments()->where('status', PaymentStatus::Completed)->oldest('paid_at')->first();
    }

    public function isPaid(): bool
    {
        return $this->payment_status === RegistrationPaymentStatus::Paid;
    }

    /**
     * @param  Builder<Registration>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('payment_status', RegistrationPaymentStatus::Paid);
    }

    /**
     * @param  Builder<Registration>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->where('payment_status', RegistrationPaymentStatus::Unpaid);
    }

    /**
     * Online registrations must be paid by bKash: an unpaid online one is "abandoned".
     * It is kept out of the main list, the reports and the batch lists until it is paid.
     * (An unpaid offline registration still counts: the student may not be able to pay.)
     */
    public function isAbandoned(): bool
    {
        return $this->source === RegistrationSource::Online && ! $this->isPaid();
    }

    /**
     * @param  Builder<Registration>  $query
     */
    public function scopeAbandoned(Builder $query): void
    {
        $query->where('source', RegistrationSource::Online)->where('payment_status', RegistrationPaymentStatus::Unpaid);
    }

    /**
     * Everything that counts as a registration: paid, or entered offline.
     *
     * @param  Builder<Registration>  $query
     */
    public function scopeNotAbandoned(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('source', '!=', RegistrationSource::Online)
            ->orWhere('payment_status', RegistrationPaymentStatus::Paid));
    }

    /**
     * A bKash payment that has started but is not settled yet: the person may be on bKash's page right now.
     */
    public function hasPaymentInProgress(): bool
    {
        return $this->payments()->where('status', PaymentStatus::Initiated)->exists();
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * Everything that happened to this registration and its payments.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function activityLabel(): string
    {
        return ($this->reg_no ?? ($this->id ? self::formatRegNo($this->id) : 'New')).' · '.$this->name;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }
}
