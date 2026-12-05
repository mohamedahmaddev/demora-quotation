<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Services\QuotationService;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_counts_accepted_quotations_only(): void
    {
        $this->seed(CatalogueSeeder::class);
        $this->actingAs(User::factory()->create());

        $company = Company::create([
            'name' => 'شركة تحليل',
            'contact_name' => 'أحمد',
            'contact_email' => 'a@example.com',
            'address' => 'مدينة نصر',
            'city' => 'القاهرة',
            'state' => 'القاهرة',
            'postal_code' => '11765',
        ]);

        $chair = Product::where('sku', 'DEM-CHAIR-002')->firstOrFail();

        $make = function (string $status, int $quantity) use ($company, $chair) {
            return app(QuotationService::class)->create([
                'company_id' => $company->id,
                'issue_date' => now()->toDateString(),
                'validity_days' => 30,
                'discount' => 0,
                'vat_rate' => 14,
                'status' => $status,
                'items' => [[
                    'product_id' => $chair->id,
                    'product_name' => $chair->name,
                    'specification' => 'ظهر شبك',
                    'quantity' => $quantity,
                    'unit_price' => 4000,
                ]],
            ]);
        };

        $make('accepted', 3);
        $make('sent', 10);

        $this->get('/analytics')
            ->assertOk()
            ->assertSee('كرسي موظفين مريح', false)
            ->assertSee('12,000', false)
            ->assertDontSee('40,000', false);

        $this->get('/locale/en')->assertRedirect();
        $this->get('/analytics')->assertOk()->assertSee('Analytics', false);
    }

    public function test_catalogue_products_carry_photos_and_specs(): void
    {
        $this->seed(CatalogueSeeder::class);

        $this->assertSame(16, Product::count());

        foreach (Product::all() as $product) {
            $this->assertNotNull($product->name_en, $product->sku.' is missing its English name');
            $this->assertNotNull($product->category_id, $product->sku.' is missing its category');
            $this->assertGreaterThan(0, (float) $product->price);
        }

        // Products only carry a photo when it is a clean shot of the item itself.
        $this->assertGreaterThanOrEqual(4, Product::whereNotNull('image_path')->count());
    }
}
