<?php

namespace App\Services;

use App\Models\Quotation;
use App\Models\Setting;
use Illuminate\Support\Collection;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory as PresentationIO;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Style\Alignment as SlideAlignment;
use PhpOffice\PhpPresentation\Style\Border;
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

    /** Design picked in the preview, so exports match what the admin sees. */
    private ?string $designOverride = null;

    public function useDesign(?string $design): static
    {
        $this->designOverride = $design;

        return $this;
    }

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

        if (in_array($data['design'], ['matrix', 'premium', 'editorial', 'invoice'], true)) {
            $this->wordCover($phpWord->addSection([
                'marginLeft' => 0, 'marginRight' => 0, 'marginTop' => 0, 'marginBottom' => 0,
                'pageSizeW' => 11906, 'pageSizeH' => 16838,
            ]), $data);
        }

        $section = $phpWord->addSection([
            'marginLeft' => 700, 'marginRight' => 700, 'marginTop' => 500, 'marginBottom' => 500,
        ]);
        if (method_exists($section->getStyle(), 'setBidi')) {
            $section->getStyle()->setBidi(true);
        }

        if ($quotation->is_demo) {
            $banner = $section->addTable(['borderSize' => 0, 'cellMargin' => 60]);
            $banner->addRow();
            $cell = $banner->addCell(9000, ['bgColor' => 'FDE68A']);
            $cell->addText(
                'بيانات تجريبية — عرض سعر للعرض فقط، وليس عرضًا حقيقيًا · Demo data: sample quotation, not a real offer',
                ['bold' => true, 'size' => 11, 'color' => '7C2D12'],
                ['alignment' => 'center']
            );
        }

        $this->wordHeader($section, $data);
        $this->wordMeta($section, $data);
        $this->wordItems($section, $data);
        $this->wordTotals($section, $data);
        $this->wordTerms($section, $data);
        $this->wordAdvantages($section, $data);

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

        $items = $data['items'];
        $rowHeight = $items->count() <= 3 ? 66 : ($items->count() <= 5 ? 48 : 40);
        $perPage = max(1, (int) floor((300 - 34) / $rowHeight));
        $pages = $items->chunk($perPage)->values();
        if ($pages->isEmpty()) {
            $pages = collect([collect()]);
        }

        $cover = in_array($data['design'], ['matrix', 'premium', 'editorial', 'invoice'], true);
        if ($cover) {
            $this->slideCover($deck->getActiveSlide(), $data);
        }
        $hasAdvantages = $cover && $data['advantages']->isNotEmpty();
        $totalSlides = $pages->count() + 1 + ($hasAdvantages ? 1 : 0);
        foreach ($pages as $pageIndex => $pageItems) {
            $slide = ($pageIndex === 0 && ! $cover) ? $deck->getActiveSlide() : $deck->createSlide();
            $this->slideChrome($slide, $data, $pageIndex + 1, $totalSlides);
            if ($pageIndex === 0) {
                $this->slideLetterhead($slide, $data);
            }
            $this->slideItems($slide, $data, $pageItems, $pageIndex * $perPage, $pageIndex === 0 ? 212 : 126, $rowHeight);
        }

        $last = $deck->createSlide();
        $this->slideChrome($last, $data, $totalSlides, $totalSlides);
        $this->slideTotals($last, $data);
        $this->slideTerms($last, $data);

        if ($hasAdvantages) {
            $advantages = $deck->createSlide();
            $this->slideChrome($advantages, $data, $totalSlides, $totalSlides);
            $this->slideAdvantages($advantages, $data);
        }

        if ($quotation->is_demo) {
            foreach ($deck->getAllSlides() as $slide) {
                $strip = $slide->createRichTextShape()->setWidth(960)->setHeight(26)->setOffsetX(0)->setOffsetY(60);
                $strip->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color('FDE68A'));
                $this->line(
                    $strip,
                    'بيانات تجريبية — عرض سعر تجريبي · Demo data: sample quotation',
                    11,
                    true,
                    '7C2D12',
                    SlideAlignment::HORIZONTAL_CENTER,
                    SlideAlignment::VERTICAL_CENTER
                );
            }
        }

        $writer = PresentationIO::createWriter($deck, 'PowerPoint2007');
        $temp = tempnam(sys_get_temp_dir(), 'demora-pptx');
        $writer->save($temp);
        $content = (string) file_get_contents($temp);
        @unlink($temp);

        return [$content, $data['number'].'.pptx'];
    }

    /** Cover slide for the company design: photo, translucent band, logo, title. */
    private function slideCover($slide, array $data): void
    {
        // Same artwork as the PDF/Word cover, rendered for a 16:9 slide (no pasted band).
        $design = $data['design'] ?? 'matrix';
        $art = public_path('images/cover-'.$design.'-slide.jpg');
        if (! is_file($art)) {
            $art = public_path('images/quotation-cover-slide.jpg');
        }
        if (is_file($art)) {
            $shape = $slide->createDrawingShape();
            $shape->setPath($art)->setWidth(960)->setHeight(540)->setOffsetX(0)->setOffsetY(0);

            return;
        }

        $photo = public_path('images/quotation-cover-frost.jpg');
        if (is_file($photo)) {
            $shape = $slide->createDrawingShape();
            $shape->setPath($photo)->setWidth(960)->setHeight(540)->setOffsetX(0)->setOffsetY(0);
        }
        $logo = $this->logoFile();
        if ($logo) {
            $pic = $slide->createDrawingShape();
            $pic->setPath($logo)->setWidth(230)->setHeight(75)->setOffsetX(365)->setOffsetY(200);
        }
        $this->line($slide, 'عرض سعر', 40, true, self::BROWN, SlideAlignment::HORIZONTAL_CENTER, 300, 270);
        $this->line($slide, 'QUOTATION', 14, false, '8A7A63', SlideAlignment::HORIZONTAL_CENTER, 330, 330);
    }

    /** Inner-slide colours follow the print design the admin picked. */
    private function palette(array $data): array
    {
        $design = $data['design'] ?? 'matrix';

        return match ($design) {
            'elegant' => ['band' => 'C49A5C', 'accent' => '6D4C2F', 'paper' => 'FDFAF4', 'ink' => '6D4C2F', 'muted' => '8A7A63', 'bandText' => 'FFFFFF'],
            'minimal' => ['band' => 'FFFFFF', 'accent' => '6D4C2F', 'paper' => 'FBFBF8', 'ink' => '3A2C1C', 'muted' => '6B5B4A', 'bandText' => '6D4C2F'],
            'basic' => ['band' => '4A3220', 'accent' => '6D4C2F', 'paper' => 'F4EFE6', 'ink' => '4A3220', 'muted' => '6B5B4A', 'bandText' => 'FFFFFF'],
            'premium' => ['band' => '241A13', 'accent' => 'B8893B', 'paper' => 'F7EFE1', 'ink' => '241A13', 'muted' => '8A7A63', 'bandText' => 'F3E7D2'],
            'editorial' => ['band' => 'B8893B', 'accent' => '241A13', 'paper' => 'FAF7F1', 'ink' => '241A13', 'muted' => '6B5B4A', 'bandText' => 'FFFFFF'],
            'invoice' => ['band' => '6D4C2F', 'accent' => 'B8893B', 'paper' => 'FBF8F3', 'ink' => '3A2C1C', 'muted' => '6B5B4A', 'bandText' => 'FFFFFF'],
            'matrix' => ['band' => '6D4C2F', 'accent' => 'C49A5C', 'paper' => 'FFFDF8', 'ink' => '3A2C1C', 'muted' => '6B5B4A', 'bandText' => 'FFFFFF'],
            default => ['band' => self::BROWN, 'accent' => self::GOLD, 'paper' => self::CREAM, 'ink' => '3A2C1C', 'muted' => '6B5B4A', 'bandText' => 'FFFFFF'],
        };
    }

    /** The advantages block as its own slide. */
    private function slideAdvantages($slide, array $data): void
    {
        $pal = $this->palette($data);

        $head = $slide->createRichTextShape()->setWidth(920)->setHeight(40)->setOffsetX(20)->setOffsetY(80);
        $head->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['band']));
        $this->line($head, 'مميزات التعامل مع شركة ديمورا للأثاث', 16, true, $pal['bandText'], SlideAlignment::HORIZONTAL_CENTER, SlideAlignment::VERTICAL_CENTER);

        $body = $slide->createRichTextShape()->setWidth(920)->setHeight(300)->setOffsetX(20)->setOffsetY(126);
        $body->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['paper']));
        foreach ($data['advantages'] as $advantage) {
            $this->line($body, '- '.$advantage, 13, false, $pal['ink']);
        }

        if ($data['closing'] !== '') {
            $closing = $slide->createRichTextShape()->setWidth(920)->setHeight(40)->setOffsetX(20)->setOffsetY(440);
            $this->line($closing, $data['closing'], 15, true, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER);
        }
    }

    /** Brown banner, gold hairline, logo and footer band shared by every slide. */
    private function slideChrome($slide, array $data, int $page = 1, int $pages = 1): void
    {
        $pal = $this->palette($data);

        $band = $slide->createRichTextShape()->setWidth(960)->setHeight(60)->setOffsetX(0)->setOffsetY(0);
        $band->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['band']));
        $this->line($band, __('عرض سعر / QUOTATION'), 22, true, $pal['bandText'], SlideAlignment::HORIZONTAL_CENTER, SlideAlignment::VERTICAL_CENTER);

        $hair = $slide->createRichTextShape()->setWidth(960)->setHeight(5)->setOffsetX(0)->setOffsetY(60);
        $hair->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['accent']));

        $footer = $slide->createRichTextShape()->setWidth(960)->setHeight(30)->setOffsetX(0)->setOffsetY(498);
        $footer->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['accent']));
        $contact = trim(($data['settings']['company_phone'] ?? '').'  |  '.($data['settings']['company_email'] ?? '').'  |  '.($data['settings']['company_address'] ?? ''));
        $this->line($footer, $contact.'     ·     '.__('صفحة').' '.$page.' / '.$pages, 9, false, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER, SlideAlignment::VERTICAL_CENTER);

        $logo = $this->logoFile();
        if ($logo) {
            $size = @getimagesize($logo) ?: [0, 0];
            $height = 46;
            $width = $size[1] > 0 ? (int) round($size[0] * $height / $size[1]) : 60;
            $slide->createDrawingShape()
                ->setPath($logo)
                ->setHeight($height)
                ->setWidth($width)
                ->setOffsetX(24)
                ->setOffsetY(70);
        }
    }

    private function slideLetterhead($slide, array $data): void
    {
        // The contact details live in the footer band on every slide, so the letterhead stays clean.
        $pal = $this->palette($data);

        $head = $slide->createRichTextShape()->setWidth(600)->setHeight(36)->setOffsetX(320)->setOffsetY(74);
        $this->line($head, trim(($data['settings']['company_name_ar'] ?? '').' · '.($data['settings']['company_name'] ?? '')), 15, true, $pal['ink']);

        $meta = $slide->createRichTextShape()->setWidth(920)->setHeight(80)->setOffsetX(20)->setOffsetY(118);
        $meta->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['paper']));

        $right = $slide->createRichTextShape()->setWidth(440)->setHeight(40)->setOffsetX(490)->setOffsetY(130);
        $this->line($right, __('رقم العرض').': '.$data['number'], 11, true, $pal['ink']);
        $this->line($right, __('تاريخ العرض').': '.$data['issue'].'      '.__('صلاحية العرض').': '.$data['validity'].' '.__('يوم'), 10, false, $pal['ink']);

        $left = $slide->createRichTextShape()->setWidth(440)->setHeight(40)->setOffsetX(35)->setOffsetY(130);
        $this->line($left, __('السيد / شركة').': '.$data['company'], 11, true, $pal['ink']);
        $this->line($left, __('تحية طيبة وبعد،،،'), 9, false, $pal['ink']);
    }

    /** A real table: brown header row, bordered cells, photo column filled with drawings. */
    private function slideItems($slide, array $data, $items, int $startIndex, int $top, int $rowHeight): void
    {
        $widths = [154, 140, 66, 442, 80, 38];

        $put = function ($cell, string $text, int $size, bool $bold, string $color, string $align, bool $first) {
            $paragraph = $first ? $cell->getParagraph(0) : $cell->createParagraph();
            if (count($paragraph->getRichTextElements()) > 0) {
                $paragraph = $cell->createParagraph();
            }
            $paragraph->getAlignment()->setHorizontal($align);
            $paragraph->createTextRun($text)->getFont()->setSize($size)->setBold($bold)->setColor($this->color($color));
        };

        $pal = $this->palette($data);

        $table = $slide->createTableShape(count($widths));
        $table->setWidth(array_sum($widths))->setOffsetX(20)->setOffsetY($top);

        $header = $table->createRow()->setHeight(34);
        $labels = $data['design'] === 'matrix'
            ? ['Total price', 'Price per item', 'Quantity', 'Description', 'Picture', 'Item no.']
            : [__('الإجمالي'), __('سعر الوحدة'), __('الكمية'), __('اسم المنتج والتفاصيل'), __('صورة المنتج'), __('م')];
        foreach ($labels as $i => $label) {
            $cell = $header->getCell($i);
            $cell->setWidth($widths[$i]);
            $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['band']));
            $this->border($cell, $pal['accent']);
            $put($cell, $label, 10, true, $pal['bandText'], SlideAlignment::HORIZONTAL_CENTER, true);
        }

        $photoTop = $top + 34;
        foreach ($items as $index => $item) {
            $row = $table->createRow()->setHeight($rowHeight);
            $cells = [];
            for ($i = 0; $i < count($widths); $i++) {
                $cells[$i] = $row->getCell($i);
                $cells[$i]->setWidth($widths[$i]);
                $cells[$i]->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color('FFFFFF'));
                $this->border($cells[$i], 'D9C9AE');
            }

            // Slide rows have a fixed height, so long text is trimmed instead of spilling over the next row.
            $name = trim((string) $item->product_name);
            $nameLimit = $rowHeight >= 56 ? 62 : 40;
            if (mb_strlen($name) > $nameLimit) {
                $name = rtrim(mb_substr($name, 0, $nameLimit)).'…';
            }
            $specLimit = $rowHeight >= 56 ? 2 : 1;
            $put($cells[5], (string) ($startIndex + $index + 1), 10, false, $pal['muted'], SlideAlignment::HORIZONTAL_CENTER, true);
            $put($cells[3], $name, 10, true, $pal['ink'], SlideAlignment::HORIZONTAL_RIGHT, true);
            // The line description is what the customer reads, so it comes first
            // when a slide row only has space for one or two lines.
            $specLines = collect(preg_split('/\r\n|\r|\n/', trim((string) $item->description."\n".(string) $item->specification)))
                ->map(function ($line) {
                    $line = trim((string) $line);

                    return mb_strlen($line) > 78 ? rtrim(mb_substr($line, 0, 78)).'…' : $line;
                })->filter()->take($specLimit);
            foreach ($specLines as $line) {
                $put($cells[3], $line, 8, false, $pal['muted'], SlideAlignment::HORIZONTAL_RIGHT, false);
            }
            $put($cells[2], (string) $item->quantity, 10, false, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER, true);
            $put($cells[1], $data['money']($item->unit_price), 10, false, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER, true);
            $put($cells[0], $data['money']($item->line_total), 11, true, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER, true);

            $photo = $this->itemPhotoFile($item);
            if ($photo) {
                $slide->createDrawingShape()
                    ->setPath($photo)
                    ->setWidth(66)
                    ->setHeight($rowHeight - 10)
                    ->setOffsetX(20 + $widths[0] + $widths[1] + $widths[2] + $widths[3] + 7)
                    ->setOffsetY($photoTop + $index * $rowHeight + 5);
            }
        }
    }

    private function slideTotals($slide, array $data): void
    {
        $pal = $this->palette($data);

        $title = $slide->createRichTextShape()->setWidth(450)->setHeight(30)->setOffsetX(490)->setOffsetY(66);
        $this->line($title, __('الإجمالي'), 15, true, $pal['ink']);

        $table = $slide->createTableShape(2);
        $table->setWidth(450)->setOffsetX(490)->setOffsetY(102);

        foreach ($data['totals'] as $label => $value) {
            $final = $label === __('الإجمالي النهائي');
            $row = $table->createRow()->setHeight($final ? 42 : 34);
            $left = $row->getCell(0);
            $right = $row->getCell(1);
            $left->setWidth(300);
            $right->setWidth(150);
            foreach ([$left, $right] as $cell) {
                $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($final ? $pal['band'] : $pal['paper']));
                $this->border($cell, $final ? $pal['accent'] : $pal['accent']);
            }
            $left->getParagraph(0)->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_RIGHT);
            $left->getParagraph(0)->createTextRun($label)->getFont()->setSize($final ? 13 : 11)->setBold($final)->setColor($this->color($final ? $pal['bandText'] : $pal['ink']));
            $right->getParagraph(0)->getAlignment()->setHorizontal(SlideAlignment::HORIZONTAL_CENTER);
            $right->getParagraph(0)->createTextRun($data['money']($value))->getFont()->setSize($final ? 14 : 11)->setBold(true)->setColor($this->color($final ? $pal['bandText'] : $pal['ink']));
        }
    }

    private function slideTerms($slide, array $data): void
    {
        if ($data['terms']->isEmpty()) {
            return;
        }

        $pal = $this->palette($data);

        $head = $slide->createRichTextShape()->setWidth(440)->setHeight(30)->setOffsetX(24)->setOffsetY(66);
        $head->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['band']));
        $this->line($head, __('الشروط والأحكام'), 13, true, $pal['bandText'], SlideAlignment::HORIZONTAL_CENTER, SlideAlignment::VERTICAL_CENTER);

        $body = $slide->createRichTextShape()->setWidth(440)->setHeight(min(360, 20 + $data['terms']->count() * 19))->setOffsetX(24)->setOffsetY(96);
        $body->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['paper']));
        foreach ($data['terms'] as $term) {
            $this->line($body, '• '.$term, 11, false, $pal['ink']);
        }

        $thanks = $slide->createRichTextShape()->setWidth(920)->setHeight(44)->setOffsetX(20)->setOffsetY(268);
        $thanks->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($pal['paper']));
        $this->line($thanks, __('شكراً لتعاملكم معنا — الأسعار بالجنيه المصري وتشمل ضريبة القيمة المضافة المذكورة أعلاه'), 12, true, $pal['ink'], SlideAlignment::HORIZONTAL_CENTER, SlideAlignment::VERTICAL_CENTER);

        $sign = $slide->createRichTextShape()->setWidth(920)->setHeight(30)->setOffsetX(20)->setOffsetY(322);
        $this->line($sign, __('للاستفسار').': '.trim(($data['settings']['company_phone'] ?? '').'  |  '.($data['settings']['company_email'] ?? '')), 10, false, $pal['muted'], SlideAlignment::HORIZONTAL_CENTER);
    }

    /** PHPPresentation colours are ARGB, so a 6-digit hex needs the alpha prefix. */
    private function color(string $hex): SlideColor
    {
        $hex = strtoupper(ltrim($hex, '#'));

        return new SlideColor(strlen($hex) === 6 ? 'FF'.$hex : $hex);
    }

    /** Cell borders all round, thin and visible. */
    private function border($cell, string $color): void
    {
        $borders = $cell->getBorders();
        foreach (['getLeft', 'getRight', 'getTop', 'getBottom'] as $side) {
            $borders->{$side}()->setLineStyle(Border::LINE_SINGLE)->setLineWidth(1)->setColor($this->color($color));
        }
    }

    /** The company logo as a file path the PowerPoint writer can embed. */
    private function logoFile(): ?string
    {
        $custom = (string) Setting::value('company_logo');
        if ($custom !== '') {
            if (preg_match('#^data:image/[a-zA-Z]+;base64,(.+)$#', $custom, $matches)) {
                $temp = tempnam(sys_get_temp_dir(), 'demora-logo');
                file_put_contents($temp, (string) base64_decode($matches[1]));

                return is_file($temp) ? $temp : null;
            }
            $path = storage_path('app/public/'.ltrim($custom, '/'));
            if (is_file($path)) {
                return $path;
            }
        }

        // On photos and on the cover the white box behind the logo must not show.
        $transparent = public_path('images/demora-logo-transparent.png');
        if (is_file($transparent)) {
            return $transparent;
        }

        $default = public_path('images/demora-logo.png');

        return is_file($default) ? $default : null;
    }

    /** The product photo as a local file, or null when the product has none. */
    private function itemPhotoFile($item): ?string
    {
        $path = $item->displayImagePath();
        if (! $path) {
            return null;
        }
        $file = storage_path('app/public/'.$path);

        return is_file($file) ? $file : null;
    }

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
        if ((float) $quotation->vat_rate > 0) {
            $totals[__('ضريبة القيمة المضافة').' ('.rtrim(rtrim(number_format((float) $quotation->vat_rate, 2), '0'), '.').'%)'] = (float) $quotation->vat_amount;
        }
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
            'design' => $this->designOverride ?: \App\Http\Controllers\Admin\SettingController::design(),
            'advantages' => collect(preg_split('/\r\n|\r|\n/', (string) ($settings['quotation_advantages'] ?? '')))
                ->map(fn ($line) => trim((string) $line))->filter()->values(),
            'closing' => trim((string) ($settings['quotation_closing'] ?? '')),
            'totals' => $totals,
            'number' => (string) $quotation->quotation_number,
            'company' => (string) ($quotation->company->name ?? ''),
            'issue' => optional($quotation->issue_date)->format('d / m / Y'),
            'validity' => (int) $quotation->validity_days,
        ];
    }

    /** Cover page for the company design: photo, logo, title, band. */
    private function wordCover($section, array $data): void
    {
        // The cover is one full-page image so Word, PDF and the print page look the same.
        $design = $data['design'] ?? 'matrix';
        if ($design !== 'matrix') {
            $designCover = public_path('images/cover-'.$design.'.jpg');
            if (is_file($designCover)) {
                $section->addImage($designCover, ['width' => 592, 'height' => 838]);
                // No page break: the content section that follows starts a new page.

                return;
            }
        }
        $page = public_path('images/quotation-cover-page.jpg');
        if (is_file($page)) {
            $section->addImage($page, ['width' => 592, 'height' => 838]);

            return;
        }

        // Fallback: photograph plus the logo and title stacked underneath.
        $cover = public_path('images/quotation-cover-frost.jpg');
        if (! is_file($cover)) {
            $cover = public_path('images/quotation-cover.jpg');
        }
        if (is_file($cover)) {
            $section->addImage($cover, ['width' => 540, 'alignment' => Jc::CENTER]);
        }
        $logo = $this->logoFile();
        if ($logo) {
            $section->addImage($logo, ['height' => 64, 'alignment' => Jc::CENTER]);
        }
        $section->addText('عرض سعر', ['bold' => true, 'size' => 32, 'color' => self::BROWN], ['alignment' => Jc::CENTER, 'spaceBefore' => 200]);
        $section->addText('QUOTATION', ['size' => 15, 'color' => '8A7A63'], ['alignment' => Jc::CENTER]);
        $section->addPageBreak();
    }

    /** The company advantages block, printed on every quotation. */
    private function wordAdvantages($section, array $data): void
    {
        if ($data['advantages']->isEmpty()) {
            return;
        }

        $section->addTextBreak(1);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => 'E6D9C3', 'cellMargin' => 60]);
        $table->addRow();
        $table->addCell(9000, ['bgColor' => self::BROWN])->addText(
            'مميزات التعامل مع شركة ديمورا للأثاث',
            ['bold' => true, 'size' => 11, 'color' => 'FFFFFF'],
            ['alignment' => Jc::RIGHT]
        );
        $cell = $table->addRow()->addCell(9000, ['bgColor' => 'FFFDF8']);
        foreach ($data['advantages'] as $advantage) {
            $cell->addText('- '.$advantage, ['size' => 9], ['alignment' => Jc::RIGHT]);
        }

        if ($data['closing'] !== '') {
            $section->addText($data['closing'], ['bold' => true, 'size' => 11, 'color' => self::BROWN], ['alignment' => Jc::CENTER, 'spaceBefore' => 160]);
        }
    }

    private function wordHeader($section, array $data): void
    {
        $logo = $this->logoFile();
        if ($logo) {
            $logoTable = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
            $logoTable->addRow();
            $logoTable->addCell(4500);
            $logoTable->addCell(4500, ['valign' => 'center'])->addImage($logo, ['height' => 46, 'wrappingStyle' => 'inline']);
        }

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
            $table->addCell(560)->addText((string) ($index + 1), ['size' => 10], ['alignment' => Jc::CENTER]);

            $imageCell = $table->addCell(1100);
            $path = $item->displayImagePath();
            if ($path && is_file(storage_path('app/public/'.$path))) {
                $imageCell->addImage(storage_path('app/public/'.$path), ['width' => 58, 'height' => 44, 'wrappingStyle' => 'inline']);
            }

            $nameCell = $table->addCell(3200);
            $nameCell->addText((string) $item->product_name, ['bold' => true, 'size' => 10], ['alignment' => Jc::RIGHT]);
            foreach (preg_split('/\r\n|\r|\n/', trim((string) $item->description."\n".(string) $item->specification)) as $line) {
                if (trim((string) $line) !== '') {
                    $nameCell->addText(trim((string) $line), ['size' => 8, 'color' => '6B5B4A'], ['alignment' => Jc::RIGHT]);
                }
            }

            $table->addCell(620)->addText((string) $item->quantity, ['size' => 10], ['alignment' => Jc::CENTER]);
            $table->addCell(1260)->addText($data['money']($item->unit_price), ['size' => 10], ['alignment' => Jc::CENTER]);
            $table->addCell(1260)->addText($data['money']($item->line_total), ['bold' => true, 'size' => 10], ['alignment' => Jc::CENTER]);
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

    /** One right-aligned paragraph: PHPPresentation drops text from a multi-run paragraph. */
    private function line($shape, string $text, int $size, bool $bold = false, string $color = '3A2C1C', string $align = SlideAlignment::HORIZONTAL_RIGHT, string $valign = SlideAlignment::VERTICAL_TOP): void
    {
        // A fresh shape starts with one empty paragraph: reuse it, or the first line
        // is pushed a full line height down and clips against the shape above.
        $paragraph = $shape->getParagraph(0);
        if (count($paragraph->getRichTextElements()) > 0) {
            $paragraph = $shape->createParagraph();
        }
        $paragraph->getAlignment()->setHorizontal($align);
        $paragraph->getAlignment()->setVertical($valign);
        $paragraph->createTextRun($text)->getFont()->setSize($size)->setBold($bold)->setColor($this->color($color));
    }

    private function fillCell($cell, string $hex): void
    {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor($this->color($hex));
    }
}
