<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use Illuminate\Http\RedirectResponse;

/**
 * Loads and clears the demo catalogue. Both buttons live on the analytics page,
 * so the showroom can be filled before a client visit and emptied in one click
 * when the real work starts.
 */
class DemoDataController extends Controller
{
    public function seed(): RedirectResponse
    {
        $counts = DemoData::counts();
        if ($counts['quotations'] > 0) {
            return back()->with('status', __('Demo data is already loaded.'));
        }

        $created = DemoData::seed();

        return back()->with('status', __('Demo data loaded: :q quotations, :p products, :c companies.', [
            'q' => $created['quotations'],
            'p' => $created['products'],
            'c' => $created['companies'],
        ]));
    }

    public function clear(): RedirectResponse
    {
        $removed = DemoData::purge();

        if (array_sum($removed) === 0) {
            return back()->with('status', __('There is no demo data to remove.'));
        }

        return back()->with('status', __('Demo data removed: :q quotations, :p products, :c companies.', [
            'q' => $removed['quotations'],
            'p' => $removed['products'],
            'c' => $removed['companies'],
        ]));
    }
}
