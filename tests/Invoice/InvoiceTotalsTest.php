<?php

use BitApps\Crm\Services\InvoiceService;

/**
 * The ledger recomputes an invoice's grand total to work out what is still
 * due, so a stored discount type must never change the total it produced.
 *
 * @internal
 *
 * @coversNothing
 */
class InvoiceTotalsTest extends BaseTestCase
{
    private const PRICE = 'unit_price_in_deal_currency';

    /**
     * @test
     *
     * @group api
     */
    public function existingDiscountTypesKeepTheirTotals()
    {
        foreach ($this->getBaseline() as [$set, $taxOption, $type, $amount, $grandTotal, $totalTax, $discount]) {
            $label = "{$set} {$taxOption} {$type} {$amount}";
            $items = $this->getLineItems()[$set];
            $totals = InvoiceService::computeTotals($items, $taxOption, $amount, $type, self::PRICE, 2);

            $this->assertSame($grandTotal, InvoiceService::calculateGrandTotal($items, $taxOption, $amount, $type, self::PRICE, 2), $label);
            $this->assertEqualsWithDelta($totalTax, $totals['totalTax'], 0.000001, $label);
            $this->assertEqualsWithDelta($discount, $totals['discount'], 0.000001, $label);
            $this->assertFalse($totals['isDiscountBeforeTax'], $label);
        }
    }

    /**
     * @test
     *
     * @group api
     */
    public function netDiscountIsTakenOffBeforeTax()
    {
        $cases = [
            // A customer's example: 10% off 1,000.00 with GST 5% and QST 9.975%.
            ['quebec', 'exclusive', 'net_rate', 10, '1034.7800', 134.78, 100.0, ['GST (5%)' => 45.0, 'QST (9.975%)' => 89.78]],
            ['quebec', 'exclusive', 'net_amount', 100, '1034.7800', 134.78, 100.0, ['GST (5%)' => 45.0, 'QST (9.975%)' => 89.78]],
            ['named', 'exclusive', 'net_amount', 20, '203.4000', 23.4, 20.0, ['VAT (19%)' => 17.1, 'VAT (7%)' => 6.3]],
            ['named', 'exclusive', 'net_rate', 7.5, '209.0600', 24.06, 15.0, ['VAT (19%)' => 17.58, 'VAT (7%)' => 6.48]],
            ['named', 'exclusive', 'net_amount', 100000, '0.0000', 0.0, 200.0, ['VAT (19%)' => 0.0, 'VAT (7%)' => 0.0]],
            ['unnamed', 'exclusive', 'net_rate', 7.5, '234.8017', 24.437055, 17.056594, []],
            ['agency', 'exclusive', 'net_amount', 50, '2035.0600', 265.06, 50.0, ['GST (5%)' => 88.5, 'QST (9.975%)' => 176.56]],
            ['germany', 'exclusive', 'net_rate', 5, '1232.1500', 187.15, 55.0, ['VAT (19%)' => 180.5, 'VAT (7%)' => 6.65]],
        ];

        foreach ($cases as [$set, $taxOption, $type, $amount, $grandTotal, $totalTax, $discount, $taxBreakdown]) {
            $label = "{$set} {$taxOption} {$type} {$amount}";
            $items = $this->getLineItems()[$set];
            $totals = InvoiceService::computeTotals($items, $taxOption, $amount, $type, self::PRICE, 2);

            $this->assertSame($grandTotal, InvoiceService::calculateGrandTotal($items, $taxOption, $amount, $type, self::PRICE, 2), $label);
            $this->assertEqualsWithDelta($totalTax, $totals['totalTax'], 0.000001, $label);
            $this->assertEqualsWithDelta($discount, $totals['discount'], 0.000001, $label);
            $this->assertEqualsWithDelta($taxBreakdown, $totals['taxBreakdown'], 0.000001, $label);
            $this->assertTrue($totals['isDiscountBeforeTax'], $label);
        }
    }

