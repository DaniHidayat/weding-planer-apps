<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftItemTemplateSeeder extends Seeder
{
    private const ITEMS = [
        ['Mukena', 'https://s.shopee.co.id/1W1Vw6QiWH', 194000, 'Perangkat Alat Solat'],
        ['Al-Quran', 'https://s.shopee.co.id/9V3nSqVoug', 70500, 'Perangkat Alat Solat'],
        ['Sajadah Couple', 'https://s.shopee.co.id/9KkNGZIAlQ', 233000, 'Perangkat Alat Solat'],
        ['Tasbih Digital', 'https://s.shopee.co.id/6q32I0HG2O', 99800, 'Perangkat Alat Solat'],
        ['Cushion', 'https://s.shopee.co.id/4qBaJtzNry', 175700, 'Make Up & Skin Care'],
        ['Cream Blush', 'https://s.shopee.co.id/60TvIhBKzM', 29000, 'Make Up & Skin Care'],
        ['Lipmatte', 'https://s.shopee.co.id/3VmaK8IwmD', 79000, 'Make Up & Skin Care'],
        ['Liptint', 'https://s.shopee.co.id/4fyXiJ5nAY', 75400, 'Make Up & Skin Care'],
        ['Loose Powder', 'https://s.shopee.co.id/6AnLV5l70j', 73200, 'Make Up & Skin Care'],
        ['Mascara', 'https://s.shopee.co.id/1BOfXvljw8', 66700, 'Make Up & Skin Care'],
        ['Eyebrow', 'https://s.shopee.co.id/60TvIqL2SW', 61300, 'Make Up & Skin Care'],
        ['Eyeliner', 'https://s.shopee.co.id/5fr4uGXOPd', 34900, 'Make Up & Skin Care'],
        ['Micellar Water', 'https://s.shopee.co.id/6AnLVD0qVj', 44500, 'Make Up & Skin Care'],
        ['Facial Wash', 'https://s.shopee.co.id/5VXei0yWI8', 53800, 'Make Up & Skin Care'],
        ['Moisturizer', 'https://s.shopee.co.id/AKcuSvRljd', 201600, 'Make Up & Skin Care'],
        ['Sunscreen', 'https://s.shopee.co.id/3g60WhyB4J', 162800, 'Make Up & Skin Care'],
        ['Serum', 'https://s.shopee.co.id/6fjc6Fn7Lq', 95400, 'Make Up & Skin Care'],
        ['Night Cream', 'https://s.shopee.co.id/5L7qvxZ3wx', 115600, 'Make Up & Skin Care'],
        ['Sabun Mandi', 'https://s.shopee.co.id/50bO7GeAuS', 195000, 'Peralatan Mandi'],
        ['Shampo', 'https://s.shopee.co.id/5VXeiDonfN', 195000, 'Peralatan Mandi'],
        ['Sikat Gigi', 'https://s.shopee.co.id/1W1Vwu7gkV', 67000, 'Peralatan Mandi'],
        ['Body Lotion', 'https://s.shopee.co.id/W8yl9nYQW', 40700, 'Peralatan Mandi'],
        ['Body Scrub', 'https://s.shopee.co.id/50bO7S8vgA', 54100, 'Peralatan Mandi'],
        ['Body Serum', 'https://s.shopee.co.id/9KkNHRVYbn', 65300, 'Peralatan Mandi'],
        ['Sisir (Wet Brush)', 'https://s.shopee.co.id/2gDTLDSpwQ', 77600, 'Peralatan Mandi'],
        ['Handuk Couple', 'https://s.shopee.co.id/2Lacwd2y6p', 296000, 'Peralatan Mandi'],
        ['Bra', 'https://s.shopee.co.id/2gDTLGonBG', 152500, 'Pakaian Dalam'],
        ['Celana Dalam', 'https://s.shopee.co.id/50bO7aAEcz', 72600, 'Pakaian Dalam'],
        ['Lingerie', 'https://s.shopee.co.id/9KkNHZN6Ku', 133000, 'Pakaian Dalam'],
        ['Baju Tidur', 'https://s.shopee.co.id/4LLhKPOpRQ', 159300, 'Pakaian Dalam'],
        ['Gamis/Baju Couple', 'https://s.shopee.co.id/80EzhAsBkQ', 388800, 'Pakaian Luar'],
        ['Hijab/Khimar', 'https://s.shopee.co.id/2qWtXhgJvp', 57000, 'Pakaian Luar'],
        ['Sepatu/Flat Shoes', 'https://s.shopee.co.id/4LLhKV0CTd', 116900, 'Pakaian Luar'],
        ['Dompet/Tas Kecil (Sling Bag)', 'https://s.shopee.co.id/6L6liCiuV8', 149300, 'Pakaian Luar'],
        ['Setelan Kebaya Muslimah', 'https://s.shopee.co.id/4Vf7WsBDZI', 108200, 'Pakaian Luar'],
        ['Seprai Bed Cover', 'https://s.shopee.co.id/9KkNHmj8qG', 346100, 'Kebutuhan Lain'],
        ['Box Seserahan (10 Kotak)', 'https://s.shopee.co.id/3VmaL6E1mR', 37900, 'Kebutuhan Lain'],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $sortOrder => [$name, $purchaseUrl, $price, $category]) {
            $values = [
                'purchase_url' => $purchaseUrl,
                'price' => $price,
                'category' => $category,
                'sort_order' => $sortOrder,
                'updated_at' => now(),
            ];

            // Data yang sudah ada diperbarui, yang belum ada ditambahkan.
            // Aman dijalankan berkali-kali tanpa menghapus data customer.
            if (DB::table('gift_item_templates')->where('name', $name)->exists()) {
                DB::table('gift_item_templates')->where('name', $name)->update($values);
            } else {
                DB::table('gift_item_templates')->insert($values + [
                    'id' => (string) Str::uuid(),
                    'name' => $name,
                    'created_at' => now(),
                ]);
            }
        }
    }
}
