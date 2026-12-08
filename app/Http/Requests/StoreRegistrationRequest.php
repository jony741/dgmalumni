<?php

namespace App\Http\Requests;

use App\Models\Registration;
use App\Support\Phone;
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
            'batch' => Phone::asciiDigits(trim((string) $this->input('batch'))),
            'phone' => Phone::normalise($this->input('phone')),
            'whatsapp' => Phone::normalise($this->input('whatsapp')),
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
            'batch' => ['required', 'integer', 'between:'.Registration::FIRST_BATCH_YEAR.','.(now()->year + 1)],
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
            'batch.integer' => 'সঠিক সাল লিখুন (যেমন: ২০০৫)',
            'batch.between' => 'সঠিক সাল লিখুন (যেমন: ২০০৫)',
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
}
