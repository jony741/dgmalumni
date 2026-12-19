<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RelationManagers\HistoryRelationManager;
use App\Models\ActivityLog;
use App\Models\Registration;
use App\Models\User;
use App\Services\OfflinePaymentService;
use App\Services\RegistrationCredentials;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        // English, so the assertions below read the untranslated labels (the panel defaults to Bangla).
        $admin = User::factory()->superAdmin()->create(['is_active' => true, 'name' => 'Admin Rahim', 'locale' => 'en']);
        $this->actingAs($admin);
        app()->setLocale('en');
        Filament::setCurrentPanel('admin');

        return $admin;
    }

    private function logsFor(Registration $registration)
    {
        return ActivityLog::where('registration_id', $registration->id)->orderBy('id')->get();
    }

    public function test_admin_edit_is_logged_with_old_and_new_values(): void
    {
        $admin = $this->admin();
        $registration = Registration::factory()->create(['name' => 'Old Name', 'profession' => 'Farmer', 'batch' => '2007']);

        Livewire::test(EditRegistration::class, ['record' => $registration->id])
            ->fillForm(['name' => 'New Name', 'profession' => 'Teacher'])
            ->call('save')
            ->assertHasNoFormErrors();

        $log = ActivityLog::where('event', 'updated')->sole();
        $this->assertSame($admin->id, $log->causer_id);
        $this->assertSame('Admin: Admin Rahim', $log->causerDisplay());
        $this->assertSame(['old' => 'Old Name', 'new' => 'New Name'], $log->changes['name']);
        $this->assertSame(['old' => 'Farmer', 'new' => 'Teacher'], $log->changes['profession']);
        $this->assertArrayNotHasKey('updated_at', $log->changes);
        $this->assertSame($registration->id, $log->registration_id);
    }

    public function test_creation_by_admin_and_offline_payment_are_logged(): void
    {
        $admin = $this->admin();
        $registration = Registration::factory()->create(['source' => 'offline']);
        app(OfflinePaymentService::class)->record($registration, PaymentMethod::Cash, null, now(), 'R-9', null, $admin->id);

        $events = $this->logsFor($registration)->map(fn ($l) => $l->event.':'.$l->description)->all();
        $this->assertContains('created:Registration added', $events);
        $this->assertContains('created:Offline payment recorded (Cash)', $events);
        $this->assertTrue($this->logsFor($registration)->every(fn ($l) => $l->causer_id === $admin->id));

        $created = $this->logsFor($registration)->firstWhere('event', 'created');
        $this->assertSame('(hidden)', $created->changes['password']['new']);
        $this->assertArrayNotHasKey('password_encrypted', array_filter($created->changes, fn ($c) => ! in_array($c['new'], ['(hidden)', null], true)));
    }

    public function test_passwords_are_never_stored_in_the_log(): void
    {
        $this->admin();
        $registration = Registration::factory()->create();
        $password = RegistrationCredentials::reset($registration);

        $json = ActivityLog::all()->toJson();
        $this->assertStringNotContainsString($password, $json);
        $this->assertStringNotContainsString((string) $registration->fresh()->password_encrypted, $json);
        $this->assertSame('Registration password changed', ActivityLog::where('event', 'updated')->sole()->description);
    }

    public function test_student_own_changes_are_logged_in_detail(): void
    {
        $me = Registration::factory()->create(['name' => 'Karim', 'profession' => 'Student', 'phone' => '01811111111', 'show_phone_to_batch' => false]);
        $password = RegistrationCredentials::reveal($me);

        $this->post('/login', ['phone' => '01811111111', 'password' => $password])->assertRedirect('/me');
        $this->assertSame('Student logged in', ActivityLog::where('event', 'login')->sole()->description);

        $this->put('/me/profile', ['name' => 'Karim Uddin', 'profession' => 'Engineer', 'show_phone_to_batch' => '1', 'location' => $me->location])
            ->assertRedirect('/me/profile');

        $log = ActivityLog::where('event', 'updated')->sole();
        $this->assertSame('Student updated own profile', $log->description);
        $this->assertSame($me->id, $log->causer_id);
        $this->assertStringStartsWith('শিক্ষার্থী (নিজে): Karim', $log->causerDisplay()); // Bangla is the default
        app()->setLocale('en');
        $this->assertStringStartsWith('Student (self): Karim', $log->causerDisplay());
        $this->assertSame(['old' => 'Karim', 'new' => 'Karim Uddin'], $log->changes['name']);
        $this->assertSame(['old' => 'Student', 'new' => 'Engineer'], $log->changes['profession']);
        $this->assertSame(['old' => 0, 'new' => 1], array_map('intval', $log->changes['show_phone_to_batch']));
        $this->assertNotNull($log->ip);

        // Saving again without changes adds nothing.
        $this->put('/me/profile', ['name' => 'Karim Uddin', 'profession' => 'Engineer', 'show_phone_to_batch' => '1', 'location' => $me->location]);
        $this->assertSame(1, ActivityLog::where('event', 'updated')->count());

        $this->put('/me/password', ['current_password' => $password, 'password' => 'mysecret1', 'password_confirmation' => 'mysecret1']);
        $pw = ActivityLog::where('event', 'updated')->latest('id')->first();
        $this->assertSame('Student changed own password', $pw->description);
        $this->assertStringNotContainsString('mysecret1', ActivityLog::all()->toJson());
    }

    public function test_activity_log_pages_render_and_filter(): void
    {
        $admin = $this->admin();
        $registration = Registration::factory()->create(['name' => 'Logged Person']);
        $registration->update(['profession' => 'Doctor']);

        $this->get('/admin/activity-logs')->assertOk()->assertSee('Activity log');

        Livewire::test(ListActivityLogs::class)
            ->assertCanSeeTableRecords(ActivityLog::all())
            ->assertSee('Admin: Admin Rahim')
            ->filterTable('who', ActivityLog::CAUSER_STUDENT)
            ->assertCountTableRecords(0);

        $updated = ActivityLog::where('event', 'updated')->sole();
        Livewire::test(ListActivityLogs::class)->mountTableAction('details', $updated)->assertHasNoErrors();
        $details = view('filament.activity-changes', ['log' => $updated])->render();
        $this->assertStringContainsString('Profession', $details);
        $this->assertStringContainsString('Doctor', $details);
        $this->assertStringContainsString('Admin: Admin Rahim', $details);

        Livewire::test(HistoryRelationManager::class, ['ownerRecord' => $registration, 'pageClass' => ViewRegistration::class])
            ->assertCanSeeTableRecords($registration->history)
            ->assertSee('Registration added');

        $this->assertFalse(ActivityLogResource::canCreate());
        $this->assertSame($admin->id, ActivityLog::latest('id')->first()->causer_id);
    }
}
