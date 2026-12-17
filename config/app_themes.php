<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pilihan warna aplikasi
    |--------------------------------------------------------------------------
    | "default" mempertahankan palet sage/krem yang lama, sedangkan "second"
    | memakai palet primary biru dengan aksen cyan dan oranye.
    */
    'default' => 'second',

    'themes' => [
        'default' => [
            'label' => 'Default (Sage)',
            'short_label' => 'Default',
            'description' => 'Palet sage dan krem hangat yang menjadi tampilan awal aplikasi.',
            'meta_color' => '#4B6654',
            'primary_label' => 'Primary (Sage)',
            'palette' => [
                'primary' => [
                    '50' => '#EDF2EB',
                    '100' => '#DDE8DB',
                    '300' => '#A7BA9B',
                    '500' => '#8A9A5B',
                    '600' => '#718B78',
                    '700' => '#4B6654',
                    '900' => '#25352E',
                ],
                'accent' => [
                    ['name' => 'Emas', 'hex' => '#C59C5B'],
                    ['name' => 'Rose', 'hex' => '#BC7C77'],
                ],
                'neutral' => [
                    ['name' => 'Background', 'hex' => '#FAF9F6'],
                    ['name' => 'Surface', 'hex' => '#FFFFFF'],
                    ['name' => 'Border', 'hex' => '#E9ECE5'],
                    ['name' => 'Teks sekunder', 'hex' => '#829087'],
                    ['name' => 'Teks utama', 'hex' => '#25352E'],
                ],
                'status' => [
                    ['name' => 'Sukses', 'hex' => '#16A34A'],
                    ['name' => 'Peringatan', 'hex' => '#D97706'],
                    ['name' => 'Error', 'hex' => '#DC2626'],
                    ['name' => 'Info', 'hex' => '#0284C7'],
                ],
            ],
            'css_variables' => [
                '--sage' => '#718b78',
                '--sage-dark' => '#4b6654',
                '--sage-light' => '#edf2eb',
                '--gold' => '#c59c5b',
                '--gold-light' => '#f8f1e4',
                '--rose' => '#bc7c77',
                '--rose-light' => '#f8eeec',
                '--blue' => '#7894a0',
                '--ink' => '#25352e',
                '--muted' => '#829087',
                '--line' => '#e9ece5',
                '--paper' => '#ffffff',
                '--canvas' => '#ffffff',
            ],
        ],

        'second' => [
            'label' => 'Second (Biru)',
            'short_label' => 'Second',
            'description' => 'Kombinasi palet primary biru dengan aksen cyan dan oranye.',
            'meta_color' => '#2563EB',
            'primary_label' => 'Primary (Biru)',
            'palette' => [
                'primary' => [
                    '50' => '#EFF6FF',
                    '100' => '#DBEAFE',
                    '300' => '#93C5FD',
                    '500' => '#3B82F6',
                    '600' => '#2563EB',
                    '700' => '#1D4ED8',
                    '900' => '#1E3A8A',
                ],
                'accent' => [
                    ['name' => 'Cyan', 'hex' => '#06B6D4'],
                    ['name' => 'Oranye', 'hex' => '#F97316'],
                ],
                'neutral' => [
                    ['name' => 'Background', 'hex' => '#F8FAFC'],
                    ['name' => 'Surface', 'hex' => '#FFFFFF'],
                    ['name' => 'Border', 'hex' => '#E2E8F0'],
                    ['name' => 'Teks sekunder', 'hex' => '#475569'],
                    ['name' => 'Teks utama', 'hex' => '#0F172A'],
                ],
                'status' => [
                    ['name' => 'Sukses', 'hex' => '#16A34A'],
                    ['name' => 'Peringatan', 'hex' => '#D97706'],
                    ['name' => 'Error', 'hex' => '#DC2626'],
                    ['name' => 'Info', 'hex' => '#0284C7'],
                ],
            ],
            'css_variables' => [
                '--sage' => '#2563eb',
                '--sage-dark' => '#1d4ed8',
                '--sage-light' => '#eff6ff',
                '--gold' => '#f97316',
                '--gold-light' => '#eff6ff',
                '--rose' => '#06b6d4',
                '--rose-light' => '#ecfeff',
                '--blue' => '#0284c7',
                '--ink' => '#0f172a',
                '--muted' => '#475569',
                '--line' => '#e2e8f0',
                '--paper' => '#ffffff',
                '--canvas' => '#ffffff',
                '--theme-bg' => '#ffffff',
            ],
        ],
    ],
];
