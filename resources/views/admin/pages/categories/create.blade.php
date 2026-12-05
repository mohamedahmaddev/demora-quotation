@extends('admin.layouts.app')

@section('title', __('Create Category'))

@section('content')
    <div class="p-6 md:p-10 max-w-[900px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="border-b border-outline-variant pb-6">
            <h2 class="font-headline-lg text-headline-lg text-on-surface mb-2 tracking-tight">{{ __('Create Category') }}</h2>
            <p class="font-body-md text-body-md text-on-surface-variant">{{ __('Add a new category to the product catalog.') }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-DEFAULT bg-error-container/20 border border-error/30 px-4 py-3 text-sm text-on-surface">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6 flex flex-col gap-5">
            @csrf
            <div>
                <label for="name" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('Name') }}<span class="text-error">*</span></label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name') }}" placeholder="{{ __('e.g. Office Desks') }}" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" />
            </div>
            <div>
                <label for="parent_id" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('Parent category') }}</label>
                <select id="parent_id" name="parent_id" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="">{{ __('None - top level') }}</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', '') === (string) $parent->id)>{{ str_repeat('— ', $parent->depth ?? 0) }}{{ $parent->name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-on-surface-variant mt-1">{{ __('Pick a parent to place this category underneath it.') }}</p>
            </div>
            <div>
                <label for="name_en" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('English name') }}</label>
                <input id="name_en" name="name_en" maxlength="255" value="{{ old('name_en', '') }}" dir="ltr" placeholder="{{ __('Office desks') }}" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" />
            </div>
            <div>
                <label for="sort_order" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('Order') }}</label>
                <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', 0) }}" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" />
                <p class="text-xs text-on-surface-variant mt-1">{{ __('Lower numbers appear first.') }}</p>
            </div>
            <div>
                <label for="description" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('Description') }}</label>
                <textarea id="description" name="description" rows="3" placeholder="{{ __('Optional description') }}" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('description') }}</textarea>
            </div>
            <div>
                <label for="image" class="font-label-md text-label-md text-on-surface-variant block mb-1">{{ __('Image') }}</label>
                                <div class="relative">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="image" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="var f=this.files[0];var s=this.parentNode.querySelector('.fname');s.textContent=f?f.name:s.dataset.empty;">
                    <div class="flex items-center gap-2 w-full text-sm border border-outline-variant/60 rounded-lg px-2 py-1.5 bg-white">
                        <span class="shrink-0 rounded-md bg-primary-container text-white px-2.5 py-1 text-xs font-semibold">{{ __('Choose File') }}</span>
                        <span class="fname min-w-0 truncate text-xs text-on-surface-variant" data-empty="{{ __('No file chosen') }}">{{ __('No file chosen') }}</span>
                    </div>
                </div>
<p class="text-xs text-on-surface-variant mt-1">{{ __('JPG, PNG or WebP, up to 2 MB. Optional.') }}</p>
            </div>
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="status" value="1" @checked(old('status', true)) class="rounded border-outline-variant text-primary focus:ring-primary" />
                <span class="font-body-md text-on-surface">{{ __('Active (visible in catalog)') }}</span>
            </label>
            <div class="flex items-center gap-3 pt-2 border-t border-outline-variant">
                <button type="submit" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-5 py-2.5 text-sm font-semibold text-on-primary"><span class="material-symbols-outlined text-base">check</span>{{ __('Create Category') }}</button>
                <a href="{{ route('admin.categories.index') }}" class="text-sm text-on-surface-variant hover:text-primary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