    /**
     * Prices that already include tax, and untaxed ones, take the discount off what the customer pays.
     * With tax included, the tax inside the price shrinks with the discount.
     *
     * @test
     *
     * @group api
     */
    public function netDiscountMatchesOlderTypesWithoutAddedTax()
    {
        foreach (array_keys($this->getLineItems()) as $set) {
            foreach (['inclusive', 'no_tax'] as $taxOption) {
                foreach ([['net_amount', 'amount', 20], ['net_rate', 'rate', 7.5]] as [$type, $olderType, $amount]) {
                    $label = "{$set} {$taxOption} {$type}";
                    $items = $this->getLineItems()[$set];
                    $totals = InvoiceService::computeTotals($items, $taxOption, $amount, $type, self::PRICE, 2);
                    $olderTotals = InvoiceService::computeTotals($items, $taxOption, $amount, $olderType, self::PRICE, 2);

                    if ($taxOption === 'no_tax') {
                        $this->assertSame($olderTotals, $totals, $label);

                        continue;
                    }

                    $taxFactor = 1 - $totals['discount'] / ($totals['subtotal'] + $olderTotals['totalTax']);

                    $this->assertSame($olderTotals['grandTotal'], $totals['grandTotal'], $label);
                    $this->assertSame($olderTotals['discount'], $totals['discount'], $label);
                    $this->assertEqualsWithDelta($olderTotals['totalTax'] * $taxFactor, $totals['totalTax'], 0.02, $label);
                    $this->assertFalse($totals['isDiscountBeforeTax'], $label);
                }
            }
        }
    }

    /**
     * @test
     *
     * @group api
     */
    public function netDiscountShrinksIncludedTax()
    {
        $items = $this->getLineItems()['named'];
        $totals = InvoiceService::computeTotals($items, 'inclusive', 10, 'net_rate', self::PRICE, 2);

        $this->assertSame('180.0000', InvoiceService::calculateGrandTotal($items, 'inclusive', 10, 'net_rate', self::PRICE, 2));
        $this->assertEqualsWithDelta(20.0, $totals['discount'], 0.000001);
        $this->assertEqualsWithDelta(['VAT (19%)' => 14.37, 'VAT (7%)' => 5.89], $totals['taxBreakdown'], 0.000001);
        $this->assertEqualsWithDelta(20.26, $totals['totalTax'], 0.000001);
    }

    private function getLineItems(): array
    {
        return [
            'named' => [
                $this->buildLine(100, 1, 0, [['id' => 1, 'name' => 'VAT', 'rate' => 19]]),
                $this->buildLine(100, 1, 0, [['id' => 2, 'name' => 'VAT', 'rate' => 7]]),
            ],
            'quebec' => [
                $this->buildLine(1000, 1, 0, [['id' => 1, 'name' => 'GST', 'rate' => 5], ['id' => 2, 'name' => 'QST', 'rate' => 9.975]]),
            ],
            'odd' => [
                $this->buildLine(33.33, 3, 12.5, [['id' => 1, 'name' => 'VAT', 'rate' => 19]]),
                $this->buildLine(19.99, 7, 0, [['id' => 2, 'name' => 'VAT', 'rate' => 7]]),
            ],
            'unnamed' => [
                $this->buildLine(33.33, 3, 12.5, null, 19),
                $this->buildLine(19.99, 7, 0, null, 7),
            ],
            // A Québec agency: rounding each line's QST first would give 176.55, not 1,770.00 x 9.975%.
            'agency' => [
                $this->buildLine(1200, 1, 0, [['id' => 1, 'name' => 'GST', 'rate' => 5], ['id' => 2, 'name' => 'QST', 'rate' => 9.975]]),
                $this->buildLine(25, 12, 10, [['id' => 1, 'name' => 'GST', 'rate' => 5], ['id' => 2, 'name' => 'QST', 'rate' => 9.975]]),
                $this->buildLine(350, 1, 0, [['id' => 1, 'name' => 'GST', 'rate' => 5], ['id' => 2, 'name' => 'QST', 'rate' => 9.975]]),
            ],
            'germany' => [
                $this->buildLine(1000, 1, 0, [['id' => 1, 'name' => 'VAT', 'rate' => 19]]),
                $this->buildLine(50, 2, 0, [['id' => 2, 'name' => 'VAT', 'rate' => 7]]),
            ],
        ];
    }

    private function buildLine(float $price, int $quantity, float $discount, ?array $taxes, ?float $rate = null): array
    {
        $line = [
            self::PRICE           => $price,
            'quantity'            => $quantity,
            'discount_percentage' => $discount,
            'tax_rate'            => $rate ?? array_sum(array_column($taxes ?? [], 'rate')),
        ];

        return $taxes === null ? $line : $line + ['taxes' => $taxes];
    }

