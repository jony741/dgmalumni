<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationCredentials;
use App\Support\Photo;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    private function register(UploadedFile $photo)
    {
        return $this->post('/register', ['name' => 'Karim', 'last_class' => 'দাখিল', 'batch' => '2007', 'phone' => '01812345678', 'photo' => $photo]);
    }

    public function test_photo_is_saved_as_a_standard_square_jpeg(): void
    {
        Storage::fake('public');

        $this->register(UploadedFile::fake()->image('portrait.png', 900, 1400))->assertSessionHasNoErrors();

        $path = Registration::sole()->photo_path;
        $this->assertStringStartsWith('registrations/', $path);
        $this->assertStringEndsWith('.jpg', $path);
        [$w, $h, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([Photo::SIZE, Photo::SIZE, IMAGETYPE_JPEG], [$w, $h, $type]);
    }

    public function test_too_big_too_small_or_not_a_photo_is_rejected(): void
    {
        Storage::fake('public');

        $this->register(UploadedFile::fake()->image('big.jpg', 1000, 1000)->size(5000))
            ->assertSessionHasErrors(['photo' => 'ছবির আকার ৪ MB-এর কম হতে হবে']);
        $this->register(UploadedFile::fake()->image('tiny.jpg', 120, 120))
            ->assertSessionHasErrors(['photo' => 'ছবিটি খুব ছোট — কমপক্ষে ৩০০×৩০০ পিক্সেলের স্পষ্ট ছবি দিন']);
        $this->register(UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, Registration::count());
    }

    public function test_register_and_profile_pages_show_the_photo_picker(): void
    {
        $this->get('/register')->assertOk()->assertSee('data-photo-pick', false)->assertSee('data-shrink-px="1200"', false)->assertSee('বড় ছবি নিজে থেকেই ছোট হয়ে যাবে');

        Storage::fake('public');
        $me = Registration::factory()->create(['phone' => '01811111111', 'photo_path' => 'registrations/old.jpg']);
        Storage::disk('public')->put('registrations/old.jpg', 'x');
        $this->post('/login', ['phone' => '01811111111', 'password' => RegistrationCredentials::reveal($me)]);

        $this->get('/me/profile')->assertOk()->assertSee('ছবি বদলান')->assertSee('storage/registrations/old.jpg');

        $this->put('/me/profile', ['name' => $me->name, 'photo' => UploadedFile::fake()->image('new.jpg', 600, 600)])
            ->assertSessionHasNoErrors();
        $this->assertNotSame('registrations/old.jpg', $me->fresh()->photo_path);
        Storage::disk('public')->assertExists($me->fresh()->photo_path);
    }

    public function test_admin_sees_photos_in_the_table_and_can_change_one(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_active' => true]));
        Filament::setCurrentPanel('admin');

        $with = Registration::factory()->create(['name' => 'With Photo', 'photo_path' => 'registrations/a.jpg', 'source' => 'offline']);
        $without = Registration::factory()->create(['name' => 'রহিম', 'source' => 'offline']);
        Storage::disk('public')->put('registrations/a.jpg', 'x');

        Livewire::test(ListRegistrations::class)
            ->assertTableColumnExists('photo_path')
            ->assertSee('storage/registrations/a.jpg')
            ->assertSee('data:image/svg+xml;base64', false);

        Livewire::test(ViewRegistration::class, ['record' => $without->id])
            ->assertActionExists('changePhoto')
            ->callAction('changePhoto', ['photo_path' => UploadedFile::fake()->image('p.jpg', 800, 800)])
            ->assertHasNoActionErrors();

        $path = $without->fresh()->photo_path;
        $this->assertNotNull($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([Photo::SIZE, Photo::SIZE], [$w, $h]);
    }
}
