@extends('layouts.auth', ['title' => 'Perangkat yang login — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">KEAMANAN AKUN</div>
    <h1>Perangkat yang login</h1>
    <p>Periksa sesi aktif di akunmu. Cabut sesi yang tidak kamu kenali.</p>
    @forelse ($sessions as $device)
        <article class="status" style="margin:10px 0">
            <strong>{{ $device['user_agent'] ?: 'Perangkat tidak diketahui' }}</strong><br>
            <small>{{ $device['ip'] ?: 'IP tidak tercatat' }} · {{ \Illuminate\Support\Carbon::parse($device['last_activity'])->translatedFormat('j M Y, H:i') }}{{ $device['current'] ? ' · Sesi ini' : '' }}</small>
            @unless ($device['current'])
                <form method="POST" action="{{ route('devices.destroy', $device['id']) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button secondary" style="margin-top:8px" type="submit">Cabut sesi</button>
                </form>
            @endunless
        </article>
    @empty
        <p>Belum ada sesi aktif tersimpan.</p>
    @endforelse
    <p class="footer"><a href="{{ route('dashboard') }}">Kembali ke dashboard</a></p>
@endsection
