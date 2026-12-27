import { __ } from '@common/helpers/i18nWrap'
import { ProBanner } from '@utilities/pro-feature-alert'
import { type FC } from 'react'

interface RecordTicketsProps {
  contactId?: number
  entityId: number
  module: 'company' | 'contact' | 'deal'
}

/** Free variant: tickets are a pro feature. */
const RecordTickets: FC<RecordTicketsProps> = () => (
  <ProBanner className="my-6" featureName={__('Tickets')} />
)

export default RecordTickets
