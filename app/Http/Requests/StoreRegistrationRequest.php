<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Registration is open to everyone.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Convert Bangla digits and normalise phone numbers to 01XXXXXXXXX before validating.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'batch' => self::asciiDigits(trim((string) $this->input('batch'))),
            'phone' => self::normalisePhone($this->input('phone')),
            'whatsapp' => self::normalisePhone($this->input('whatsapp')),
            'volunteer' => $this->boolean('volunteer'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'last_class' => ['required', Rule::in(Registration::CLASSES)],
            'batch' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', 'unique:registrations,phone'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'profession' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', Rule::in(Registration::LOCATIONS)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'memory' => ['nullable', 'string', 'max:3000'],
            'volunteer' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'নাম লিখুন',
            'last_class.required' => 'একটি বাছাই করুন',
            'last_class.in' => 'একটি বাছাই করুন',
            'batch.required' => 'সাল লিখুন',
            'phone.required' => 'সঠিক মোবাইল নম্বর দিন',
            'phone.regex' => 'সঠিক মোবাইল নম্বর দিন',
            'phone.unique' => 'এই মোবাইল নম্বর দিয়ে আগেই নিবন্ধন করা হয়েছে',
            'location.in' => 'একটি বাছাই করুন',
            'photo.image' => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            'photo.mimes' => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            'photo.max' => 'ছবির আকার ৪ MB-এর কম হতে হবে',
            'memory.max' => 'স্মৃতি ৩০০০ অক্ষরের মধ্যে লিখুন',
            '*.max' => 'লেখা অনেক বড় হয়ে গেছে',
        ];
    }

    private static function asciiDigits(string $value): string
    {
        return strtr($value, array_flip(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']));
    }

    private static function normalisePhone(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $phone = preg_replace('/[\s\-()]/', '', self::asciiDigits((string) $value));
        $phone = preg_replace('/^\+?88(?=0?1[3-9]\d{8}$)/', '', $phone);

        return preg_match('/^1[3-9]\d{8}$/', $phone) ? '0'.$phone : $phone;
    }
}
