<?php

namespace Tests\Feature;

use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_url_shows_themed_404(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('পাতাটি খুঁজে পাওয়া যায়নি')
            ->assertSee('৪০৪')
            ->assertSee(asset('assets/css/style.css'), false)
            ->assertSee(route('register'), false);
    }

    public function test_tampered_signed_link_shows_themed_403(): void
    {
        $registration = Registration::factory()->create();

        $this->get("/register/{$registration->public_id}/pay?signature=bad")
            ->assertForbidden()
            ->assertSee('প্রবেশাধিকার নেই')
            ->assertSee(route('payment.lookup'), false);
    }

    public function test_server_error_shows_themed_500_without_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/_boom', fn () => throw new \RuntimeException('secret internal detail'));

        $this->get('/_boom')
            ->assertStatus(500)
            ->assertSee('সাময়িক সমস্যা হয়েছে')
            ->assertDontSee('secret internal detail');
    }
}
