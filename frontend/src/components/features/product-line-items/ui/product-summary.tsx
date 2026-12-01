import { $appConfig } from '@common/globalStates'
import { __ } from '@common/helpers/i18nWrap'
import { generateCurrencyFormatPreview } from '@pages/currencies/shared/common-functions'
import If from '@utilities/If'
import { Button, InputNumber, Select, Space } from 'antd'
import { type BaseOptionType } from 'antd/es/select'
import { useAtomValue } from 'jotai'
import { useMemo } from 'react'

import { TAX } from '../shared/constants'
import { calculateTotals, getGrossDiscountType, isNetDiscount, isRateDiscount } from '../shared/helpers'
import { type ProductSummaryProps } from '../shared/types'
import {
  useGrossDiscountSelect,
  useGrossDiscountTypeSelect,
  useLineItemsStoreActions,
  useTaxOptionSelect
} from '../state/use-line-items-store'

const optionRender = (option: BaseOptionType): string =>
  `${option.label} - ${isRateDiscount(option.value) ? __('Percentage') : __('Amount')}`

export default function ProductSummary({
  currencyData,
  grossDiscount: grossDiscountProp,
  grossDiscountOptions = {
    editable: true,
    enabled: true
  },
  grossDiscountType: grossDiscountTypeProp,
  localLineItems,
  taxOption: taxOptionProp
}: ProductSummaryProps) {
  const { homeCurrencyData } = useAtomValue($appConfig)

  const storeGrossDiscount = useGrossDiscountSelect()
  const storeGrossDiscountType = useGrossDiscountTypeSelect()
  const storeTaxOption = useTaxOptionSelect()

  const grossDiscount = grossDiscountProp ?? storeGrossDiscount
  const grossDiscountType = grossDiscountTypeProp ?? storeGrossDiscountType
  const taxOption = taxOptionProp ?? storeTaxOption

  const { setGrossDiscount, setGrossDiscountType } = useLineItemsStoreActions()

  const decimals = (currencyData ?? homeCurrencyData)?.decimal_places

  const {
    discountAmount,
    discountBase,
    grandTotal,
    isDiscountBeforeTax,
    isIncludedTaxDiscounted,
    subtotal,
    taxBreakdown,
    totalTax
  } = useMemo(
    () => calculateTotals(localLineItems, taxOption, grossDiscount, grossDiscountType, decimals),
    [localLineItems, taxOption, grossDiscount, grossDiscountType, decimals]
  )

  // An older after-tax type stays selected until the other kind is picked.
  const discountTypeOptions = useMemo(
    () => [
      {
        label: currencyData?.symbol || homeCurrencyData?.symbol,
        value: grossDiscountType === 'amount' ? 'amount' : 'net_amount'
      },
      { label: __('%'), value: grossDiscountType === 'rate' ? 'rate' : 'net_rate' }
    ],
    [currencyData, homeCurrencyData, grossDiscountType]
  )

  const isDiscountFirst = taxOption === TAX.EXCLUSIVE && isNetDiscount(grossDiscountType)
  const taxRates = [
    ...new Set(localLineItems.filter(item => item.product_name).map(item => Number(item.tax_rate) || 0))
  ]
  const taxNote =
    taxOption === TAX.INCLUSIVE ? __('Included') : taxRates.length === 1 ? `${taxRates[0]}%` : ''

  // Tax included and a discount that shrinks it: gross rows add up, the included tax is listed under the total.
  const taxRows = (
    <>
      <If conditions={[taxOption !== TAX.NO_TAX, taxBreakdown.length === 0]}>
        <div className="flex items-center justify-between text-sm">
          <span>
            {__('Tax')}
            {taxNote && ` (${taxNote})`}:
          </span>
          <span className="font-medium">{generateCurrencyFormatPreview(currencyData, totalTax)}</span>
        </div>
      </If>
      {taxBreakdown.map(tax => (
        <div className="flex items-center justify-between gap-2 text-sm" key={tax.label}>
          <span>
            {tax.label}
            {tax.amount > 0 && taxOption === TAX.INCLUSIVE && ` (${__('Included')})`}:
          </span>
          <span className="font-medium">{generateCurrencyFormatPreview(currencyData, tax.amount)}</span>
        </div>
      ))}
    </>
  )

  const grossDiscountRow = (
    <If conditions={[grossDiscountOptions.enabled, grossDiscountOptions.editable || discountAmount > 0]}>
      <div className="flex items-center justify-between text-sm">
        <span>{__('Gross Discount:')}</span>
        {grossDiscountOptions.editable ? (
          <Space.Compact>
            <Select
              className="min-w-14"
              onChange={setGrossDiscountType}
              optionRender={optionRender}
              options={discountTypeOptions}
              popupMatchSelectWidth={false}
              popupRender={menu => <div className="w-[150px]">{menu}</div>}
              value={grossDiscountType}
            />
            <InputNumber
              max={isRateDiscount(grossDiscountType) ? 100 : discountBase}
              min={0}
              onChange={value => setGrossDiscount(value || 0)}
              value={grossDiscount}
            />
          </Space.Compact>
        ) : (
          <span className="font-medium">
            {isRateDiscount(grossDiscountType)
              ? `${Math.min(grossDiscount, 100)}%`
              : generateCurrencyFormatPreview(currencyData, discountAmount)}
          </span>
        )}
      </div>
      <If
        conditions={[
          grossDiscountOptions.editable,
          taxOption !== TAX.NO_TAX,
          !isNetDiscount(grossDiscountType),
          grossDiscount > 0
        ]}
      >
        <div className="text-end text-xs text-slate-500">
          {__('Taken off after tax, as on older invoices.')}{' '}
          <Button
            className="h-auto p-0 text-xs"
            onClick={() => setGrossDiscountType(getGrossDiscountType(grossDiscountType))}
            type="link"
          >
            {__('Take it off before tax')}
          </Button>
        </div>
      </If>
    </If>
  )

  return (
    <div className="flex justify-end">
      <div className="w-full space-y-2 border-t pt-4 sm:w-[300px]">
        <div className="flex items-center justify-between text-sm">
          <span>{__('Subtotal:')}</span>
          <span className="font-medium">
            {generateCurrencyFormatPreview(
              currencyData,
              isIncludedTaxDiscounted ? grandTotal + discountAmount : subtotal
            )}
          </span>
        </div>
        {isDiscountFirst && grossDiscountRow}
        <If conditions={isDiscountBeforeTax}>
          <div className="flex items-center justify-between text-sm">
            <span>{__('Net Subtotal:')}</span>
            <span className="font-medium">
              {generateCurrencyFormatPreview(currencyData, subtotal - discountAmount)}
            </span>
          </div>
        </If>
        {!isIncludedTaxDiscounted && taxRows}
        {!isDiscountFirst && grossDiscountRow}
        <div className="flex items-center justify-between border-t pt-2 text-base font-bold">
          <span>{__('Grand Total:')}</span>
          <span>{generateCurrencyFormatPreview(currencyData, grandTotal)}</span>
        </div>
        {isIncludedTaxDiscounted && taxRows}
      </div>
    </div>
  )
}
