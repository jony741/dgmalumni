<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\OfflinePaymentService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessAndLanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_normal_admins_cannot_see_or_change_admin_accounts(): void
    {
        $other = User::factory()->create(['is_active' => true]);
        $this->actingAs(User::factory()->create(['is_active' => true, 'locale' => 'en']));

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/users/create')->assertForbidden();
        $this->get("/admin/users/{$other->id}/edit")->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Admin users');
    }

    public function test_every_admin_can_edit_their_own_profile(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));

        $this->get('/admin/profile')->assertOk();
    }

    public function test_super_admin_can_add_another_super_admin(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(['is_active' => true, 'locale' => 'en']));
        $this->get('/admin')->assertSee('Admin users');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Second Admin',
                'email' => 'second@example.test',
                'password' => 'a-long-password',
                'is_active' => true,
                'is_super_admin' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::where('email', 'second@example.test')->sole();
        $this->assertTrue($created->isSuperAdmin());
        $this->assertSame('bn', $created->fresh()->locale);
    }

    public function test_super_admin_cannot_remove_their_own_super_admin_role(): void
    {
        $me = User::factory()->superAdmin()->create(['is_active' => true]);
        $this->actingAs($me);

        Livewire::test(EditUser::class, ['record' => $me->getRouteKey()])
            ->fillForm(['is_super_admin' => false, 'is_active' => false])
            ->call('save');

        $this->assertTrue($me->fresh()->isSuperAdmin());
        $this->assertTrue($me->fresh()->is_active);
    }

    public function test_panel_is_bangla_by_default_and_admins_can_switch_to_english(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->assertSame('bn', $admin->fresh()->locale);
        $this->actingAs($admin);

        $this->get('/admin/registrations')->assertOk()->assertSee('নিবন্ধন')->assertSee('বাংলা')->assertSee('English');

        $this->from('/admin/registrations')->post('/admin-language/en')->assertRedirect('/admin/registrations');
        $this->assertSame('en', $admin->fresh()->locale);
        $this->get('/admin/registrations')->assertOk()->assertSee('Registrations')->assertDontSee('অফলাইন নিবন্ধন যোগ করুন');

        $this->post('/admin-language/bn');
        $this->assertSame('bn', $admin->fresh()->locale);
        $this->get('/admin/registrations')->assertSee('অফলাইন নিবন্ধন যোগ করুন');
    }

    public function test_switching_language_is_not_written_to_the_activity_log(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
        $before = ActivityLog::count();

        $this->post('/admin-language/en');

        $this->assertSame($before, ActivityLog::count());
    }

    public function test_only_known_languages_are_accepted(): void
    {
        $this->post('/admin-language/fr')->assertNotFound();
    }

    public function test_the_login_page_remembers_the_language_chosen_before_login(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('বাংলা');

        $this->post('/admin-language/en');
        $this->assertSame('en', session('admin_locale'));
    }

    public function test_log_entries_are_stored_in_english_and_shown_in_the_admins_language(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);
        app()->setLocale('bn');

        $registration = Registration::factory()->create(['source' => 'offline']);
        app(OfflinePaymentService::class)->record($registration, PaymentMethod::Cash, null, now(), null, null, $admin->id);

        $log = ActivityLog::where('subject_type', (new Payment)->getMorphClass())->latest('id')->firstOrFail();
        $this->assertSame('Offline payment recorded (Cash)', $log->description);
        $this->assertSame('অফলাইন পেমেন্ট লিপিবদ্ধ (নগদ টাকা)', $log->displayDescription());

        app()->setLocale('en');
        $this->assertSame('Offline payment recorded (Cash)', $log->displayDescription());
    }
}
