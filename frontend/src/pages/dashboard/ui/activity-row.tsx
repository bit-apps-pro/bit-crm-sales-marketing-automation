import { formatDateTime } from '@common/helpers/globalHelpers'
import { __ } from '@common/helpers/i18nWrap'
import { Tag, Typography } from 'antd'
import { Link } from 'react-router'

import { type PendingActivityItem } from '../shared/types'

interface ActivityRowProps {
  href: string
  item: PendingActivityItem
}

export default function ActivityRow({ href, item }: ActivityRowProps) {
  return (
    <Link
      className="block space-y-2 rounded border border-solid border-[#E5E3FE] p-2 text-inherit hover:border-primary dark:border-neutral-700 dark:bg-neutral-900"
      to={`${href}?id=${item.id}`}
    >
      <div className="flex items-start justify-between gap-2">
        <Typography.Paragraph className="mb-0 line-clamp-2 text-sm font-medium">
          {item.title}
        </Typography.Paragraph>
        {item.is_overdue && (
          <Tag className="me-0" color="red">
            {__('Overdue')}
          </Tag>
        )}
      </div>
      {item.details ? (
        <Typography.Paragraph className="mb-0 mt-0.5 line-clamp-3 text-xs capitalize text-[#9090A8] dark:text-[#9090A8]">
          {item.details}
        </Typography.Paragraph>
      ) : undefined}
      <div className="mt-1 flex justify-between text-xs text-[#9090A8]">
        <div className="space-x-0.5">
          <Typography.Text className="text-xs text-[#9090A8]">{__('Due:')}</Typography.Text>
          <Typography.Text className="text-xs">
            {item.due_date ? formatDateTime(item.due_date) : __('—')}
          </Typography.Text>
        </div>
        <div className="space-x-0.5">
          <Typography.Text className="text-xs text-[#9090A8]">{__('Assignee:')}</Typography.Text>
          <Typography.Text className="text-xs">{item.assignee ?? __('Unassigned')}</Typography.Text>
        </div>
      </div>
    </Link>
  )
}
