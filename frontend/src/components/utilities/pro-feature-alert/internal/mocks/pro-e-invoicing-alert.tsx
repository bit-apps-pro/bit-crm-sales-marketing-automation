import { __ } from '@common/helpers/i18nWrap'
import { Button, Input, Switch, Typography } from 'antd'

import { type ProFeatureAlertProps } from '../../shared/type'
import LockedOverlay from '../locked-overlay'

const { Text } = Typography

/**
 * Static mock of the e-invoicing settings card shown behind the pro upgrade
 * banner on the invoice settings E-Invoicing tab.
 */
export default function ProEInvoicingAlert({ featureName }: ProFeatureAlertProps) {
  return (
    <LockedOverlay className="min-h-[40vh]" featureName={featureName}>
      <div className="rounded-md border border-solid border-[#E5E3FE] dark:border-neutral-700">
        <div className="flex items-center justify-between gap-6 border-0 border-b border-solid border-[#E5E3FE] px-6 py-4 dark:border-neutral-700">
          <div className="flex-1">
            <Text className="block font-medium">{__('Send invoices as e-invoices')}</Text>
            <Text className="block text-sm" type="secondary">
              {__("The same PDF, with data your customer's accounting software reads by itself.")}
            </Text>
          </div>
          <Switch checked disabled />
        </div>
        <div className="grid max-w-3xl grid-cols-1 gap-4 px-6 py-5 md:grid-cols-2">
          <div>
            <Text className="mb-2 block">{__('Contact person')}</Text>
            <Input disabled placeholder={__('e.g. Erika Mustermann')} />
          </div>
          <div>
            <Text className="mb-2 block">{__('IBAN')}</Text>
            <Input disabled placeholder={__('e.g. DE02 1203 0000 0000 2020 51')} />
          </div>
          <div className="md:col-span-2">
            <Text className="mb-2 block">{__('Reason for invoices without VAT (optional)')}</Text>
            <Input disabled placeholder={__('e.g. Kleinunternehmer gemäß § 19 UStG')} />
          </div>
        </div>
        <div className="flex justify-end px-6 pb-5">
          <Button className="rounded-full px-6" disabled type="primary">
            {__('Save Changes')}
          </Button>
        </div>
      </div>
    </LockedOverlay>
  )
}
