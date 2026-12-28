<?php

namespace BitApps\Crm\Services;

use BitApps\Crm\Constants\HookKeys;
use BitApps\Crm\Deps\BitApps\WPDatabase\QueryBuilder;
use BitApps\Crm\Deps\BitApps\WPKit\Hooks\Hooks;
use BitApps\Crm\Model\Activity;
use BitApps\Crm\Model\Attachment;
use BitApps\Crm\Model\Email;
use BitApps\Crm\Model\Note;
use BitApps\Crm\src\Capability;

/**
 * Decides whether a media library file may be streamed through a CRM download
 * route: only when it is attached to a CRM record the current user can view.
 * The routes read the file from disk, so without this any media ID would be
 * served, including files the web server protects (e.g. WooCommerce
 * downloadable products).
 */
class MediaAccessService
{
    public function canDownload(int $mediaId): bool
    {
        if ($mediaId <= 0) {
            return false;
        }

        if (Capability::check('bit_crm_attachment_view') && Attachment::where('media_id', $mediaId)->first()) {
            return true;
        }

        if (Capability::check('bit_crm_note_view') && $this->isInAttachments(Note::select(['id', 'attachments']), $mediaId)) {
            return true;
        }

        if (Capability::check('bit_crm_activity_view') && $this->isInAttachments(Activity::select(['id', 'attachments']), $mediaId)) {
            return true;
        }

        return $this->canViewAnyModule() && $this->isInAttachments(Email::select(['id', 'attachments']), $mediaId);
    }

    /**
     * Whether the current user may save these attachments on a record. Files the
     * record already has are always fine; new ones come from the media library,
     * which needs upload_files.
     *
     * @param mixed $attachments
     * @param mixed $storedAttachments what the record has now
     */
    public function canAttach($attachments, $storedAttachments): bool
    {
        return Capability::check('upload_files')
            || !array_diff($this->getMediaIds($attachments), $this->getMediaIds($storedAttachments));
    }

    /**
     * Whether any row of the query stores the media in its `attachments` JSON.
     * LIKE narrows the rows; the decoded list decides, so 57 never matches 570.
     *
     * @param QueryBuilder $query selects `attachments`
     */
    public function isInAttachments(QueryBuilder $query, int $mediaId): bool
    {
        $records = $query->whereRaw(
            '(attachments LIKE %s OR attachments LIKE %s)',
            ['%"media_id":' . $mediaId . '%', '%"media_id":"' . $mediaId . '"%']
        )->get();

        foreach ($records ?: [] as $record) {
            if (\in_array($mediaId, $this->getMediaIds($record->attachments), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $attachments decoded list or its JSON
     *
     * @return int[]
     */
    private function getMediaIds($attachments): array
    {
        $attachments = \is_string($attachments) ? json_decode($attachments, true) : $attachments;

        return array_map('intval', array_column((array) $attachments, 'media_id'));
    }

    /**
     * Emails are viewed under whichever module the caller names, so seeing one
     * needs any module view capability; downloading its files needs the same.
     */
    private function canViewAnyModule(): bool
    {
        $capabilities = Hooks::applyFilter(HookKeys::MODULE_VIEW_CAPABILITIES, ModuleService::MODULE_VIEW_CAPABILITIES);

        foreach ((array) $capabilities as $capability) {
            if (\is_string($capability) && $capability !== '' && Capability::check($capability)) {
                return true;
            }
        }

        return false;
    }
}
