<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Services\QuotationExportService;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The customer-facing quotation page. No sign-in: the long random token in the URL
 * is the only thing that grants access, and it reaches exactly one quotation.
 */
class PublicQuotationController extends Controller
{
    public function __construct(private readonly QuotationExportService $exports) {}

    public function show(string $token): View|Response
    {
        $quotation = $this->find($token);
        if ($quotation->publicState() !== 'open') {
            return $this->notice($quotation);
        }

        return view('quotations.print', [
            'quotation' => $quotation,
            'terms' => $this->exports->terms(),
            'pdf' => false,
            'public' => true,
        ]);
    }

    public function pdf(string $token): Response
    {
        $quotation = $this->find($token);
        if ($quotation->publicState() !== 'open') {
            return $this->notice($quotation);
        }

        return response($this->exports->pdf($quotation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$quotation->quotation_number.'.pdf"',
        ]);
    }

    public function word(string $token): Response
    {
        $quotation = $this->find($token);
        if ($quotation->publicState() !== 'open') {
            return $this->notice($quotation);
        }
        [$content, $filename] = $this->exports->word($quotation);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function powerpoint(string $token): Response
    {
        $quotation = $this->find($token);
        if ($quotation->publicState() !== 'open') {
            return $this->notice($quotation);
        }
        [$content, $filename] = $this->exports->powerpoint($quotation);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Replaces the quotation entirely: no items, no prices, only who to call. */
    private function notice(Quotation $quotation): Response
    {
        $state = $quotation->publicState();

        return response()->view('quotations.unavailable', [
            'state' => $state,
            'number' => $quotation->quotation_number,
            'company' => $quotation->company?->name,
            'issued' => $quotation->issue_date?->translatedFormat('j F Y'),
            'phone' => \App\Models\Setting::value('company_phone', ''),
            'email' => \App\Models\Setting::value('company_email', ''),
            'companyName' => \App\Models\Setting::value('company_name_ar', 'ديمورا للأثاث المكتبي'),
        ], 200, ['X-Robots-Tag' => 'noindex']);
    }

    private function find(string $token): Quotation
    {
        abort_unless(strlen($token) >= 32, 404);

        return Quotation::where('public_token', $token)->firstOrFail();
    }
}
