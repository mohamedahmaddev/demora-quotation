<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        // The whole quotation book is small enough to fold in PHP, which keeps the
        // same code working on Postgres in production and on sqlite in tests.
        $quotations = Quotation::query()
            ->with('company:id,name')
            ->get(['id', 'quotation_number', 'company_id', 'status', 'total', 'issue_date', 'validity_days', 'created_at']);

        $sum = fn (Collection $rows) => (float) $rows->sum(fn ($q) => (float) $q->total);

        $accepted = $quotations->where('status', 'accepted');
        $drafts = $quotations->where('status', 'draft');
        $decided = $quotations->whereIn('status', ['sent', 'accepted', 'rejected']);

        $figures = [
            'quotes' => $quotations->count(),
            'quotes_value' => $sum($quotations),
            'accepted_count' => $accepted->count(),
            'accepted_value' => $sum($accepted),
            // A conversion rate only means something once an offer has gone out.
            'conversion' => $decided->count() > 0 ? ($accepted->count() / $decided->count()) * 100 : null,
            'average' => $quotations->count() > 0 ? $sum($quotations) / $quotations->count() : null,
            'customers' => Company::count(),
            'products' => Product::count(),
        ];

        // Last six months: how many quotations went out and what they were worth.
        $months = collect(range(0, 5))->map(function (int $i) use ($today) {
            $month = $today->copy()->startOfMonth()->subMonths(5 - $i);

            return [
                'key' => $month->format('Y-m'),
                'label' => $month->translatedFormat('F Y'),
                'short' => $month->translatedFormat('M'),
            ];
        });
        $byMonth = $quotations->groupBy(fn ($q) => Carbon::parse($q->issue_date ?? $q->created_at)->format('Y-m'));
        $months = $months->map(function (array $month) use ($byMonth) {
            $rows = $byMonth->get($month['key']) ?? collect();
            $month['count'] = $rows->count();
            $month['value'] = (float) $rows->sum(fn ($q) => (float) $q->total);

            return $month;
        });
        $hasMonthData = $months->sum('count') > 0;

        $statusRows = collect(Quotation::STATUSES)->map(fn ($status) => [
            'status' => $status,
            'label' => __(ucfirst($status)),
            'count' => $quotations->where('status', $status)->count(),
            'value' => $sum($quotations->where('status', $status)),
        ])->filter(fn ($row) => $row['count'] > 0)->values();

        // Top products and customers are read off the quotations themselves, so a
        // figure here always ties back to a document that exists.
        $topProducts = DB::table('quotation_items')
            ->selectRaw('coalesce(product_name, ?) as name, sum(line_total) as value, sum(quantity) as qty', [__('Unnamed item')])
            ->groupByRaw('coalesce(product_name, ?)', [__('Unnamed item')])
            ->orderByDesc('value')
            ->limit(5)
            ->get()
            ->filter(fn ($row) => (float) $row->value > 0)
            ->values();

        $topCustomers = $quotations
            ->filter(fn ($q) => $q->company)
            ->groupBy(fn ($q) => $q->company->name)
            ->map(fn (Collection $rows, string $name) => [
                'name' => $name,
                'value' => (float) $rows->sum(fn ($q) => (float) $q->total),
                'count' => $rows->count(),
            ])
            ->filter(fn ($row) => $row['value'] > 0)
            ->sortByDesc('value')
            ->take(5)
            ->values();

        $recent = $quotations->sortByDesc(fn ($q) => $q->created_at)->take(5)->values();

        // Anything sent and not yet decided, whose validity runs out within a week.
        $expiring = $quotations
            ->whereIn('status', ['sent'])
            ->map(function ($q) use ($today) {
                $end = Carbon::parse($q->issue_date)->addDays((int) ($q->validity_days ?: 0));
                $q->expires_at = $end;
                $q->days_left = (int) $today->diffInDays($end, false);

                return $q;
            })
            ->filter(fn ($q) => $q->days_left >= 0 && $q->days_left <= 7)
            ->sortBy('days_left')
            ->values();

        $draftList = $drafts->sortByDesc(fn ($q) => $q->created_at)->take(5)->values();

        $lowStock = Product::query()
            ->where('is_active', true)
            ->where('stock_quantity', '<=', 5)
            ->orderBy('stock_quantity')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'stock_quantity']);

        return view('admin.pages.dashboard', [
            'figures' => $figures,
            'months' => $months,
            'hasMonthData' => $hasMonthData,
            'statusRows' => $statusRows,
            'topProducts' => $topProducts,
            'topCustomers' => $topCustomers,
            'recentQuotations' => $recent,
            'expiring' => $expiring,
            'draftList' => $draftList,
            'lowStock' => $lowStock,
            'currency' => \App\Models\Setting::value('currency', 'ج.م'),
        ]);
    }
}
