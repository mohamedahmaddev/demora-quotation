<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\Setting;
use Illuminate\Support\Collection;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory as PresentationIO;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Style\Alignment as SlideAlignment;
use PhpOffice\PhpPresentation\Style\Color as SlideColor;
use PhpOffice\PhpPresentation\Style\Fill;
use PhpOffice\PhpWord\IOFactory as WordIO;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Builds the quotation as a Word document and as a PowerPoint deck, using the
 * same company details, colours, terms and line data as the print and PDF views.
 */
class QuotationExportService
{
    private const BROWN = '6D4C2F';
    private const GOLD = 'C49A5C';
    private const CREAM = 'F8F3EA';

    /** The quotation as a PDF (mPDF), matching the print screen. */
    public function pdf(Quotation $quotation): string
    {
        $html = view('quotations.print', [
            'quotation' => $quotation->load('items.product', 'company'),
            'terms' => $this->terms(),
            'pdf' => true,
        ])->render();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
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
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    /** The terms and conditions clauses printed on every quotation. */
    public function terms(): \Illuminate\Support\Collection
    {
        $settings = \App\Http\Controllers\Admin\SettingController::all();

        return collect(preg_split('/\r\n|\r|\n/', (string) ($settings['quotation_terms'] ?? '')))
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->values();
    }

    /** @return array{0:string,1:string} [binary content, filename] */
    public function word(Quotation $quotation): array
    {
        $data = $this->data($quotation);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection([
            'marginLeft' => 700, 'marginRight' => 700, 'marginTop' => 500, 'marginBottom' => 500,
        ]);
        if (method_exists($section->getStyle(), 'setBidi')) {
            $section->getStyle()->setBidi(true);
        }

        $this->wordHeader($section, $data);
        $this->wordMeta($section, $data);
        $this->wordItems($section, $data);
        $this->wordTotals($section, $data);
        $this->wordTerms($section, $data);

        $writer = WordIO::createWriter($phpWord, 'Word2007');
        $temp = tempnam(sys_get_temp_dir(), 'demora-docx');
        $writer->save($temp);
        $content = (string) file_get_contents($temp);
        @unlink($temp);

        return [$content, $data['number'].'.docx'];
    }

    /** @return array{0:string,1:string} [binary content, filename] */
    public function powerpoint(Quotation $quotation): array
    {
        $data = $this->data($quotation);

        $deck = new PhpPresentation();
        $deck->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);

        // Slide 1: the price sheet itself.
        $slide = $deck->getActiveSlide();
        $this->slideHeader($slide, $data, __('عرض سعر / QUOTATION'));

        // Line-per-item instead of a table shape: PHPPresentation splits table width
        // evenly across columns, which clips Arabic product names.
        $body = $slide->createRichTextShape()->setWidth(880)->setHeight(340)->setOffsetX(40)->setOffsetY(118);
        $body->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_RIGHT);

        $head = $body->createTextRun(__('الصنف  |  الكمية  |  سعر الوحدة  |  الإجمالي')."\n");
        $head->getFont()->setSize(11)->setBold(true)->setColor(new SlideColor(self::BROWN));

        foreach ($data['items']->values() as $index => $item) {
            $name = trim((string) $item->product_name);
            $line = ($index + 1).'. '.$name.'  |  '.$item->quantity.'  |  '.$data['money']($item->unit_price).'  |  '.$data['money']($item->line_total);
            $run = $body->createTextRun($line."\n");
            $run->getFont()->setSize(12)->setBold(false)->setColor(new SlideColor('3A2C1C'));
        }

        $this->slideFooter($slide, $data);

        // Slide 2: totals and terms.
        $second = $deck->createSlide();
        $this->slideHeader($second, $data, __('الإجمالي والشروط'));

