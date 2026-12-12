<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function company(): Company
    {
        return Company::create([
            'name' => 'شركة النور للتجارة والمقاولات',
            'contact_name' => 'أحمد',
            'contact_email' => 'a@example.com',
            'address' => 'مدينة نصر',
            'city' => 'القاهرة',
            'state' => 'القاهرة',
            'postal_code' => '11765',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.quotations.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_quotation_with_computed_totals_and_number(): void
    {
        $this->actingAs(User::factory()->create());
        $company = $this->company();
        $product = Product::create([
            'name' => 'مكتب مدير تنفيذي',
            'sku' => 'DESK-1',
            'price' => 12000,
            'currency' => 'EGP',
            'tax_rate' => 14,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $response = $this->post(route('admin.quotations.store'), [
            'company_id' => $company->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 30,
            'discount' => 1000,
            'vat_rate' => 14,
            'status' => 'draft',
            'items' => [
                ['product_id' => $product->id, 'product_name' => 'مكتب مدير تنفيذي', 'specification' => 'خشب MDF', 'quantity' => 2, 'unit_price' => 12000],
                ['product_id' => null, 'product_name' => 'تركيب وتوصيل', 'specification' => null, 'quantity' => 1, 'unit_price' => 1500],
            ],
        ]);

        $quotation = Quotation::firstOrFail();
        $response->assertRedirect(route('admin.quotations.show', $quotation));

        $this->assertSame('Q-2026-0001', $quotation->quotation_number);
        $this->assertSame('25500.00', $quotation->subtotal);
        $this->assertSame('1000.00', $quotation->discount);
        $this->assertSame('3430.00', $quotation->vat_amount);
        $this->assertSame('27930.00', $quotation->total);
        $this->assertCount(2, $quotation->items);
        $this->assertSame('24000.00', $quotation->items->first()->line_total);
    }

    public function test_quotation_numbers_increment_within_the_year(): void
    {
        $this->actingAs(User::factory()->create());
        $company = $this->company();

        foreach (['Q-2026-0001', 'Q-2026-0002'] as $expected) {
            $this->post(route('admin.quotations.store'), [
                'company_id' => $company->id,
                'issue_date' => '2026-12-05',
                'validity_days' => 30,
                'items' => [['product_name' => 'كرسي', 'quantity' => 1, 'unit_price' => 100]],
            ]);
            $this->assertSame($expected, Quotation::latest('id')->first()->quotation_number);
        }
    }

    public function test_print_and_pdf_views_render(): void
    {
        $this->actingAs(User::factory()->create());
        $company = $this->company();

        $this->post(route('admin.quotations.store'), [
            'company_id' => $company->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 30,
            'items' => [['product_name' => 'طاولة اجتماعات', 'quantity' => 1, 'unit_price' => 15000]],
        ]);
        $quotation = Quotation::firstOrFail();

        $this->get(route('admin.quotations.print', $quotation))
            ->assertOk()
            ->assertSee('عرض سعر')
            ->assertSee($quotation->quotation_number)
            ->assertSee('الشروط والأحكام');

        $pdf = $this->get(route('admin.quotations.pdf', $quotation));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
    }

    public function test_quotation_can_be_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $company = $this->company();

        $this->post(route('admin.quotations.store'), [
            'company_id' => $company->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 30,
            'items' => [['product_name' => 'كرسي', 'quantity' => 1, 'unit_price' => 4000]],
        ]);
        $quotation = Quotation::firstOrFail();

        $this->put(route('admin.quotations.update', $quotation), [
            'company_id' => $company->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 45,
            'discount' => 0,
            'vat_rate' => 14,
            'status' => 'sent',
            'items' => [['product_name' => 'كرسي مريح', 'quantity' => 3, 'unit_price' => 4000]],
        ])->assertRedirect(route('admin.quotations.show', $quotation));

        $quotation->refresh();
        $this->assertSame('sent', $quotation->status);
        $this->assertSame(45, $quotation->validity_days);
        $this->assertSame('12000.00', $quotation->subtotal);
        $this->assertCount(1, $quotation->items);
        $this->assertSame('كرسي مريح', $quotation->items->first()->product_name);

        $this->delete(route('admin.quotations.destroy', $quotation))
            ->assertRedirect(route('admin.quotations.index'));
        $this->assertDatabaseMissing('quotations', ['id' => $quotation->id]);
    }

    public function test_validation_rejects_empty_items(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.quotations.store'), [
            'company_id' => $this->company()->id,
            'issue_date' => '2026-12-05',
            'validity_days' => 30,
            'items' => [],
        ])->assertSessionHasErrors('items');
    }

    public function test_line_description_is_saved_and_printed_with_the_line(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.quotations.store'), [
            'company_id' => $this->company()->id,
            'issue_date' => '2026-12-12',
            'validity_days' => 30,
            'discount' => 0,
            'vat_rate' => 14,
            'status' => 'draft',
            'items' => [
                [
                    'product_name' => 'مكتب مدير تنفيذي',
                    'description' => "خشب MDF عالي الجودة\nحواف PVC",
                    'specification' => 'الخامة: MDF',
                    'quantity' => 2,
                    'unit_price' => 12000,
                ],
            ],
        ])->assertRedirect();

        $quotation = Quotation::firstOrFail();
        $item = $quotation->items->first();

        $this->assertSame("خشب MDF عالي الجودة\nحواف PVC", $item->description);
        $this->assertSame('الخامة: MDF', $item->specification);

        $this->get('/quotations/'.$quotation->id.'/print')
            ->assertOk()
            ->assertSee('خشب MDF عالي الجودة', false);
    }
}
