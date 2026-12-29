<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Filament\Resources\AbandonedRegistrations\Pages\ListAbandonedRegistrations;
use App\Filament\Resources\Registrations\Pages\CreateRegistration;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RelationManagers\PaymentsRelationManager;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\OfflinePaymentService;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Deleting, restoring, undoing a payment and CSV export are for super admins only.
 */
class AdminDeleteAndExportTest extends TestCase
{
    use RefreshDatabase;

    private Registration $registration;

    private Registration $abandoned;

    private Registration $deleted;

    private Registration $deletedAbandoned;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');

        $this->registration = Registration::factory()->create(['source' => 'offline']);
        $this->payment = app(OfflinePaymentService::class)->record($this->registration, PaymentMethod::Cash, null, now());
        $this->abandoned = Registration::factory()->create(['source' => 'online']);
        $this->deleted = Registration::factory()->create(['source' => 'offline']);
        $this->deleted->delete();
        $this->deletedAbandoned = Registration::factory()->create(['source' => 'online']);
        $this->deletedAbandoned->delete();
    }

    private function actAs(bool $superAdmin): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true, 'is_super_admin' => $superAdmin, 'locale' => 'en']));
        app()->setLocale('en');
    }

    public function test_normal_admins_are_not_offered_delete_restore_undo_or_export(): void
    {
        $this->actAs(superAdmin: false);

        Livewire::test(ListRegistrations::class)
            ->assertActionHidden('export')
            ->assertActionHidden(TestAction::make('exportSelected')->table()->bulk())
            ->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertActionHidden(TestAction::make(RestoreBulkAction::class)->table()->bulk());

        Livewire::test(ListAbandonedRegistrations::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($this->abandoned))
            ->assertActionHidden(TestAction::make('delete')->table()->bulk())
            ->assertActionHidden(TestAction::make(RestoreBulkAction::class)->table()->bulk())
            ->filterTable('trashed', false)
            ->assertActionHidden(TestAction::make(RestoreAction::class)->table($this->deletedAbandoned));

        Livewire::test(EditRegistration::class, ['record' => $this->registration->id])->assertActionHidden(DeleteAction::class);
        Livewire::test(EditRegistration::class, ['record' => $this->deleted->id])->assertActionHidden(RestoreAction::class);

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->registration, 'pageClass' => ViewRegistration::class])
            ->assertActionHidden(TestAction::make('undo')->table($this->payment));
    }

    public function test_hand_made_requests_from_normal_admins_change_and_download_nothing(): void
    {
        $this->actAs(superAdmin: false);
        $table = ['table' => true];
        $bulk = ['table' => true, 'bulk' => true];
        $run = fn ($page, string $name, array $arguments, array $context) => $page
            ->call('mountAction', $name, $arguments, $context)
            ->assertNoFileDownloaded() // actions without a confirmation run straight away
            ->call('callMountedAction')
            ->assertNoFileDownloaded();

        $run(Livewire::test(ListRegistrations::class), 'export', [], []);
        foreach (['exportSelected', 'delete'] as $name) {
            $run(Livewire::test(ListRegistrations::class)->set('selectedTableRecords', [(string) $this->registration->id]), $name, [], $bulk);
        }
        $run(Livewire::test(EditRegistration::class, ['record' => $this->registration->id]), 'delete', [], []);
        $run(Livewire::test(EditRegistration::class, ['record' => $this->deleted->id]), 'restore', [], []);
        $run(Livewire::test(ListAbandonedRegistrations::class), 'delete', [], [...$table, 'recordKey' => (string) $this->abandoned->id]);
        $run(Livewire::test(ListAbandonedRegistrations::class)->set('selectedTableRecords', [(string) $this->abandoned->id]), 'delete', [], $bulk);
        $run(
            Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->registration, 'pageClass' => ViewRegistration::class]),
            'undo', [], [...$table, 'recordKey' => (string) $this->payment->id],
        );

        $this->assertNotSoftDeleted($this->registration);
        $this->assertNotSoftDeleted($this->abandoned);
        $this->assertSoftDeleted($this->deleted);
        $this->assertModelExists($this->payment);
        $this->assertTrue($this->registration->fresh()->isPaid());
    }

    public function test_normal_admins_can_still_view_add_and_edit(): void
    {
        $this->actAs(superAdmin: false);

        foreach (['/admin', '/admin/registrations', '/admin/registrations/create', "/admin/registrations/{$this->registration->id}",
            "/admin/registrations/{$this->registration->id}/edit", '/admin/abandoned-registrations', '/admin/payments',
            "/admin/payments/{$this->payment->id}", '/admin/collectors', '/admin/collectors/create'] as $url) {
            $this->get($url)->assertOk();
        }

        Livewire::test(CreateRegistration::class)->assertOk();
        Livewire::test(EditRegistration::class, ['record' => $this->registration->id])
            ->fillForm(['name' => 'Corrected Name'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Corrected Name', $this->registration->fresh()->name);

        Livewire::test(ViewRegistration::class, ['record' => $this->abandoned->id])->assertActionVisible('recordPayment');
    }

    public function test_super_admins_can_delete_restore_undo_and_export(): void
    {
        $this->actAs(superAdmin: true);

        Livewire::test(ListRegistrations::class)->callAction('export')->assertFileDownloaded();
        Livewire::test(ListRegistrations::class)
            ->selectTableRecords([$this->registration])
            ->callAction(TestAction::make('exportSelected')->table()->bulk())
            ->assertFileDownloaded();

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->registration, 'pageClass' => ViewRegistration::class])
            ->callAction(TestAction::make('undo')->table($this->payment));
        $this->assertModelMissing($this->payment);

        Livewire::test(EditRegistration::class, ['record' => $this->registration->id])->callAction(DeleteAction::class);
        $this->assertSoftDeleted($this->registration);

        Livewire::test(EditRegistration::class, ['record' => $this->deleted->id])->callAction(RestoreAction::class);
        $this->assertNotSoftDeleted($this->deleted);
    }
}
