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
            'memory' => 'অনেক সুন্দর স্মৃতি',
            'volunteer' => '1',
        ], $overrides);
    }

    public function test_alumni_can_register(): void
    {
        Storage::fake('public');

        $this->post('/register', $this->validData([
            'photo' => UploadedFile::fake()->image('me.jpg'),
        ]))
            ->assertRedirect('/register')
            ->assertSessionHas('registered');

        $registration = Registration::sole();
        $this->assertSame('মোঃ আব্দুল করিম', $registration->name);
        $this->assertSame('01812345678', $registration->phone);
        $this->assertSame('01912345678', $registration->whatsapp);
        $this->assertSame('2005', $registration->batch);
        $this->assertTrue($registration->volunteer);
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
        $this->assertFalse($registration->volunteer);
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
        Registration::factory()->create(['phone' => '01812345678']);

        $this->post('/register', $this->validData())
            ->assertSessionHasErrors(['phone' => 'এই মোবাইল নম্বর দিয়ে আগেই নিবন্ধন করা হয়েছে']);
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
