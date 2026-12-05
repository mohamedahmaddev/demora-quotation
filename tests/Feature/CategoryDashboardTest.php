<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_manage_categories(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.categories.index'))->assertOk();
        $this->get(route('admin.categories.create'))->assertOk();

        $this->post(route('admin.categories.store'), [
            'name' => 'Office Desks',
            'description' => 'Desks and workstations',
            'status' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Office Desks')->firstOrFail();
        $this->assertSame('office-desks', $category->slug);

        $this->get(route('admin.categories.index'))->assertSee('Office Desks');
        $this->get(route('admin.categories.show', $category))->assertOk()->assertSee('Office Desks');
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Office Desks');

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Executive Desks',
            'status' => 1,
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Executive Desks']);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_product_prefers_category_relation_and_dashboard_shows_counts(): void
    {
        $this->actingAs(User::factory()->create());

        $category = Category::create(['name' => 'Seating', 'slug' => 'seating', 'status' => true]);
        $product = Product::create([
            'name' => 'Aeron Chair',
            'sku' => 'CH-001',
            'category' => 'Legacy Chairs',
            'category_id' => $category->id,
            'price' => 100,
            'stock_quantity' => 3,
            'is_active' => true,
        ]);

        $this->assertSame('Seating', $product->fresh()->category_name);

        $legacy = Product::create([
            'name' => 'Old Chair',
            'sku' => 'CH-002',
            'category' => 'Legacy Chairs',
            'price' => 50,
            'stock_quantity' => 1,
            'is_active' => true,
        ]);
        $this->assertSame('Legacy Chairs', $legacy->fresh()->category_name);

        $this->get(route('admin.products.index', ['category' => (string) $category->id]))
            ->assertOk()
            ->assertSee('Aeron Chair')
            ->assertDontSee('Old Chair');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Quotations')
            ->assertSee('Products');
    }
}
