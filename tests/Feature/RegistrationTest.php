<?php

namespace Tests\Feature;

use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'মোঃ আব্দুল করিম',
            'father_name' => 'মোঃ রহিম',
            'address' => 'দারোগারহাট',
            'last_class' => 'দাখিল',
            'batch' => '২০০৫',
            'phone' => '০১৮১২-৩৪৫৬৭৮',
            'whatsapp' => '+8801912345678',
            'profession' => 'শিক্ষকতা',
            'location' => 'প্রবাসে',
        ], $overrides);
    }

    public function test_alumni_can_register(): void
    {
        Storage::fake('public');

        $this->post('/register', $this->validData([
            'photo' => UploadedFile::fake()->image('me.jpg', 800, 1000),
        ]))
            ->assertRedirect('/register')
            ->assertSessionHas('registered');

        $registration = Registration::sole();
        $this->assertSame('মোঃ আব্দুল করিম', $registration->name);
        $this->assertSame('01812345678', $registration->phone);
        $this->assertSame('01912345678', $registration->whatsapp);
        $this->assertSame('2005', $registration->batch);
        Storage::disk('public')->assertExists($registration->photo_path);

        $this->followingRedirects()->get('/register')->assertSee('জাযাকাল্লাহু খাইরান');
    }

    public function test_only_required_fields_are_needed(): void
    {
        $this->post('/register', [
            'name' => 'Karim',
            'last_class' => 'আলিম',
            'batch' => '1999',
            'phone' => '1712345678',
        ])->assertSessionHasNoErrors();

        $registration = Registration::sole();
        $this->assertSame('01712345678', $registration->phone);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->from('/register')->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'last_class', 'batch', 'phone']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_invalid_phone_and_options_are_rejected(): void
    {
        $this->post('/register', $this->validData([
            'phone' => '12345',
            'last_class' => 'Unknown',
            'location' => 'Mars',
        ]))->assertSessionHasErrors(['phone', 'last_class', 'location']);
    }

    public function test_same_phone_cannot_register_twice(): void
    {
        Registration::factory()->create(['phone' => '01812345678', 'payment_status' => 'paid']);

        $this->post('/register', $this->validData())
            ->assertSessionHasErrors(['phone' => 'এই মোবাইল নম্বর দিয়ে আগেই নিবন্ধন করা হয়েছে']);

        // An offline entry blocks too, even unpaid (the admin enters it from a paper form).
        Registration::query()->forceDelete();
        Registration::factory()->create(['phone' => '01812345678', 'source' => 'offline']);
        $this->post('/register', $this->validData())->assertSessionHasErrors('phone');
    }

    public function test_coming_back_after_abandoning_reuses_the_entry_even_if_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('registrations/old.jpg', 'x');
        $abandoned = Registration::factory()->create([
            'phone' => '01812345678', 'name' => 'Old Name', 'photo_path' => 'registrations/old.jpg', 'registered_at' => now()->subDays(3),
        ]);
        $abandoned->delete(); // an admin cleared it from the abandoned list

        $this->post('/register', $this->validData(['photo' => UploadedFile::fake()->image('me.jpg', 600, 600)]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(1, Registration::withTrashed()->count());
        $fresh = Registration::find($abandoned->id);
        $this->assertNotNull($fresh, 'restored from the deleted list');
        $this->assertSame('মোঃ আব্দুল করিম', $fresh->name);
        $this->assertSame($abandoned->reg_no, $fresh->reg_no);
        $this->assertTrue($fresh->registered_at->isToday());
        $this->assertNotSame('registrations/old.jpg', $fresh->photo_path);
        Storage::disk('public')->assertMissing('registrations/old.jpg');
        Storage::disk('public')->assertExists($fresh->photo_path);
    }

    public function test_photo_must_be_an_image(): void
    {
        $this->post('/register', $this->validData([
            'photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('photo');
    }

    public function test_validation_errors_are_shown_on_the_form(): void
    {
        $this->followingRedirects()
            ->from('/register')
            ->post('/register', ['name' => 'Karim'])
            ->assertSee('class="f invalid"', false)
            ->assertSee('সঠিক মোবাইল নম্বর দিন')
            ->assertSee('value="Karim"', false);
    }
}
