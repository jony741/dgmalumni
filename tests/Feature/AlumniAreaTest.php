<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\PaymentController;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\RegistrationCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlumniAreaTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attributes = [], bool $paid = true): Registration
    {
        $registration = Registration::factory()->create($attributes);

        if ($paid) {
            $registration->forceFill(['payment_status' => 'paid', 'paid_at' => now()])->save();
        }

        return $registration->fresh();
    }

    private function loginAs(Registration $registration): void
    {
        $this->post('/login', ['phone' => $registration->phone, 'password' => RegistrationCredentials::reveal($registration)])
            ->assertRedirect('/me');
    }

    public function test_every_new_registration_gets_an_id_and_8_digit_password(): void
    {
        $this->post('/register', ['name' => 'Karim', 'last_class' => 'দাখিল', 'batch' => '২০০৭', 'phone' => '01812345678']);

        $registration = Registration::sole();
        $this->assertSame('DGM-'.str_pad((string) $registration->id, 5, '0', STR_PAD_LEFT), $registration->reg_no);
        $this->assertSame('2007', $registration->batch);
        $this->assertMatchesRegularExpression('/^\d{8}$/', RegistrationCredentials::reveal($registration));
        $this->assertNotSame(RegistrationCredentials::reveal($registration), $registration->getAuthPassword());
    }

    public function test_batch_must_be_a_real_year(): void
    {
        $this->post('/register', ['name' => 'K', 'last_class' => 'দাখিল', 'batch' => 'দাখিল-০৯', 'phone' => '01812345678'])
            ->assertSessionHasErrors('batch');
        $this->post('/register', ['name' => 'K', 'last_class' => 'দাখিল', 'batch' => '1950', 'phone' => '01812345678'])
            ->assertSessionHasErrors('batch');
    }

    public function test_login_with_mobile_and_password(): void
    {
        $me = $this->member(['phone' => '01811111111']);

        $this->get('/login')->assertOk();
        $this->post('/login', ['phone' => '০১৮১১-১১১১১১', 'password' => RegistrationCredentials::reveal($me)])->assertRedirect('/me');
        $this->assertAuthenticatedAs($me, 'alumni');
        $this->assertNotNull($me->fresh()->last_login_at);

        $this->get('/me')->assertOk()->assertSee($me->reg_no)->assertSee('নিবন্ধিত ও ফি পরিশোধিত')->assertSee('<svg', false);
        $this->post('/me/logout')->assertRedirect('/login');
        $this->assertGuest('alumni');
    }

    public function test_wrong_password_fails_and_is_throttled(): void
    {
        $me = $this->member(['phone' => '01811111111']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['phone' => '01811111111', 'password' => '00000000'])->assertSessionHasErrors('phone');
        }
        $this->assertGuest('alumni');

        $this->post('/login', ['phone' => '01811111111', 'password' => RegistrationCredentials::reveal($me)])
            ->assertSessionHasErrors('phone');
        $this->assertGuest('alumni');
    }

    public function test_member_pages_require_login(): void
    {
        $this->get('/me')->assertRedirect('/login');
        $this->get('/me/batch')->assertRedirect('/login');
        $this->get('/me/profile')->assertRedirect('/login');
    }

    public function test_unpaid_member_sees_status_and_pay_button_only(): void
    {
        config(['bkash.enabled' => true]);
        $me = $this->member(paid: false);
        $this->loginAs($me);

        $this->get('/me')->assertOk()->assertSee('ফি বাকি')->assertSee('bKash দিয়ে ফি পরিশোধ করুন')->assertDontSee('<svg class="qr', false);
        $this->get('/me/batch')->assertRedirect('/me');
    }

    public function test_batch_list_shows_only_own_batch_with_privacy(): void
    {
        $me = $this->member(['batch' => '2007', 'name' => 'Me Myself']);
        $mate = $this->member(['batch' => '2007', 'name' => 'Open Mate', 'phone' => '01722222222', 'show_phone_to_batch' => true]);
        $shy = $this->member(['batch' => '2007', 'name' => 'Shy Mate', 'phone' => '01733333333', 'show_phone_to_batch' => false]);
        $this->member(['batch' => '2007', 'name' => 'Unpaid Mate', 'phone' => '01744444444', 'show_phone_to_batch' => true, 'source' => 'offline'], paid: false);
        $this->member(['batch' => '2007', 'name' => 'Abandoned Mate', 'phone' => '01755555555', 'source' => 'online'], paid: false);
        $this->member(['batch' => '2008', 'name' => 'Other Batch']);

        $this->loginAs($me);

        $this->get('/me/batch?batch=2008')->assertOk()
            ->assertSee('Open Mate')->assertSee('01722222222')
            ->assertSee('Shy Mate')->assertDontSee('01733333333')
            ->assertSee('Unpaid Mate')->assertDontSee('01744444444')
            ->assertDontSee('Abandoned Mate')
            ->assertDontSee('Other Batch');
    }

    public function test_profile_can_add_the_new_optional_details_to_an_old_registration(): void
    {
        $me = $this->member(['phone' => '01811111111']);
        $this->loginAs($me);
        $this->assertNull($me->fresh()->blood_group);

        $this->get('/me/profile')->assertOk()->assertSee('মাতার নাম')->assertSee('মহিলা')->assertSee('রক্তের গ্রুপ');

        $details = [
            'mother_name' => 'আমেনা বেগম',
            'gender' => 'female',
            'blood_group' => 'O+',
            'organization_name' => 'সোনালী ব্যাংক',
            'organization_address' => 'ফেনী',
        ];
        $this->put('/me/profile', ['name' => $me->name, ...$details])->assertSessionHasNoErrors();
        $this->assertSame($details, $me->fresh()->only(array_keys($details)));

        // A page opened before the update does not send the new fields: nothing is wiped.
        $this->put('/me/profile', ['name' => 'Renamed'])->assertSessionHasNoErrors();
        $this->assertSame($details, $me->fresh()->only(array_keys($details)));
    }

    public function test_profile_update_changes_only_allowed_fields_of_self(): void
    {
        $me = $this->member(['phone' => '01811111111', 'batch' => '2007', 'last_class' => 'দাখিল']);
        $other = $this->member(['name' => 'Other']);
        $this->loginAs($me);

        $this->put('/me/profile', [
            'name' => 'New Name',
            'profession' => 'Teacher',
            'show_phone_to_batch' => '1',
            // Not allowed:
            'phone' => '01999999999',
            'batch' => '1999',
            'last_class' => 'আলিম',
            'payment_status' => 'unpaid',
            'id' => $other->id,
        ])->assertRedirect('/me/profile');

        $me->refresh();
        $this->assertSame('New Name', $me->name);
        $this->assertSame('Teacher', $me->profession);
        $this->assertTrue($me->show_phone_to_batch);
        $this->assertSame('01811111111', $me->phone);
        $this->assertSame('2007', $me->batch);
        $this->assertSame('দাখিল', $me->last_class);
        $this->assertTrue($me->isPaid());
        $this->assertSame('Other', $other->fresh()->name);
    }

    public function test_changing_own_password_hides_it_from_admins(): void
    {
        $me = $this->member();
        $old = RegistrationCredentials::reveal($me);
        $this->loginAs($me);

        $this->put('/me/password', ['current_password' => 'wrong', 'password' => 'mysecret1', 'password_confirmation' => 'mysecret1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/me/password', ['current_password' => $old, 'password' => 'mysecret1', 'password_confirmation' => 'mysecret1'])
            ->assertRedirect('/me');

        $me->refresh();
        $this->assertNull(RegistrationCredentials::reveal($me));
        $this->assertTrue(auth('alumni')->validate(['phone' => $me->phone, 'password' => 'mysecret1']));
    }

    public function test_verify_page_shows_validity_without_contact_details(): void
    {
        $paid = $this->member(['phone' => '01711111111']);
        $unpaid = $this->member(['phone' => '01722222222'], paid: false);

        $this->get("/verify/{$paid->public_id}")->assertOk()->assertSee('বৈধ নিবন্ধন')->assertSee($paid->reg_no)->assertDontSee('01711111111');
        $this->get("/verify/{$unpaid->public_id}")->assertOk()->assertSee('ফি পরিশোধ হয়নি');
        $this->get('/verify/'.$paid->id)->assertNotFound();
    }

    public function test_payment_success_page_shows_login_details_for_a_day(): void
    {
        $registration = $this->member();
        $payment = Payment::factory()->for($registration)->create([
            'status' => PaymentStatus::Completed, 'method' => PaymentMethod::BkashGateway, 'trx_id' => 'TRX1', 'paid_at' => now(),
        ]);
        $password = RegistrationCredentials::reveal($registration);

        $this->get(PaymentController::resultUrl($payment))->assertOk()
            ->assertSee($registration->reg_no)->assertSee($password)->assertSee('লগইন করে কার্ড দেখুন');

        $payment->update(['paid_at' => now()->subDays(2)]);
        $this->get(PaymentController::resultUrl($payment))->assertOk()->assertSee($registration->reg_no)->assertDontSee($password);
    }

    public function test_whatsapp_message_contains_login_details(): void
    {
        $registration = $this->member(['phone' => '01811111111', 'whatsapp' => null]);
        $password = RegistrationCredentials::reveal($registration);

        $url = RegistrationCredentials::whatsappUrl($registration, $password);
        $this->assertStringStartsWith('https://wa.me/8801811111111?text=', $url);
        $text = rawurldecode(explode('?text=', $url)[1]);
        $this->assertStringContainsString($registration->reg_no, $text);
        $this->assertStringContainsString($password, $text);
        $this->assertStringContainsString(route('alumni.login'), $text);
    }
}
