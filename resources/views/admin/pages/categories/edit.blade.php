@extends('admin.layouts.app')

@section('title', 'Edit Category')

@section('content')
    <div class="p-6 md:p-10 max-w-[900px] mx-auto w-full flex flex-col gap-8 flex-grow">
        <div class="border-b border-outline-variant pb-6">
            <h2 class="font-headline-lg text-headline-lg text-on-surface mb-2 tracking-tight">Edit Category</h2>
            <p class="font-body-md text-body-md text-on-surface-variant">Update {{ $category->name }}.</p>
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

        <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6 flex flex-col gap-5">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="font-label-md text-label-md text-on-surface-variant block mb-1">Name <span class="text-error">*</span></label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name', $category->name) }}" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" />
            </div>
            <div>
                <label for="description" class="font-label-md text-label-md text-on-surface-variant block mb-1">Description</label>
                <textarea id="description" name="description" rows="3" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ old('description', $category->description) }}</textarea>
            </div>
            <div>
                <label for="image" class="font-label-md text-label-md text-on-surface-variant block mb-1">Image</label>
                @if ($category->image)
                    <div class="mb-2"><img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}" class="w-20 h-20 rounded object-cover bg-surface-container" /></div>
                @endif
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full bg-surface border border-outline-variant rounded-DEFAULT px-3 py-2 font-body-md text-on-surface file:mr-3 file:rounded file:border-0 file:bg-primary-container file:px-3 file:py-1 file:text-on-primary file:text-sm" />
                <p class="text-xs text-on-surface-variant mt-1">Leave empty to keep the current image.</p>
            </div>
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="status" value="1" @checked(old('status', $category->status)) class="rounded border-outline-variant text-primary focus:ring-primary" />
                <span class="font-body-md text-on-surface">Active (visible in catalog)</span>
            </label>
            <div class="flex items-center gap-3 pt-2 border-t border-outline-variant">
                <button type="submit" class="inline-flex items-center gap-2 rounded-DEFAULT bg-primary-container px-5 py-2.5 text-sm font-semibold text-on-primary"><span class="material-symbols-outlined text-base">check</span>Save Changes</button>
                <a href="{{ route('admin.categories.index') }}" class="text-sm text-on-surface-variant hover:text-primary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
