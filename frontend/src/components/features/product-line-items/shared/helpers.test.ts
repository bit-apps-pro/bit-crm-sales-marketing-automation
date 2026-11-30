import { describe, expect, it } from 'vitest'

import { calculateTotals, getGrossDiscountType, getLineItemColumns } from './helpers'
import { type DiscountType, type LineItem, type TaxOption } from './types'

// The same cases as tests/Invoice/InvoiceTotalsTest.php, so the editor and the PDF agree.
const QUEBEC_TAXES = [
  { id: 1, is_compound: false, name: 'GST', rate: 5 },
  { id: 2, is_compound: false, name: 'QST', rate: 9.975 }
]
const quebecLine = (id: string, price: number, quantity: number, discount = 0): LineItem => ({
  discount_percentage: discount,
  id,
  product_source: 'custom',
  quantity,
  tax_rate: 14.975,
  taxes: QUEBEC_TAXES,
  unit_price_in_deal_currency: price
})

const LINE_ITEMS: Record<string, LineItem[]> = {
  // A Québec agency: rounding each line's QST first would give 176.55, not 1,770.00 x 9.975%.
  agency: [quebecLine('1', 1200, 1), quebecLine('2', 25, 12, 10), quebecLine('3', 350, 1)],
  germany: [
    {
      id: '1',
      product_source: 'custom',
      quantity: 1,
      tax_rate: 19,
      taxes: [{ id: 1, is_compound: false, name: 'VAT', rate: 19 }],
      unit_price_in_deal_currency: 1000
    },
    {
      id: '2',
      product_source: 'custom',
      quantity: 2,
      tax_rate: 7,
      taxes: [{ id: 2, is_compound: false, name: 'VAT', rate: 7 }],
      unit_price_in_deal_currency: 50
    }
  ],
  named: [
    {
      id: '1',
      product_source: 'custom',
      quantity: 1,
      tax_rate: 19,
      taxes: [{ id: 1, is_compound: false, name: 'VAT', rate: 19 }],
      unit_price_in_deal_currency: 100
    },
    {
      id: '2',
      product_source: 'custom',
      quantity: 1,
      tax_rate: 7,
      taxes: [{ id: 2, is_compound: false, name: 'VAT', rate: 7 }],
      unit_price_in_deal_currency: 100
    }
  ],
  quebec: [
    {
      id: '1',
      product_source: 'custom',
      quantity: 1,
      tax_rate: 14.975,
      taxes: [
        { id: 1, is_compound: false, name: 'GST', rate: 5 },
        { id: 2, is_compound: false, name: 'QST', rate: 9.975 }
      ],
      unit_price_in_deal_currency: 1000
    }
  ]
}

const totalsOf = (set: string, taxOption: TaxOption, type: DiscountType, amount: number) =>
  calculateTotals(LINE_ITEMS[set], taxOption, amount, type, 2)

