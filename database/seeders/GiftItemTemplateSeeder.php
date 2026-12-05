<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftItemTemplateSeeder extends Seeder
{
    private const ITEMS = [
        ['Mukena', 'https://s.shopee.co.id/20rSqHEgLI', 194000, 'Perangkat Alat Solat'],
        ['Al-Quran', 'https://s.shopee.co.id/1LbhPeYgNv', 70500, 'Perangkat Alat Solat'],
        ['Sajadah Couple', 'https://s.shopee.co.id/1Vv7cPdr6L', 233000, 'Perangkat Alat Solat'],
        ['Tasbih Digital', 'https://s.shopee.co.id/5fkga0uTYJ', 99800, 'Perangkat Alat Solat'],
        ['Cushion', 'https://s.shopee.co.id/4qBaJtzNry', 175700, 'Make Up & Skin Care'],
        ['Cream Blush', 'https://s.shopee.co.id/6fdEVInCH3', 29000, 'Make Up & Skin Care'],
        ['Lipmatte', 'https://s.shopee.co.id/3qJ389RhtO', 79000, 'Make Up & Skin Care'],
        ['Liptint', 'https://s.shopee.co.id/6Agxv6gPSl', 75400, 'Make Up & Skin Care'],
        ['Loose Powder', 'https://s.shopee.co.id/5AoQjIag6B', 73200, 'Make Up & Skin Care'],
        ['Mascara', 'https://s.shopee.co.id/3B3MLfXncf', 66700, 'Make Up & Skin Care'],
        ['Eyebrow', 'https://s.shopee.co.id/9paGHxu4sE', 61300, 'Make Up & Skin Care'],
        ['Eyeliner', 'https://s.shopee.co.id/2LUFMDH4vB', 34900, 'Make Up & Skin Care'],
        ['Micellar Water', 'https://s.shopee.co.id/5AoQjSjHwO', 44500, 'Make Up & Skin Care'],
        ['Facial Wash', 'https://s.shopee.co.id/7VCLVnDsjy', 53800, 'Make Up & Skin Care'],
        ['Moisturizer', 'https://s.shopee.co.id/4LFNdWba53', 201600, 'Make Up & Skin Care'],
        ['Sunscreen', 'https://s.shopee.co.id/qfRZboqRG', 162800, 'Make Up & Skin Care'],
        ['Serum', 'https://s.shopee.co.id/9UxPtZcpu0', 95400, 'Make Up & Skin Care'],
        ['Night Cream', 'https://s.shopee.co.id/5L7qvxZ3wx', 115600, 'Make Up & Skin Care'],
        ['Sabun Mandi', 'https://s.shopee.co.id/9UxPuAN8MT', 195000, 'Peralatan Mandi'],
        ['Shampo', 'https://s.shopee.co.id/8fOIufURq3', 195000, 'Peralatan Mandi'],
        ['Sikat Gigi', 'https://s.shopee.co.id/3qJ39qtPfI', 67000, 'Peralatan Mandi'],
        ['Body Lotion', 'https://s.shopee.co.id/1gEYaFnZCc', 40700, 'Peralatan Mandi'],
        ['Body Scrub', 'https://s.shopee.co.id/7AZV8GMOGr', 54100, 'Peralatan Mandi'],
        ['Body Serum', 'https://s.shopee.co.id/AKWWu2uRDH', 65300, 'Peralatan Mandi'],
        ['Sisir (Wet Brush)', 'https://s.shopee.co.id/3VgCleOO3F', 77600, 'Peralatan Mandi'],
        ['Handuk Couple', 'https://s.shopee.co.id/4VYjxZjmdo', 296000, 'Peralatan Mandi'],
        ['Bra', 'https://s.shopee.co.id/3LMmZu1Bqe', 152500, 'Pakaian Dalam'],
        ['Celana Dalam', 'https://s.shopee.co.id/7AZV8yZpLz', 72600, 'Pakaian Dalam'],
        ['Lingerie', 'https://s.shopee.co.id/4qBaMm2pIk', 133000, 'Pakaian Dalam'],
        ['Baju Tidur', 'https://s.shopee.co.id/3fzcyekjiK', 159300, 'Pakaian Dalam'],
        ['Gamis/Baju Couple', 'https://s.shopee.co.id/4qBaMpsTon', 388800, 'Pakaian Luar'],
        ['Hijab/Khimar', 'https://s.shopee.co.id/9AKZWqUzrc', 57000, 'Pakaian Luar'],
        ['Sepatu/Flat Shoes', 'https://s.shopee.co.id/1qXynVBlMJ', 116900, 'Pakaian Luar'],
        ['Dompet/Tas Kecil (Sling Bag)', 'https://s.shopee.co.id/6VJoM8BU5b', 149300, 'Pakaian Luar'],
        ['Setelan Kebaya Muslimah', 'https://s.shopee.co.id/8KlRjvEBHi', 108200, 'Pakaian Luar'],
        ['Seprai Bed Cover', 'https://s.shopee.co.id/7ppBwglZM5', 346100, 'Kebutuhan Lain'],
        ['Box Seserahan (10 Kotak)', 'https://s.shopee.co.id/30jwC1TiqK', 37900, 'Kebutuhan Lain'],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $sortOrder => [$name, $purchaseUrl, $price, $category]) {
            if (! DB::table('gift_item_templates')->where('name', $name)->exists()) {
                DB::table('gift_item_templates')->insert([
                    'id' => (string) Str::uuid(),
                    'name' => $name,
                    'purchase_url' => $purchaseUrl,
                    'price' => $price,
                    'category' => $category,
                    'sort_order' => $sortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
