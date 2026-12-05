@extends('admin.layouts.app')

@section('title', 'Quotation Terms')

@section('content')
<div class="px-6 md:px-10 py-8 max-w-3xl">
    <h1 class="font-headline-md text-headline-md text-primary mb-1">Quotation Terms &amp; Conditions</h1>
    <p class="text-sm text-slate-500 mb-6">One clause per line. Printed in the "الشروط والأحكام" panel of every quotation.</p>

    <form method="POST" action="{{ route('admin.settings.terms.update') }}" class="bg-surface-container-lowest rounded-xl shadow-sm border border-slate-100 p-6">
        @csrf @method('PUT')
        <textarea name="terms" rows="10" dir="rtl" required
            class="w-full bg-white border border-slate-200 rounded-lg px-4 py-3 text-sm leading-7 focus:ring-2 focus:ring-blue-100 focus:border-primary-container outline-none">{{ old('terms', $terms) }}</textarea>
        @error('terms') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        <button class="mt-4 bg-[#6d4c2f] text-white text-sm font-semibold px-6 py-2.5 rounded-lg hover:bg-[#5a3d24] transition-colors shadow-sm">Save Terms</button>
    </form>
</div>
@endsection
