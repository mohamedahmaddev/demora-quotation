<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Services\QuotationService;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicQuotationTest extends TestCase
{
    use RefreshDatabase;

    private function quotation(): Quotation
    {
        $this->seed(CatalogueSeeder::class);
        $company = Company::create([
            'name' => 'شركة عامة',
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
            'discount' => 0,
            'vat_rate' => 14,
            'status' => 'sent',
            'items' => [[
                'product_id' => $desk->id,
                'product_name' => $desk->name,
                'specification' => $desk->description,
                'quantity' => 1,
                'unit_price' => 12000,
            ]],
        ]);
    }

    public function test_a_shared_link_opens_without_signing_in(): void
    {
        $quotation = $this->quotation();

        $this->assertGreaterThanOrEqual(32, strlen($quotation->public_token));

        $this->get('/q/'.$quotation->public_token)
            ->assertOk()
            ->assertSee($quotation->quotation_number, false)
            ->assertSee('تحميل PDF', false)
            ->assertSee('تحميل Word', false);
    }

    public function test_the_public_page_downloads_every_format(): void
    {
        $quotation = $this->quotation();

        $this->get('/q/'.$quotation->public_token.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $word = $this->get('/q/'.$quotation->public_token.'/word');
        $word->assertOk();
        $this->assertStringStartsWith('PK', (string) $word->getContent());

        $slides = $this->get('/q/'.$quotation->public_token.'/powerpoint');
        $slides->assertOk();
        $this->assertStringStartsWith('PK', (string) $slides->getContent());

        // The exports must carry the actual lines, not just the letterhead.
        $name = (string) $quotation->items->first()->product_name;
        $this->assertStringContainsString($name, $this->partOf((string) $word->getContent(), 'word/document.xml'));
        $this->assertStringContainsString($name, $this->partOf((string) $slides->getContent(), 'ppt/slides/slide1.xml'));
    }

    private function partOf(string $binary, string $entry): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'demora-export');
        file_put_contents($temp, $binary);
        $zip = new \ZipArchive();
        $zip->open($temp);
        $content = (string) $zip->getFromName($entry);
        $zip->close();
        @unlink($temp);

        return $content;
    }

    public function test_a_wrong_or_short_token_is_not_found(): void
    {
        $quotation = $this->quotation();

        $this->get('/q/'.str_repeat('a', 48))->assertNotFound();
        $this->get('/q/'.$quotation->public_token.'x')->assertNotFound();
        $this->get('/q/short')->assertNotFound();
    }

    public function test_admin_pages_stay_behind_login(): void
    {
        $quotation = $this->quotation();

        $this->get('/quotations/'.$quotation->id)->assertRedirect('/login');
        $this->get('/quotations/'.$quotation->id.'/word')->assertRedirect('/login');
        $this->get('/analytics')->assertRedirect('/login');
        $this->get('/products')->assertRedirect('/login');
    }

    public function test_expired_draft_and_rejected_links_show_a_notice_only(): void
    {
        $q = $this->quotation();
        $name = (string) $q->items->first()->product_name;
        $t = $q->public_token;

        // valid
        $this->get('/q/'.$t)->assertOk()->assertSee($name, false);

        // expired: issued 40 days ago, valid 30
        $q->update(['issue_date' => now()->subDays(40)->toDateString(), 'validity_days' => 30]);
        foreach (['', '/pdf', '/word', '/powerpoint'] as $suffix) {
            $r = $this->get('/q/'.$t.$suffix);
            $r->assertOk()->assertSee('انتهت صلاحية عرض السعر', false)->assertSee($q->quotation_number, false)->assertDontSee($name, false);
            $this->assertStringNotContainsString('application/pdf', (string) $r->headers->get('Content-Type'));
            $this->assertStringNotContainsString('PK', substr((string) $r->getContent(), 0, 2));
        }

        // extending the validity brings it back
        $q->update(['validity_days' => 60]);
        $this->get('/q/'.$t)->assertOk()->assertSee($name, false);

        foreach (['draft', 'rejected'] as $status) {
            $q->update(['status' => $status]);
            foreach (['', '/pdf', '/word', '/powerpoint'] as $suffix) {
                $this->get('/q/'.$t.$suffix)->assertOk()->assertSee('عرض السعر غير متاح', false)->assertDontSee($name, false);
            }
        }

        $q->update(['status' => 'accepted']);
        $this->get('/q/'.$t)->assertOk()->assertSee($name, false);
        $this->get('/q/'.$t.'x')->assertNotFound();
    }
}
