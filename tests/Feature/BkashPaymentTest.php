<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Http\Controllers\PaymentController;
use App\Models\ActivityLog;
use App\Models\BkashApiLog;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\Bkash\BkashClient;
use App\Services\Bkash\BkashException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class BkashPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://bkash.test/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config(['bkash.enabled' => true]);
        Http::preventStrayRequests();
    }

    /**
     * Fake bKash. $execute / $query may be arrays (merged over a "Completed" body) or closures.
     */
    private function fakeBkash(array|\Closure|null $execute = null, array|\Closure|null $query = null, array|\Closure|null $create = null): void
    {
        $completed = fn (Request $r, array $overrides = []) => array_merge([
            'paymentId' => $r['paymentId'],
            'transactionStatus' => 'Completed',
            'amount' => '500',
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => Payment::where('bkash_payment_id', $r['paymentId'])->value('invoice_number'),
            'trxID' => 'TRX'.substr($r['paymentId'], -6),
            'customerMsisdn' => '01770618575',
        ], $overrides);

        $resolve = fn ($custom) => function (Request $r) use ($custom, $completed) {
            if ($custom instanceof \Closure) {
                return $custom($r, $completed);
            }

            return Http::response($completed($r, $custom ?? []));
        };

        Http::fake([
            self::BASE.'/auth/grant-token' => Http::response([
                'id_token' => 'test-id-token', 'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token', 'expires_in' => 3600, 'token_type' => 'Bearer',
            ]),
            self::BASE.'/payment/create' => $create instanceof \Closure ? $create : function (Request $r) use ($create) {
                $id = 'DCPAY1011'.substr(md5($r['merchantInvoiceNumber']), 0, 12);

                return Http::response(array_merge([
                    'paymentId' => $id,
                    'transactionStatus' => 'Initiated',
                    'amount' => $r['amount'],
                    'merchantInvoiceNumber' => $r['merchantInvoiceNumber'],
                    'bkashURL' => 'https://ui.sbdynamic.pay.bka.sh/?paymentId='.$id,
                ], $create ?? []));
            },
            self::BASE.'/payment/execute' => $resolve($execute),
            self::BASE.'/query/payment' => $resolve($query),
        ]);
    }

    private function startPayment(Registration $registration): Payment
    {
        $this->get(PaymentController::payUrl($registration))->assertOk();
        $start = \URL::temporarySignedRoute('payment.start', now()->addHour(), ['registration' => $registration]);
        $this->post($start)->assertRedirectContains('https://ui.sbdynamic.pay.bka.sh/');

        return $registration->payments()->latest('id')->firstOrFail();
    }

    private function bkashReturn(Payment $payment, string $status = 'success')
    {
        return $this->get('/payment/bkash/callback?paymentId='.$payment->bkash_payment_id.'&status='.$status);
    }

    public function test_registration_redirects_to_signed_pay_page(): void
    {
        $this->post('/register', [
            'name' => 'Karim', 'last_class' => 'দাখিল', 'batch' => '2005', 'phone' => '01812345678',
        ])->assertRedirectContains('/pay?expires=');

        $registration = Registration::sole();
        $this->assertSame(RegistrationPaymentStatus::Unpaid, $registration->fresh()->payment_status);
        $this->assertNotEmpty($registration->public_id);
    }

    public function test_pay_and_result_pages_require_a_valid_signature(): void
    {
        $registration = Registration::factory()->create();
        $payment = Payment::factory()->for($registration)->create();

        $this->get("/register/{$registration->public_id}/pay")->assertForbidden();
        $this->get(PaymentController::payUrl($registration).'x')->assertForbidden();
        $this->post("/register/{$registration->public_id}/pay")->assertForbidden();
        $this->get("/payment/{$payment->public_id}")->assertForbidden();
    }

    public function test_full_successful_payment(): void
    {
        $this->fakeBkash();
        $registration = Registration::factory()->create(['phone' => '01812345678']);

        $this->get(PaymentController::payUrl($registration))->assertOk()->assertSee('৳৫০০')->assertSee('bKash সার্ভিস চার্জ');
        $payment = $this->startPayment($registration);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/payment/create')
            && $r['mode'] === '1011' && $r['amount'] === '500' && $r['currency'] === 'BDT' && $r['intent'] === 'sale'
            && $r['payerReference'] === '01812345678' && $r['merchantInvoiceNumber'] === $payment->invoice_number
            && $r['callbackURL'] === route('payment.callback')
            && $r->header('Authorization') === ['test-id-token'] && $r->header('X-APP-Key') === ['test-app-key']);

        $this->bkashReturn($payment)->assertRedirectContains("/payment/{$payment->public_id}");

        $payment->refresh();
        $this->assertSame(PaymentStatus::Completed, $payment->status);
        $this->assertNotNull($payment->trx_id);
        $this->assertSame(RegistrationPaymentStatus::Paid, $registration->fresh()->payment_status);

        $this->get(PaymentController::resultUrl($payment))->assertOk()->assertSee($payment->trx_id)->assertSee('জাযাকাল্লাহু খাইরান');

        // Logged as done by bKash, with the fee change on the registration; the many gateway steps are not.
        $log = ActivityLog::where('subject_type', $payment->getMorphClass())->sole();
        $this->assertSame('bKash', $log->causer_name);
        $this->assertNull($log->causer_id);
        $this->assertStringContainsString($payment->trx_id, $log->description);
        $fee = ActivityLog::where('subject_type', $registration->getMorphClass())->where('subject_id', $registration->id)->where('event', 'updated')->sole();
        $this->assertSame(['old' => 'unpaid', 'new' => 'paid'], $fee->changes['payment_status']);
        $this->assertSame('bKash', $fee->causer_name);
    }

    public function test_token_is_granted_once_and_reused(): void
    {
        $this->fakeBkash();

        foreach (Registration::factory()->count(3)->create() as $registration) {
            $this->bkashReturn($this->startPayment($registration));
        }

        Http::assertSentCount(1 + 3 + 3); // 1 grant, 3 create, 3 execute
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($pair) => str_ends_with($pair[0]->url(), '/auth/grant-token'))->count());
    }

    public function test_success_status_in_url_is_not_trusted(): void
    {
        $this->fakeBkash(execute: ['transactionStatus' => 'Failed', 'trxID' => null]);
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment, 'success');

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertFalse($payment->registration->fresh()->isPaid());
    }

    public function test_amount_or_invoice_mismatch_is_rejected(): void
    {
        Log::spy();
        $this->fakeBkash(execute: ['amount' => '5']);
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment);

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertStringContainsString('amount', $payment->fresh()->failure_reason);
        $this->assertFalse($payment->registration->fresh()->isPaid());
        Log::shouldHaveReceived('critical')->once();

        $this->fakeBkash(execute: ['merchantInvoiceNumber' => 'DGM-SOMEONE-ELSE']);
        $other = $this->startPayment(Registration::factory()->create());
        $this->bkashReturn($other);
        $this->assertSame(PaymentStatus::Failed, $other->fresh()->status);
    }

    public function test_unknown_or_malformed_callbacks_are_rejected(): void
    {
        $this->fakeBkash();

        $this->get('/payment/bkash/callback?paymentId=DCPAYunknown&status=success')->assertNotFound();
        $this->get('/payment/bkash/callback?status=success')->assertNotFound();
        $this->get('/payment/bkash/callback?paymentId=../../etc&status=success')->assertNotFound();

        $payment = $this->startPayment(Registration::factory()->create());
        $this->bkashReturn($payment, 'hacked')->assertNotFound();
        $this->assertSame(PaymentStatus::Initiated, $payment->fresh()->status);
    }

    public function test_repeated_callback_executes_only_once(): void
    {
        $this->fakeBkash();
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment);
        $this->bkashReturn($payment);
        $this->bkashReturn($payment, 'cancel');

        $this->assertSame(PaymentStatus::Completed, $payment->fresh()->status);
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($pair) => str_ends_with($pair[0]->url(), '/payment/execute'))->count());
    }

    public function test_execute_timeout_falls_back_to_query(): void
    {
        $this->fakeBkash(execute: fn () => Http::failedConnection());
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment);

        $this->assertSame(PaymentStatus::Completed, $payment->fresh()->status);
        $this->assertTrue($payment->registration->fresh()->isPaid());
    }

    public function test_execute_timeout_with_unfinished_query_stays_pending(): void
    {
        $this->fakeBkash(
            execute: fn () => Http::failedConnection(),
            query: ['transactionStatus' => 'Initiated', 'trxID' => null],
        );
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment)->assertRedirect();

        $this->assertSame(PaymentStatus::Initiated, $payment->fresh()->status);
        $this->get(PaymentController::resultUrl($payment))->assertOk()->assertSee('যাচাই করা হচ্ছে');
    }

    public function test_cancelled_payment_can_be_retried(): void
    {
        $this->fakeBkash(query: ['transactionStatus' => 'Initiated', 'trxID' => null]);
        $registration = Registration::factory()->create();
        $payment = $this->startPayment($registration);

        $this->bkashReturn($payment, 'cancel');

        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);
        $this->assertFalse($registration->fresh()->isPaid());
        $this->get(PaymentController::resultUrl($payment))->assertSee('বাতিল হয়েছে')->assertSee('আবার পরিশোধ করুন');

        $this->fakeBkash();
        $retry = $this->startPayment($registration);
        $this->assertNotSame($payment->id, $retry->id);
        $this->bkashReturn($retry);
        $this->assertTrue($registration->fresh()->isPaid());
    }

    public function test_cancel_callback_still_detects_completed_payment(): void
    {
        $this->fakeBkash(); // query says Completed
        $payment = $this->startPayment(Registration::factory()->create());

        $this->bkashReturn($payment, 'cancel');

        $this->assertSame(PaymentStatus::Completed, $payment->fresh()->status);
    }

    public function test_paid_registration_cannot_start_another_payment(): void
    {
        $this->fakeBkash();
        $registration = Registration::factory()->create();
        $this->bkashReturn($this->startPayment($registration));
        $countBefore = count(Http::recorded());

        $start = \URL::temporarySignedRoute('payment.start', now()->addHour(), ['registration' => $registration]);
        $this->post($start)->assertRedirect();
        $this->get(PaymentController::payUrl($registration))->assertRedirectContains('/payment/');

        $this->assertSame($countBefore, count(Http::recorded()));
        $this->assertSame(1, $registration->payments()->count());
    }

    public function test_bkash_error_on_create_shows_friendly_message(): void
    {
        $this->fakeBkash(create: fn () => Http::response(['externalCode' => '2001', 'errorMessageEn' => 'Invalid App Key'], 400));
        $registration = Registration::factory()->create();
        $start = \URL::temporarySignedRoute('payment.start', now()->addHour(), ['registration' => $registration]);

        $this->post($start)->assertRedirectContains('/pay?')->assertSessionHas('payment_error');

        $this->assertSame(PaymentStatus::Failed, $registration->payments()->sole()->status);
    }

    public function test_non_bkash_checkout_url_is_rejected(): void
    {
        $this->fakeBkash(create: ['bkashURL' => 'https://evil.example/phish']);
        $registration = Registration::factory()->create();
        $start = \URL::temporarySignedRoute('payment.start', now()->addHour(), ['registration' => $registration]);

        $this->post($start)->assertRedirectContains('/pay?');

        $this->assertSame(PaymentStatus::Failed, $registration->payments()->sole()->status);
    }

    public function test_reconcile_settles_stale_payments(): void
    {
        $this->fakeBkash(query: function (Request $r, $completed) {
            return match (Payment::where('bkash_payment_id', $r['paymentId'])->value('invoice_number')) {
                'DGM-PAID' => Http::response($completed($r)),
                'DGM-AUTHORISED' => Http::response(['paymentId' => $r['paymentId'], 'transactionStatus' => 'Initiated', 'verificationStatus' => 'Complete']),
                default => Http::response(['paymentId' => $r['paymentId'], 'transactionStatus' => 'Initiated', 'verificationStatus' => 'Incomplete']),
            };
        });

        $old = now()->subMinutes(10);
        $paid = Payment::factory()->create(['invoice_number' => 'DGM-PAID', 'created_at' => $old]);
        $authorised = Payment::factory()->create(['invoice_number' => 'DGM-AUTHORISED', 'created_at' => $old]);
        $waiting = Payment::factory()->create(['invoice_number' => 'DGM-WAITING', 'created_at' => $old]);
        $expired = Payment::factory()->create(['invoice_number' => 'DGM-EXPIRED', 'created_at' => now()->subHour()]);
        $fresh = Payment::factory()->create(['invoice_number' => 'DGM-FRESH']);

        $this->artisan('bkash:reconcile')->assertSuccessful();

        $this->assertSame(PaymentStatus::Completed, $paid->fresh()->status);
        $this->assertTrue($paid->registration->fresh()->isPaid());
        $this->assertSame(PaymentStatus::Completed, $authorised->fresh()->status); // executed by reconcile
        $this->assertSame(PaymentStatus::Initiated, $waiting->fresh()->status);
        $this->assertSame(PaymentStatus::Failed, $expired->fresh()->status);
        $this->assertSame(PaymentStatus::Initiated, $fresh->fresh()->status); // too new to touch
    }

    public function test_api_logs_never_contain_secrets(): void
    {
        $this->fakeBkash();
        $this->bkashReturn($this->startPayment(Registration::factory()->create()));

        $logs = BkashApiLog::all();
        $this->assertSame(['grant_token', 'create', 'execute'], $logs->pluck('endpoint')->all());

        $dump = $logs->toJson();
        foreach (['test-app-secret', 'test-password-secret', 'test-username', 'test-id-token', 'test-access-token', 'test-refresh-token', 'test-app-key'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
        $this->assertStringContainsString('[redacted]', $dump);
    }

    public function test_pay_later_lookup(): void
    {
        $unpaid = Registration::factory()->create(['phone' => '01811111111']);
        Registration::factory()->create(['phone' => '01822222222'])->forceFill(['payment_status' => 'paid'])->save();

        $this->get('/register/pay')->assertOk();

        $this->post('/register/pay', ['phone' => '০১৮১১-১১১১১১'])
            ->assertRedirectContains("/register/{$unpaid->public_id}/pay?expires=");

        $this->from('/register/pay')->post('/register/pay', ['phone' => '01822222222'])->assertSessionHas('lookup_paid');
        $this->from('/register/pay')->post('/register/pay', ['phone' => '01899999999'])->assertSessionHasErrors('phone');
    }

    public function test_payment_pages_are_hidden_when_disabled(): void
    {
        config(['bkash.enabled' => false]);
        $registration = Registration::factory()->create();

        $this->get('/register/pay')->assertNotFound();
        $this->get(PaymentController::payUrl($registration))->assertNotFound();
        $this->get('/register')->assertDontSee('bKash');
    }

    public function test_newer_field_spellings_from_bkash_are_accepted(): void
    {
        $this->fakeBkash(
            execute: ['trxID' => null, 'trxId' => 'TRXNEWSPELL'],
            create: ['bkashURL' => null, 'bKashURL' => 'https://ui.sbdynamic.pay.bka.sh/?paymentId=X'],
        );
        $registration = Registration::factory()->create();

        $payment = $this->startPayment($registration);
        $this->bkashReturn($payment);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Completed, $payment->status);
        $this->assertSame('TRXNEWSPELL', $payment->trx_id);
    }

    public function test_production_refuses_sandbox_address_or_missing_credentials(): void
    {
        Http::fake();
        Log::spy();
        $this->app['env'] = 'production';

        foreach ([
            ['base_url' => 'https://sbdynamic.pay.bka.sh/v1'],
            ['base_url' => 'https://dynamic.pay.bka.sh/v1', 'app_secret' => null],
        ] as $override) {
            $client = new BkashClient(array_merge(config('bkash'), $override));

            try {
                $client->token();
                $this->fail('bKash call should have been refused.');
            } catch (BkashException $e) {
                $this->assertSame('config', $e->bkashCode);
            }
        }

        Http::assertNothingSent();
        Log::shouldHaveReceived('critical')->withArgs(fn ($msg) => str_contains($msg, 'bKash payments blocked'))->twice();

        // The real production address with all credentials passes the guard.
        $this->assertSame([], BkashClient::configProblems(array_merge(config('bkash'), ['base_url' => 'https://dynamic.pay.bka.sh/v1']), true));
    }

    public function test_readiness_check_command(): void
    {
        config(['bkash.app_key' => 'key123456', 'bkash.app_secret' => 'very-secret-value', 'bkash.username' => 'user1234', 'bkash.password' => 'pass1234']);

        $this->artisan('bkash:check')
            ->expectsOutputToContain('bkash:reconcile scheduled')
            ->doesntExpectOutputToContain('very-secret-value')
            ->assertSuccessful();

        config(['bkash.app_secret' => null]);
        $this->artisan('bkash:check')->expectsOutputToContain('BKASH_APP_SECRET set')->assertFailed();

        $this->app['env'] = 'production';
        config(['bkash.app_secret' => 'x', 'bkash.base_url' => 'https://sbdynamic.pay.bka.sh/v1']);
        $this->artisan('bkash:check')->expectsOutputToContain('site is in production but BKASH_BASE_URL is the sandbox')->assertFailed();
    }

    public function test_evidence_export_contains_each_api_without_secrets(): void
    {
        foreach (['grant_token', 'create', 'execute', 'query', 'search'] as $endpoint) {
            BkashApiLog::create([
                'endpoint' => $endpoint, 'http_status' => 200, 'duration_ms' => 100,
                'request' => ['app_secret' => 'TOP-SECRET', 'paymentId' => 'P1'],
                'response' => ['id_token' => 'TOKEN-VALUE', 'transactionStatus' => 'Completed'],
            ]);
        }
        BkashApiLog::create(['endpoint' => 'execute', 'http_status' => 400, 'request' => [], 'response' => ['externalCode' => '2056', 'errorMessageEn' => 'Invalid Payment State']]);

        $path = sys_get_temp_dir().'/bkash-evidence-test.json';
        $this->artisan('bkash:evidence', ['--path' => $path])->assertSuccessful();

        $json = file_get_contents($path);
        $data = json_decode($json, true);
        $this->assertSame(['grant_token', 'create', 'execute', 'query', 'search', 'error_example'], array_keys($data['samples']));
        $this->assertStringNotContainsString('TOP-SECRET', $json);
        $this->assertStringNotContainsString('TOKEN-VALUE', $json);
        $this->assertSame('2056', $data['samples']['error_example']['response']['externalCode']);
        @unlink($path);
    }
}
