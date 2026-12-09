<?php

namespace App\Http\Controllers;

use App\Mail\WeddingOrganizerInquiryConfirmation;
use App\Mail\WeddingOrganizerInquiryNotification;
use App\Support\WeddingOrganizerContact;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WeddingOrganizerInquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $contact = WeddingOrganizerContact::current();
        abort_unless($contact['ready'], 503, 'Formulir Wedding Organizer sedang disiapkan.');
        abort_unless(
            filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret_key')),
            503,
            'Verifikasi keamanan formulir belum dikonfigurasi.',
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'brand_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'whatsapp' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s().-]{7,19}$/'],
            'clients_per_month' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'consent' => ['accepted'],
            'captcha_token' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $captchaResponse = Http::asForm()
                ->timeout(10)
                ->post(config('services.recaptcha.verify_url'), [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $validated['captcha_token'],
                ]);
        } catch (ConnectionException $exception) {
            report($exception);
            abort(503, 'Verifikasi Google reCAPTCHA sedang tidak tersedia. Coba lagi nanti.');
        }

        abort_unless($captchaResponse->successful(), 503, 'Verifikasi Google reCAPTCHA sedang tidak tersedia. Coba lagi nanti.');

        if ($captchaResponse->json('success') !== true) {
            throw ValidationException::withMessages([
                'captcha_token' => 'Verifikasi CAPTCHA gagal atau kedaluwarsa. Centang CAPTCHA lagi.',
            ]);
        }

        $now = now();
        DB::table('wedding_organizer_inquiries')->insert([
            'id' => (string) Str::uuid(),
            'name' => $validated['name'],
            'brand_name' => $validated['brand_name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
            'clients_per_month' => isset($validated['clients_per_month']) ? (int) $validated['clients_per_month'] : null,
            'consented_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Mail::to($contact['notificationEmail'])->send(new WeddingOrganizerInquiryNotification(
            name: $validated['name'],
            brandName: $validated['brand_name'],
            email: $validated['email'],
            whatsapp: $validated['whatsapp'],
            clientsPerMonth: isset($validated['clients_per_month']) ? (int) $validated['clients_per_month'] : null,
        ));

        Mail::to($validated['email'])->send(new WeddingOrganizerInquiryConfirmation(
            name: $validated['name'],
            brandName: $validated['brand_name'],
            contactName: $contact['name'],
            contactEmail: $contact['email'],
            whatsappUrl: $contact['whatsappUrl'],
        ));

        return redirect()->route('wedding-organizer.success')
            ->with('organizer_inquiry_name', $validated['name']);
    }

    public function success(Request $request): Response|RedirectResponse
    {
        $name = $request->session()->pull('organizer_inquiry_name');
        if (! is_string($name) || $name === '') {
            return redirect()->route('home');
        }

        $contact = WeddingOrganizerContact::current();

        return Inertia::render('Landing/WeddingOrganizerSuccess', [
            'name' => $name,
            'contactName' => $contact['name'],
            'homeUrl' => route('home'),
        ]);
    }
}
