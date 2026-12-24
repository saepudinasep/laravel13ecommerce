<?php

namespace App\Console\Commands;

use App\Models\Product;
// use Illuminate\Console\Attributes\Description;
// use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// #[Signature('app:backfill-variants')]
// #[Description('Command description')]
class BackfillVariants extends Command
{
    /**
     * Execute the console command.
     */
    protected $signature = 'variants:backfill';

    protected $description = 'Salin data produk lama ke varian default, galeri, dan pivot kategori';

    public function handle(): int
    {
        DB::transaction(function () {
            foreach (Product::lazyById() as $product) {
                // Produk yang sudah punya varian tidak ditimpa
                if (! $product->variants()->exists()) {
                    $product->variants()->create([
                        'sku' => $product->SKU,
                        'regular_price' => $product->regular_price,
                        'sale_price' => $product->sale_price,
                        'quantity' => $product->quantity,
                        'weight' => $product->weight,
                        'is_default' => true,
                    ]);
                }

                $paths = array_filter(array_map('trim', explode(',', (string) $product->images)));
                foreach (array_values($paths) as $order => $path) {
                    $product->galleryImages()->firstOrCreate(['path' => $path], ['sort_order' => $order]);
                }

                if ($product->category_id) {
                    $product->categories()->syncWithoutDetaching([$product->category_id]);
                }
            }
        });

        $this->info('Backfill selesai.');

        return self::SUCCESS;
    }
}
