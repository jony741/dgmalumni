<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Filament\Resources\AbandonedRegistrations\AbandonedRegistrationResource;
use App\Filament\Resources\AbandonedRegistrations\Pages\ListAbandonedRegistrations;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AbandonedRegistrationsTest extends TestCase
{
    use RefreshDatabase;

    private Registration $paidOnline;

    private Registration $unpaidOffline;

    private Registration $abandoned;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_active' => true, 'locale' => 'en']));
        app()->setLocale('en');
        Filament::setCurrentPanel('admin');

        $this->paidOnline = Registration::factory()->create(['source' => 'online', 'payment_status' => 'paid', 'name' => 'Paid Online']);
        $this->unpaidOffline = Registration::factory()->create(['source' => 'offline', 'name' => 'Unpaid Paper']);
        $this->abandoned = Registration::factory()->create(['source' => 'online', 'name' => 'Walked Away']);
    }

    public function test_abandoned_are_kept_out_of_the_main_list_and_shown_in_their_own(): void
    {
        $this->assertTrue($this->abandoned->isAbandoned());
        $this->assertFalse($this->unpaidOffline->isAbandoned());

        Livewire::test(ListRegistrations::class)
            ->assertCanSeeTableRecords([$this->paidOnline, $this->unpaidOffline])
            ->assertCanNotSeeTableRecords([$this->abandoned]);

        Livewire::test(ListAbandonedRegistrations::class)
            ->assertCanSeeTableRecords([$this->abandoned])
            ->assertCanNotSeeTableRecords([$this->paidOnline, $this->unpaidOffline])
            ->assertSee('Never tried');

        $this->assertSame('2', RegistrationResource::getNavigationBadge());
        $this->assertSame('1', AbandonedRegistrationResource::getNavigationBadge());

        $this->get('/admin/abandoned-registrations')->assertOk()->assertSee('Walked Away');
        // Its details page still opens, and says why it is not counted.
        $this->get("/admin/registrations/{$this->abandoned->id}")->assertOk()->assertSee('Abandoned: registered online');
    }

    public function test_paying_moves_it_to_the_main_list(): void
    {
        $this->abandoned->forceFill(['payment_status' => 'paid', 'paid_at' => now()])->save();

        Livewire::test(ListAbandonedRegistrations::class)->assertCanNotSeeTableRecords([$this->abandoned]);
        Livewire::test(ListRegistrations::class)->assertCanSeeTableRecords([$this->abandoned]);
        $this->assertNull(AbandonedRegistrationResource::getNavigationBadge());
    }

    public function test_delete_and_restore_but_not_while_a_bkash_payment_is_in_progress(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(['is_active' => true, 'locale' => 'en']));
        $busy = Registration::factory()->create(['source' => 'online', 'name' => 'Paying Now']);
        Payment::factory()->for($busy)->create(['status' => PaymentStatus::Initiated]);
        Payment::factory()->for($this->abandoned)->create(['status' => PaymentStatus::Cancelled]);

        Livewire::test(ListAbandonedRegistrations::class)
            ->assertSee('Cancelled')
            ->assertActionDisabled(TestAction::make(DeleteAction::class)->table($busy))
            ->selectTableRecords([$busy, $this->abandoned])
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertNotified();

        $this->assertSoftDeleted($this->abandoned);
        $this->assertNotSoftDeleted($busy);

        Livewire::test(ListAbandonedRegistrations::class)
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$this->abandoned])
            ->callAction(TestAction::make('restore')->table($this->abandoned));

        $this->assertNotSoftDeleted($this->abandoned);
    }

    public function test_view_page_offers_a_payment_link_instead_of_login_details(): void
    {
        config(['bkash.enabled' => true]);

        Livewire::test(ViewRegistration::class, ['record' => $this->abandoned->id])
            ->assertActionVisible('whatsappPayLink')
            ->assertActionHidden('whatsapp');

        Livewire::test(ViewRegistration::class, ['record' => $this->unpaidOffline->id])
            ->assertActionVisible('whatsapp');
    }
}
