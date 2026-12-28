<?php

namespace BitApps\Crm\src\InvoicePdfTemplate;

use BitApps\Crm\Model\LineItem;
use BitApps\Crm\Services\CountryService;
use BitApps\Crm\Services\CurrencyService;
use BitApps\Crm\Services\InvoiceService;

class InvoicePdfTemplate
{
    private InvoiceData $data;

    private InvoiceTotals $totals;

    private CurrencyService $currencyService;

    private bool $isRtl;

    private string $startAlign;

    private string $endAlign;

    public function __construct(
        InvoiceData $data,
        InvoiceTotals $totals,
        CurrencyService $currencyService
    ) {
        $this->data = $data;
        $this->totals = $totals;
        $this->currencyService = $currencyService;
        $this->isRtl = is_rtl();
        $this->startAlign = $this->isRtl ? 'right' : 'left';
        $this->endAlign = $this->isRtl ? 'left' : 'right';
    }

    public function render(): string
    {
        $direction = $this->isRtl ? 'rtl' : 'ltr';

        return '<div style="direction: ' . $direction . '; text-align: ' . $this->startAlign . ';">'
            . $this->buildInvoiceHeader()
            . $this->buildSenderReceiverSection()
            . $this->buildTopNotes()
            . $this->buildLineItemsTable()
            . $this->buildSummaryTable()
            . $this->buildTaxNotes()
            . $this->buildBottomNotes()
            . '</div>';
    }

