<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CategoryService
{
    /**
     * Get all categories.
     */
    public function getAll(int $perPage = 20): LengthAwarePaginator
    {
        return Category::withCount('products')
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Every category as a flat list ordered parent-first, for pickers.
     */
    public function tree(): \Illuminate\Support\Collection
    {
        $all = Category::withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $byParent = $all->groupBy(fn ($item) => $item->parent_id ?? 0);

        $flat = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, $flat) {
            foreach ($byParent->get($parentId, collect()) as $category) {
                $category->depth = $depth;
                $flat->push($category);
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $flat;
    }

    /**
     * Categories selectable as a parent: all except this one and its subtree.
     */
    public function parentOptions(?Category $category = null): \Illuminate\Support\Collection
    {
        $tree = $this->tree();

        if (! $category) {
            return $tree;
        }

        $blocked = $category->selfAndDescendantIds();

        return $tree->reject(fn ($item) => in_array($item->id, $blocked))->values();
    }

    /**
     * Get a single category.
     */
    public function find(int $id): Category
    {
        return Category::with('products')->findOrFail($id);
    }

    /**
     * Create a new category.
     */
    public function create(array $data): Category
    {
        return DB::transaction(function () use ($data) {

            $image = $data['image'] ?? null;

            unset($data['image']);

            $data['slug'] = $this->generateUniqueSlug($data['name']);

            if ($image instanceof \Illuminate\Http\UploadedFile) {
                $data['image'] = $image->store('categories', 'public');
            }

            return Category::create($data);
        });
    }

    /**
     * Update an existing category.
     */
    public function update(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data) {

            if (
                isset($data['name']) &&
                $data['name'] !== $category->name
            ) {
                $data['slug'] = $this->generateUniqueSlug(
                    $data['name'],
                    $category->id
                );
            }

            if (isset($data['image'])) {

                $newImage = $data['image']->store('categories', 'public');

                if ($category->image) {
                    Storage::disk('public')->delete($category->image);
                }

                $data['image'] = $newImage;
            }

            $category->update($data);

            return $category->fresh();
        });
    }

    /**
     * Delete a category.
     */
    public function delete(Category $category): void
    {
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Cannot delete this category because it has sub-categories. Move or delete them first.',
            ]);
        }

        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Cannot delete this category because it has products.',
            ]);
        }

        DB::transaction(function () use ($category) {

            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }

            $category->delete();
        });
    }

    /**
     * Generate a unique slug.
     */
    private function generateUniqueSlug(
        string $name,
        ?int $ignoreId = null
    ): string {

        $slug = Str::slug($name);

        // Fallback for names that cannot be transliterated.
        if (empty($slug)) {
            $slug = 'category-' . Str::random(8);
        }

        $originalSlug = $slug;
        $counter = 1;

        while (
            Category::where('slug', $slug)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
