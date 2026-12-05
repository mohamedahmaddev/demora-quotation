<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuilderPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_builder_pages_render(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/quotations/create')->assertOk();
        $this->get('/locale/ar')->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('لوحة التحكم', false);
        $this->get('/locale/en')->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard', false);

        $company = Company::create([
            'name' => 'شركة تجريبية',
            'contact_name' => 'أحمد',
            'contact_email' => 'a@example.com',
            'address' => 'مدينة نصر',
            'city' => 'القاهرة',
            'state' => 'القاهرة',
            'postal_code' => '11765',
        ]);

        $this->post(route('admin.quotations.store'), [
            'company_id' => $company->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 30,
            'discount' => 0,
            'vat_rate' => 14,
            'status' => 'draft',
            'items' => [
                ['product_id' => null, 'product_name' => 'بند تجريبي', 'specification' => null, 'quantity' => 1, 'unit_price' => 1000],
            ],
        ])->assertRedirect();

        $quotation = Quotation::firstOrFail();

        $this->get('/quotations/'.$quotation->id.'/edit')->assertOk();
        $this->get('/quotations/'.$quotation->id)->assertOk();
        $this->get('/quotations/'.$quotation->id.'/print')->assertOk();
        $this->get('/settings/site')->assertOk();
    }
}
