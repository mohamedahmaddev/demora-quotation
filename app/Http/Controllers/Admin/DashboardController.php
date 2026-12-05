<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.dashboard', [
            'productCount' => Product::count(),
            'companyCount' => Company::count(),
            'categoryCount' => Category::count(),
            'quotationCount' => Quotation::count(),
            'recentQuotations' => Quotation::with('company')->latest()->limit(6)->get(),
        ]);
    }
}
