import { __ } from '@common/helpers/i18nWrap'
import { ProEInvoicingAlert } from '@utilities/pro-feature-alert'

/** Free variant: e-invoices are a pro feature; the tab shows a locked preview. */
export default function EInvoicing() {
  return <ProEInvoicingAlert featureName={__('E-Invoicing')} />
}
