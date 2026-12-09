<?php

namespace Tests\Feature;

use App\Mail\WeddingOrganizerInquiryConfirmation;
use App\Mail\WeddingOrganizerInquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingOrganizerInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_visitor_can_submit_inquiry_and_receives_personal_confirmation(): void
    {
        Mail::fake();
        $this->configureOrganizerContact();
        $this->configureRecaptcha();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('organizerContact.ready', true)
                ->where('organizerContact.email', 'halo@example.test')
                ->where('recaptcha.enabled', true)
                ->where('recaptcha.siteKey', 'test-site-key')
                ->where('organizerContact.whatsappUrl', 'https://wa.me/6281234567890?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20lisensi%20Wedding%20Organizer%20Bismillah%20Nikah.'))
            ->assertDontSee('test-secret-key');

        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'clients_per_month' => '4',
            'consent' => '1',
            'captcha_token' => 'valid-captcha-token',
        ])->assertRedirect(route('wedding-organizer.success'));

        $inquiry = DB::table('wedding_organizer_inquiries')
            ->where('email', 'dewi@example.test')
            ->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('Dewi Wedding', $inquiry->brand_name);
        $this->assertSame(4, (int) $inquiry->clients_per_month);
        $this->assertNotNull($inquiry->consented_at);

        $this->get(route('wedding-organizer.success'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/WeddingOrganizerSuccess')
                ->where('name', 'Dewi')
                ->where('contactName', 'Dewi Admin')
                ->where('homeUrl', route('home')));

        Mail::assertSent(WeddingOrganizerInquiryNotification::class, function (WeddingOrganizerInquiryNotification $mail): bool {
            $replyTo = $mail->envelope()->replyTo[0] ?? null;

            return $mail->hasTo('internal@example.test')
                && $mail->name === 'Dewi'
                && $mail->brandName === 'Dewi Wedding'
                && $mail->clientsPerMonth === 4
                && $replyTo?->address === 'dewi@example.test';
        });

        Mail::assertSent(WeddingOrganizerInquiryConfirmation::class, function (WeddingOrganizerInquiryConfirmation $mail): bool {
            $replyTo = $mail->envelope()->replyTo[0] ?? null;

            return $mail->hasTo('dewi@example.test')
                && $mail->name === 'Dewi'
                && $mail->brandName === 'Dewi Wedding'
                && $mail->contactName === 'Dewi Admin'
                && $replyTo?->address === 'halo@example.test';
        });

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret-key'
            && $request['response'] === 'valid-captcha-token');
    }

    public function test_inquiry_requires_consent_and_configured_contacts(): void
    {
        Mail::fake();

        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'consent' => '1',
        ])->assertStatus(503);

        $this->configureOrganizerContact();
        $this->configureRecaptcha();
        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'consent' => '0',
        ])->assertSessionHasErrors(['consent', 'captcha_token']);

        Mail::assertNothingSent();
    }

    public function test_whatsapp_is_optional_and_link_is_omitted_when_no_number_is_configured(): void
    {
        Mail::fake();
        $this->configureOrganizerContact('');
        $this->configureRecaptcha();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('organizerContact.ready', true)
                ->where('organizerContact.whatsappUrl', ''));

        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'consent' => '1',
            'captcha_token' => 'valid-captcha-token',
        ])->assertRedirect(route('wedding-organizer.success'));

        $this->get(route('wedding-organizer.success'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/WeddingOrganizerSuccess')
                ->where('homeUrl', route('home')));

        Mail::assertSent(WeddingOrganizerInquiryConfirmation::class, function (WeddingOrganizerInquiryConfirmation $mail): bool {
            return $mail->hasTo('dewi@example.test')
                && $mail->whatsappUrl === '';
        });
    }

    public function test_invalid_recaptcha_response_prevents_email_delivery(): void
    {
        Mail::fake();
        $this->configureOrganizerContact();
        $this->configureRecaptcha();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'consent' => '1',
            'captcha_token' => 'invalid-captcha-token',
        ])->assertSessionHasErrors('captcha_token');

        Mail::assertNothingSent();
    }

    public function test_form_submission_is_rejected_when_recaptcha_keys_are_not_configured(): void
    {
        Mail::fake();
        $this->configureOrganizerContact();
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('recaptcha.enabled', false)
                ->where('recaptcha.siteKey', null));

        $this->post(route('wedding-organizer.inquiries.store'), [
            'name' => 'Dewi',
            'brand_name' => 'Dewi Wedding',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6289876543210',
            'consent' => '1',
            'captcha_token' => 'some-token',
        ])->assertStatus(503);

        Mail::assertNothingSent();
    }

    private function configureOrganizerContact(string $whatsapp = '+6281234567890'): void
    {
        $now = now();
        $settings = [
            'organizer_contact_name' => 'Dewi Admin',
            'organizer_contact_email' => 'halo@example.test',
            'organizer_whatsapp_number' => $whatsapp,
            'organizer_notification_email' => 'internal@example.test',
        ];

        DB::table('app_settings')->insert(collect($settings)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    private function configureRecaptcha(): void
    {
        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);
    }
}
