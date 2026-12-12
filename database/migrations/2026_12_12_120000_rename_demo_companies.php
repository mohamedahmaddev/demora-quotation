<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The first demo load used customer names that sounded close to real Egyptian
 * institutions. These are plainly invented instead, still professional. The
 * demo project names follow their company.
 */
return new class extends Migration
{
    private const RENAMES = [
        'مجموعة النيل للمقاولات' => ['مجموعة نهر الخير للمقاولات', 'نهر الخير'],
        'شركة الأهرام للاستشارات الهندسية' => ['مكتب الميزان للاستشارات الهندسية', 'الميزان'],
        'فندق أوركيد بلازا' => ['فندق لؤلؤة الخليج', 'لؤلؤة الخليج'],
        'مستشفى النور التخصصي' => ['مستشفى الرحمة التخصصي', 'الرحمة'],
        'بنك القناة التجاري' => ['بنك الواحة التجاري', 'الواحة'],
        'مدارس النيل الدولية' => ['مدارس رواد الغد الدولية', 'رواد الغد'],
        'جامعة الدلتا التكنولوجية' => ['أكاديمية وادي العلوم', 'وادي العلوم'],
        'شركة سيناء للخدمات اللوجستية' => ['شركة الطريق السريع للنقل', 'الطريق السريع'],
        'مول جراند بلازا' => ['مول الواحة بلازا', 'الواحة بلازا'],
        'شركة دلتا للأغذية' => ['شركة وادي الطعام', 'وادي الطعام'],
        'مكاتب الرواد للمحاسبة' => ['مكتب الميزان للمحاسبة', 'الميزان للمحاسبة'],
        'مركز القاهرة للأشعة' => ['مركز الشفاء للأشعة', 'الشفاء'],
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $old => [$new, $dba]) {
            DB::table('companies')
                ->where('name', $old)
                ->where('is_demo', true)
                ->update(['name' => $new, 'dba' => $dba]);
        }

        $companies = DB::table('companies')->where('is_demo', true)->get(['id', 'dba']);
        foreach ($companies as $company) {
            DB::table('quotations')
                ->where('company_id', $company->id)
                ->where('is_demo', true)
                ->update(['project_name' => 'توريد أثاث - ' . $company->dba]);
        }
    }

    public function down(): void
    {
        // The demo rows are disposable; nothing to restore.
    }
};
