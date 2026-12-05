<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Services\QuotationService;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationExportTest extends TestCase
{
    use RefreshDatabase;

    private function quotation(): \App\Models\Quotation
    {
        $this->seed(CatalogueSeeder::class);
        $this->actingAs(User::factory()->create());

        $company = Company::create([
            'name' => 'شركة تصدير',
            'contact_name' => 'أحمد',
            'contact_email' => 'a@example.com',
            'address' => 'مدينة نصر',
            'city' => 'القاهرة',
            'state' => 'القاهرة',
            'postal_code' => '11765',
        ]);

        $desk = Product::where('sku', 'DEM-DESK-001')->firstOrFail();

        return app(QuotationService::class)->create([
            'company_id' => $company->id,
            'issue_date' => now()->toDateString(),
            'validity_days' => 30,
            'discount' => 500,
            'vat_rate' => 14,
            'status' => 'sent',
            'items' => [[
                'product_id' => $desk->id,
                'product_name' => $desk->name,
                'specification' => $desk->description,
                'quantity' => 2,
                'unit_price' => 12000,
            ]],
        ]);
    }

    public function test_quotation_downloads_as_word(): void
    {
        $quotation = $this->quotation();

        $response = $this->get(route('admin.quotations.word', $quotation));

        $response->assertOk();
        $this->assertStringContainsString('wordprocessingml.document', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', (string) $response->getContent());
        $this->assertGreaterThan(5000, strlen((string) $response->getContent()));
    }

    public function test_quotation_downloads_as_powerpoint(): void
    {
        $quotation = $this->quotation();

        $response = $this->get(route('admin.quotations.powerpoint', $quotation));

        $response->assertOk();
        $this->assertStringContainsString('presentationml.presentation', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', (string) $response->getContent());
        $this->assertGreaterThan(3000, strlen((string) $response->getContent()));
    }
}
