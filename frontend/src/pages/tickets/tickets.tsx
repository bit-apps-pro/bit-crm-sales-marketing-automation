import { __ } from '@common/helpers/i18nWrap'
import { ProEntitiesAlert } from '@utilities/pro-feature-alert'

export default function Tickets() {
  const TICKET_COLUMNS = [
    __('Ticket'),
    __('Subject'),
    __('Contact'),
    __('Status'),
    __('Priority'),
    __('Assignee'),
    __('Last Update')
  ]

  return <ProEntitiesAlert columns={TICKET_COLUMNS} featureName={__('Tickets')} />
}
