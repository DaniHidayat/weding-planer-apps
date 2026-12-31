@extends('layouts.admin', ['pageTitle' => 'Status Premium'])

@section('content')
    <x-page-heading title="Status Premium" subtitle="Cari rencana berdasarkan email atau nomor HP anggota, lalu aktifkan atau cabut akses Laporan Pernikahan PDF." />

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Akses Premium menempel pada rencana pernikahan</h2>
        <p class="page-subtitle">Pemilik dan pasangan dari rencana yang sama mendapat akses yang sama. Hanya admin yang dapat mengaktifkan atau mencabut status ini setelah pembayaran manual diverifikasi.</p>
    </section>

    <form method="GET" action="{{ route('admin.weddings.index') }}" class="admin-user-filter admin-pro-filter">
        <input name="q" value="{{ $search }}" placeholder="Cari email atau nomor HP anggota" aria-label="Cari email atau nomor HP anggota" maxlength="100">
        <button class="button button-primary" type="submit">Cari</button>
        @if ($search !== '')
            <a class="button button-quiet" href="{{ route('admin.weddings.index') }}">Reset</a>
        @endif
    </form>

    <div class="card data-list"><div class="table-wrap"><table class="responsive-table">
        <thead><tr><th>Rencana</th><th>Anggota</th><th>Status Premium</th><th>Aksi</th></tr></thead>
        <tbody>@forelse ($weddings as $wedding)
            <tr>
                <td data-label="Rencana">
                    <strong>{{ $wedding->groom_name }} &amp; {{ $wedding->bride_name }}</strong>
                    <small class="admin-subline">{{ $wedding->wedding_date?->translatedFormat('j F Y') ?? 'Tanggal belum diisi' }}</small>
                    <small class="admin-subline">Dibuat {{ $wedding->created_at?->translatedFormat('j F Y') ?? '-' }}</small>
                </td>
                <td data-label="Anggota">
                    @if ($wedding->members->isNotEmpty())
                        <ul class="admin-member-list">
                            @foreach ($wedding->members as $member)
                                <li>
                                    <span class="admin-member-head">
                                        <strong>{{ $member->name }}</strong>
                                        <span class="admin-member-role">{{ $member->pivot?->role === 'owner' ? 'Pemilik' : 'Pasangan' }}</span>
                                    </span>
                                    <small class="admin-subline">{{ $member->email ?: 'Tanpa email' }} · {{ $member->phone ?: 'Tanpa nomor HP' }}</small>
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($wedding->owner)
                        <ul class="admin-member-list">
                            <li>
                                <span class="admin-member-head">
                                    <strong>{{ $wedding->owner->name }}</strong>
                                    <span class="admin-member-role">Pemilik</span>
                                </span>
                                <small class="admin-subline">{{ $wedding->owner->email ?: 'Tanpa email' }} · {{ $wedding->owner->phone ?: 'Tanpa nomor HP' }}</small>
                            </li>
                        </ul>
                    @else
                        <span class="muted">Anggota tidak ditemukan</span>
                    @endif
                </td>
                <td data-label="Status Premium">
                    <div class="admin-pro-cell">
                        @if ($wedding->isPro())
                            <span class="status-badge pro">Premium</span>
                            <small class="admin-subline">Aktif sejak {{ $wedding->pro_activated_at?->translatedFormat('j F Y, H:i') ?? '-' }}</small>
                            @if ($wedding->proActivatedBy)
                                <small class="admin-subline">Diaktifkan oleh {{ $wedding->proActivatedBy->name }}</small>
                            @endif
                            @if (filled($wedding->pro_note))
                                <p class="admin-pro-note">{{ $wedding->pro_note }}</p>
                            @endif
                        @else
                            <span class="status-badge todo">Non-Premium</span>
                            <small class="admin-subline">Belum diaktifkan</small>
                        @endif
                    </div>
                </td>
                <td data-label="Aksi">
                    @if ($wedding->isPro())
                        <form
                            class="inline-delete"
                            method="POST"
                            action="{{ route('admin.weddings.pro.revoke', $wedding) }}"
                            data-confirm-eyebrow="KONFIRMASI CABUT"
                            data-confirm-title="Cabut status Premium?"
                            data-confirm-message="Status Premium akan dicabut dari rencana {{ $wedding->groom_name }} &amp; {{ $wedding->bride_name }}. Anggota tidak dapat lagi mengunduh laporan PDF sampai Premium diaktifkan kembali."
                            data-confirm-button="Ya, cabut Premium"
                        >
                            @csrf
                            @method('DELETE')
                            <button class="button button-danger button-small" type="submit">Cabut Premium</button>
                        </form>
                    @else
                        <details class="inline-form">
                            <summary class="button button-primary button-small">Aktifkan Premium</summary>
                            <div class="form-popover admin-pro-popover">
                                <form method="POST" action="{{ route('admin.weddings.pro.activate', $wedding) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-popover-heading"><strong>Aktifkan Status Premium</strong></div>
                                    <p class="admin-pro-popover-copy">Rencana <strong>{{ $wedding->groom_name }} &amp; {{ $wedding->bride_name }}</strong> akan mendapat akses Laporan Pernikahan PDF untuk pemilik dan pasangan.</p>
                                    <label>Catatan pembayaran <small>Opsional, mis. bukti transfer atau nomor referensi.</small>
                                        <textarea name="pro_note" maxlength="1000" rows="4" placeholder="Contoh: Transfer BCA 12 Jan 2026, ref 123456"></textarea>
                                    </label>
                                    <div class="dialog-actions">
                                        <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
                                        <button class="button button-primary" type="submit">Aktifkan Premium</button>
                                    </div>
                                </form>
                            </div>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <x-table-empty-state
                :colspan="4"
                title="Rencana tidak ditemukan"
                :description="$search !== '' ? 'Tidak ada rencana pernikahan dengan anggota yang cocok dengan email atau nomor HP tersebut.' : 'Belum ada rencana pernikahan yang dapat ditampilkan.'"
            />
        @endforelse</tbody>
    </table></div></div>
    <div class="admin-pagination">{{ $weddings->links('admin.partials.pagination') }}</div>
@endsection
