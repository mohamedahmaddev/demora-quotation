<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Product;
use App\Services\QuotationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    /**
     * Demo company, products and one quotation matching the DEMORA
     * reference design, so the app can be tried immediately.
     */
    public function run(): void
    {
        $company = Company::firstOrCreate(
            ['name' => 'شركة النور للتجارة والمقاولات'],
            [
                'contact_name' => 'المهندس أحمد',
                'contact_email' => 'info@elnour.example.com',
                'address' => 'مدينة نصر',
                'city' => 'القاهرة',
                'state' => 'القاهرة',
                'postal_code' => '11765',
                'is_active' => true,
            ]
        );

        $products = [
            [
                'name' => 'مكتب مدير تنفيذي',
                'sku' => 'DEM-DESK-001',
                'price' => 12000,
                'description' => "خشب MDF عالي الجودة\nمع سطح ملامين عالي التحمل\nالعرض 180 سم والعمق 80 سم",
                'image' => 'executive-desk.png',
            ],
            [
                'name' => 'كرسي موظفين مريح',
                'sku' => 'DEM-CHAIR-002',
                'price' => 4000,
                'description' => "ظهر شبك بتهوية ممتازة\nمع قاعدة معدنية قوية",
                'image' => 'office-chair.png',
            ],
            [
                'name' => 'طاولة اجتماعات',
                'sku' => 'DEM-TABLE-003',
                'price' => 15000,
                'description' => "مقاس 120 × 120 سم\nمع قاعدة معدنية",
                'image' => 'meeting-table.png',
            ],
        ];

        $created = [];
        foreach ($products as $data) {
            $image = $data['image'];
            unset($data['image']);

            $product = Product::firstOrCreate(['sku' => $data['sku']], $data + [
                'currency' => 'EGP',
                'tax_rate' => 14,
                'stock_quantity' => 50,
                'is_active' => true,
            ]);

            if (! $product->image_path) {
                $source = database_path('seeders/demo-images/'.$image);
                if (file_exists($source)) {
                    $path = 'products/'.$image;
                    Storage::disk('public')->put($path, file_get_contents($source));
                    $product->update(['image_path' => $path]);
                }
            }

            $created[$product->sku] = $product;
        }

        if (\App\Models\Quotation::count() === 0) {
            app(QuotationService::class)->create([
                'company_id' => $company->id,
                'issue_date' => now()->format('Y-m-d'),
                'validity_days' => 30,
                'discount' => 2350,
                'vat_rate' => 14,
                'status' => 'sent',
                'items' => [
                    [
                        'product_id' => $created['DEM-DESK-001']->id,
                        'product_name' => $created['DEM-DESK-001']->name,
                        'specification' => $created['DEM-DESK-001']->description,
                        'quantity' => 1,
                        'unit_price' => 12000,
                    ],
                    [
                        'product_id' => $created['DEM-CHAIR-002']->id,
                        'product_name' => $created['DEM-CHAIR-002']->name,
                        'specification' => $created['DEM-CHAIR-002']->description,
                        'quantity' => 5,
                        'unit_price' => 4000,
                    ],
                    [
                        'product_id' => $created['DEM-TABLE-003']->id,
                        'product_name' => $created['DEM-TABLE-003']->name,
                        'specification' => $created['DEM-TABLE-003']->description,
                        'quantity' => 1,
                        'unit_price' => 15000,
                    ],
                ],
            ]);
        }
    }
}
