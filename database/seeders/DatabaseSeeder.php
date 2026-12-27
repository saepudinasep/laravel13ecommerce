<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductSync;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = env('DEMO_PASSWORD') ?: Str::password(14, symbols: false);

        foreach ([['admin@demo.test', 'Demo Admin', 'ADM', '081200000001'], ['staff@demo.test', 'Demo Staff', 'STF', '081200000002']] as [$email, $name, $role, $mobile]) {
            if (! User::where('email', $email)->exists()) {
                User::forceCreate(['email' => $email, 'name' => $name, 'utype' => $role, 'mobile' => $mobile, 'password' => bcrypt($password), 'email_verified_at' => now()]);
                $this->command?->warn("Akun {$email} dibuat, password: {$password}");
            }
        }

        $category = fn(string $name, ?int $parent = null) => Category::where('slug', Str::slug($name))->orWhere('name', $name)->first()
            ?? Category::forceCreate(['name' => $name, 'slug' => Str::slug($name), 'parent_id' => $parent]);

        $root = $category('Sports & Outdoor')->id;

        $groups = [
            'Sports Equipment' => ['Football', 'Basketball', 'Badminton', 'Volleyball'],
            'Cycling' => ['Mountain Bike', 'Road Bike', 'Cycling Accessories'],
            'Fitness & Gym' => ['Dumbbells', 'Treadmill', 'Resistance Bands', 'Yoga'],
            'Camping & Hiking' => ['Tent', 'Backpack', 'Sleeping Bag', 'Hiking Accessories'],
            'Sportswear' => ['Jersey', 'Running Shoes', 'Training Apparel'],
        ];

        foreach ($groups as $group => $children) {
            $parent = $category($group, $root)->id;
            foreach ($children as $child) {
                $category($child, $parent);
            }
        }

        foreach (['Adidas', 'Puma', 'Nike', 'Decathlon', 'Eiger', 'The North Face', 'Under Armour', 'New Balance', 'Garmin'] as $brandName) {
            if (! Brand::where('slug', Str::slug($brandName))->exists()) {
                Brand::forceCreate(['name' => $brandName, 'slug' => Str::slug($brandName)]);
            }
        }

        // [nama, kategori, brand, sku, harga, diskon, berat, ukuran]
        $products = [
            ['Sepatu Lari AirStride', 'Fitness & Gym', 'Adidas', 'SPT-RUN-001', 1200000, 999000, 800, ['40', '41', '42']],
            ['Kaos Training DryFit', 'Fitness & Gym', 'Puma', 'KAOS-TRN-001', 250000, 199000, 200, ['M', 'L', 'XL']],
            ['Bola Futsal Control', 'Football', 'Adidas', 'BOLA-FTS-001', 300000, null, 500, []],
            ['Raket Badminton Carbon', 'Badminton', 'Decathlon', 'RKT-BDM-001', 450000, 399000, 300, []],
            ['Sepeda Gunung Trail 27.5', 'Mountain Bike', 'Decathlon', 'SPD-MTB-001', 4500000, null, 15000, ['M', 'L']],
            ['Dumbbell Set 10 kg', 'Dumbbells', 'Decathlon', 'DMB-SET-001', 500000, null, 10500, []],
            ['Tenda Dome 2 Orang', 'Tent', 'Decathlon', 'TND-DOM-001', 650000, 575000, 3000, []],
            ['Tas Hiking 40L', 'Backpack', 'Decathlon', 'TAS-HKG-001', 550000, null, 1100, []],
        ];

        foreach ($products as [$name, $categoryName, $brandName, $sku, $price, $sale, $weight, $sizes]) {
            if (Product::where('SKU', $sku)->orWhere('slug', Str::slug($name))->exists()) {
                continue;
            }

            $brand = Brand::where('name', $brandName)->first()
                ?? Brand::forceCreate(['name' => $brandName, 'slug' => Str::slug($brandName)]);

            $product = Product::forceCreate([
                'name' => $name,
                'slug' => Str::slug($name),
                'short_description' => "{$name} untuk aktivitas olahraga Anda.",
                'description' => "Produk demo: {$name}.",
                'regular_price' => $price,
                'sale_price' => $sale,
                'SKU' => $sku,
                'quantity' => 20,
                'weight' => $weight,
                'featured' => true,
                'category_id' => $category($categoryName, $root)->id,
                'brand_id' => $brand->id,
            ]);

            app(ProductSync::class)->sync($product);

            if ($sizes) {
                // Ukuran pertama dipakai varian default
                $product->variants()->where('is_default', true)->first()->update(['size' => $sizes[0]]);

                foreach (array_slice($sizes, 1) as $size) {
                    $product->variants()->create([
                        'sku' => "{$sku}-{$size}",
                        'size' => $size,
                        'regular_price' => $price,
                        'sale_price' => $sale,
                        'quantity' => 8,
                        'weight' => $weight,
                    ]);
                }
            }
        }
    }
}
