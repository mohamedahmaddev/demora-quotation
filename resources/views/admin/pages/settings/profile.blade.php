@extends('admin.layouts.app')

@section('title', 'Profile & Logo')

@section('content')
<div class="px-4 md:px-10 py-8 max-w-4xl w-full flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-bold text-primary">{{ __('Profile & Logo') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ __('Your account details, profile picture, password and the company logo shown across the app and on quotations.') }}</p>
    </div>

    @if (session('success'))
        <div class="glass rounded-2xl px-4 py-3 text-sm text-primary font-semibold flex items-center gap-2"><span class="material-symbols-outlined text-base">check_circle</span>{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-2xl px-4 py-3 text-sm bg-red-50/80 border border-red-200 text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Profile --}}
    <form method="POST" action="{{ route('admin.settings.profile.update') }}" enctype="multipart/form-data" class="glass rounded-3xl p-5 md:p-7 flex flex-col gap-5">
        @csrf @method('PUT')
        <h2 class="font-bold text-primary">{{ __('Profile') }}</h2>
        <div class="flex items-center gap-4">
            <div class="w-20 h-20 rounded-full overflow-hidden bg-primary-container text-white flex items-center justify-center text-3xl font-bold shrink-0 border-2 border-white shadow">
                @if ($user->avatar)<img src="{{ $user->avatar }}" class="w-full h-full object-cover" alt="">@else{{ strtoupper(mb_substr($user->name, 0, 1)) }}@endif
            </div>
            <div class="min-w-0 flex-1">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('Profile picture') }}</label>
                <div class="relative">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="var f=this.files[0];var s=this.parentNode.querySelector('.fname');s.textContent=f?f.name:s.dataset.empty;">
                    <div class="flex items-center gap-2 w-full text-sm border border-outline-variant/60 rounded-lg px-2 py-1.5 bg-white">
                        <span class="shrink-0 rounded-md bg-primary-container text-white px-2.5 py-1 text-xs font-semibold">{{ __('Choose File') }}</span>
                        <span class="fname min-w-0 truncate text-xs text-on-surface-variant" data-empty="{{ __('No file chosen') }}">{{ __('No file chosen') }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-1">{{ __('JPG, PNG or WebP, up to 1 MB.') }}</p>
                @if ($user->avatar)<label class="inline-flex items-center gap-2 text-xs text-slate-600 mt-1"><input type="checkbox" name="remove_avatar" value="1" class="rounded">{{ __('Remove picture') }}</label>@endif
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('Name') }}</label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name', $user->name) }}" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('Email') }}</label>
                <input id="email" type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl">
            </div>
        </div>
        <div><button class="bg-primary-container text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-primary transition-colors shadow-sm">{{ __('Save profile') }}</button></div>
    </form>

    {{-- Logo --}}
    <form method="POST" action="{{ route('admin.settings.branding.update') }}" enctype="multipart/form-data" class="glass rounded-3xl p-5 md:p-7 flex flex-col gap-5">
        @csrf @method('PUT')
        <h2 class="font-bold text-primary">{{ __('Company logo') }}</h2>
        <div class="flex items-center gap-4 flex-wrap">
            <div class="h-20 min-w-[140px] px-4 rounded-2xl bg-white/70 border border-slate-200 flex items-center justify-center">
                <img src="{{ $logo ?: asset('images/demora-logo.png') }}" alt="Logo" class="max-h-16 w-auto object-contain">
            </div>
            <div class="min-w-0 flex-1">
                <div class="relative">
                    <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="var f=this.files[0];var s=this.parentNode.querySelector('.fname');s.textContent=f?f.name:s.dataset.empty;">
                    <div class="flex items-center gap-2 w-full text-sm border border-outline-variant/60 rounded-lg px-2 py-1.5 bg-white">
                        <span class="shrink-0 rounded-md bg-primary-container text-white px-2.5 py-1 text-xs font-semibold">{{ __('Choose File') }}</span>
                        <span class="fname min-w-0 truncate text-xs text-on-surface-variant" data-empty="{{ __('No file chosen') }}">{{ __('No file chosen') }}</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-1">{{ __('Shown in the sidebar, on the sign-in page and at the top of every quotation (PDF and print). JPG, PNG or WebP, up to 1 MB.') }}</p>
                @if ($logo)<label class="inline-flex items-center gap-2 text-xs text-slate-600 mt-1"><input type="checkbox" name="remove_logo" value="1" class="rounded">{{ __('Use the default DEMORA logo') }}</label>@endif
            </div>
        </div>
        <div><button class="bg-primary-container text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-primary transition-colors shadow-sm">{{ __('Save logo') }}</button></div>
    </form>

    {{-- Password --}}
    <form method="POST" action="{{ route('admin.settings.password.update') }}" class="glass rounded-3xl p-5 md:p-7 flex flex-col gap-5">
        @csrf @method('PUT')
        <h2 class="font-bold text-primary">{{ __('Change password') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('Current password') }}</label><input type="password" name="current_password" required autocomplete="current-password" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('New password') }}</label><input type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('Confirm new password') }}</label><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl"></div>
        </div>
        <div><button class="bg-primary-container text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-primary transition-colors shadow-sm">{{ __('Update password') }}</button></div>
    </form>
</div>
@endsection
