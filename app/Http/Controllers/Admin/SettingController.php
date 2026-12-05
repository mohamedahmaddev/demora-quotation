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

    /** Quotation / price sheet layouts the admin can choose between. */
    public const DESIGNS = [
        'classic' => 'كلاسيكي - بني وذهبي',
        'elegant' => 'ذهبي أنيق',
        'minimal' => 'بسيط حديث',
    ];

    public static function defaults(): array
    {
        return [
            'company_name' => 'DEMORA Office Furniture',
            'company_name_ar' => 'ديمورا للأثاث المكتبي',
            'company_phone' => '01026347050 - 01029601740',
            'company_email' => 'demorafurniture123@gmail.com',
            'company_address' => 'مصر - القاهرة',
            'currency' => 'ج.م',
            'vat_rate' => '14',
            'validity_days' => '30',
            'quotation_design' => 'classic',
            'quotation_terms' => self::DEFAULT_TERMS,
        ];
    }

    /** Every site setting, with its default filled in. */
    public static function all(): array
    {
        $out = [];
        foreach (self::defaults() as $key => $default) {
            $out[$key] = Setting::value($key, $default);
        }

        return $out;
    }

    public static function design(): string
    {
        $design = (string) Setting::value('quotation_design', 'classic');

        return array_key_exists($design, self::DESIGNS) ? $design : 'classic';
    }

    public function site(): View
    {
        $settings = self::all();
        $designs = self::DESIGNS;

        return view('admin.pages.settings.site', compact('settings', 'designs'));
    }

    public function updateSite(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'company_name_ar' => ['nullable', 'string', 'max:120'],
            'company_phone' => ['nullable', 'string', 'max:120'],
            'company_email' => ['nullable', 'email', 'max:120'],
            'company_address' => ['nullable', 'string', 'max:200'],
            'currency' => ['required', 'string', 'max:12'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'quotation_design' => ['required', 'in:'.implode(',', array_keys(self::DESIGNS))],
            'terms' => ['nullable', 'string', 'max:4000'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key === 'terms' ? 'quotation_terms' : $key, trim((string) $value));
        }

        return redirect()
            ->route('admin.settings.site.edit')
            ->with('success', 'تم حفظ إعدادات الموقع / Site settings saved.');
    }

    public function edit(): View
    {
        return $this->site();
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->updateSite($request);
    }
}
