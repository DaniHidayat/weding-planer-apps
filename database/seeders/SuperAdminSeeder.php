<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = Str::lower((string) config('superadmin.email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SUPERADMIN_EMAIL harus berisi alamat email yang valid.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if (! $user->isAdmin()) {
                $password = config('superadmin.password');
                if (! is_string($password) || strlen($password) < 8) {
                    throw new RuntimeException('Set SUPERADMIN_PASSWORD sebelum mengubah akun customer menjadi superadmin.');
                }
                $user->password = $password;
                $user->must_change_password = true;
            }
            $user->forceFill([
                'role' => 'admin',
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            $user->authIdentities()->firstOrCreate([
                'provider' => 'email',
                'provider_uid' => $email,
            ]);

            return;
        }

        $password = config('superadmin.password');
        if (! is_string($password) || strlen($password) < 8) {
            throw new RuntimeException('Set SUPERADMIN_PASSWORD (minimal 8 karakter) sebelum menjalankan SuperAdminSeeder.');
        }

        $user = User::create([
            'name' => 'Super Admin',
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);
        $user->authIdentities()->create([
            'provider' => 'email',
            'provider_uid' => $email,
        ]);
    }
}