        $totals = $second->createRichTextShape()->setWidth(420)->setHeight(200)->setOffsetX(490)->setOffsetY(130);
        $totals->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_RIGHT);
        foreach ($data['totals'] as $label => $value) {
            $run = $totals->createTextRun($label.' : '.$data['money']($value)."\n");
            $run->getFont()->setSize(13)->setBold($label === __('الإجمالي النهائي'))->setColor(new SlideColor('4A3220'));
        }

        $terms = $second->createRichTextShape()->setWidth(420)->setHeight(300)->setOffsetX(50)->setOffsetY(130);
        $terms->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_RIGHT);
        $terms->createTextRun(__('الشروط والأحكام')."\n")->getFont()->setSize(14)->setBold(true)->setColor(new SlideColor('4A3220'));
        foreach ($data['terms'] as $term) {
            $terms->createTextRun('• '.$term."\n")->getFont()->setSize(11)->setColor(new SlideColor('3A2C1C'));
        }

        $this->slideFooter($second, $data);

        $writer = PresentationIO::createWriter($deck, 'PowerPoint2007');
        $temp = tempnam(sys_get_temp_dir(), 'demora-pptx');
        $writer->save($temp);
        $content = (string) file_get_contents($temp);
        @unlink($temp);

        return [$content, $data['number'].'.pptx'];
    }

    /** Everything both exports need, read once. */
    private function data(Quotation $quotation): array
    {
        $quotation->load('items.product', 'company');

        $settings = \App\Http\Controllers\Admin\SettingController::all();
        $currency = $settings['currency'] ?? 'ج.م';

        $terms = collect(preg_split('/\r\n|\r|\n/', (string) ($settings['quotation_terms'] ?? '')))
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->values();

        $totals = [
            __('إجمالي المنتجات') => (float) $quotation->subtotal,
        ];
        if ((float) $quotation->discount > 0) {
            $totals[__('خصم')] = (float) $quotation->discount;
        }
        $totals[__('ضريبة القيمة المضافة').' ('.rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.').'%)'] = (float) $quotation->vat_amount;
        $totals[__('الإجمالي النهائي')] = (float) $quotation->total;

        return [
            'quotation' => $quotation,
            'items' => $quotation->items->sortBy('sort_order')->values(),
            'settings' => $settings,
            'currency' => $currency,
            'money' => function ($value) use ($currency) {
                $value = (float) $value;
                $formatted = fmod($value, 1.0) === 0.0 ? number_format($value, 0) : number_format($value, 2);

                return $formatted.' '.$currency;
            },
            'terms' => $terms,
            'totals' => $totals,
            'number' => (string) $quotation->quotation_number,
            'company' => (string) ($quotation->company->name ?? ''),
            'issue' => optional($quotation->issue_date)->format('d / m / Y'),
            'validity' => (int) $quotation->validity_days,
        ];
    }

    private function wordHeader($section, array $data): void
    {
        $table = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
        $table->addRow();
        $left = $table->addCell(4500);
        $left->addText($data['settings']['company_name_ar'] ?? '', ['bold' => true, 'size' => 16, 'color' => self::BROWN], ['alignment' => Jc::RIGHT]);
        $left->addText($data['settings']['company_name'] ?? '', ['size' => 11, 'color' => '8A7A66'], ['alignment' => Jc::RIGHT]);

        $right = $table->addCell(4500);
        $right->addText($data['settings']['company_phone'] ?? '', ['size' => 10], ['alignment' => Jc::LEFT]);
        $right->addText($data['settings']['company_email'] ?? '', ['size' => 10], ['alignment' => Jc::LEFT]);
        $right->addText($data['settings']['company_address'] ?? '', ['size' => 10], ['alignment' => Jc::LEFT]);

        $banner = $section->addTable(['borderSize' => 0, 'cellMargin' => 60]);
        $banner->addRow();
        $cell = $banner->addCell(9000, ['bgColor' => self::BROWN]);
        $cell->addText(__('عرض سعر / QUOTATION'), ['bold' => true, 'size' => 15, 'color' => 'FFFFFF'], ['alignment' => Jc::CENTER]);
    }

    private function wordMeta($section, array $data): void
    {
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'E6D9C3', 'cellMargin' => 60]);
        $table->addRow();
        $a = $table->addCell(4500, ['bgColor' => self::CREAM]);
        $a->addText(__('رقم العرض').': '.$data['number'], ['bold' => true, 'size' => 11], ['alignment' => Jc::RIGHT]);
        $a->addText(__('تاريخ العرض').': '.$data['issue'], ['size' => 10], ['alignment' => Jc::RIGHT]);
        $a->addText(__('صلاحية العرض').': '.$data['validity'].' '.__('يوم'), ['size' => 10], ['alignment' => Jc::RIGHT]);

        $b = $table->addCell(4500, ['bgColor' => self::CREAM]);
        $b->addText(__('السيد / شركة').': '.$data['company'], ['bold' => true, 'size' => 11], ['alignment' => Jc::RIGHT]);
        $b->addText(__('تحية طيبة وبعد،،،'), ['size' => 10], ['alignment' => Jc::RIGHT]);
        $b->addText(__('يسعدنا أن نقدم لسيادتكم عرض السعر التالي على منتجاتنا المتميزة'), ['size' => 10], ['alignment' => Jc::RIGHT]);
    }

    private function wordItems($section, array $data): void
    {
        $section->addTextBreak(1);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'D9C9AE', 'cellMargin' => 60]);
        $table->addRow(400);
        foreach ([__('م'), __('صورة المنتج'), __('اسم المنتج والتفاصيل'), __('الكمية'), __('سعر الوحدة'), __('الإجمالي')] as $label) {
            $cell = $table->addCell(1400, ['bgColor' => self::BROWN]);
            $cell->addText($label, ['bold' => true, 'size' => 10, 'color' => 'FFFFFF'], ['alignment' => Jc::CENTER]);
        }

        foreach ($data['items'] as $index => $item) {
            $table->addRow();
            $table->addCell(500)->addText((string) ($index + 1), ['size' => 10], ['alignment' => Jc::CENTER]);

            $imageCell = $table->addCell(1200);
            $path = $item->displayImagePath();
            if ($path && is_file(storage_path('app/public/'.$path))) {
                $imageCell->addImage(storage_path('app/public/'.$path), ['width' => 58, 'height' => 44, 'wrappingStyle' => 'inline']);
            }

            $nameCell = $table->addCell(2800);
            $nameCell->addText((string) $item->product_name, ['bold' => true, 'size' => 10], ['alignment' => Jc::RIGHT]);
            foreach (preg_split('/\r\n|\r|\n/', (string) $item->specification) as $line) {
                if (trim((string) $line) !== '') {
                    $nameCell->addText(trim((string) $line), ['size' => 8, 'color' => '6B5B4A'], ['alignment' => Jc::RIGHT]);
                }
            }

            $table->addCell(700)->addText((string) $item->quantity, ['size' => 10], ['alignment' => Jc::CENTER]);
            $table->addCell(1400)->addText($data['money']($item->unit_price), ['size' => 10], ['alignment' => Jc::CENTER]);
            $table->addCell(1400)->addText($data['money']($item->line_total), ['bold' => true, 'size' => 10], ['alignment' => Jc::CENTER]);
        }
    }

    private function wordTotals($section, array $data): void
    {
        $section->addTextBreak(1);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'E6D9C3', 'cellMargin' => 60]);
        foreach ($data['totals'] as $label => $value) {
            $final = $label === __('الإجمالي النهائي');
            $table->addRow();
            $table->addCell(2600, ['bgColor' => $final ? self::BROWN : self::CREAM])
                ->addText($label, ['bold' => $final, 'size' => 11, 'color' => $final ? 'FFFFFF' : '4A3220'], ['alignment' => Jc::RIGHT]);
            $table->addCell(2400, ['bgColor' => $final ? self::BROWN : self::CREAM])
                ->addText($data['money']($value), ['bold' => true, 'size' => 11, 'color' => $final ? 'FFFFFF' : '4A3220'], ['alignment' => Jc::CENTER]);
        }
    }

    private function wordTerms($section, array $data): void
    {
        if ($data['terms']->isEmpty()) {
            return;
        }

        $section->addTextBreak(1);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'E6D9C3', 'cellMargin' => 60]);
        $table->addRow();
        $table->addCell(9000, ['bgColor' => self::BROWN])
            ->addText(__('الشروط والأحكام'), ['bold' => true, 'size' => 11, 'color' => 'FFFFFF'], ['alignment' => Jc::RIGHT]);
        $cell = $table->addRow()->addCell(9000, ['bgColor' => 'FFFDF8']);
        foreach ($data['terms'] as $term) {
            $cell->addText('• '.$term, ['size' => 9], ['alignment' => Jc::RIGHT]);
        }
    }

    private function slideHeader($slide, array $data, string $title): void
    {
        $band = $slide->createRichTextShape()->setWidth(960)->setHeight(40)->setOffsetX(0)->setOffsetY(0);
        $band->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new SlideColor(self::BROWN));
        $band->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_CENTER);
        $band->createTextRun($title)->getFont()->setSize(18)->setBold(true)->setColor(new SlideColor(SlideColor::COLOR_WHITE));

        $head = $slide->createRichTextShape()->setWidth(960)->setHeight(60)->setOffsetX(0)->setOffsetY(44);
        $head->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_RIGHT);
        $head->createTextRun(($data['settings']['company_name_ar'] ?? '').' — '.($data['settings']['company_name'] ?? '')."\n")
            ->getFont()->setSize(14)->setBold(true)->setColor(new SlideColor('4A3220'));
        $head->createTextRun($data['number'].'  |  '.$data['issue'].'  |  '.$data['company'])
            ->getFont()->setSize(11)->setColor(new SlideColor('8A7A66'));
    }

    private function slideFooter($slide, array $data): void
    {
        $footer = $slide->createRichTextShape()->setWidth(960)->setHeight(30)->setOffsetX(0)->setOffsetY(505);
        $footer->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new SlideColor(self::GOLD));
        $footer->getActiveParagraph()->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_CENTER);
        $footer->createTextRun(trim(($data['settings']['company_phone'] ?? '').'  |  '.($data['settings']['company_email'] ?? '').'  |  '.($data['settings']['company_address'] ?? '')))
            ->getFont()->setSize(10)->setColor(new SlideColor('3A2C1C'));
    }

    private function fillCell($cell, string $hex): void
    {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new SlideColor($hex));
    }
}
