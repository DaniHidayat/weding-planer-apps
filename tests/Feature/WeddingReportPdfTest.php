<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\City;
use App\Models\Guest;
use App\Models\RundownItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Services\BudgetCalculator;
use App\Services\WeddingReportBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeddingReportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_pro_members_cannot_download_the_report(): void
    {
        $owner = $this->makeUser('report-non-pro@example.test');
        $partner = $this->makeUser('report-non-pro-partner@example.test');
        $wedding = $this->makeWedding($owner, false, $partner);
        $session = $this->authSession();

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('planner.report.pdf'))
            ->assertForbidden();

        $this->actingAs($partner)
            ->withSession($session)
            ->get(route('planner.report.pdf'))
            ->assertForbidden();

        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_pro_owner_downloads_pdf_without_storing_a_file(): void
    {
        $owner = $this->makeUser('report-pro-owner@example.test');
        $wedding = $this->makeWedding($owner, true);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get(route('planner.report.pdf'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader(
            'Content-Disposition',
            'attachment; filename="laporan-pernikahan-'.now()->format('Y-m-d').'.pdf"',
        );
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        $this->assertTrue($wedding->fresh()->isPro());
    }

    public function test_pro_partner_can_download_the_report(): void
    {
        $owner = $this->makeUser('report-owner@example.test');
        $partner = $this->makeUser('report-partner@example.test');
        $this->makeWedding($owner, true, $partner);

        $response = $this->actingAs($partner)
            ->withSession($this->authSession())
            ->get(route('planner.report.pdf'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_report_only_uses_the_current_wedding_and_ignores_wedding_id_parameter(): void
    {
        $city = City::create(['name' => 'Bandung Rapor Uji']);
        $owner = $this->makeUser('report-isolation-owner@example.test');
        $wedding = $this->makeWedding($owner, true, null, [
            'groom_name' => 'Naufal Rahasia',
            'bride_name' => 'Naura Rahasia',
            'venue_city_id' => $city->id,
        ]);

        $otherOwner = $this->makeUser('report-isolation-other@example.test');
        $otherWedding = $this->makeWedding($otherOwner, true, null, [
            'groom_name' => 'Orang Asing',
            'bride_name' => 'Rahasia Orang Lain',
        ]);

        $this->actingAs($owner);
        Vendor::create([
            'category' => 'Dekorasi',
            'name' => 'Vendor Milik Sendiri',
            'phone' => '081200000001',
            'pic' => 'PIC Sendiri',
            'status' => 'fix',
        ]);
        Guest::create([
            'name' => 'Tamu Sendiri',
            'side' => 'groom',
            'category' => 'keluarga',
            'pax' => 2,
        ]);
        RundownItem::create([
            'event_type' => 'lamaran',
            'sort_order' => 1,
            'start_time' => '09:00:00',
            'title' => 'Acara Sendiri',
        ]);

        $this->actingAs($otherOwner);
        Vendor::create([
            'category' => 'Katering',
            'name' => 'Vendor Milik Orang Lain',
            'phone' => '081299999999',
            'pic' => 'PIC Asing',
            'status' => 'candidate',
        ]);
        Guest::create([
            'name' => 'Tamu Orang Lain',
            'side' => 'bride',
            'category' => 'teman',
            'pax' => 5,
        ]);
        RundownItem::create([
            'event_type' => 'akad_resepsi',
            'sort_order' => 1,
            'start_time' => '10:00:00',
            'title' => 'Acara Orang Lain',
        ]);
        BudgetItem::create([
            'event' => 'resepsi',
            'category' => 'Katering',
            'name' => 'Anggaran Orang Lain',
            'amount_due' => 99_000_000,
        ]);

        $this->actingAs($owner);
        $builder = app(WeddingReportBuilder::class);
        $report = $builder->build($wedding->fresh(), WeddingReportBuilder::SECTIONS, true);
        $html = view('reports.wedding-pdf', $report)->render();

        $this->assertStringContainsString('Naufal Rahasia', $html);
        $this->assertStringContainsString('Naura Rahasia', $html);
        $this->assertStringContainsString('Bandung Rapor Uji', $html);
        $this->assertStringContainsString('Vendor Milik Sendiri', $html);
        $this->assertStringContainsString('Tamu Sendiri', $html);
        $this->assertStringContainsString('Acara Sendiri', $html);
        $this->assertStringNotContainsString('Orang Asing', $html);
        $this->assertStringNotContainsString('Rahasia Orang Lain', $html);
        $this->assertStringNotContainsString('Vendor Milik Orang Lain', $html);
        $this->assertStringNotContainsString('Tamu Orang Lain', $html);
        $this->assertStringNotContainsString('Acara Orang Lain', $html);
        $this->assertStringNotContainsString('Anggaran Orang Lain', $html);

        $response = $this->withSession($this->authSession())
            ->get(route('planner.report.pdf', ['wedding_id' => $otherWedding->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
        $this->assertSame($owner->id, $wedding->fresh()->owner_id);
    }

    public function test_budget_totals_match_budget_calculator_and_exclude_soft_deleted_items(): void
    {
        $owner = $this->makeUser('report-budget@example.test');
        $wedding = $this->makeWedding($owner, true);
        $this->actingAs($owner);

        $lamaran = BudgetItem::create([
            'event' => 'lamaran',
            'category' => 'Catering',
            'name' => 'Katering Lamaran',
            'amount_due' => 10_000_000,
        ]);
        $lamaran->payments()->create([
            'type' => 'dp',
            'amount' => 4_000_000,
            'paid_at' => now()->toDateString(),
        ]);

        $akad = BudgetItem::create([
            'event' => 'akad',
            'category' => 'Dekorasi',
            'name' => 'Dekorasi Akad',
            'amount_due' => 5_000_000,
        ]);
        $akad->payments()->create([
            'type' => 'lunas',
            'amount' => 5_000_000,
            'paid_at' => now()->toDateString(),
        ]);

        $resepsi = BudgetItem::create([
            'event' => 'resepsi',
            'category' => 'Venue',
            'name' => 'Venue Resepsi',
            'amount_due' => 3_000_000,
        ]);
        $resepsi->payments()->create([
            'type' => 'termin',
            'amount' => 500_000,
            'paid_at' => now()->toDateString(),
        ]);

        $deleted = BudgetItem::create([
            'event' => 'resepsi',
            'category' => 'Lain-lain',
            'name' => 'Anggaran Dihapus',
            'amount_due' => 7_777_000,
        ]);
        $deleted->payments()->create([
            'type' => 'dp',
            'amount' => 1_111_000,
            'paid_at' => now()->toDateString(),
        ]);
        $deleted->delete();

        $items = BudgetItem::query()->where('wedding_id', $wedding->id)->with('payments')->get();
        $expected = app(BudgetCalculator::class)->summarize($items, (int) $wedding->total_budget);
        $report = app(WeddingReportBuilder::class)->build($wedding, ['budget']);

        $this->assertSame((int) $expected['amount_due'], $report['budget']['amount_due']);
        $this->assertSame((int) $expected['total_paid'], $report['budget']['total_paid']);
        $this->assertSame((int) $expected['remaining'], $report['budget']['remaining']);
        $this->assertSame(18_000_000, $report['budget']['amount_due']);
        $this->assertSame(9_500_000, $report['budget']['total_paid']);
        $this->assertSame(8_500_000, $report['budget']['remaining']);

        $byEvent = collect($report['budget']['by_event'])->keyBy('event');
        $this->assertSame(10_000_000, $byEvent['lamaran']['amount_due']);
        $this->assertSame(4_000_000, $byEvent['lamaran']['total_paid']);
        $this->assertSame(6_000_000, $byEvent['lamaran']['remaining']);
        $this->assertSame(5_000_000, $byEvent['akad']['amount_due']);
        $this->assertSame(5_000_000, $byEvent['akad']['total_paid']);
        $this->assertSame(0, $byEvent['akad']['remaining']);
        $this->assertSame(3_000_000, $byEvent['resepsi']['amount_due']);
        $this->assertSame(500_000, $byEvent['resepsi']['total_paid']);
        $this->assertSame(2_500_000, $byEvent['resepsi']['remaining']);

        $html = view('reports.wedding-pdf', $report)->render();
        $this->assertStringContainsString('Rp 18.000.000', $html);
        $this->assertStringContainsString('Rp 9.500.000', $html);
        $this->assertStringContainsString('Rp 8.500.000', $html);
        $this->assertStringContainsString('Lamaran', $html);
        $this->assertStringContainsString('Akad', $html);
        $this->assertStringContainsString('Resepsi', $html);
        $this->assertStringNotContainsString('Anggaran Dihapus', $html);
        $this->assertStringNotContainsString('7.777.000', $html);
    }

    public function test_vendors_guests_and_rundown_are_rendered_with_soft_deleted_rows_excluded(): void
    {
        $owner = $this->makeUser('report-sections@example.test');
        $wedding = $this->makeWedding($owner, true, null, [
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
        ]);
        $this->actingAs($owner);

        Vendor::create([
            'category' => 'Dekorasi',
            'name' => 'Vendor Aktif',
            'phone' => '081234567890',
            'pic' => 'Rina',
            'status' => 'negotiation',
        ]);
        $deletedVendor = Vendor::create([
            'category' => 'Katering',
            'name' => 'Vendor Terhapus',
            'phone' => '081200000000',
            'pic' => 'Budi',
            'status' => 'fix',
        ]);
        $deletedVendor->delete();

        Guest::create([
            'name' => 'Tamu Pria',
            'side' => 'groom',
            'category' => 'keluarga',
            'phone' => '081311111111',
            'pax' => 3,
        ]);
        Guest::create([
            'name' => 'Tamu Wanita',
            'side' => 'bride',
            'category' => 'kolega',
            'phone' => '081322222222',
            'pax' => 2,
        ]);
        $deletedGuest = Guest::create([
            'name' => 'Tamu Terhapus',
            'side' => 'bride',
            'category' => 'vip',
            'phone' => '081333333333',
            'pax' => 10,
        ]);
        $deletedGuest->delete();

        RundownItem::create([
            'event_type' => 'lamaran',
            'sort_order' => 2,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'title' => 'Prosesi Lamaran',
            'pic' => 'Pak Ahmad',
            'description' => 'Serah terima cincin',
            'highlights' => ['Cincin', 'Doa'],
        ]);
        RundownItem::create([
            'event_type' => 'lamaran',
            'sort_order' => 1,
            'start_time' => '09:00:00',
            'title' => 'Pembukaan',
            'pic' => null,
            'description' => null,
            'highlights' => null,
        ]);
        RundownItem::create([
            'event_type' => 'akad_resepsi',
            'sort_order' => 1,
            'start_time' => '08:00:00',
            'title' => 'Akad Nikah',
            'pic' => 'Pak Ustadz',
        ]);

        $report = app(WeddingReportBuilder::class)->build($wedding, WeddingReportBuilder::SECTIONS, false);
        $html = view('reports.wedding-pdf', $report)->render();

        $this->assertStringContainsString('Vendor Aktif', $html);
        $this->assertStringContainsString('081234567890', $html);
        $this->assertStringContainsString('Rina', $html);
        $this->assertStringContainsString('Negosiasi', $html);
        $this->assertStringNotContainsString('Vendor Terhapus', $html);
        $this->assertStringNotContainsString('081200000000', $html);

        $this->assertStringNotContainsString('Tamu Pria', $html);
        $this->assertStringNotContainsString('Tamu Wanita', $html);
        $this->assertStringNotContainsString('Tamu Terhapus', $html);
        $this->assertStringNotContainsString('081311111111', $html);
        $this->assertStringNotContainsString('081322222222', $html);
        $this->assertStringNotContainsString('081333333333', $html);
        $this->assertStringContainsString('Kolega', $html);
        $this->assertStringContainsString('Keluarga', $html);

        $this->assertStringContainsString('Prosesi Lamaran', $html);
        $this->assertStringContainsString('10:00 - 11:00', $html);
        $this->assertStringContainsString('Pak Ahmad', $html);
        $this->assertStringContainsString('Serah terima cincin', $html);
        $this->assertStringContainsString('Cincin, Doa', $html);
        $this->assertStringContainsString('Pembukaan', $html);
        $this->assertStringContainsString('Akad Nikah', $html);
        $this->assertStringContainsString('Akad &amp; Resepsi', $html);

        $ordered = $report['rundown']['groups'][0]['items'];
        $this->assertSame('Pembukaan', $ordered[0]['title']);
        $this->assertSame('Prosesi Lamaran', $ordered[1]['title']);
        $this->assertSame(2, $report['guests']['total_guests']);
        $this->assertSame(5, $report['guests']['total_pax']);
        $this->assertFalse($report['guests']['list_included']);
        $this->assertSame([], $report['guests']['list']);
    }

    public function test_guest_list_is_optional_and_never_includes_phone_numbers(): void
    {
        $owner = $this->makeUser('report-guest-list@example.test');
        $wedding = $this->makeWedding($owner, true);
        $this->actingAs($owner);

        Guest::create([
            'name' => 'Budi Rahasia',
            'side' => 'bride',
            'category' => 'teman_orang_tua',
            'phone' => '081399998888',
            'pax' => 4,
        ]);

        $withoutList = app(WeddingReportBuilder::class)->build($wedding, ['guests'], false);
        $htmlWithout = view('reports.wedding-pdf', $withoutList)->render();
        $this->assertStringNotContainsString('Budi Rahasia', $htmlWithout);
        $this->assertStringContainsString('Teman orang tua', $htmlWithout);
        $this->assertStringNotContainsString('081399998888', $htmlWithout);

        $withList = app(WeddingReportBuilder::class)->build($wedding, ['guests'], true);
        $htmlWith = view('reports.wedding-pdf', $withList)->render();
        $this->assertStringContainsString('Budi Rahasia', $htmlWith);
        $this->assertStringContainsString('Teman orang tua', $htmlWith);
        $this->assertStringNotContainsString('081399998888', $htmlWith);

        $response = $this->withSession($this->authSession())
            ->get(route('planner.report.pdf', ['sections' => ['guests'], 'guest_list' => 1]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_empty_wedding_still_generates_a_pdf_and_shows_empty_state_text(): void
    {
        $owner = $this->makeUser('report-empty@example.test');
        $wedding = $this->makeWedding($owner, true, null, [
            'wedding_date' => null,
            'venue_city_id' => null,
        ]);

        $report = app(WeddingReportBuilder::class)->build($wedding);
        $html = view('reports.wedding-pdf', $report)->render();

        $this->assertSame(4, substr_count($html, 'Belum ada data'));
        $this->assertStringContainsString('Tanggal belum ditentukan', $html);
        $this->assertStringContainsString('Kota belum ditentukan', $html);
        $this->assertTrue($report['budget']['has_data'] === false);
        $this->assertTrue($report['vendors']['has_data'] === false);
        $this->assertTrue($report['guests']['has_data'] === false);
        $this->assertTrue($report['rundown']['has_data'] === false);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get(route('planner.report.pdf'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_report_rejects_unknown_sections(): void
    {
        $owner = $this->makeUser('report-validation@example.test');
        $this->makeWedding($owner, true);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get(route('planner.report.pdf', ['sections' => ['budget', 'tidak-ada']]))
            ->assertSessionHasErrors('sections.1');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeWedding(User $owner, bool $isPro, ?User $partner = null, array $overrides = []): Wedding
    {
        $wedding = Wedding::create(array_merge([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ], $overrides));

        if ($isPro) {
            $wedding->forceFill([
                'pro_activated_at' => now(),
                'pro_activated_by' => $owner->id,
                'pro_note' => 'Transfer terverifikasi',
            ])->save();
        }

        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);

        if ($partner !== null) {
            $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
        }

        return $wedding;
    }

    private function makeUser(string $email): User
    {
        $user = User::create([
            'name' => 'Pengguna',
            'email' => $email,
            'password' => 'password-123',
            'role' => 'customer',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * @return array<string, int>
     */
    private function authSession(): array
    {
        return ['auth_absolute_expires_at' => now()->addDay()->timestamp];
    }
}
