@extends('admin.layouts.app')

@section('title', __('Categories'))

@section('content')
    <div class="p-6 md:p-10 max-w-[1440px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 border-b border-outline-variant pb-6">
            <div>
                <h2 class="font-headline-lg text-headline-lg md:font-display-lg md:text-display-lg text-on-surface mb-2 tracking-tight">{{ __("Categories") }}</h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">{{ __("Two levels: a main category, and the sub-categories inside it. Quotations and the catalogue use them for filtering.") }}</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-4 py-2 text-sm font-semibold text-on-primary">
                <span class="material-symbols-outlined text-base">add</span>{{ __("Add Category") }}
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-DEFAULT bg-tertiary-container/10 border border-tertiary-container/30 px-4 py-3 text-sm text-on-surface">{{ session('success') }}</div>
        @endif

        <div class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-x-auto">
            <table class="w-full text-left min-w-[720px]">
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
                        @include('admin.pages.categories._row', ['row' => $category, 'depth' => 0])
                        @foreach ($category->children as $child)
                            @include('admin.pages.categories._row', ['row' => $child, 'depth' => 1])
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-4xl block mb-2">category</span>
                                {{ __("No categories yet.") }} <a href="{{ route('admin.categories.create') }}" class="text-primary font-semibold">{{ __("Create the first one") }}</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $categories->links() }}
    </div>
@endsection
