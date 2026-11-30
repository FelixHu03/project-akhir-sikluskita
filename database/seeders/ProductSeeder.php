<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }
        DB::transaction(function (): void {
            $products = [
                [
                    'name' => 'Paving Block', 'category' => 'Building Materials',
                    'image' => 'assets/image/paving-block.webp',
                    'description' => 'Produk paving block yang memanfaatkan bahan plastik daur ulang.',
                    'detail' => 'Dikembangkan untuk memberikan nilai guna baru terhadap sampah plastik sebagai alternatif material konstruksi.',
                ],
                [
                    'name' => 'recycled plastic products', 'category' => 'Handicraft',
                    'image' => 'assets/image/piring.webp',
                    'description' => 'Piring kreatif yang dibuat menggunakan bahan bekas.',
                    'detail' => 'Produk kerajinan yang menggabungkan kreativitas, fungsi, dan pemanfaatan kembali material bekas.',
                ],
                [
                    'name' => 'Desk Organizer Tray', 'category' => 'Home & Living',
                    'image' => 'assets/image/wadah.webp',
                    'description' => 'Wadah untuk mengatur barang-barang di meja kerja yang dibuat dari material hasil daur ulang.',
                    'detail' => 'Dirancang untuk mendukung kegiatan berkebun sekaligus memperpanjang masa guna material bekas.',
                ],
            ];
            foreach ($products as $index => $attributes) {
                Product::create([...$attributes, 'price' => null, 'unit' => 'pcs', 'sort_order' => $index + 1, 'featured_position' => $index + 1, 'is_active' => true]);
            }
        });
    }
}
