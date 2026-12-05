@props(['status'])
@php
    $labels = [
        'todo' => 'Belum',
        'in_progress' => 'Proses',
        'done' => 'Selesai',
        'candidate' => 'Kandidat',
        'negotiation' => 'Negosiasi',
        'fix' => 'Fix',
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'declined' => 'Tidak hadir',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'status-badge '.$status]) }}>{{ $labels[$status] ?? $status }}</span>