    private function escape(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5);
    }

    private function escapeWithBreak(string $str): string
    {
        return $this->escape($str) . '<br/>';
    }

    private function formatCurrency(float $amount, bool $withSymbol = true): string
    {
        return $this->currencyService->currencyFormatPreview($this->data->currencyData, $amount, $withSymbol);
    }

    private function cityStateZip(array $parts): string
    {
        $filtered = array_filter(array_map(fn ($v) => $this->escape((string) $v), $parts));

        return $filtered ? implode(', ', $filtered) . '<br/>' : '';
    }

    private function buildAddressLines(array $fields): string
    {
        $html = '';
        foreach ($fields as $value) {
            if (!empty($value)) {
                $html .= $this->escapeWithBreak((string) $value);
            }
        }

        return $html;
    }

    private function buildInvoiceHeader(): string
    {
        $logoHtml = !empty($this->data->businessSettings['logo_url'])
            ? '<img src="' . esc_url($this->data->businessSettings['logo_url']) . '" style="width: 128px;" alt="business logo" />'
            : '';

        $dateFormat = get_option('date_format');
        $invoice = $this->data->invoice;
        $invoiceDate = !empty($invoice->invoice_date) ? date_i18n($dateFormat, strtotime($invoice->invoice_date)) : '';
        $dueDate = !empty($invoice->due_date) ? date_i18n($dateFormat, strtotime($invoice->due_date)) : '';
        $invoiceNumber = !empty($invoice->invoice_prefix)
            ? $invoice->invoice_prefix . '-' . $invoice->id
            : (string) $invoice->id;
        $labels = $this->data->labels;

        return '<table class="no-border" style="margin-bottom: 20px;">
            <tr>
                <td class="half-width no-border" style="padding: 0;">' . $logoHtml . '</td>
                <td class="half-width no-border" style="padding: 0; text-align: ' . $this->endAlign . ';">
                    <h1>' . esc_html($labels['title'] ?? __('INVOICE', 'bit-crm-sales-marketing-automation')) . '</h1>
                    <table class="no-border meta-table" style="width: 100%;">
                        <tr>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . esc_html($labels['number'] ?? __('Invoice Number:', 'bit-crm-sales-marketing-automation')) . ' </td>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . $this->escape($invoiceNumber) . '</td>
                        </tr>
                        <tr>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . esc_html__('Date:', 'bit-crm-sales-marketing-automation') . ' </td>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . $this->escape($invoiceDate) . '</td>
                        </tr>
                        <tr>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . esc_html($labels['due_date'] ?? __('Due Date:', 'bit-crm-sales-marketing-automation')) . ' </td>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . $this->escape($dueDate) . '</td>
                        </tr>'
                        . (!empty($labels['hide_terms']) ? '' : '
                        <tr>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . esc_html__('Terms:', 'bit-crm-sales-marketing-automation') . ' </td>
                            <td class="no-border" style="text-align: ' . $this->endAlign . ';">' . $this->escape($this->data->termName) . '</td>
                        </tr>') . '
                    </table>
                </td>
            </tr>
        </table>';
    }

    private function buildTopNotes(): string
    {
        if (empty($this->data->invoice->top_section_notes)) {
            return '';
        }

        $html = '';
        foreach ($this->data->invoice->top_section_notes as $note) {
            if (trim($note['value']) !== '') {
                $html .= '<h3>' . $this->escape($note['label']) . '</h3>';
                $html .= wp_kses_post($note['value']);
            }
        }

        return $html;
    }

    private function buildBusinessInfo(): string
    {
        $s = (new CountryService())->formatBusinessAddressLabels($this->data->businessSettings);

        $html = !empty($s['name']) ? '<strong>' . $this->escape($s['name']) . '</strong><br/>' : '';

        $html .= $this->buildAddressLines(
            [
                $s['email'] ?? '',
                $s['phone_number'] ?? '',
                $s['mobile_number'] ?? '',
                $s['street'] ?? '',
            ]
        );

        $html .= $this->cityStateZip([$s['city'] ?? '', $s['state'] ?? '', $s['postal_code'] ?? '']);

        if (!empty($s['country'])) {
            $html .= $this->escapeWithBreak($s['country']);
        }

        if (!empty($s['tax_id'])) {
            $html .= $this->escapeWithBreak($this->formatTaxIdLine($s['tax_id']));
        }

        return $html ?: esc_html__('Business information not configured', 'bit-crm-sales-marketing-automation');
    }

    private function formatTaxIdLine(string $taxId): string
    {
        // translators: %s: the tax ID (VAT number) of the business or the customer
        return \sprintf(__('Tax ID: %s', 'bit-crm-sales-marketing-automation'), $taxId);
    }

    private function buildContactInfo(): string
    {
        $contact = $this->data->contact;

        $html = '<strong>'
            . '<span style="text-transform: capitalize;">' . $this->escape($contact->title ?? '') . '</span> '
            . $this->escape($contact->first_name ?? '') . ' '
            . $this->escape($contact->last_name ?? '')
            . '</strong><br/>';

        $html .= $this->buildAddressLines(
            [
                $contact->phone ?? '',
                $this->data->deal->email ?? '',
                $contact->billing_address_line_1 ?? '',
                $contact->billing_address_line_2 ?? '',
            ]
        );

        $labels = (new CountryService())->getBillingAddressLabels($contact);

        $html .= $this->cityStateZip([$contact->billing_city ?? '', $labels['billing_state'], $contact->billing_zip ?? '']);

        if (!empty($contact->billing_country)) {
            $html .= $this->escapeWithBreak($labels['billing_country']);
        }

        if (!empty($contact->tax_id)) {
            $html .= $this->escapeWithBreak($this->formatTaxIdLine($contact->tax_id));
        }

        return $html;
    }

    private function buildSenderReceiverSection(): string
    {
        return '<table class="no-border" style="margin-bottom: 20px;">
            <tr>
                <td class="party-col no-border"><h3>' . esc_html__('From', 'bit-crm-sales-marketing-automation') . '</h3></td>
                <td class="party-gap no-border"></td>
                <td class="party-col no-border"><h3>' . esc_html__('Bill To', 'bit-crm-sales-marketing-automation') . '</h3></td>
            </tr>
            <tr>
                <td class="party-col no-border party">' . $this->buildBusinessInfo() . '</td>
                <td class="party-gap no-border"></td>
                <td class="party-col no-border party">' . $this->buildContactInfo() . '</td>
            </tr>
        </table>';
    }

    /**
     * Columns with nothing to say are left out: references and discounts when no line has
     * one, and the tax rate when every line shares it and the summary names it. The amount is
     * the line as priced, before any tax is added.
     */
    private function buildLineItemsTable(): string
    {
        $lineItems = $this->data->lineItems;
        $hasReference = !empty(array_filter(array_column($lineItems, 'product_code')));
        $hasDiscount = !empty(array_filter($lineItems, static fn ($item) => (float) ($item['discount_percentage'] ?? 0) > 0));
        $isRateInSummary = $this->totals->taxBreakdown
            ? !isset($this->totals->taxBreakdown[InvoiceService::getOtherTaxLabel()])
            : $this->totals->isExclusive;
        $hasTaxRate = $this->totals->hasTax() && (\count($this->getTaxRates()) > 1 || !$isRateInSummary);
        $endCell = 'style="text-align: ' . $this->endAlign . ';"';
        $endTd = '<td style="text-align: ' . $this->endAlign . ';">';
        $html = '';
        // Longest text per column besides Item, in characters; headers count too.
        $longest = array_filter([
            'reference' => $hasReference ? mb_strlen(__('Reference', 'bit-crm-sales-marketing-automation')) : null,
            'price'     => mb_strlen(__('Price', 'bit-crm-sales-marketing-automation')),
            'qty'       => mb_strlen(__('Qty', 'bit-crm-sales-marketing-automation')),
            'discount'  => $hasDiscount ? mb_strlen(__('Discount (%)', 'bit-crm-sales-marketing-automation')) : null,
            'tax'       => $hasTaxRate ? mb_strlen(__('Tax (%)', 'bit-crm-sales-marketing-automation')) : null,
            'amount'    => mb_strlen(__('Amount', 'bit-crm-sales-marketing-automation')),
        ], static fn ($length) => $length !== null);

        foreach ($lineItems as $lineItem) {
            $unitPrice = (float) ($lineItem['unit_price_in_deal_currency'] ?? 0);
            $quantity = (float) ($lineItem['quantity'] ?? 0);
            $discountPercentage = (float) ($lineItem['discount_percentage'] ?? 0);
            $taxRate = (float) ($lineItem['tax_rate'] ?? 0);

            $afterDiscount = $unitPrice * $quantity * (1 - $discountPercentage / 100);

            $qtyFormatted = $quantity === floor($quantity)
                ? number_format((int) $quantity)
                : number_format($quantity, 2);

            $priceFormatted = $this->formatCurrency($unitPrice, false);
            $amountFormatted = $this->formatCurrency($afterDiscount, false);

            foreach (['reference' => (string) ($lineItem['product_code'] ?? ''), 'price' => $priceFormatted, 'qty' => $qtyFormatted, 'discount' => (string) $discountPercentage, 'tax' => (string) $taxRate, 'amount' => $amountFormatted] as $column => $text) {
                if (isset($longest[$column])) {
                    $longest[$column] = max($longest[$column], mb_strlen(html_entity_decode($text)));
                }
            }

            $html .= '<tr>'
                . ($hasReference ? '<td>' . $this->escape((string) ($lineItem['product_code'] ?? '')) . '</td>' : '')
                . '<td>
                    <strong>' . $this->escape($lineItem['product_name']) . '</strong>'
                    . (!empty($lineItem['description']) ? '<p class="description">' . $this->escape($lineItem['description']) . '</p>' : '')
                    . '</td>
                ' . $endTd . $priceFormatted . '</td>
                ' . $endTd . $qtyFormatted . '</td>'
                . ($hasDiscount ? $endTd . $this->escape((string) $discountPercentage) . '</td>' : '')
                . ($hasTaxRate ? $endTd . $this->escape((string) $taxRate) . '</td>' : '')
                . $endTd . $amountFormatted . '</td>
            </tr>';
        }

        // Item gets 40% as in the preview, unless the other columns (~8px a character + padding) need
        // more than the 400px left: mPDF would then shrink the whole table's font instead of the column.
        $otherColumnsWidth = array_sum(array_map(static fn ($length) => $length * 8 + 16, $longest));
        $itemWidth = $otherColumnsWidth <= 400 ? ' width="40%"' : '';

        return '<table class="items-table">
            <thead>
                <tr style="background-color: #FAFAFB;">'
                    . ($hasReference ? '<th>' . esc_html__('Reference', 'bit-crm-sales-marketing-automation') . '</th>' : '')
                    . '<th' . $itemWidth . '>' . esc_html__('Item', 'bit-crm-sales-marketing-automation') . '</th>
                    <th ' . $endCell . '>' . esc_html__('Price', 'bit-crm-sales-marketing-automation') . '</th>
                    <th ' . $endCell . '>' . esc_html__('Qty', 'bit-crm-sales-marketing-automation') . '</th>'
                    . ($hasDiscount ? '<th ' . $endCell . '>' . esc_html__('Discount (%)', 'bit-crm-sales-marketing-automation') . '</th>' : '')
                    . ($hasTaxRate ? '<th ' . $endCell . '>' . esc_html__('Tax (%)', 'bit-crm-sales-marketing-automation') . '</th>' : '')
                    . '<th ' . $endCell . '>' . esc_html__('Amount', 'bit-crm-sales-marketing-automation') . '</th>
                </tr>
            </thead>
            <tbody>' . $html . '</tbody></table>';
    }

    /** @return array<int, float> the distinct line tax rates */
    private function getTaxRates(): array
    {
        return array_values(array_unique(array_map(static fn ($item) => (float) ($item['tax_rate'] ?? 0), $this->data->lineItems)));
    }

    private function buildSummaryTable(): string
    {
        $summaryTableMargin = $this->isRtl ? 'margin-left: 0; margin-right: auto;' : 'margin-left: auto; margin-right: 0;';

        // Tax included and a discount that shrinks it: gross rows add up, the included tax is listed under the total.
        $isTaxBelowTotal = $this->totals->isInclusive && $this->totals->discount > 0
            && \in_array($this->data->invoice->gross_discount_type ?? '', LineItem::GROSS_DISCOUNT_NETS, true);
        $subtotal = $isTaxBelowTotal ? $this->totals->grandTotal + $this->totals->discount : $this->totals->subtotal;
        $taxRows = '';

        $html = '<table class="summary-table" style="' . $summaryTableMargin . '">
            <tr>
                <td>' . esc_html__('Subtotal:', 'bit-crm-sales-marketing-automation') . '</td>
                <td style="text-align: ' . $this->endAlign . ';">' . $this->formatCurrency($subtotal) . '</td>
            </tr>';

        if ($this->totals->isDiscountBeforeTax) {
            $html .= $this->buildGrossDiscountRow() . '<tr>
                <td>' . esc_html__('Net Subtotal:', 'bit-crm-sales-marketing-automation') . '</td>
                <td style="text-align: ' . $this->endAlign . ';">' . $this->formatCurrency($this->totals->subtotal - $this->totals->discount) . '</td>
            </tr>';
        }

        // Added tax is plain "GST (5%)"; tax already in the prices is marked as included.
        foreach ($this->totals->taxBreakdown as $taxName => $taxAmount) {
            $taxRowLabel = $taxAmount > 0 && !$this->totals->isExclusive ? \sprintf('%s (%s)', $taxName, $this->totals->taxLabel()) : $taxName;
            $taxRows .= '<tr>
                <td>' . $this->escape($taxRowLabel . ':') . '</td>
                <td style="text-align: ' . $this->endAlign . ';">' . $this->formatCurrency($taxAmount) . '</td>
            </tr>';
        }

        if ($this->totals->hasTax() && empty($this->totals->taxBreakdown)) {
            $taxRates = $this->getTaxRates();
            $taxNote = $this->totals->isExclusive ? (\count($taxRates) === 1 ? $taxRates[0] . '%' : '') : $this->totals->taxLabel();
            $taxRows .= '<tr>
                <td>' . ($taxNote === '' ? esc_html__('Tax:', 'bit-crm-sales-marketing-automation') : \sprintf(
                // translators: %s: tax label
                esc_html__('Tax (%s):', 'bit-crm-sales-marketing-automation'),
                $taxNote
            )) . '</td>
                <td style="text-align: ' . $this->endAlign . ';">' . $this->formatCurrency($this->totals->totalTax) . '</td>
            </tr>';
        }

        if (!$isTaxBelowTotal) {
            $html .= $taxRows;
        }

        if (!$this->totals->isDiscountBeforeTax && $this->totals->discount > 0) {
            $html .= $this->buildGrossDiscountRow();
        }

        $html .= '<tr class="total-row">
                <td><strong>' . esc_html__('Grand Total:', 'bit-crm-sales-marketing-automation') . '</strong></td>
                <td style="text-align: ' . $this->endAlign . ';"><strong>' . $this->formatCurrency($this->totals->grandTotal) . '</strong></td>
            </tr>' . ($isTaxBelowTotal ? $taxRows : '') . '
        </table>';

        return $html;
    }

    private function buildGrossDiscountRow(): string
    {
        $grossDiscountAmount = (float) ($this->data->invoice->gross_discount_amount ?? 0);
        $discountLabel = \in_array($this->data->invoice->gross_discount_type ?? '', LineItem::GROSS_DISCOUNT_RATES, true)
            ? \sprintf(
                // translators: %s: gross discount amount
                esc_html__('Gross Discount (%s%%):', 'bit-crm-sales-marketing-automation'),
                min($grossDiscountAmount, 100)
            )
            : esc_html__('Gross Discount:', 'bit-crm-sales-marketing-automation');

        return '<tr>
                <td>' . $this->escape($discountLabel) . '</td>
                <td style="text-align: ' . $this->endAlign . ';">' . $this->formatCurrency($this->totals->discount) . '</td>
            </tr>';
    }

    private function buildTaxNotes(): string
    {
        $html = '';

        foreach ($this->data->taxNotes as $note) {
            $html .= '<p class="tax-note" style="text-align: ' . $this->endAlign . ';">' . $this->escape($note) . '</p>';
        }

        return $html;
    }

    private function buildBottomNotes(): string
    {
        if (empty($this->data->invoice->bottom_section_notes)) {
            return '';
        }

        $html = '<div style="margin-top: 20px;">';
        foreach ($this->data->invoice->bottom_section_notes as $note) {
            if (trim($note['value']) !== '') {
                $html .= '<h3>' . $this->escape($note['label']) . '</h3>';
                $html .= wp_kses_post($note['value']);
            }
        }

        return $html . '</div>';
    }
}
