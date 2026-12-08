<?php

namespace App\Services;

use App\Models\Registration;
use App\Support\Bangla;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Login passwords for registered alumni.
 *
 * The system generates an 8-digit password. It is stored twice:
 *  - `password`: a bcrypt hash, used to log in;
 *  - `password_encrypted`: encrypted with APP_KEY so an admin can read it back
 *    and resend it to someone who forgot it.
 * When the alumnus sets their own password, the encrypted copy is erased, so a
 * password a person chose is never visible to admins.
 */
class RegistrationCredentials
{
    public static function generate(): string
    {
        return (string) random_int(10_000_000, 99_999_999);
    }

    /**
     * Give the registration a fresh generated password (not saved). Returns it in plain text.
     */
    public static function assignGenerated(Registration $registration): string
    {
        $password = self::generate();

        $registration->forceFill([
            'password' => $password, // hashed by the model cast
            'password_encrypted' => Crypt::encryptString($password),
        ]);

        return $password;
    }

    /**
     * Show the generated password (null once the owner set their own). Admin reveals are logged.
     */
    public static function reveal(Registration $registration, ?int $adminId = null): ?string
    {
        if (! $registration->password_encrypted) {
            return null;
        }

        if ($adminId !== null) {
            Log::info('Registration password revealed', ['registration' => $registration->reg_no, 'admin' => $adminId]);
        }

        try {
            return Crypt::decryptString($registration->password_encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Admin action: replace the password with a new generated one and return it.
     */
    public static function reset(Registration $registration, ?int $adminId = null): string
    {
        $password = self::assignGenerated($registration);
        $registration->save();

        Log::info('Registration password reset', ['registration' => $registration->reg_no, 'admin' => $adminId]);

        return $password;
    }

    /**
     * The alumnus chose their own password: hash it and forget the readable copy.
     */
    public static function setByOwner(Registration $registration, string $password): void
    {
        $registration->forceFill([
            'password' => $password,
            'password_encrypted' => null,
        ])->save();
    }

    /**
     * Bangla message with login details, for WhatsApp or copying.
     */
    public static function message(Registration $registration, ?string $password): string
    {
        $lines = [
            'আসসালামু আলাইকুম '.$registration->name.',',
            'সুবর্ণজয়ন্তী উদযাপনে আপনার নিবন্ধন সম্পন্ন হয়েছে।',
            '',
            'নিবন্ধন নম্বর: '.$registration->reg_no,
            'ব্যাচ: '.$registration->last_class.' — '.Bangla::number($registration->batch),
            'ফি: '.($registration->isPaid() ? 'পরিশোধিত ✅' : 'বাকি'),
            '',
            'লগইন: '.route('alumni.login'),
            'মোবাইল: '.$registration->phone,
        ];

        $lines[] = $password !== null
            ? 'পাসওয়ার্ড: '.$password
            : 'পাসওয়ার্ড: (আপনার নিজের সেট করা পাসওয়ার্ড)';

        $lines[] = '';
        $lines[] = 'লগইন করে আপনার নিবন্ধন কার্ড ও ব্যাচের অন্যদের দেখতে পারবেন।';

        return implode("\n", $lines);
    }

    public static function whatsappUrl(Registration $registration, ?string $password): ?string
    {
        $number = $registration->whatsapp ?: $registration->phone;

        if (! $number) {
            return null;
        }

        return 'https://wa.me/88'.$number.'?text='.rawurlencode(self::message($registration, $password));
    }
}
