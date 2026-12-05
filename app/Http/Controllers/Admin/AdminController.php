<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\GiftItemTemplate;
use App\Models\User;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    private const MASTER_SECTIONS = [
        'cities' => 'Kota venue',
        'vendor-categories' => 'Kategori vendor',
        'vendors' => 'Katalog vendor',
        'gift-templates' => 'Template seserahan',
        'budget-scenarios' => 'Skenario anggaran',
    ];

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'users' => User::query()->count(),
                'customers' => User::query()->where('role', 'customer')->count(),
                'cities' => City::query()->count(),
                'vendor_categories' => VendorCategory::query()->count(),
                'vendors' => VendorCatalog::query()->count(),
                'gift_templates' => GiftItemTemplate::query()->count(),
                'budget_scenarios' => DB::table('budget_scenarios')->count(),
            ],
        ]);
    }

    public function settings(): View
    {
        $donationUrl = DB::table('app_settings')
            ->where('key', 'donation_url')
            ->value('value');

        return view('admin.settings', [
            'donationUrl' => $donationUrl ?? config('donation.url'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'donation_url' => ['required', 'url:https', 'max:2048'],
        ]);
        $now = now();

        DB::table('app_settings')->upsert(
            [[
                'id' => (string) Str::uuid(),
                'key' => 'donation_url',
                'value' => $validated['donation_url'],
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['key'],
            ['value', 'updated_at'],
        );

        return redirect()->route('admin.settings')->with('status', 'Tautan donasi berhasil diperbarui.');
    }

    public function onboarding(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('onboarding', ['cities' => City::query()->orderBy('name')->get()]);
    }

    public function masterData(string $section): View
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        $data = match ($section) {
            'cities' => City::query()->withCount(['weddings', 'vendorCatalog'])->orderBy('name')->get(),
            'vendor-categories' => VendorCategory::query()->withCount('vendors')->orderBy('name')->get(),
            'vendors' => VendorCatalog::query()->with(['city', 'category'])->orderBy('name')->get(),
            'gift-templates' => GiftItemTemplate::query()->orderBy('sort_order')->orderBy('name')->get(),
            'budget-scenarios' => DB::table('budget_scenarios')->orderBy('amount')->get()->map(
                fn (object $scenario): object => (object) [
                    ...(array) $scenario,
                    'items' => DB::table('budget_scenario_items')
                        ->where('scenario_id', $scenario->id)
                        ->orderBy('sort_order')
                        ->get(),
                ],
            ),
        };

        return view('admin.master-data.index', [
            'section' => $section,
            'sections' => self::MASTER_SECTIONS,
            'data' => $data,
            'cities' => City::query()->orderBy('name')->get(),
            'categories' => VendorCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function storeMasterData(Request $request, string $section): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            $this->storeScenario($request);

            return $this->masterDataRedirect($section, 'Skenario anggaran berhasil ditambahkan.');
        }

        $validated = $this->validateMasterData($request, $section);
        if ($section === 'vendors') {
            $image = $validated['image'] ?? null;
            unset($validated['image']);
            if ($image instanceof UploadedFile) {
                $validated['image_path'] = $this->storeVendorImage($image);
            }
        }

        match ($section) {
            'cities' => City::query()->create($validated),
            'vendor-categories' => VendorCategory::query()->create($validated),
            'vendors' => VendorCatalog::query()->create($validated),
            'gift-templates' => GiftItemTemplate::query()->create($validated),
        };

        return $this->masterDataRedirect($section, 'Data master berhasil ditambahkan.');
    }

    public function updateMasterData(Request $request, string $section, string $id): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            $this->updateScenario($request, $id);

            return $this->masterDataRedirect($section, 'Skenario anggaran berhasil diperbarui.');
        }

        $validated = $this->validateMasterData($request, $section, $id);
        $model = match ($section) {
            'cities' => City::query()->findOrFail($id),
            'vendor-categories' => VendorCategory::query()->findOrFail($id),
            'vendors' => VendorCatalog::query()->findOrFail($id),
            'gift-templates' => GiftItemTemplate::query()->findOrFail($id),
        };
        $previousImagePath = $section === 'vendors' ? $model->image_path : null;
        if ($section === 'vendors') {
            $image = $validated['image'] ?? null;
            unset($validated['image']);
            if ($image instanceof UploadedFile) {
                $validated['image_path'] = $this->storeVendorImage($image);
            }
        }
        $model->fill($validated)->save();
        if ($section === 'vendors' && $previousImagePath && isset($validated['image_path'])) {
            $this->deleteVendorImage($previousImagePath);
        }

        return $this->masterDataRedirect($section, 'Perubahan data master berhasil disimpan.');
    }

    public function destroyMasterData(string $section, string $id): RedirectResponse
    {
        abort_unless(isset(self::MASTER_SECTIONS[$section]), 404);

        if ($section === 'budget-scenarios') {
            DB::table('budget_scenarios')->where('id', $id)->delete();
        } else {
            $model = match ($section) {
                'cities' => City::query()->withCount(['weddings', 'vendorCatalog'])->findOrFail($id),
                'vendor-categories' => VendorCategory::query()->withCount('vendors')->findOrFail($id),
                'vendors' => VendorCatalog::query()->findOrFail($id),
                'gift-templates' => GiftItemTemplate::query()->findOrFail($id),
            };

            if ($section === 'cities' && ($model->weddings_count > 0 || $model->vendor_catalog_count > 0)) {
                return $this->masterDataRedirect($section, null, 'Kota masih dipakai oleh rencana pernikahan atau katalog vendor.');
            }

            if ($section === 'vendor-categories' && $model->vendors_count > 0) {
                return $this->masterDataRedirect($section, null, 'Kategori masih dipakai oleh katalog vendor.');
            }

            $imagePath = $section === 'vendors' ? $model->image_path : null;
            $model->delete();
            if ($imagePath) {
                $this->deleteVendorImage($imagePath);
            }
        }

        return $this->masterDataRedirect($section, 'Data master berhasil dihapus.');
    }

    public function users(Request $request): View
    {
        $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'role' => ['sometimes', Rule::in(['all', 'admin', 'customer'])],
        ]);
        $query = User::query()->withCount(['ownedWeddings', 'weddings']);
        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(fn ($users) => $users
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->query('role') && $request->query('role') !== 'all') {
            $query->where('role', $request->query('role'));
        }

        return view('admin.users.index', [
            'users' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'superadminEmail' => strtolower((string) config('superadmin.email')),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'customer'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                ...$validated,
                'must_change_password' => true,
            ]);
            $user->authIdentities()->create([
                'provider' => 'email',
                'provider_uid' => strtolower($validated['email']),
            ]);

            return $user;
        });
        $user->sendEmailVerificationNotification();

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dibuat. Tautan verifikasi dikirim dan pengguna wajib mengganti kata sandi saat masuk pertama kali.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'customer'])],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email'))
            && strtolower($validated['email']) !== strtolower((string) config('superadmin.email'))) {
            throw ValidationException::withMessages([
                'email' => 'Email superadmin utama hanya dapat diubah melalui konfigurasi aplikasi.',
            ]);
        }

        $this->protectSuperadminRoleChange($request->user(), $user, $validated['role']);
        $emailChanged = strtolower((string) $user->email) !== strtolower($validated['email']);

        DB::transaction(function () use ($validated, $user, $emailChanged): void {
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ]);
            if ($emailChanged) {
                $emailIdentity = $user->authIdentities()->where('provider', 'email')->first();
                if ($emailIdentity) {
                    $emailIdentity->update(['provider_uid' => strtolower($validated['email'])]);
                } else {
                    $user->authIdentities()->create([
                        'provider' => 'email',
                        'provider_uid' => strtolower($validated['email']),
                    ]);
                }
            }
            if (filled($validated['password'] ?? null)) {
                $user->password = $validated['password'];
                $user->must_change_password = true;
            }
            $user->save();
        });
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $status = $emailChanged
            ? 'Akun diperbarui. Verifikasi alamat email baru untuk mengaktifkan kembali akses.'
            : 'Akun berhasil diperbarui.';

        return redirect()->route('admin.users.index')->with('status', $status);
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email'))) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun superadmin tidak dapat dihapus.']);
        }

        if ($user->ownedWeddings()->exists() || $user->weddings()->exists()) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Akun memiliki data pernikahan dan tidak dapat dihapus.']);
        }

        if ($user->isAdmin() && User::query()->where('role', 'admin')->count() <= 1) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Admin terakhir tidak dapat dihapus.']);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dihapus.');
    }

    private function validateMasterData(Request $request, string $section, ?string $id = null): array
    {
        $required = $request->isMethod('POST') ? 'required' : 'sometimes';

        return match ($section) {
            'cities' => $request->validate([
                'name' => [$required, 'string', 'max:120', Rule::unique('cities', 'name')->ignore($id)],
            ]),
            'vendor-categories' => $request->validate([
                'name' => [$required, 'string', 'max:80', Rule::unique('vendor_categories', 'name')->ignore($id)],
            ]),
            'vendors' => $request->validate([
                'city_id' => [$required, 'uuid', 'exists:cities,id'],
                'vendor_category_id' => [$required, 'uuid', 'exists:vendor_categories,id'],
                'name' => [$required, 'string', 'max:255'],
                'phone' => ['nullable', 'regex:/^\+?[0-9\s()-]{8,20}$/'],
                'pic' => ['nullable', 'string', 'max:255'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'website_url' => ['nullable', 'url:http,https', 'max:2048'],
                'note' => ['nullable', 'string', 'max:10000'],
                'is_active' => ['sometimes', 'boolean'],
            ]),
            'gift-templates' => $request->validate([
                'name' => [$required, 'string', 'max:255'],
                'purchase_url' => ['nullable', 'url:http,https', 'max:2048'],
                'price' => [$required, 'integer', 'min:0'],
                'category' => [$required, 'string', 'max:80'],
                'sort_order' => ['sometimes', 'integer', 'min:0'],
            ]),
        };
    }

    private function storeVendorImage(UploadedFile $image): string
    {
        $path = $image->store('vendor-catalog', 'public');
        if (! $path) {
            throw new RuntimeException('Gambar vendor gagal disimpan.');
        }

        return $path;
    }

    private function deleteVendorImage(string $path): void
    {
        if (! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Gambar vendor gagal dihapus dari penyimpanan.');
        }
    }

    private function storeScenario(Request $request): void
    {
        $validated = $this->validateScenario($request);

        DB::transaction(function () use ($validated): void {
            $scenarioId = (string) Str::uuid();
            DB::table('budget_scenarios')->insert([
                'id' => $scenarioId,
                'amount' => $validated['amount'],
                'name' => $validated['name'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->saveScenarioItems($scenarioId, $validated['items']);
        });
    }

    private function updateScenario(Request $request, string $id): void
    {
        $scenario = DB::table('budget_scenarios')->where('id', $id)->first();
        abort_unless($scenario, 404);
        $validated = $this->validateScenario($request, $id);

        DB::transaction(function () use ($validated, $id): void {
            DB::table('budget_scenarios')->where('id', $id)->update([
                'amount' => $validated['amount'],
                'name' => $validated['name'],
                'updated_at' => now(),
            ]);
            DB::table('budget_scenario_items')->where('scenario_id', $id)->delete();
            $this->saveScenarioItems($id, $validated['items']);
        });
    }

    private function validateScenario(Request $request, ?string $id = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', Rule::unique('budget_scenarios', 'amount')->ignore($id)],
            'items_text' => ['required', 'string', 'max:20000'],
        ]);
        $items = [];

        foreach (preg_split('/\r\n|\r|\n/', $validated['items_text']) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) !== 2 || $parts[0] === '' || ! ctype_digit($parts[1])) {
                throw ValidationException::withMessages([
                    'items_text' => 'Setiap baris harus berformat Nama kategori | Nominal angka.',
                ]);
            }
            $items[] = ['label' => $parts[0], 'amount' => (int) $parts[1]];
        }

        if ($items === [] || array_sum(array_column($items, 'amount')) !== (int) $validated['amount']) {
            throw ValidationException::withMessages([
                'items_text' => 'Total nominal kategori harus sama dengan jumlah skenario.',
            ]);
        }

        return [...$validated, 'items' => $items];
    }

    private function saveScenarioItems(string $scenarioId, array $items): void
    {
        foreach ($items as $order => $item) {
            DB::table('budget_scenario_items')->insert([
                'id' => (string) Str::uuid(),
                'scenario_id' => $scenarioId,
                'label' => $item['label'],
                'amount' => $item['amount'],
                'sort_order' => $order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function protectSuperadminRoleChange(User $actor, User $user, string $role): void
    {
        if (strtolower((string) $user->email) === strtolower((string) config('superadmin.email')) && $role !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Peran akun superadmin tidak dapat diubah menjadi customer.']);
        }

        if ($user->is($actor) && $role !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Kamu tidak dapat mengubah peran akun sendiri.']);
        }

        if ($user->isAdmin() && $role !== 'admin' && User::query()->where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'Admin terakhir tidak dapat diubah menjadi customer.']);
        }
    }

    private function masterDataRedirect(string $section, ?string $status = null, ?string $error = null): RedirectResponse
    {
        $redirect = redirect()->route('admin.master-data.index', $section);
        if ($status) {
            $redirect->with('status', $status);
        }
        if ($error) {
            $redirect->withErrors(['master_data' => $error]);
        }

        return $redirect;
    }
}
