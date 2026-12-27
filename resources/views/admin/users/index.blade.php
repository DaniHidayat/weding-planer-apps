@extends('layouts.admin', ['pageTitle' => 'Manajemen user'])

@section('content')
    <x-page-heading title="Manajemen user" subtitle="Akun baru selalu memerlukan kata sandi baru saat pertama kali masuk." />
    <details class="card card-pad admin-create-user">
        <summary class="button button-primary">＋ Tambah akun</summary>
        <form method="POST" action="{{ route('admin.users.store') }}" class="admin-grid-form admin-user-form">@csrf
            <label>Nama<input name="name" value="{{ old('name') }}" required></label>
            <label>Email<input name="email" type="email" value="{{ old('email') }}" required></label>
            <label>Peran<select name="role" required><option value="customer">Customer</option><option value="admin">Admin</option></select></label>
            <label>Kata sandi sementara<input name="password" type="password" minlength="12" required></label>
            <label>Konfirmasi kata sandi<input name="password_confirmation" type="password" minlength="12" required></label>
            <button class="button button-primary" type="submit">Buat akun</button>
        </form>
    </details>
    <form method="GET" class="admin-user-filter">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email">
        <select name="role"><option value="all">Semua peran</option><option value="admin" @selected(request('role') === 'admin')>Admin</option><option value="customer" @selected(request('role') === 'customer')>Customer</option></select>
        <select name="method" aria-label="Metode daftar">
            <option value="all" @selected(($methodFilter ?? 'all') === 'all')>Semua metode</option>
            <option value="google" @selected(($methodFilter ?? 'all') === 'google')>Google</option>
            <option value="email" @selected(($methodFilter ?? 'all') === 'email')>Email</option>
            <option value="phone" @selected(($methodFilter ?? 'all') === 'phone')>Nomor HP</option>
        </select>
        <button class="button button-quiet" type="submit">Cari</button>
    </form>
    <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Nama / email</th><th>Peran</th><th>Metode daftar</th><th>Rencana</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>@forelse ($users as $user)
            <tr><td data-label="Pengguna"><strong>{{ $user->name }}</strong><small class="admin-subline">{{ $user->email ?: $user->phone ?: 'Tanpa email' }}</small></td><td data-label="Peran">{{ $user->role === 'admin' ? 'Admin' : 'Customer' }} @if (strtolower((string) $user->email) === $superadminEmail)<small class="admin-subline">Superadmin</small>@endif</td><td data-label="Metode daftar"><span class="user-providers">@forelse ($user->authIdentities->pluck('provider')->unique() as $provider)@php($providerLabel = ['google' => 'Google', 'email' => 'Email', 'phone' => 'Nomor HP'][$provider] ?? ucfirst($provider))<span class="status-badge {{ $provider }}">{{ $providerLabel }}</span>@empty<span class="status-badge todo">Tidak tercatat</span>@endforelse</span></td><td data-label="Rencana">{{ $user->owned_weddings_count + $user->weddings_count }}</td><td data-label="Dibuat">{{ $user->created_at?->format('d M Y') }}</td><td data-label="Aksi">
                <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover"><form method="POST" action="{{ route('admin.users.update', $user) }}">@csrf @method('PUT')
                    <label>Nama<input name="name" value="{{ $user->name }}" required></label><label>Email<input name="email" type="email" value="{{ $user->email }}" required></label>
                    <label>Peran<select name="role"><option value="customer" @selected($user->role === 'customer')>Customer</option><option value="admin" @selected($user->role === 'admin')>Admin</option></select></label>
                    <label>Kata sandi baru <small>Kosongkan jika tidak diubah</small><input name="password" type="password" minlength="12"></label>
                    <label>Konfirmasi kata sandi<input name="password_confirmation" type="password" minlength="12"></label>
                    <div class="dialog-actions"><button class="button button-quiet" type="button" data-cancel-details>Batal</button><button class="button button-primary" type="submit">Simpan</button></div>
                </form></div></details>
                @if (strtolower((string) $user->email) !== $superadminEmail && $user->id !== auth()->id())
                    <form class="inline-delete" method="POST" action="{{ route('admin.users.destroy', $user) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                @endif
            </td></tr>
        @empty
            <x-table-empty-state
                :colspan="6"
                title="Data tidak ada"
                description="Belum ada user yang cocok dengan pencarian atau filter ini."
            />
        @endforelse</tbody>
    </table></div></div>
    <div class="admin-pagination">{{ $users->links('admin.partials.pagination') }}</div>
@endsection
