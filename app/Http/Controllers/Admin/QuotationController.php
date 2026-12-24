<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\Company;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Setting;
use App\Services\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Mpdf\Mpdf;

class QuotationController extends Controller
{
    public function __construct(
        protected QuotationService $quotationService
    ) {}

    public function index(Request $request): View
    {
        $quotations = Quotation::query()
            ->with('company')
            ->withCount('items')
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where('quotation_number', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pages.quotations.index', compact('quotations'));
    }

    public function create(): View
    {
        return view('admin.pages.quotations.create', $this->formData());
    }

    public function store(StoreQuotationRequest $request): RedirectResponse
    {
        $quotation = $this->quotationService->create($request->validated());

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('wa_ready', $request->input('then') === 'whatsapp')
            ->with('success', __('Quotation :number created. You can download it as PDF, Word or PowerPoint below.', ['number' => $quotation->quotation_number]));
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load('items', 'company');

        return view('admin.pages.quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation): View
    {
        $quotation->load('items');

        return view('admin.pages.quotations.edit', array_merge($this->formData(), compact('quotation')));
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->quotationService->update($quotation, $request->validated());

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', __('Quotation :number updated.', ['number' => $quotation->quotation_number]));
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        $number = $quotation->quotation_number;
        $quotation->delete();

        return redirect()
            ->route('admin.quotations.index')
            ->with('success', __('Quotation :number deleted.', ['number' => $number]));
    }

    /**
     * Browser view of the printable Arabic quotation.
     */
    public function printView(Quotation $quotation): View
    {
        return view('quotations.print', $this->printData($quotation) + ['pdf' => false]);
    }

    /**
     * Download the quotation as an Arabic RTL PDF.
     */
    public function pdf(Quotation $quotation)
    {
        $html = view('quotations.print', $this->printData($quotation) + ['pdf' => true])->render();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 8,
            'margin_bottom' => 8,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => $tempDir,
            'curlTimeout' => 5,
        ]);
        $mpdf->showImageErrors = false;
        $mpdf->SetDirectionality('rtl');
        if ($quotation->is_demo) {
            $mpdf->SetHTMLFooter('<div style="text-align:center;font-size:9px;color:#b45309;">بيانات تجريبية — عرض سعر تجريبي</div>');
        }
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$quotation->quotation_number.'.pdf"',
        ]);
    }

    public function word(Quotation $quotation, \App\Services\QuotationExportService $exports)
    {
        [$content, $filename] = $exports->useDesign($this->previewDesign())->word($quotation);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function powerpoint(Quotation $quotation, \App\Services\QuotationExportService $exports)
    {
        [$content, $filename] = $exports->useDesign($this->previewDesign())->powerpoint($quotation);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** The design asked for in the URL, when it is one we ship. */
    protected function previewDesign(): ?string
    {
        $design = (string) request('design');

        return array_key_exists($design, \App\Http\Controllers\Admin\SettingController::DESIGNS) ? $design : null;
    }

    protected function printData(Quotation $quotation): array
    {
        $quotation->load('items', 'company');

        $terms = collect(preg_split('/\r\n|\r|\n/', (string) Setting::value('quotation_terms', '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        return [
            'quotation' => $quotation,
            'terms' => $terms,
        ];
    }

    protected function formData(): array
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);

        // One payload for the whole picker: the catalogue cards, the search and
        // the line rows all read from it, so a card and a search hit fill a line
        // the same way.
        $productsPayload = Product::with('images')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'brand' => trim((string) $p->brand) ?: null,
                'stock' => $p->stock_quantity,
                'category_id' => $p->category_id,
                'category' => $p->category_name,
                'price' => (float) $p->price,
                'image' => $p->image_path
                    ? asset('storage/'.$p->image_path)
                    : ($p->images->first() ? asset('storage/'.$p->images->first()->path) : null),
                // The description is the line's own text; the specification is the
                // attribute list copied under it, so the two never repeat each other.
                'description' => trim((string) $p->description),
                'spec' => collect($p->attribute_rows)
                    ->map(fn ($row) => $row['label'].': '.$row['value'])
                    ->implode("\n"),
            ])
            ->values();

        // Catalogue tabs: categories in tree order, each with the products filed
        // under it or under any of its children.
        $categoryTree = app(\App\Services\CategoryService::class)->tree();

        $descendantIds = function ($category) use ($categoryTree, &$descendantIds) {
            $ids = [$category->id];
            foreach ($categoryTree as $candidate) {
                if (in_array($candidate->parent_id, $ids, true)) {
                    $ids = array_merge($ids, $descendantIds($candidate));
                }
            }

            return $ids;
        };

        $categories = $categoryTree
            ->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'name_en' => $category->name_en,
                'depth' => $category->depth ?? 0,
                'parent_id' => $category->parent_id,
                'product_ids' => $productsPayload->whereIn('category_id', $descendantIds($category))->pluck('id')->values(),
            ])
            ->values();

        $brands = $productsPayload
            ->filter(fn ($p) => $p['brand'])
            ->groupBy(fn ($p) => $p['brand'])
            ->map(fn ($group, $name) => ['name' => $name, 'product_ids' => $group->pluck('id')->values()])
            ->sortKeys()
            ->values();

        // Most quoted products, taken from the quotations themselves rather than
        // a flag someone has to keep up to date.
        $featured = QuotationItem::query()
            ->whereNotNull('product_id')
            ->selectRaw('product_id, count(*) as uses')
            ->groupBy('product_id')
            ->orderByDesc('uses')
            ->limit(18)
            ->pluck('product_id')
            ->filter(fn ($id) => $productsPayload->contains('id', $id))
            ->values();

        return compact('companies', 'productsPayload', 'categories', 'brands', 'featured');
    }
}
