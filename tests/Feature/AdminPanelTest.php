<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationSource;
use App\Exports\RegistrationsCsv;
use App\Filament\Resources\Collectors\Pages\ListCollectors;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Registrations\Pages\CreateRegistration;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RelationManagers\PaymentsRelationManager;
use App\Filament\Widgets\RegistrationStats;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\OfflinePaymentService;
use App\Services\RegistrationCredentials;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // English, so the assertions read the untranslated labels (the panel defaults to Bangla).
        $this->admin = User::factory()->superAdmin()->create(['is_active' => true, 'locale' => 'en']);
        $this->actingAs($this->admin);
        app()->setLocale('en');
        Filament::setCurrentPanel('admin');
    }

    private function paidOffline(array $attributes = [], ?Collector $collector = null): Registration
    {
        $registration = Registration::factory()->create(array_merge(['source' => 'offline', 'collector_id' => $collector?->id], $attributes));
        app(OfflinePaymentService::class)->record($registration, PaymentMethod::Cash, $collector?->id, now(), 'R-1', null, $this->admin->id);

        return $registration->fresh();
    }

    public function test_guests_and_inactive_admins_cannot_open_the_panel(): void
    {
        auth()->logout();
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create(['is_active' => false]));
        $this->get('/admin')->assertForbidden();
    }

    public function test_alumni_login_does_not_open_the_admin_panel(): void
    {
        auth()->logout();
        $this->actingAs(Registration::factory()->create(), 'alumni');

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_all_admin_pages_render(): void
    {
        $registration = $this->paidOffline(collector: Collector::factory()->create());

        foreach (['/admin', '/admin/registrations', '/admin/registrations/create', "/admin/registrations/{$registration->id}",
            "/admin/registrations/{$registration->id}/edit", '/admin/payments', '/admin/collectors', '/admin/users', '/admin/abandoned-registrations'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_offline_registration_with_payment_is_recorded_with_who_and_when(): void
    {
        $collector = Collector::factory()->create(['name' => 'Saiful']);

        Livewire::test(CreateRegistration::class)
            ->fillForm([
                'form_no' => 'P-0101',
                'collector_id' => $collector->id,
                'registered_at' => '2026-10-05',
                'name' => 'আব্দুর রহিম',
                'father_name' => 'আব্দুল করিম',
                'phone' => '০১৮১২-৩৪৫৬৭৮',
                'last_class' => 'দাখিল',
                'batch' => 2007,
                'paid' => true,
                'payment_method' => PaymentMethod::Cash->value,
                'paid_on' => '2026-10-05',
                'receipt_no' => 'R-55',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $registration = Registration::where('form_no', 'P-0101')->sole();
        $this->assertSame(RegistrationSource::Offline, $registration->source);
        $this->assertSame('01812345678', $registration->phone);
        $this->assertSame($collector->id, $registration->collector_id);
        $this->assertSame($this->admin->id, $registration->entered_by_id);
        $this->assertSame('2026-10-05', $registration->registered_at->toDateString());
        $this->assertTrue($registration->isPaid());
        $this->assertMatchesRegularExpression('/^DGM-\d{5}$/', $registration->reg_no);
        $this->assertNotNull(RegistrationCredentials::reveal($registration));

        $payment = $registration->payments()->sole();
        $this->assertSame(PaymentMethod::Cash, $payment->method);
        $this->assertSame(PaymentStatus::Completed, $payment->status);
        $this->assertSame(500.0, (float) $payment->amount);
        $this->assertSame($collector->id, $payment->collector_id);
        $this->assertSame($this->admin->id, $payment->recorded_by_id);
        $this->assertSame('R-55', $payment->receipt_no);

        // The bundle's collector and date are remembered for the next paper form.
        Livewire::test(CreateRegistration::class)
            ->assertSchemaStateSet(['collector_id' => $collector->id, 'registered_at' => '2026-10-05']);
    }

    public function test_unpaid_offline_registration_and_duplicates(): void
    {
        $collector = Collector::factory()->create();
        Registration::factory()->create(['phone' => '01811111111', 'form_no' => 'P-1']);

        Livewire::test(CreateRegistration::class)
            ->fillForm([
                'form_no' => 'P-1', 'collector_id' => $collector->id, 'registered_at' => '2026-10-05',
                'name' => 'X', 'phone' => '01811111111', 'last_class' => 'আলিম', 'batch' => 2010, 'paid' => false,
            ])
            ->call('create')
            ->assertHasFormErrors(['phone' => 'unique', 'form_no' => 'unique']);

        Livewire::test(CreateRegistration::class)
            ->fillForm([
                'form_no' => 'P-2', 'collector_id' => $collector->id, 'registered_at' => '2026-10-05',
                'name' => 'No Phone', 'phone' => null, 'last_class' => 'আলিম', 'batch' => 2010, 'paid' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse(Registration::where('form_no', 'P-2')->sole()->isPaid());
        $this->assertSame(0, Payment::count());
    }

    public function test_record_and_undo_offline_payment(): void
    {
        $collector = Collector::factory()->create();
        $registration = Registration::factory()->create(['source' => 'offline']);

        Livewire::test(ViewRegistration::class, ['record' => $registration->id])
            ->callAction('recordPayment', ['method' => PaymentMethod::Nagad->value, 'collector_id' => $collector->id, 'paid_on' => now()->toDateString(), 'receipt_no' => 'N-9'])
            ->assertHasNoActionErrors();

        $registration->refresh();
        $this->assertTrue($registration->isPaid());
        $payment = $registration->payments()->sole();
        $this->assertSame(PaymentMethod::Nagad, $payment->method);

        // Can't pay twice
        Livewire::test(ViewRegistration::class, ['record' => $registration->id])->assertActionHidden('recordPayment');

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $registration, 'pageClass' => ViewRegistration::class])
            ->callTableAction('undo', $payment);

        $this->assertFalse($registration->fresh()->isPaid());
        $this->assertSame(0, $registration->payments()->count());
    }

    public function test_online_bkash_payments_cannot_be_undone(): void
    {
        $payment = Payment::factory()->create(['status' => PaymentStatus::Completed, 'method' => PaymentMethod::BkashGateway]);

        $this->expectException(LogicException::class);
        app(OfflinePaymentService::class)->undo($payment);
    }

    public function test_filters_and_grouping_by_batch(): void
    {
        $a = Collector::factory()->create();
        $paid2005 = $this->paidOffline(['batch' => '2005'], $a);
        $unpaid2005 = Registration::factory()->create(['batch' => '2005', 'source' => 'offline']);
        $online2010 = Registration::factory()->create(['batch' => '2010', 'source' => 'online', 'payment_status' => 'paid']);

        Livewire::test(ListRegistrations::class)
            ->assertCanSeeTableRecords([$paid2005, $unpaid2005, $online2010])
            ->filterTable('batch', ['2005'])
            ->assertCanSeeTableRecords([$paid2005, $unpaid2005])
            ->assertCanNotSeeTableRecords([$online2010])
            ->filterTable('payment_status', RegistrationPaymentStatus::Paid->value)
            ->assertCanSeeTableRecords([$paid2005])
            ->assertCanNotSeeTableRecords([$unpaid2005]);

        Livewire::test(ListRegistrations::class)
            ->filterTable('source', RegistrationSource::Online->value)
            ->assertCanSeeTableRecords([$online2010])
            ->assertCanNotSeeTableRecords([$paid2005, $unpaid2005]);

        Livewire::test(ListRegistrations::class)
            ->filterTable('collector', $a->id)
            ->assertCanSeeTableRecords([$paid2005])
            ->assertCanNotSeeTableRecords([$unpaid2005, $online2010]);

        Livewire::test(ListRegistrations::class)
            ->set('tableGrouping', 'batch')
            ->assertCanSeeTableRecords([$paid2005, $unpaid2005, $online2010])
            ->assertSee('2005')->assertSee('2010');

        Livewire::test(ListRegistrations::class)->searchTable($paid2005->reg_no)
            ->assertCanSeeTableRecords([$paid2005])->assertCanNotSeeTableRecords([$unpaid2005]);
    }

    public function test_dashboard_stats(): void
    {
        $this->paidOffline();
        $this->paidOffline();
        Registration::factory()->create(['source' => 'offline']);
        $online = Registration::factory()->create(['source' => 'online']);
        Payment::factory()->for($online)->create(['status' => PaymentStatus::Completed, 'method' => PaymentMethod::BkashGateway, 'amount' => 500]);
        $online->forceFill(['payment_status' => 'paid'])->save();
        Registration::factory()->create(['source' => 'online']);

        // The unpaid online one is abandoned: not counted, only mentioned.
        Livewire::test(RegistrationStats::class)
            ->assertSee('Total registrations')->assertSee('3 paid · 1 unpaid')
            ->assertSee('1 abandoned, not counted')   // online
            ->assertSee('2 paid · 1 unpaid')   // offline
            ->assertSee('৳1,500')->assertSee('bKash ৳500 · offline ৳1,000');
    }

    public function test_admin_can_edit_filter_and_export_the_optional_details(): void
    {
        $old = $this->paidOffline(['name' => 'Old Entry']);
        $person = $this->paidOffline(['name' => 'New Entry']);

        $this->get("/admin/registrations/{$old->id}")->assertOk();
        $this->get("/admin/registrations/{$old->id}/edit")->assertOk();

        $details = [
            'mother_name' => 'আমেনা বেগম',
            'gender' => 'female',
            'blood_group' => 'O+',
            'organization_name' => 'সোনালী ব্যাংক',
            'organization_address' => 'ফেনী',
        ];
        Livewire::test(EditRegistration::class, ['record' => $person->id])
            ->fillForm($details)->call('save')->assertHasNoFormErrors();
        $this->assertSame($details, $person->fresh()->only(array_keys($details)));
        $this->get("/admin/registrations/{$person->id}")->assertOk()->assertSee('আমেনা বেগম')->assertSee('সোনালী ব্যাংক');

        Livewire::test(ListRegistrations::class)
            ->filterTable('blood_group', ['O+'])->filterTable('gender', 'female')
            ->assertCanSeeTableRecords([$person->fresh()])->assertCanNotSeeTableRecords([$old->fresh()]);

        $this->assertSame(['আমেনা বেগম', __('Female'), 'O+', 'সোনালী ব্যাংক', 'ফেনী'], array_slice(RegistrationsCsv::row($person->fresh()), -5));
        $this->assertSame([null, null, null, null, null], array_slice(RegistrationsCsv::row($old->fresh()), -5));
    }

    public function test_an_old_entry_with_a_batch_outside_the_range_can_still_be_edited(): void
    {
        $old = $this->paidOffline(['batch' => '1975']);

        Livewire::test(EditRegistration::class, ['record' => $old->id])
            ->fillForm(['name' => 'Fixed Name'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Fixed Name', '1975'], [$old->fresh()->name, $old->fresh()->batch]);

        Livewire::test(EditRegistration::class, ['record' => $old->id])
            ->fillForm(['batch' => '1979'])->call('save')->assertHasFormErrors(['batch']);
    }

    public function test_csv_export_has_bom_bangla_and_only_filtered_rows(): void
    {
        $this->paidOffline(['name' => 'রহিম উদ্দিন', 'batch' => '2005']);
        Registration::factory()->create(['name' => 'Other Person', 'batch' => '2010']);

        $response = RegistrationsCsv::download(Registration::query()->where('batch', '2005'));
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('রহিম উদ্দিন', $csv);
        $this->assertStringContainsString('Cash', $csv);
        $this->assertStringNotContainsString('Other Person', $csv);

        Livewire::test(ListRegistrations::class)->filterTable('batch', ['2005'])->callAction('export')->assertFileDownloaded();
    }

    public function test_password_reveal_is_logged_and_reset_works(): void
    {
        $registration = Registration::factory()->create(['source' => 'offline']);
        $original = RegistrationCredentials::reveal($registration);
        $this->assertMatchesRegularExpression('/^\d{8}$/', $original);

        Livewire::test(ViewRegistration::class, ['record' => $registration->id])
            ->mountAction('showPassword')
            ->assertSee($original);
        $this->assertSame(1, ActivityLog::where('event', 'password_viewed')->where('subject_id', $registration->id)->where('causer_id', $this->admin->id)->count());

        Livewire::test(ViewRegistration::class, ['record' => $registration->id])->callAction('resetPassword');
        $new = RegistrationCredentials::reveal($registration->fresh());
        $this->assertNotSame($original, $new);
        $this->assertTrue(auth('alumni')->validate(['phone' => $registration->phone, 'password' => $new]));
        $this->assertFalse(auth('alumni')->validate(['phone' => $registration->phone, 'password' => $original]));
    }

    public function test_payments_ledger_and_collector_totals(): void
    {
        $collector = Collector::factory()->create(['name' => 'Hussain']);
        $p1 = $this->paidOffline(collector: $collector);
        $this->paidOffline(collector: $collector);

        Livewire::test(ListPayments::class)->assertCanSeeTableRecords($p1->payments)->assertSee('৳1,000');
        Livewire::test(ListCollectors::class)->assertSee('Hussain')->assertSee('৳1,000');
    }
}
