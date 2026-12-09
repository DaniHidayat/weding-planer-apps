<h1>Terima kasih, {{ $name }}</h1>

<p>Kami sudah menerima permintaan demo untuk {{ $brandName }} dan akan membalas dalam 1×24 jam.</p>
<p>Jika ingin menghubungi kami lebih dulu, silakan gunakan email <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>@if($whatsappUrl) atau <a href="{{ $whatsappUrl }}">WhatsApp</a>@endif.</p>

<p>Salam,<br>{{ $contactName }}<br>Bismillah Nikah</p>