    /**
     * Recorded from the code before the before-tax gross discount types existed:
     * [line items, tax option, discount type, discount, grand total, total tax, discount amount].
     */
    private function getBaseline(): array
    {
        return [
            ['named', 'exclusive', 'amount', 0, '226.0000', 26.0, 0.0],
            ['named', 'exclusive', 'rate', 7.5, '209.0500', 26.0, 16.95],
            ['named', 'exclusive', 'amount', 20, '206.0000', 26.0, 20.0],
            ['named', 'exclusive', 'amount', 100000, '0.0000', 26.0, 226.0],
            ['named', 'inclusive', 'amount', 0, '200.0000', 22.51, 0.0],
            ['named', 'inclusive', 'rate', 7.5, '185.0000', 22.51, 15.0],
            ['named', 'inclusive', 'amount', 20, '180.0000', 22.51, 20.0],
            ['named', 'inclusive', 'amount', 100000, '0.0000', 22.51, 200.0],
            ['named', 'no_tax', 'amount', 0, '200.0000', 0.0, 0.0],
            ['named', 'no_tax', 'rate', 7.5, '185.0000', 0.0, 15.0],
            ['named', 'no_tax', 'amount', 20, '180.0000', 0.0, 20.0],
            ['named', 'no_tax', 'amount', 100000, '0.0000', 0.0, 200.0],
            ['quebec', 'exclusive', 'amount', 0, '1149.7500', 149.75, 0.0],
            ['quebec', 'exclusive', 'rate', 7.5, '1063.5200', 149.75, 86.23],
            ['quebec', 'exclusive', 'amount', 20, '1129.7500', 149.75, 20.0],
            ['quebec', 'exclusive', 'amount', 100000, '0.0000', 149.75, 1149.75],
            ['quebec', 'inclusive', 'amount', 0, '1000.0000', 130.25, 0.0],
            ['quebec', 'inclusive', 'rate', 7.5, '925.0000', 130.25, 75.0],
            ['quebec', 'inclusive', 'amount', 20, '980.0000', 130.25, 20.0],
            ['quebec', 'inclusive', 'amount', 100000, '0.0000', 130.25, 1000.0],
            ['quebec', 'no_tax', 'amount', 0, '1000.0000', 0.0, 0.0],
            ['quebec', 'no_tax', 'rate', 7.5, '925.0000', 0.0, 75.0],
            ['quebec', 'no_tax', 'amount', 20, '980.0000', 0.0, 20.0],
            ['quebec', 'no_tax', 'amount', 100000, '0.0000', 0.0, 1000.0],
            ['odd', 'exclusive', 'amount', 0, '253.8400', 26.42, 0.0],
            ['odd', 'exclusive', 'rate', 7.5, '234.8000', 26.42, 19.04],
            ['odd', 'exclusive', 'amount', 20, '233.8400', 26.42, 20.0],
            ['odd', 'exclusive', 'amount', 100000, '0.0000', 26.42, 253.84],
            ['odd', 'inclusive', 'amount', 0, '227.4200', 23.12, 0.0],
            ['odd', 'inclusive', 'rate', 7.5, '210.3600', 23.12, 17.06],
            ['odd', 'inclusive', 'amount', 20, '207.4200', 23.12, 20.0],
            ['odd', 'inclusive', 'amount', 100000, '0.0000', 23.12, 227.42],
            ['odd', 'no_tax', 'amount', 0, '227.4213', 0.0, 0.0],
            ['odd', 'no_tax', 'rate', 7.5, '210.3647', 0.0, 17.056594],
            ['odd', 'no_tax', 'amount', 20, '207.4213', 0.0, 20.0],
            ['odd', 'no_tax', 'amount', 100000, '0.0000', 0.0, 227.42125],
            ['unnamed', 'exclusive', 'amount', 0, '253.8397', 26.418437, 0.0],
            ['unnamed', 'exclusive', 'rate', 7.5, '234.8017', 26.418437, 19.037977],
            ['unnamed', 'exclusive', 'amount', 20, '233.8397', 26.418437, 20.0],
            ['unnamed', 'exclusive', 'amount', 100000, '0.0000', 26.418437, 253.839687],
            ['unnamed', 'inclusive', 'amount', 0, '227.4213', 23.12349, 0.0],
            ['unnamed', 'inclusive', 'rate', 7.5, '210.3647', 23.12349, 17.056594],
            ['unnamed', 'inclusive', 'amount', 20, '207.4213', 23.12349, 20.0],
            ['unnamed', 'inclusive', 'amount', 100000, '0.0000', 23.12349, 227.42125],
            ['unnamed', 'no_tax', 'amount', 0, '227.4213', 0.0, 0.0],
            ['unnamed', 'no_tax', 'rate', 7.5, '210.3647', 0.0, 17.056594],
            ['unnamed', 'no_tax', 'amount', 20, '207.4213', 0.0, 20.0],
            ['unnamed', 'no_tax', 'amount', 100000, '0.0000', 0.0, 227.42125],
        ];
    }
}
