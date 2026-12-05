@extends('admin.layouts.app')

@section('title', $category->name)

@section('content')
    <div class="p-6 md:p-10 max-w-[1100px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 border-b border-outline-variant pb-6">
            <div class="flex items-center gap-4">
                @if ($category->image)
                    <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="w-16 h-16 rounded-lg object-cover bg-surface-container" />
                @else
                    <div class="w-16 h-16 rounded-lg bg-surface-container flex items-center justify-center text-outline-variant"><span class="material-symbols-outlined text-3xl">category</span></div>
                @endif
                <div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">{{ $category->name }}</h2>
                    <p class="font-body-md text-body-md text-on-surface-variant">{{ $category->slug }} &middot; {{ $category->status ? 'Active' : 'Hidden' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary"><span class="material-symbols-outlined text-base">edit</span>Edit</a>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete {{ $category->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-DEFAULT bg-error-container/20 px-4 py-2 text-sm font-semibold text-error"><span class="material-symbols-outlined text-base">delete</span>Delete</button>
                </form>
            </div>
        </div>

        @if ($category->description)
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">{{ $category->description }}</p>
        @endif

        <div>
            <h3 class="font-title-lg text-title-lg text-on-surface mb-3">Products in this category ({{ $category->products->count() }})</h3>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">Product</th>
                            <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">SKU</th>
                            <th class="py-3 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($category->products as $product)
                            <tr class="border-b border-outline-variant/50">
                                <td class="py-3 px-4"><a href="{{ route('admin.products.show', $product) }}" class="text-primary hover:underline">{{ $product->name }}</a></td>
                                <td class="py-3 px-4 font-mono text-sm text-on-surface-variant">{{ $product->sku }}</td>
                                <td class="py-3 px-4 text-on-surface">{{ number_format((float) $product->price, 2) }} {{ $product->currency === 'EGP' ? 'ج.م' : $product->currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 px-4 text-center text-on-surface-variant">No products in this category yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
