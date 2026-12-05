<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public const DEFAULT_TERMS = "مدة التوريد: من 7 إلى 14 يوم عمل حسب توفر المنتجات.\nطريقة الدفع: 50% مقدماً و50% عند التسليم.\nسريان العرض: 30 يوماً من تاريخ الإصدار.\nالضمان: حسب كل منتج.\nيتم تطبيق ضريبة القيمة المضافة وفقاً للقوانين السارية.\nالالتزام بالمواصفات المتفق عليها في هذا العرض.";

    public function edit(): View
    {
        $terms = Setting::value('quotation_terms', self::DEFAULT_TERMS);

        return view('admin.pages.settings.terms', compact('terms'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'terms' => ['required', 'string', 'max:4000'],
        ]);

        Setting::put('quotation_terms', trim($data['terms']));

        return redirect()
            ->route('admin.settings.terms.edit')
            ->with('success', 'Quotation terms updated.');
    }
}
