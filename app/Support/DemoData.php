<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The demo catalogue: companies, products and quotations that make the site
 * look like a working showroom. Every row it writes carries is_demo = true,
 * so purge() removes exactly what it created and nothing else.
 */
class DemoData
{
    /** Credible customer names for a furniture supplier's books. */
    private const COMPANIES = [
        ['مجموعة نهر الخير للمقاولات', 'نهر الخير', 'مقاولات'],
        ['مكتب الميزان للاستشارات الهندسية', 'الميزان', 'استشارات هندسية'],
        ['فندق لؤلؤة الخليج', 'لؤلؤة الخليج', 'ضيافة'],
        ['مستشفى الرحمة التخصصي', 'الرحمة', 'رعاية صحية'],
        ['بنك الواحة التجاري', 'الواحة', 'خدمات مالية'],
        ['مدارس رواد الغد الدولية', 'رواد الغد', 'تعليم'],
        ['أكاديمية وادي العلوم', 'وادي العلوم', 'تعليم جامعي'],
        ['شركة الطريق السريع للنقل', 'الطريق السريع', 'لوجستيات'],
        ['مول الواحة بلازا', 'الواحة بلازا', 'تجارة تجزئة'],
        ['شركة وادي الطعام', 'وادي الطعام', 'صناعات غذائية'],
        ['مكتب الميزان للمحاسبة', 'الميزان للمحاسبة', 'محاسبة'],
        ['مركز الشفاء للأشعة', 'الشفاء', 'رعاية صحية'],
    ];

    private const CATEGORIES = [
        ['كراسي', 'Chairs', 'chairs'],
        ['مكاتب', 'Desks', 'desks'],
        ['طاولات', 'Tables', 'tables'],
        ['دواليب ووحدات تخزين', 'Storage', 'storage'],
        ['كنب واستقبال', 'Soft seating', 'soft-seating'],
        ['غرف اجتماعات', 'Meeting rooms', 'meeting-rooms'],
    ];

    private const BRANDS = ['MOBLICA', 'ALFA WOOD', 'DURAFORM', 'NORDEX', 'CASA LINE', 'ELITE OFFICE'];

    private const WOODS = ['زان', 'بلوط', 'MDF', 'كونتر', 'أرو', 'موسكي'];

    /** Products per category: [Arabic name, English name, base price]. */
    private const PRODUCTS = [
        'chairs' => [
            ['كرسي مدير تنفيذي', 'Executive chair', 4500],
            ['كرسي موظفين شبكي', 'Mesh task chair', 1800],
            ['كرسي انتظار معدني', 'Steel waiting chair', 950],
            ['كرسي اجتماعات جلد', 'Leather meeting chair', 2400],
            ['كرسي استقبال خشبي', 'Wooden reception chair', 1600],
            ['كرسي طالب', 'Student chair', 700],
            ['كرسي كافيتريا', 'Cafeteria chair', 620],
        ],
        'desks' => [
            ['مكتب مدير 180', 'Manager desk 180', 8500],
            ['مكتب موظف 120', 'Staff desk 120', 3200],
            ['مكتب استقبال منحني', 'Curved reception desk', 12500],
            ['مكتب عمل مشترك', 'Bench workstation', 5200],
            ['مكتب طالب', 'Study desk', 1400],
        ],
        'tables' => [
            ['طاولة اجتماعات 240 سم', 'Meeting table 240', 18500],
            ['طاولة اجتماعات 120 سم', 'Meeting table 120', 7500],
            ['طاولة قهوة', 'Coffee table', 1900],
            ['طاولة طعام 8 أفراد', 'Dining table for 8', 9800],
            ['طاولة تدريب قابلة للطي', 'Folding training table', 2100],
        ],
        'storage' => [
            ['خزانة ملفات معدنية', 'Steel filing cabinet', 3900],
            ['دولاب ملابس 3 ضلفة', 'Wardrobe 3 doors', 5600],
            ['وحدة أرفف مكتبية', 'Office shelving unit', 2800],
            ['خزانة أرشيف عالية', 'Tall archive cabinet', 4400],
        ],
        'soft-seating' => [
            ['طقم أثاث استقبال (درعات)', 'Reception sofa set', 20000],
            ['كنبة انتظار 3 مقاعد', 'Three seat waiting sofa', 11500],
            ['فوتيه استقبال', 'Lounge armchair', 4800],
        ],
        'meeting-rooms' => [
            ['طقم غرفة اجتماعات كامل', 'Complete meeting room set', 46000],
            ['منصة عرض خشبية', 'Wooden podium', 3800],
            ['ستارة عزل صوتي', 'Acoustic room divider', 6400],
        ],
    ];

