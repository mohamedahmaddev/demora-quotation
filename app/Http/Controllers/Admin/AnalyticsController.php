<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    /** Sales analytics. Only quotations with status "accepted" count as sales. */
    public function index(Request $request): View
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->subMonths(5)->startOfMonth();
        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = (int) $from->diffInDays($to) + 1;
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        $filters = [
            'category' => $request->integer('category') ?: null,
            'wood' => $request->input('wood') ?: null,
            'company' => $request->integer('company') ?: null,
            'brand' => $request->input('brand') ?: null,
            'product' => $request->integer('product') ?: null,
        ];

        $lines = function (Carbon $start, Carbon $end) use ($filters) {
            return DB::table('quotation_items as qi')
                ->join('quotations as q', 'q.id', '=', 'qi.quotation_id')
                ->leftJoin('products as p', 'p.id', '=', 'qi.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                ->where('q.status', 'accepted')
                ->whereDate('q.issue_date', '>=', $start->toDateString())
                ->whereDate('q.issue_date', '<=', $end->toDateString())
                ->when($filters['category'], fn ($q, $v) => $q->where('p.category_id', $v))
                ->when($filters['wood'], fn ($q, $v) => $q->where('p.wood_type', $v))
                ->when($filters['company'], fn ($q, $v) => $q->where('q.company_id', $v))
                ->when($filters['brand'], fn ($q, $v) => $q->where('p.brand', $v))
                ->when($filters['product'], fn ($q, $v) => $q->where('qi.product_id', $v));
        };

        $summary = function (Carbon $start, Carbon $end) use ($lines): array {
            $row = $lines($start, $end)
                ->selectRaw('coalesce(sum(qi.line_total), 0) as revenue, coalesce(sum(qi.quantity), 0) as qty, count(distinct q.id) as quotes')
                ->first();

            $revenue = (float) ($row->revenue ?? 0);
            $quotes = (int) ($row->quotes ?? 0);

            return [
                'revenue' => $revenue,
                'qty' => (int) ($row->qty ?? 0),
                'quotes' => $quotes,
                'average' => $quotes > 0 ? $revenue / $quotes : 0.0,
            ];
        };

        $current = $summary($from, $to);
        $previous = $summary($prevFrom, $prevTo);

        $delta = fn (float $now, float $before): ?float => $before > 0
            ? (($now - $before) / $before) * 100
            : ($now > 0 ? null : 0.0);

        $topProducts = $lines($from, $to)
            ->selectRaw('coalesce(p.name, qi.product_name) as name, p.name_en as name_en, p.sku as sku, c.name as category, coalesce(sum(qi.quantity), 0) as qty, coalesce(sum(qi.line_total), 0) as revenue, count(distinct q.id) as quotes')
            ->groupByRaw('coalesce(p.name, qi.product_name), p.name_en, p.sku, c.name')
            ->orderByDesc('qty')
            ->limit(12)
            ->get();

        $topCategories = $lines($from, $to)
            ->selectRaw("coalesce(c.name, 'غير مصنف') as name, coalesce(sum(qi.quantity), 0) as qty, coalesce(sum(qi.line_total), 0) as revenue")
            ->groupByRaw("coalesce(c.name, 'غير مصنف')")
            ->orderByDesc('revenue')
            ->get();

        $chairTypes = DB::table('quotation_items as qi')
            ->join('quotations as q', 'q.id', '=', 'qi.quotation_id')
            ->leftJoin('products as p', 'p.id', '=', 'qi.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('q.status', 'accepted')
            ->whereDate('q.issue_date', '>=', $from->toDateString())
            ->whereDate('q.issue_date', '<=', $to->toDateString())
            ->where('c.slug', 'chairs')
            ->when($filters['company'], fn ($q, $v) => $q->where('q.company_id', $v))
            ->selectRaw('coalesce(p.name, qi.product_name) as name, p.name_en as name_en, coalesce(sum(qi.quantity), 0) as qty, coalesce(sum(qi.line_total), 0) as revenue')
            ->groupByRaw('coalesce(p.name, qi.product_name), p.name_en')
            ->orderByDesc('qty')
            ->get();

        $woodTypes = $lines($from, $to)
            ->selectRaw("coalesce(p.wood_type, 'غير محدد') as name, coalesce(sum(qi.quantity), 0) as qty, coalesce(sum(qi.line_total), 0) as revenue")
            ->groupByRaw("coalesce(p.wood_type, 'غير محدد')")
            ->orderByDesc('revenue')
            ->get();

        $topCompanies = $lines($from, $to)
            ->join('companies as co', 'co.id', '=', 'q.company_id')
            ->selectRaw('co.name as name, count(distinct q.id) as quotes, coalesce(sum(qi.line_total), 0) as revenue')
            ->groupBy('co.name')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        $statuses = DB::table('quotations')
            ->whereDate('issue_date', '>=', $from->toDateString())
            ->whereDate('issue_date', '<=', $to->toDateString())
            ->when($filters['company'], fn ($q, $v) => $q->where('company_id', $v))
            ->selectRaw('status, count(*) as n, coalesce(sum(total), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $trendStart = $to->copy()->startOfMonth()->subMonths(5);
        // Grouped in PHP so the same code runs on Postgres in production and sqlite in tests.
        $trend = DB::table('quotations')
            ->where('status', 'accepted')
            ->whereDate('issue_date', '>=', $trendStart->toDateString())
            ->whereDate('issue_date', '<=', $to->toDateString())
            ->get(['issue_date', 'total'])
            ->groupBy(fn ($row) => Carbon::parse($row->issue_date)->format('Y-m'))
            ->map(fn ($rows) => ['amount' => (float) $rows->sum('total'), 'n' => $rows->count()]);

        $months = collect(range(0, 5))->map(function (int $i) use ($trendStart, $trend) {
            $month = $trendStart->copy()->addMonths($i);
            $row = $trend->get($month->format('Y-m'));

            return [
                'label' => $month->translatedFormat('M Y'),
                'amount' => (float) ($row['amount'] ?? 0),
                'count' => (int) ($row['n'] ?? 0),
            ];
        });

        $topBrands = $lines($from, $to)
            ->selectRaw("coalesce(p.brand, 'غير محدد') as name, coalesce(sum(qi.quantity), 0) as qty, coalesce(sum(qi.line_total), 0) as revenue, count(distinct q.id) as quotes")
            ->groupByRaw("coalesce(p.brand, 'غير محدد')")
            ->orderByDesc('revenue')
            ->get();

        // Which section each wood type ends up in most: the reverse of the wood ranking.
        $woodSections = $lines($from, $to)
            ->selectRaw("coalesce(p.wood_type, 'غير محدد') as wood, coalesce(c.name, 'غير مصنف') as section, coalesce(sum(qi.quantity), 0) as qty")
            ->groupByRaw("coalesce(p.wood_type, 'غير محدد'), coalesce(c.name, 'غير مصنف')")
            ->orderByDesc('qty')
            ->get()
            ->groupBy('wood')
            ->map(fn ($rows) => $rows->first());

        $topQuotations = DB::table('quotations as q')
            ->join('companies as co', 'co.id', '=', 'q.company_id')
            ->where('q.status', 'accepted')
            ->whereDate('q.issue_date', '>=', $from->toDateString())
            ->whereDate('q.issue_date', '<=', $to->toDateString())
            ->when($filters['company'], fn ($q, $v) => $q->where('q.company_id', $v))
            ->when($filters['category'] || $filters['wood'] || $filters['brand'] || $filters['product'], function ($q) use ($filters) {
                $q->whereIn('q.id', function ($sub) use ($filters) {
                    $sub->select('qi.quotation_id')
                        ->from('quotation_items as qi')
                        ->leftJoin('products as p', 'p.id', '=', 'qi.product_id')
                        ->when($filters['category'], fn ($x, $v) => $x->where('p.category_id', $v))
                        ->when($filters['wood'], fn ($x, $v) => $x->where('p.wood_type', $v))
                        ->when($filters['brand'], fn ($x, $v) => $x->where('p.brand', $v))
                        ->when($filters['product'], fn ($x, $v) => $x->where('qi.product_id', $v));
                });
            })
            ->selectRaw('q.id, q.quotation_number, q.issue_date, q.total, co.name as company')
            ->orderByDesc('q.total')
            ->limit(10)
            ->get();

        return view('admin.pages.analytics.index', [
            'from' => $from,
            'to' => $to,
            'current' => $current,
            'previous' => $previous,
            'deltaRevenue' => $delta($current['revenue'], $previous['revenue']),
            'deltaQty' => $delta($current['qty'], $previous['qty']),
            'deltaQuotes' => $delta($current['quotes'], $previous['quotes']),
            'deltaAverage' => $delta($current['average'], $previous['average']),
            'topProducts' => $topProducts,
            'topCategories' => $topCategories,
            'chairTypes' => $chairTypes,
            'woodTypes' => $woodTypes,
            'topCompanies' => $topCompanies,
            'statuses' => $statuses,
            'months' => $months,
            'lowStock' => Product::query()
                ->where('is_active', true)
                ->where('stock_quantity', '<=', 5)
                ->orderBy('stock_quantity')
                ->limit(8)
                ->get(['id', 'name', 'name_en', 'sku', 'stock_quantity']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'woodOptions' => Product::query()->whereNotNull('wood_type')->distinct()->orderBy('wood_type')->pluck('wood_type'),
            'topBrands' => $topBrands,
            'woodSections' => $woodSections,
            'topQuotations' => $topQuotations,
            'brandOptions' => Product::query()->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
            'productOptions' => Product::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'demoCounts' => \App\Support\DemoData::counts(),
            'demoInRange' => DB::table('quotations')->where('is_demo', true)
                ->whereDate('issue_date', '>=', $from->toDateString())
                ->whereDate('issue_date', '<=', $to->toDateString())
                ->count(),
            'totalInRange' => DB::table('quotations')
                ->whereDate('issue_date', '>=', $from->toDateString())
                ->whereDate('issue_date', '<=', $to->toDateString())
                ->count(),
        ]);
    }
}
