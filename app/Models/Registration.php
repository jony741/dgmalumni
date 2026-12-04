<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'father_name', 'address', 'last_class', 'batch', 'phone',
    'whatsapp', 'profession', 'location', 'photo_path', 'memory', 'volunteer',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const CLASSES = ['ইবতেদায়ী', 'দাখিল', 'আলিম', 'অন্যান্য'];

    public const LOCATIONS = [
        'এলাকায় (দারোগারহাট ও আশেপাশে)',
        'দেশের অন্য জেলায়',
        'প্রবাসে',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'volunteer' => 'boolean',
        ];
    }
}
