<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CatalogueSeeder extends Seeder
{
    /** Categories shown on the site: chairs, desks, meeting tables, reception, storage. */
    private const CATEGORIES = [
        ['slug' => 'chairs', 'name' => 'كراسي مكتبية', 'name_en' => 'Office Chairs'],
        ['slug' => 'desks', 'name' => 'مكاتب عمل', 'name_en' => 'Work Desks'],
        ['slug' => 'meeting-tables', 'name' => 'طاولات اجتماعات', 'name_en' => 'Meeting Tables'],
        ['slug' => 'reception', 'name' => 'استقبال', 'name_en' => 'Reception'],
        ['slug' => 'storage', 'name' => 'وحدات تخزين', 'name_en' => 'Storage'],
    ];

    /** Real DEMORA catalogue. The first three carry the names, specs and prices of quotation Q-2026-0157. */
    private const PRODUCTS = [
        [
            'sku' => 'DEM-DESK-001', 'category' => 'desks', 'wood_type' => 'MDF',
            'name' => 'مكتب مدير تنفيذي', 'name_en' => 'Executive Desk',
            'price' => 12000, 'stock' => 8, 'width' => 180, 'depth' => 80, 'height' => 76,
            'material' => 'خشب MDF عالي الجودة', 'finish' => 'سطح ملامين عالي التحمل',
            'description' => "خشب MDF عالي الجودة\nمع سطح ملامين عالي التحمل\nمقاسات: 180 × 80 سم\nوحدة أدراج جانبية وحواف PVC",
            'image' => 'executive-desk.jpg',
        ],
        [
            'sku' => 'DEM-CHAIR-002', 'category' => 'chairs', 'wood_type' => null,
            'name' => 'كرسي موظفين مريح', 'name_en' => 'Comfortable Staff Chair',
            'price' => 4000, 'stock' => 42, 'width' => 60, 'depth' => 60, 'height' => 100,
            'material' => 'شبك تهوية وظهر بلاستيك مقوى', 'finish' => 'قاعدة معدنية كروم',
            'description' => "ظهر شبك بتهوية ممتازة\nمع قاعدة معدنية قوية\nارتفاع قابل للتعديل 45 - 55 سم\nمقاسات: 60 × 60 × 100 سم",
            'image' => 'staff-chair.jpg',
        ],
        [
            'sku' => 'DEM-TABLE-003', 'category' => 'meeting-tables', 'wood_type' => 'MDF',
            'name' => 'طاولة اجتماعات', 'name_en' => 'Meeting Table 120 × 120',
            'price' => 15000, 'stock' => 5, 'width' => 120, 'depth' => 120, 'height' => 75,
            'material' => 'سطح MDF ملامين', 'finish' => 'قاعدة معدنية',
            'description' => "مقاس 120 × 120 سم\nمع قاعدة معدنية\nتسع 6 أفراد",
            'image' => 'meeting-table.jpg',
        ],
        [
            'sku' => 'DEM-CH-102', 'category' => 'chairs', 'wood_type' => null,
            'name' => 'كرسي مدير شبك عالي الظهر', 'name_en' => 'High-Back Mesh Manager Chair',
            'price' => 5500, 'stock' => 17, 'width' => 68, 'depth' => 68, 'height' => 122,
            'material' => 'شبك عالي الكثافة وهيكل ألمنيوم', 'finish' => 'قاعدة ألمنيوم بخمس عجلات',
            'description' => "ظهر شبك عالي مع مسند رأس\nقاعدة ألمنيوم بخمس عجلات\nمساند ذراعين قابلة للتعديل\nمقاسات: 68 × 68 × 122 سم",
            'image' => 'manager-chair.jpg',
        ],
        [
            'sku' => 'DEM-CH-103', 'category' => 'chairs', 'wood_type' => null,
            'name' => 'كرسي انتظار مبطن', 'name_en' => 'Upholstered Visitor Chair',
            'price' => 1600, 'stock' => 60, 'width' => 55, 'depth' => 55, 'height' => 85,
            'material' => 'قماش مبطن وهيكل معدني', 'finish' => 'دهان إلكتروستاتيك',
            'description' => "تنجيد قماش مقاوم للبقع\nهيكل معدني مطلي\nمقاسات: 55 × 55 × 85 سم",
            'image' => null,
        ],
        [
            'sku' => 'DEM-DK-102', 'category' => 'desks', 'wood_type' => 'MDF',
            'name' => 'مكتب موظف 120 سم', 'name_en' => 'Staff Desk 120 cm',
            'price' => 4500, 'stock' => 25, 'width' => 120, 'depth' => 60, 'height' => 75,
            'material' => 'خشب MDF ملامين', 'finish' => 'حواف PVC',
            'description' => "مقاسات: 120 × 60 × 75 سم\nسطح ملامين مقاوم للخدش\nفتحة تنظيم كابلات",
            'image' => null,
        ],
        [
            'sku' => 'DEM-DK-103', 'category' => 'desks', 'wood_type' => 'HPL',
            'name' => 'نظام مكاتب 4 مقاعد', 'name_en' => '4-Person Workstation',
            'price' => 19500, 'stock' => 3, 'width' => 240, 'depth' => 120, 'height' => 75,
            'material' => 'ألواح HPL وقواطع أكريليك', 'finish' => 'إطار معدني مطلي',
            'description' => "أربعة مقاعد بقواطع خصوصية\nمقاسات إجمالية: 240 × 120 × 75 سم\nإطار معدني ومسار كابلات مركزي",
            'image' => null,
        ],
        [
            'sku' => 'DEM-MT-104', 'category' => 'meeting-tables', 'wood_type' => 'زان',
            'name' => 'طاولة اجتماعات 240 سم', 'name_en' => 'Boardroom Table 240 cm',
            'price' => 18500, 'stock' => 4, 'width' => 240, 'depth' => 120, 'height' => 75,
            'material' => 'قشرة خشب زان', 'finish' => 'ورنيش بولي يوريثان',
            'description' => "مقاسات: 240 × 120 × 75 سم\nقشرة خشب زان طبيعي\nتسع 8 إلى 10 أفراد",
            'image' => null,
        ],
        [
            'sku' => 'DEM-RC-105', 'category' => 'reception', 'wood_type' => 'MDF',
            'name' => 'مكتب استقبال', 'name_en' => 'Reception Desk',
            'price' => 11000, 'stock' => 2, 'width' => 200, 'depth' => 70, 'height' => 105,
            'material' => 'خشب MDF وواجهة أكريليك', 'finish' => 'لامينيت عالي الضغط',
            'description' => "مقاسات: 200 × 70 × 105 سم\nواجهة أكريليك مضيئة\nوحدة أدراج داخلية",
            'image' => null,
        ],
        [
            'sku' => 'DEM-ST-106', 'category' => 'storage', 'wood_type' => null,
            'name' => 'خزانة ملفات معدنية', 'name_en' => 'Steel Filing Cabinet',
            'price' => 3900, 'stock' => 14, 'width' => 90, 'depth' => 45, 'height' => 180,
            'material' => 'صاج مجلفن 0.7 مم', 'finish' => 'دهان بودرة',
            'description' => "أربعة أدراج بأقفال\nمقاسات: 90 × 45 × 180 سم\nصاج مجلفن 0.7 مم بدهان بودرة",
            'image' => null,
        ],
        // The six items from Mohamed's own MATRIX SPORTS CLUB quotation, with his wording.
        [
            'sku' => 'DEM-CH-107', 'category' => 'chairs', 'wood_type' => null,
            'name' => 'كرسي انتظار مدير (مربعات)', 'name_en' => 'Manager Waiting Chair (Square)',
            'price' => 1800, 'stock' => 12, 'width' => null, 'depth' => null, 'height' => null,
            'material' => 'فوم وجلد مستورد', 'finish' => 'شاسيه معدني بأربع أرجل',
            'description' => "القاعدة والظهر مصنوعان من الفوم\nمكسوان بالجلد المستورد\nمثبتان على شاسيه معدني مزود بأربع أرجل",
            'image' => 'waiting-chair-manager.png',
        ],
        [
            'sku' => 'DEM-RC-108', 'category' => 'reception', 'wood_type' => null,
            'name' => 'طقم أنتريه استقبال (مربعات)', 'name_en' => 'Reception Sofa Set (Square)',
            'price' => 15000, 'stock' => 4, 'width' => null, 'depth' => null, 'height' => null,
            'material' => 'تنجيد عالي الكثافة', 'finish' => 'قماش تنجيد',
            'description' => "يتكون من كنبة وكرسيين فوتيه\nالتنجيد عالي الكثافة",
            'image' => 'reception-set-square.png',
        ],
        [
            'sku' => 'DEM-RC-109', 'category' => 'reception', 'wood_type' => null,
            'name' => 'طقم أنتريه استقبال', 'name_en' => 'Reception Sofa Set',
            'price' => 20000, 'stock' => 4, 'width' => null, 'depth' => null, 'height' => null,
            'material' => 'جلد مستورد وفيبر', 'finish' => 'تنجيد عالي الكثافة',
            'description' => "يتكون من كنبة بثلاثة مقاعد وكرسيين فوتيه\nكل كرسي مزود بمساند ذراع من الفيبر المريح\nمكسوة بالجلد المستورد\nمزود بتنجيد عالي الكثافة وقاعدة مريحة",
            'image' => 'reception-set.png',
        ],
        [
            'sku' => 'DEM-DESK-110', 'category' => 'desks', 'wood_type' => 'MDF',
            'name' => 'مكتب مدير', 'name_en' => 'Manager Desk',
            'price' => 10000, 'stock' => 6, 'width' => 180, 'depth' => 70, 'height' => 76,
            'material' => 'خشب MDF عالي الجودة', 'finish' => 'سطح MDF',
            'description' => "خشب MDF عالي الجودة\nمقاس: 180 × 70 سم\nسايد جانبي بمقاس 120 × 40 سم\nالسايد يتكون من 3 أدراج بكالون مركزي لقفلها وضلفة تخزين ورف",
            'image' => 'manager-desk.png',
        ],
        [
            'sku' => 'DEM-CH-111', 'category' => 'chairs', 'wood_type' => null,
            'name' => 'كرسي مدير', 'name_en' => 'Manager Chair',
            'price' => 4500, 'stock' => 10, 'width' => null, 'depth' => null, 'height' => null,
            'material' => 'شبك طبي (Mesh) ونجمة معدنية', 'finish' => 'باكام هيدروليكي وعجلات',
            'description' => "القاعدة والظهر مصنوعان من الشبك الطبي (Mesh)\nداعم قطني ثابت ومسند رأس ثابت\nمساند ذراع متحركة\nماكينة بذراعين تميل الظهر حتى وضعية الشازلونج بزاوية 180 درجة\nباكام هيدروليكي للتحكم في الارتفاع\nنجمة معدنية مزودة بعجلات",
            'image' => 'manager-chair-mesh.png',
        ],
        [
            'sku' => 'DEM-TABLE-112', 'category' => 'meeting-tables', 'wood_type' => 'MDF',
            'name' => 'طاولة ضيافة', 'name_en' => 'Hospitality Table',
            'price' => 750, 'stock' => 15, 'width' => 60, 'depth' => 45, 'height' => 75,
            'material' => 'خشب MDF عالي الجودة', 'finish' => 'سطح MDF',
            'description' => "مقاس: 60 × 45 سم\nمصنوعة من خشب MDF عالي الجودة",
            'image' => 'hospitality-table.png',
        ],
    ];

    public function run(): void
    {
        $categories = [];
        foreach (self::CATEGORIES as $row) {
            $categories[$row['slug']] = Category::firstOrCreate(
                ['slug' => $row['slug']],
                ['name' => $row['name'], 'name_en' => $row['name_en'], 'status' => true]
            );
        }

        foreach (self::PRODUCTS as $row) {
            $product = Product::firstOrCreate(
                ['sku' => $row['sku']],
                [
                    'name' => $row['name'],
                    'price' => $row['price'],
                    'description' => $row['description'],
                    'stock_quantity' => $row['stock'],
                    'is_active' => true,
                ]
            );

            $product->fill([
                'name' => $row['name'],
                'name_en' => $row['name_en'],
                'category_id' => $categories[$row['category']]->id,
                'category' => $categories[$row['category']]->name,
                'price' => $row['price'],
                'currency' => 'EGP',
                'tax_rate' => 14,
                'stock_quantity' => $row['stock'],
                'width' => $row['width'],
                'depth' => $row['depth'],
                'height' => $row['height'],
                'material' => $row['material'],
                'finish' => $row['finish'],
                'wood_type' => $row['wood_type'],
                'description' => $row['description'],
                'is_active' => true,
            ]);

            // A product with no clean photo of the item itself ships without a photo
            // rather than with a room shot that reads as the wrong product.
            if (! $row['image']) {
                $product->image_path = null;
                $product->save();

                continue;
            }

            $path = 'products/'.$row['image'];
            // Storage on the free plan is wiped on every deploy, so the photo is written
            // back on every boot; the seeded files are small and this keeps the catalogue
            // correct even after a corrected photo ships.
            $source = database_path('seeders/catalogue-images/'.$row['image']);
            if (is_file($source)) {
                Storage::disk('public')->put($path, file_get_contents($source));
            }
            $product->image_path = $path;
            $product->save();
        }
    }
}