describe('calculateTotals', () => {
  it.each([
    // A customer's example: 10% off 1,000.00 with GST 5% and QST 9.975%.
    ['quebec', 'net_rate', 10, 1034.78, 100, { 'GST (5%)': 45, 'QST (9.975%)': 89.78 }],
    ['quebec', 'net_amount', 100, 1034.78, 100, { 'GST (5%)': 45, 'QST (9.975%)': 89.78 }],
    ['named', 'net_amount', 20, 203.4, 20, { 'VAT (19%)': 17.1, 'VAT (7%)': 6.3 }],
    ['named', 'net_rate', 7.5, 209.06, 15, { 'VAT (19%)': 17.58, 'VAT (7%)': 6.48 }],
    ['agency', 'net_amount', 50, 2035.06, 50, { 'GST (5%)': 88.5, 'QST (9.975%)': 176.56 }],
    ['germany', 'net_rate', 5, 1232.15, 55, { 'VAT (19%)': 180.5, 'VAT (7%)': 6.65 }]
  ] as const)('takes %s %s %s off before tax', (set, type, amount, grandTotal, discount, taxes) => {
    const totals = totalsOf(set, 'exclusive', type, amount)

    expect(totals.grandTotal).toBeCloseTo(grandTotal, 6)
    expect(totals.discountAmount).toBeCloseTo(discount, 6)
    expect(totals.isDiscountBeforeTax).toBe(true)
    expect(Object.fromEntries(totals.taxBreakdown.map(tax => [tax.label, tax.amount]))).toEqual(taxes)
  })

  it.each([
    ['named', 'amount', 20, 206, 26],
    ['named', 'rate', 7.5, 209.05, 26],
    ['quebec', 'rate', 10, 1034.77, 149.75]
  ] as const)('keeps the older after-tax %s %s %s', (set, type, amount, grandTotal, totalTax) => {
    const totals = totalsOf(set, 'exclusive', type, amount)

    expect(totals.grandTotal).toBeCloseTo(grandTotal, 6)
    expect(totals.totalTax).toBeCloseTo(totalTax, 6)
    expect(totals.isDiscountBeforeTax).toBe(false)
  })

  it('matches the older types when no tax is charged', () => {
    expect(totalsOf('named', 'no_tax', 'net_amount', 20)).toEqual(
      totalsOf('named', 'no_tax', 'amount', 20)
    )
    expect(totalsOf('named', 'no_tax', 'net_rate', 7.5)).toEqual(
      totalsOf('named', 'no_tax', 'rate', 7.5)
    )
  })

  it('shrinks the included tax but keeps the total when prices include tax', () => {
    const totals = totalsOf('named', 'inclusive', 'net_rate', 10)
    const olderTotals = totalsOf('named', 'inclusive', 'rate', 10)

    expect(totals.grandTotal).toBeCloseTo(180, 6)
    expect(totals.grandTotal).toBeCloseTo(olderTotals.grandTotal, 6)
    expect(totals.discountAmount).toBeCloseTo(20, 6)
    expect(totals.isDiscountBeforeTax).toBe(false)
    expect(Object.fromEntries(totals.taxBreakdown.map(tax => [tax.label, tax.amount]))).toEqual({
      'VAT (19%)': 14.37,
      'VAT (7%)': 5.89
    })
    expect(olderTotals.totalTax).toBeCloseTo(22.51, 6)
    // The summary then shows the gross subtotal (grand total + discount), so its rows add up.
    expect(totals.isIncludedTaxDiscounted).toBe(true)
    expect(olderTotals.isIncludedTaxDiscounted).toBe(false)
  })
})

describe('getGrossDiscountType', () => {
  it.each([
    ['amount', 20, 'amount'],
    ['rate', 10, 'rate'],
    [undefined, 20, 'amount'],
    ['amount', 0, 'net_amount'],
    ['rate', 0, 'net_rate'],
    [undefined, 0, 'net_amount'],
    ['net_rate', 10, 'net_rate']
  ] as const)('reads %s with %s as %s', (type, amount, expected) => {
    expect(getGrossDiscountType(type, amount)).toBe(expected)
  })
})

describe('getLineItemColumns', () => {
  it('leaves out the tax rate when every line shares it and the summary names it', () => {
    expect(getLineItemColumns(LINE_ITEMS.quebec, 'exclusive')).toEqual({
      hasDiscount: false,
      hasReference: false,
      hasTaxRate: false
    })
  })

  it('shows the tax rate when lines differ, and references and discounts when a line has one', () => {
    const lineItems = [
      { ...LINE_ITEMS.named[0], discount_percentage: 10, product_code: 'LPL-001' },
      LINE_ITEMS.named[1]
    ]

    expect(getLineItemColumns(lineItems, 'exclusive')).toEqual({
      hasDiscount: true,
      hasReference: true,
      hasTaxRate: true
    })
  })

  it('treats an "Other tax" alone as the single tax row, as the PDF does', () => {
    const otherTax = { id: 0, is_compound: false, name: 'Store tax', rate: 19 }
    const lineItems: LineItem[] = [
      { ...LINE_ITEMS.named[0], taxes: [otherTax] },
      { ...LINE_ITEMS.named[0], id: '2', taxes: [otherTax] }
    ]

    expect(getLineItemColumns(lineItems, 'exclusive').hasTaxRate).toBe(false)
    expect(getLineItemColumns([lineItems[0], LINE_ITEMS.named[0]], 'exclusive').hasTaxRate).toBe(true)
  })

  it('shows the tax rate when an unnamed tax is included in the prices', () => {
    const lineItems: LineItem[] = [
      { id: '1', product_source: 'custom', quantity: 1, tax_rate: 19, unit_price_in_deal_currency: 100 }
    ]

    expect(getLineItemColumns(lineItems, 'inclusive').hasTaxRate).toBe(true)
    expect(getLineItemColumns(lineItems, 'exclusive').hasTaxRate).toBe(false)
  })
})
