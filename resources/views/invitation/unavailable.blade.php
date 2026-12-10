<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $reason === 'suspended' ? 'Undangan tidak dapat diakses' : 'Undangan belum tersedia' }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            display: flex;
            min-height: 100vh;
            margin: 0;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f7f5ef;
            color: #2b2f2a;
            font-family: "Jost", "Segoe UI", system-ui, sans-serif;
            line-height: 1.6;
        }
        main {
            width: min(440px, 100%);
            padding: 40px 28px;
            border: 1px solid #dfd8c8;
            border-radius: 18px;
            background: #fff;
            text-align: center;
            box-shadow: 0 24px 60px rgba(43, 47, 42, .08);
        }
        .mark { margin: 0 0 18px; color: #b08d4a; font-size: 11px; font-weight: 600; letter-spacing: .32em; text-transform: uppercase; }
        h1 { margin: 0 0 14px; font-family: "Cormorant Garamond", Georgia, serif; font-size: clamp(1.8rem, 7vw, 2.4rem); font-weight: 600; }
        p { margin: 0; color: #5f6a5c; }
        a { display: inline-block; margin-top: 24px; color: #44603f; font-weight: 600; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <main>
        <p class="mark">Undangan Digital</p>
        @if ($reason === 'suspended')
            <h1>Undangan tidak dapat diakses</h1>
            <p>Undangan ini sedang tidak tersedia untuk umum. Silakan hubungi mempelai bila Anda memerlukan bantuan.</p>
        @elseif ($reason === 'unknown')
            <h1>Undangan tidak ditemukan</h1>
            <p>Periksa kembali tautan yang Anda terima. Alamat undangan mungkin salah atau sudah tidak berlaku.</p>
        @else
            <h1>Undangan belum tersedia</h1>
            <p>Undangan ini belum diterbitkan oleh pemiliknya. Silakan coba lagi beberapa saat lagi.</p>
        @endif
        <a href="{{ url('/') }}">Kembali ke halaman utama</a>
    </main>
</body>
</html>
