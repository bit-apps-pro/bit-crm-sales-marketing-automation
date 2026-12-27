import { __ } from '@common/helpers/i18nWrap'
import { ProEntitySettingsAlert } from '@utilities/pro-feature-alert'

export default function TicketSettings() {
  const TICKET_FIELDS = [
    { label: __('Default assignee'), type: __('Dropdown') },
    { label: __('Auto-reply'), type: __('Text') },
    { label: __('Ticket statuses'), type: __('List') },
    { label: __('Status colors'), type: __('Color') }
  ]

  return <ProEntitySettingsAlert featureName={__('Ticket Settings')} fields={TICKET_FIELDS} />
}
