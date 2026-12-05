@extends('admin.layouts.app')

@section('title', __('Categories'))

@section('content')
    <div class="p-6 md:p-10 max-w-[1440px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 border-b border-outline-variant pb-6">
            <div>
                <h2 class="font-headline-lg text-headline-lg md:font-display-lg md:text-display-lg text-on-surface mb-2 tracking-tight">{{ __("Categories") }}</h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Organize the product catalog into categories used across quotations and the storefront.</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary">
                <span class="material-symbols-outlined text-base">add</span>Add Category
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-DEFAULT bg-tertiary-container/10 border border-tertiary-container/30 px-4 py-3 text-sm text-on-surface">{{ session('success') }}</div>
        @endif

        <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        <th class="py-3.5 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Category") }}</th>
                        <th class="py-3.5 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Slug") }}</th>
                        <th class="py-3.5 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Products") }}</th>
                        <th class="py-3.5 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">{{ __("Status") }}</th>
                        <th class="py-3.5 px-4 font-label-md text-label-md uppercase tracking-wider text-on-surface-variant text-right">{{ __("Actions") }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr class="border-b border-outline-variant/50 hover:bg-surface-container-low/50 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if ($category->image)
                                        <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="w-10 h-10 rounded object-cover bg-surface-container" />
                                    @else
                                        <div class="w-10 h-10 rounded bg-surface-container flex items-center justify-center text-outline-variant"><span class="material-symbols-outlined">category</span></div>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.categories.show', $category) }}" class="font-medium text-on-surface hover:text-primary">{{ $category->name }}</a>
                                        @if ($category->description)
                                            <div class="text-xs text-on-surface-variant line-clamp-1 max-w-xs">{{ $category->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-sm text-on-surface-variant">{{ $category->slug }}</td>
                            <td class="py-3.5 px-4 text-on-surface">{{ $category->products_count }}</td>
                            <td class="py-3.5 px-4">
                                @if ($category->status)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-tertiary-container"><span class="w-2 h-2 rounded-full bg-tertiary-container"></span>{{ __("Active") }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-outline"><span class="w-2 h-2 rounded-full bg-outline"></span>{{ __("Hidden") }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-surface-container-low text-primary text-xs font-semibold hover:bg-surface-container"><span class="material-symbols-outlined text-sm">edit</span>{{ __("Edit") }}</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete {{ $category->name }}? Products keep their data but lose this category.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-error-container/20 text-error text-xs font-semibold hover:bg-error-container/40"><span class="material-symbols-outlined text-sm">delete</span>{{ __("Delete") }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-4xl block mb-2">category</span>
                                No categories yet. <a href="{{ route('admin.categories.create') }}" class="text-primary font-semibold">Create the first one</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $categories->links() }}
    </div>
@endsection
