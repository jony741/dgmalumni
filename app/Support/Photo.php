<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Registration photos: one standard format for everyone.
 *
 * Accepts JPG/PNG/WEBP up to 4 MB, at least 300×300 px. Every photo is turned
 * upright, cropped to a square (keeping the top, where the face usually is),
 * resized to 600×600 and saved as JPEG. Re-encoding also strips location and
 * other metadata from phone pictures.
 */
class Photo
{
    public const MAX_KB = 4096;

    public const MIN_PX = 300;

    public const SIZE = 600;

    public const DIRECTORY = 'registrations';

    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return list<string>
     */
    public static function rules(): array
    {
        return [
            'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KB,
            'dimensions:min_width='.self::MIN_PX.',min_height='.self::MIN_PX,
        ];
    }

    /**
     * Bangla error messages for the public forms.
     *
     * @return array<string, string>
     */
    public static function messages(string $field = 'photo'): array
    {
        return [
            "{$field}.file" => 'ছবিটি আপলোড হয়নি, আবার চেষ্টা করুন',
            "{$field}.uploaded" => 'ছবির আকার ৪ MB-এর কম হতে হবে',
            "{$field}.image" => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            "{$field}.mimes" => 'শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন',
            "{$field}.max" => 'ছবির আকার ৪ MB-এর কম হতে হবে',
            "{$field}.dimensions" => 'ছবিটি খুব ছোট — কমপক্ষে ৩০০×৩০০ পিক্সেলের স্পষ্ট ছবি দিন',
        ];
    }

    /**
     * Process an uploaded image and store it on the public disk. Returns the stored path.
     */
    public static function store(UploadedFile $file): string
    {
        $source = $file->getRealPath();
        $image = @imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            throw new RuntimeException('Not a readable image.');
        }

        $image = self::upright($image, $source);

        $w = imagesx($image);
        $h = imagesy($image);
        $side = min($w, $h);
        $x = intdiv($w - $side, 2);
        $y = $h > $w ? (int) round(($h - $side) * 0.2) : 0; // portrait: keep the head

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255)); // transparent PNG → white
        imagecopyresampled($square, $image, 0, 0, $x, $y, self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($square, null, 85);
        $jpeg = (string) ob_get_clean();

        $path = self::DIRECTORY.'/'.Str::lower((string) Str::ulid()).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    /**
     * Phone cameras save sideways pixels plus an EXIF "rotate me" flag; apply it.
     */
    private static function upright(\GdImage $image, string $path): \GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;

        return match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}