    /** @return array<string,int> what was created */
    public static function seed(): array
    {
        mt_srand(20261212);

        $created = ['companies' => 0, 'categories' => 0, 'products' => 0, 'quotations' => 0];

        $categories = [];
        foreach (self::CATEGORIES as [$name, $nameEn, $slug]) {
            $category = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'name_en' => $nameEn, 'status' => true]
            );
            if ($category->wasRecentlyCreated) {
                $category->is_demo = true;
                $category->save();
                $created['categories']++;
            }
            $categories[$slug] = $category;
        }

        $companies = [];
        foreach (self::COMPANIES as $i => [$name, $dba, $industry]) {
            $company = Company::create([
                'name' => $name,
                'dba' => $dba,
                'industry' => $industry,
                'address' => 'شارع ' . (10 + $i) . '، المعادي',
                'city' => $i % 2 === 0 ? 'القاهرة' : 'الجيزة',
                'state' => $i % 2 === 0 ? 'القاهرة' : 'الجيزة',
                'postal_code' => '11' . str_pad((string) (400 + $i), 3, '0', STR_PAD_LEFT),
                'contact_name' => 'مسؤول المشتريات',
                'contact_email' => 'purchasing' . ($i + 1) . '@example.com',
                'contact_phone' => '0100' . str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
            ]);
            $company->is_demo = true;
            $company->save();
            $companies[] = $company;
            $created['companies']++;
        }

        $products = [];
        $sku = 1;
        foreach (self::PRODUCTS as $slug => $rows) {
            foreach ($rows as [$name, $nameEn, $price]) {
                $product = Product::create([
                    'name' => $name,
                    'name_en' => $nameEn,
                    'sku' => 'DEMO-' . str_pad((string) $sku, 4, '0', STR_PAD_LEFT),
                    'category_id' => $categories[$slug]->id,
                    'brand' => self::BRANDS[($sku - 1) % count(self::BRANDS)],
                    'wood_type' => self::WOODS[($sku + 1) % count(self::WOODS)],
                    'price' => $price,
                    'stock_quantity' => mt_rand(0, 60),
                    'is_active' => true,
                    'description' => 'تصنيع محلي بضمان سنة على الهيكل.',
                ]);
                $product->is_demo = true;
                $product->save();
                $products[] = $product;
                $created['products']++;
                $sku++;
            }
        }

        $statuses = array_merge(
            array_fill(0, 34, 'accepted'),
            array_fill(0, 13, 'sent'),
            array_fill(0, 9, 'rejected'),
            array_fill(0, 8, 'draft')
        );
        shuffle($statuses);

        $number = 1;
        foreach ($statuses as $status) {
            $company = $companies[mt_rand(0, count($companies) - 1)];
            $issued = Carbon::now()->subDays(mt_rand(0, 170))->startOfDay();

            $lines = [];
            $subtotal = 0.0;
            $lineCount = mt_rand(1, 4);
            $picked = (array) array_rand($products, min($lineCount, count($products)));
            foreach ($picked as $index) {
                $product = $products[$index];
                $qty = mt_rand(1, 12);
                $unit = (float) $product->price;
                $lineTotal = $qty * $unit;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'unit' => $unit,
                    'total' => $lineTotal,
                ];
            }

            $discount = mt_rand(0, 3) === 0 ? round($subtotal * 0.05, 2) : 0.0;
            $vatRate = 14;
            $vat = round(($subtotal - $discount) * $vatRate / 100, 2);

            $quotation = Quotation::create([
                'quotation_number' => 'DEMO-' . str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'company_id' => $company->id,
                'project_name' => 'توريد أثاث - ' . $company->dba,
                'issue_date' => $issued->toDateString(),
                'validity_days' => 30,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'vat_rate' => $vatRate,
                'vat_amount' => $vat,
                'total' => $subtotal - $discount + $vat,
                'currency' => 'EGP',
                'status' => $status,
            ]);
            $quotation->is_demo = true;
            $quotation->save();

            foreach ($lines as $order => $line) {
                DB::table('quotation_items')->insert([
                    'quotation_id' => $quotation->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'description' => $line['product']->description,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['unit'],
                    'line_total' => $line['total'],
                    'sort_order' => $order,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $created['quotations']++;
            $number++;
        }

        return $created;
    }

    /** @return array<string,int> what was removed */
    public static function purge(): array
    {
        $quotationIds = Quotation::where('is_demo', true)->pluck('id');

        DB::table('quotation_items')->whereIn('quotation_id', $quotationIds)->delete();

        return [
            'quotations' => Quotation::whereIn('id', $quotationIds)->delete(),
            'products' => Product::where('is_demo', true)->delete(),
            'companies' => Company::where('is_demo', true)->delete(),
            'categories' => Category::where('is_demo', true)->delete(),
        ];
    }

    /** @return array<string,int> */
    public static function counts(): array
    {
        return [
            'quotations' => Quotation::where('is_demo', true)->count(),
            'products' => Product::where('is_demo', true)->count(),
            'companies' => Company::where('is_demo', true)->count(),
        ];
    }
}
