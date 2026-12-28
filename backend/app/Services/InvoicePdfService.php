<?php

namespace BitApps\Crm\Services;

use BitApps\Crm\Config;
use BitApps\Crm\Constants\HookKeys;
use BitApps\Crm\Deps\BitApps\WPKit\Hooks\Hooks;
use BitApps\Crm\Deps\Mpdf\Config\ConfigVariables;
use BitApps\Crm\Deps\Mpdf\Config\FontVariables;
use BitApps\Crm\Deps\Mpdf\HTMLParserMode as MpdfHTMLParserMode;
use BitApps\Crm\Deps\Mpdf\Language\LanguageToFontInterface;
use BitApps\Crm\Deps\Mpdf\Mpdf;
use BitApps\Crm\Model\Invoice;
use BitApps\Crm\Model\LineItem;
use BitApps\Crm\Model\Setting;
use BitApps\Crm\src\InvoicePdfTemplate\InvoiceData;
use BitApps\Crm\src\InvoicePdfTemplate\InvoicePdfTemplate;
use BitApps\Crm\src\InvoicePdfTemplate\InvoiceTotals;
use Exception;

class InvoicePdfService
{
    public const DOCUMENT_INVOICE = 'invoice';

    public const DOCUMENT_QUOTE = 'quote';

    private InvoiceTermService $invoiceTermService;

    private CurrencyService $currencyService;

    public function __construct(
        ?InvoiceTermService $invoiceTermService = null,
        ?CurrencyService $currencyService = null
    ) {
        $this->invoiceTermService = $invoiceTermService ?? new InvoiceTermService();
        $this->currencyService = $currencyService ?? new CurrencyService();
    }

    public function generate(int $invoiceId): Mpdf
    {
        $data = $this->fetchData($invoiceId);
        $totals = $this->calculateTotals($data->invoice, $data->lineItems);

        return $this->createPdf($data, $totals);
    }

    public function calculateTotals(Invoice $invoice, array $lineItems, ?int $decimals = null): InvoiceTotals
    {
        $isExclusive = $invoice->tax_option === LineItem::TAX_EXCLUSIVE;
        $isInclusive = $invoice->tax_option === LineItem::TAX_INCLUSIVE;

        $totals = InvoiceService::computeTotals(
            $lineItems,
            $invoice->tax_option,
            (float) ($invoice->gross_discount_amount ?? 0),
            $invoice->gross_discount_type ?? 'amount',
            'unit_price_in_deal_currency',
            $decimals ?? $this->currencyService->getDecimalPlaces($invoice->currency)
        );

        return new InvoiceTotals(
            $totals['subtotal'],
            $totals['totalTax'],
            $totals['grandTotal'],
            $totals['discount'],
            $isExclusive,
            $isInclusive,
            $totals['taxBreakdown'],
            $totals['lineTotals'],
            $totals['isDiscountBeforeTax']
        );
    }

    /** Also used by pro quotes, which lay a quote onto the same template. */
    public function createPdf(InvoiceData $data, InvoiceTotals $totals, string $documentType = self::DOCUMENT_INVOICE): Mpdf
    {
        $defaultConfig = $this->getDefaultPdfConfig();
        $pdfConfig = Hooks::applyFilter(HookKeys::PDF_CONFIG, $defaultConfig, $documentType, $data);
        $mpdf = new Mpdf(\is_array($pdfConfig) ? $pdfConfig : $defaultConfig);

        if (is_rtl()) {
            $mpdf->SetDirectionality('rtl');
        }

        $template = new InvoicePdfTemplate($data, $totals, $this->currencyService);

        $html = $template->render();

        $cssPath = Config::get('BASEDIR') . '/resources/invoice/template-1.css';
        if (!file_exists($cssPath)) {
            throw new Exception(esc_html__('Invoice CSS template not found.', 'bit-crm-sales-marketing-automation'));
        }

        $styleSheet = file_get_contents($cssPath);
        if ($styleSheet === false) {
            throw new Exception(esc_html__('Failed to read invoice CSS template.', 'bit-crm-sales-marketing-automation'));
        }

        $mpdf->WriteHTML('<style>' . $styleSheet . '</style>', MpdfHTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML($html, MpdfHTMLParserMode::HTML_BODY);

        Hooks::doAction(HookKeys::PDF_RENDERED, $mpdf, $documentType, $data);

        return $mpdf;
    }

    private function fetchData(int $invoiceId): InvoiceData
    {
        $details = InvoiceService::getInvoiceDetails($invoiceId);

        if ($details === null) {
            throw new Exception(esc_html__('Invoice, Deal, or Contact not found.', 'bit-crm-sales-marketing-automation'));
        }

        $terms = $this->invoiceTermService->getAllTerms();
        $termName = $terms[$details['invoice']->term_key]['name'] ?? 'Custom';

        $settings = Setting::findOne(['setting_key' => Setting::BUSINESS_SETTINGS_KEY]);
        $businessSettings = !empty($settings) ? ($settings->setting_value ?? []) : [];

        $data = new InvoiceData(
            $details['invoice'],
            $details['deal'],
            $details['contact'],
            $details['line_items'],
            $termName,
            $details['currency_data'],
            $businessSettings
        );
        $data->taxNotes = $details['tax_notes'];

        return $data;
    }

    private function getDefaultPdfConfig(): array
    {
        // Outfit matches the web preview but covers Latin only; other scripts fall back to DejaVu Sans.
        return [
            'format'        => 'A4',
            'margin_top'    => 17,
            'margin_bottom' => 17,
            'margin_left'   => 17,
            'margin_right'  => 17,
            'fontDir'       => array_merge(
                (new ConfigVariables())->getDefaults()['fontDir'],
                [Config::get('BASEDIR') . '/resources/fonts/outfit']
            ),
            'fontdata' => (new FontVariables())->getDefaults()['fontdata'] + [
                'outfit' => ['R' => 'Outfit-Regular.ttf', 'B' => 'Outfit-SemiBold.ttf'],
            ],
            'default_font'     => 'outfit',
            'useSubstitutions' => true,
            'backupSubsFont'   => ['dejavusans'],
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'languageToFont'   => new class implements LanguageToFontInterface {
                public function getLanguageOptions($llcc, $adobeCJK)
                {
                    return [false, 'dejavusans'];
                }
            },
        ];
    }
}
