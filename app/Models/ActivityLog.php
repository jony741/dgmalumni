<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\App;

/**
 * One entry in the audit trail. Entries are only ever added, never edited.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const CAUSER_ADMIN = 'admin';

    public const CAUSER_STUDENT = 'student';

    public const CAUSER_SYSTEM = 'system';

    protected $guarded = [];

    /** Set while code runs on behalf of the system (bKash, scheduler), overriding the logged-in user. */
    private static ?string $systemActor = null;

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScopes();
    }

    /**
     * Run code as the system, e.g. "bKash": its changes are not credited to whoever is logged in.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function asSystem(string $actor, Closure $callback): mixed
    {
        $previous = self::$systemActor;
        self::$systemActor = $actor;

        try {
            return $callback();
        } finally {
            self::$systemActor = $previous;
        }
    }

    /**
     * Who is acting right now: [model|null, display name].
     *
     * @return array{0: ?Model, 1: string}
     */
    /** True for artisan commands and the scheduler (but not for tests, which simulate web requests). */
    private static function isBackgroundTask(): bool
    {
        return App::runningInConsole() && ! App::runningUnitTests();
    }

    public static function currentCauser(): array
    {
        if (self::$systemActor !== null) {
            return [null, self::$systemActor];
        }

        $admin = auth('web')->user();
        $alumnus = auth('alumni')->user();

        // Inside the admin panel the admin is the actor; on the alumni site the alumnus is.
        $actor = (class_exists(Filament::class) && Filament::isServing()) ? ($admin ?? $alumnus) : ($alumnus ?? $admin);

        return match (true) {
            $actor instanceof User => [$actor, $actor->name],
            $actor instanceof Registration => [$actor, trim($actor->name.' · '.$actor->reg_no, ' ·')],
            default => [null, self::isBackgroundTask() ? 'System (scheduled task)' : 'System'],
        };
    }

    /**
     * Add an entry. $changes is a {field: {old, new}} map.
     *
     * @param  array<string, array{old: mixed, new: mixed}>|null  $changes
     */
    public static function record(Model $subject, string $event, string $description, ?array $changes = null): self
    {
        [$causer, $causerName] = self::currentCauser();

        return self::create([
            'causer_type' => $causer?->getMorphClass(),
            'causer_id' => $causer?->getKey(),
            'causer_name' => $causerName,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'subject_label' => method_exists($subject, 'activityLabel') ? $subject->activityLabel() : class_basename($subject).' #'.$subject->getKey(),
            'registration_id' => match (true) {
                $subject instanceof Registration => $subject->getKey(),
                isset($subject->registration_id) => $subject->registration_id,
                default => null,
            },
            'event' => $event,
            'description' => $description,
            'changes' => $changes ?: null,
            'ip' => self::isBackgroundTask() ? null : request()->ip(),
        ]);
    }

    public function causerKind(): string
    {
        return match ($this->causer_type) {
            (new User)->getMorphClass() => self::CAUSER_ADMIN,
            (new Registration)->getMorphClass() => self::CAUSER_STUDENT,
            default => self::CAUSER_SYSTEM,
        };
    }

    /** "Admin: Rahim", "Student (self): Karim · DGM-00042", "System". */
    public function causerDisplay(): string
    {
        return match ($this->causerKind()) {
            self::CAUSER_ADMIN => __('Admin: :name', ['name' => $this->causer_name]),
            self::CAUSER_STUDENT => $this->causer_type === $this->subject_type && $this->causer_id === $this->subject_id
                ? __('Student (self): :name', ['name' => $this->causer_name])
                : __('Student: :name', ['name' => $this->causer_name]),
            default => $this->causer_name ? __($this->causer_name) : __('System'),
        };
    }

    /** Readable names for database columns. */
    public const FIELD_LABELS = [
        'reg_no' => 'Reg. no.', 'name' => 'Name', 'father_name' => "Father's name", 'mother_name' => "Mother's name",
        'gender' => 'Gender', 'blood_group' => 'Blood group', 'organization_name' => 'Organization name',
        'organization_address' => 'Organization address', 'address' => 'Address',
        'last_class' => 'Class', 'batch' => 'Batch', 'phone' => 'Mobile', 'whatsapp' => 'WhatsApp',
        'profession' => 'Profession', 'location' => 'Location', 'photo_path' => 'Photo', 'memory' => 'Memory / message',
        'volunteer' => 'Wants to volunteer', 'source' => 'Source', 'form_no' => 'Form no.', 'collector_id' => 'Collected by',
        'registered_at' => 'Registered', 'notes' => 'Notes', 'show_phone_to_batch' => 'Show phone to batch',
        'payment_status' => 'Fee', 'paid_at' => 'Paid at', 'password' => 'Password', 'password_encrypted' => 'Admin-visible password',
        'entered_by_id' => 'Entered by', 'registration_id' => 'Registration', 'invoice_number' => 'Invoice', 'amount' => 'Amount',
        'currency' => 'Currency', 'status' => 'Status', 'method' => 'Method', 'trx_id' => 'TrxID', 'receipt_no' => 'Receipt no.',
        'note' => 'Note', 'recorded_by_id' => 'Recorded by', 'bkash_payment_id' => 'bKash payment ID', 'customer_msisdn' => 'Customer wallet',
        'failure_reason' => 'Failure reason', 'email' => 'Email', 'is_active' => 'Active', 'is_super_admin' => 'Super admin',
    ];

    public static function fieldLabel(string $field): string
    {
        return isset(self::FIELD_LABELS[$field]) ? __(self::FIELD_LABELS[$field]) : ucfirst(str_replace('_', ' ', $field));
    }

    /** A stored value made readable for admins. */
    public static function displayValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match (true) {
            in_array($field, ['volunteer', 'show_phone_to_batch', 'is_active', 'is_super_admin'], true) => $value ? __('Yes') : __('No'),
            $field === 'collector_id' => Collector::find($value)?->name ?? '#'.$value,
            in_array($field, ['entered_by_id', 'recorded_by_id'], true) => User::find($value)?->name ?? '#'.$value,
            $field === 'method' => PaymentMethod::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            $field === 'gender' => Registration::genderOptions()[$value] ?? (string) $value,
            $field === 'amount' => '৳'.number_format((float) $value),
            $value === '(hidden)' => __('(hidden)'),
            default => (string) $value,
        };
    }

    /** "Name, Profession +2 more" */
    public function changedFieldsSummary(int $max = 3): ?string
    {
        if (! $this->changes || $this->event === 'created') {
            return null;
        }

        $labels = array_map(self::fieldLabel(...), array_keys($this->changes));
        $more = count($labels) - $max;

        return implode(', ', array_slice($labels, 0, $max)).($more > 0 ? ' '.__('+:count more', ['count' => $more]) : '');
    }

    public function subjectKind(): string
    {
        return __(class_basename($this->subject_type));
    }

    /**
     * The stored (English) description in the admin's language. Entries are saved in English,
     * so old and new entries read the same whichever language the admin uses.
     */
    public function displayDescription(): string
    {
        $text = (string) $this->description;

        if (preg_match('/^bKash payment completed \(TrxID (.+)\)$/', $text, $m)) {
            return __('bKash payment completed (TrxID :trx)', ['trx' => $m[1]]);
        }

        if (preg_match('/^Offline payment (recorded|undone|updated) \((.+)\)$/', $text, $m)) {
            $method = collect(PaymentMethod::cases())->first(fn (PaymentMethod $c) => $c->englishLabel() === $m[2])?->getLabel() ?? __($m[2]);

            return __('Offline payment '.$m[1].' (:method)', ['method' => $method]);
        }

        return __($text);
    }
}
