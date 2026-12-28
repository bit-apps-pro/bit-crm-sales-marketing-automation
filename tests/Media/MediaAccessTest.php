<?php

use BitApps\Crm\Constants\HookKeys;
use BitApps\Crm\Deps\BitApps\WPKit\Helpers\JSON;
use BitApps\Crm\Model\Activity;
use BitApps\Crm\Model\Attachment;
use BitApps\Crm\Model\Contact;
use BitApps\Crm\Model\Email;
use BitApps\Crm\Model\Note;
use BitApps\Crm\Services\MediaAccessService;

/**
 * Covers who may download a media file through download-media, and who may
 * attach files to emails/send. The download route ends in exit(), so the
 * access decision is tested directly against real rows.
 *
 * @internal
 *
 * @coversNothing
 */
class MediaAccessTest extends BaseTestCase
{
    private const MEDIA = 900057;

    private $service;

    public function setUp(): void
    {
        parent::setUp();

        $this->service = new MediaAccessService();
    }

    /**
     * @test
     *
     * @group api
     */
    public function attachmentRowNeedsAttachmentViewCapability()
    {
        $this->insertAttachment(self::MEDIA, 1);

        $this->actAs(['bit_crm_menu', 'bit_crm_attachment_view']);
        $this->assertTrue($this->service->canDownload(self::MEDIA));
        $this->assertFalse($this->service->canDownload(self::MEDIA + 1), 'unlinked media must be refused');

        $this->actAs(['bit_crm_menu']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function noteAttachmentNeedsNoteViewCapability()
    {
        $this->insertNote([['media_id' => self::MEDIA]], 1, false);

        $this->actAs(['bit_crm_menu', 'bit_crm_note_view']);
        $this->assertTrue($this->service->canDownload(self::MEDIA));

        $this->actAs(['bit_crm_menu', 'bit_crm_attachment_view']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function mediaIdStoredAsStringStillMatches()
    {
        $this->insertNote([['media_id' => (string) self::MEDIA]], 1, false);

        $this->actAs(['bit_crm_menu', 'bit_crm_note_view']);
        $this->assertTrue($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function prefixOfAnotherIdDoesNotMatch()
    {
        $this->insertNote([['media_id' => self::MEDIA * 10]], 1, false);

        $this->actAs(['bit_crm_menu', 'bit_crm_note_view']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function activityAttachmentNeedsActivityViewCapability()
    {
        $this->insertActivity([['media_id' => self::MEDIA]], 1, 'meeting', false);

        $this->actAs(['bit_crm_menu', 'bit_crm_activity_view']);
        $this->assertTrue($this->service->canDownload(self::MEDIA));

        $this->actAs(['bit_crm_menu', 'bit_crm_note_view']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function emailAttachmentNeedsAModuleViewCapability()
    {
        $inserted = Email::insert([
            'message_id'      => '<media-access-test@example.test>',
            'entity_email'    => 'media-access@example.test',
            'email_date'      => current_time('mysql', true),
            'email_direction' => 'outgoing',
            'subject'         => 'Media access',
            'attachments'     => [['media_id' => self::MEDIA]],
        ]);
        $this->assertNotEmpty($inserted);

        $this->actAs(['bit_crm_menu', 'bit_crm_contact_view']);
        $this->assertTrue($this->service->canDownload(self::MEDIA));

        $this->actAs(['bit_crm_menu']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));
    }

    /**
     * @test
     *
     * @group api
     */
    public function sendRefusesAttachmentsWithoutUploadFiles()
    {
        $this->actAs(['bit_crm_menu', 'bit_crm_contact_view']);

        $this->call('POST', 'emails/send', [
            'entity_email' => 'media-access@example.test',
            'module'       => Contact::MODULE_NAME,
            'entity_id'    => 1,
            'subject'      => 'Media access',
            'message'      => 'Hello',
            'attachments'  => [['media_id' => self::MEDIA]],
        ]);

        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertEquals('NOT_AUTHORIZED', $response['code'] ?? null);
    }

    /**
     * @test
     *
     * @group api
     */
    public function emailAttachmentHonoursModulesAddedThroughTheFilter()
    {
        $inserted = Email::insert([
            'message_id'      => '<media-access-filter-test@example.test>',
            'entity_email'    => 'media-access@example.test',
            'email_date'      => current_time('mysql', true),
            'email_direction' => 'outgoing',
            'subject'         => 'Media access',
            'attachments'     => [['media_id' => self::MEDIA]],
        ]);
        $this->assertNotEmpty($inserted);

        $this->actAs(['bit_crm_menu', 'bit_crm_addon_view']);
        $this->assertFalse($this->service->canDownload(self::MEDIA));

        $addModule = fn ($capabilities) => $capabilities + ['addon' => 'bit_crm_addon_view'];
        add_filter(HookKeys::MODULE_VIEW_CAPABILITIES, $addModule);
        $canDownload = $this->service->canDownload(self::MEDIA);
        remove_filter(HookKeys::MODULE_VIEW_CAPABILITIES, $addModule);

        $this->assertTrue($canDownload);
    }

    /**
     * @test
     *
     * @group api
     *
     * @dataProvider storeRoutes
     */
    public function storeRefusesAttachmentsWithoutUploadFiles(string $route, string $capability)
    {
        $this->actAs(['bit_crm_menu', $capability]);

        $this->call('POST', $route, [
            'title'       => 'Media access',
            'type'        => 'call',
            'assigned_to' => 1,
            'module'      => Contact::MODULE_NAME,
            'entity_id'   => 1,
            'attachments' => [['media_id' => self::MEDIA]],
        ]);

        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertEquals('NOT_AUTHORIZED', $response['code'] ?? null);
    }

    public function storeRoutes(): array
    {
        return [
            'attachment' => ['attachments/store', 'bit_crm_attachment_create'],
            'note'       => ['notes/store', 'bit_crm_note_create'],
            'activity'   => ['activities/store', 'bit_crm_activity_create'],
        ];
    }

    /**
     * @test
     *
     * @group api
     *
     * @dataProvider updateCases
     */
    public function updateRefusesOnlyNewMediaWithoutUploadFiles(string $type, int $newMediaId, bool $isAllowed)
    {
        $stored = [['media_id' => self::MEDIA]];
        $type === 'note' ? $this->insertNote($stored, 1, false) : $this->insertActivity($stored, 1, 'call', false);
        $table = $type === 'note' ? 'notes' : 'activities';
        $id = (int) $this->getLastRecord($table)['id'];

        $this->actAs(['bit_crm_menu', "bit_crm_{$type}_update"]);
        $this->call('POST', $type === 'note' ? 'notes/update' : 'activities/update', [
            'id'          => $id,
            'title'       => 'Edited title',
            'type'        => 'call',
            'assigned_to' => 1,
            'attachments' => [['media_id' => self::MEDIA], ['media_id' => $newMediaId]],
        ]);

        $this->assertSame($isAllowed ? 'Edited title' : 'Media access', $this->getLastRecord($table)['title'], $this->_last_response);
    }

    public function updateCases(): array
    {
        return [
            'note, kept file'     => ['note', self::MEDIA, true],
            'note, new file'      => ['note', self::MEDIA + 1, false],
            'activity, kept file' => ['activity', self::MEDIA, true],
            'activity, new file'  => ['activity', self::MEDIA + 1, false],
        ];
    }

    /**
     * @param string[] $caps
     */
    private function actAs(array $caps)
    {
        $userId = wp_create_user('media_access_' . wp_rand(), 'password', 'media_access_' . wp_rand() . '@example.test');
        $user = new WP_User($userId);
        $user->set_role('subscriber');

        foreach ($caps as $cap) {
            $user->add_cap($cap);
        }

        wp_set_current_user($userId);
    }

    private function insertAttachment(int $mediaId, int $entityId, bool $isShared = false)
    {
        $inserted = Attachment::insert([
            'file_name'          => 'file.pdf',
            'media_id'           => $mediaId,
            'media_url'          => 'http://example.test/file.pdf',
            'mime'               => 'application/pdf',
            'file_size_in_bytes' => 10,
            'entity_id'          => $entityId,
            'module'             => Contact::MODULE_NAME,
            'attributes'         => ['is_shared' => $isShared],
        ]);

        $this->assertNotEmpty($inserted);
    }

    private function insertNote(array $attachments, int $entityId, bool $isShared)
    {
        $inserted = Note::insert([
            'title'       => 'Media access',
            'entity_id'   => $entityId,
            'module'      => Contact::MODULE_NAME,
            'attachments' => $attachments,
            'is_shared'   => $isShared,
        ]);

        $this->assertNotEmpty($inserted);
    }

    private function insertActivity(array $attachments, int $entityId, string $type, bool $isShared)
    {
        $inserted = Activity::insert([
            'title'       => 'Media access',
            'type'        => $type,
            'entity_id'   => $entityId,
            'module'      => Contact::MODULE_NAME,
            'attachments' => $attachments,
            'is_shared'   => $isShared,
        ]);

        $this->assertNotEmpty($inserted);
    }
}
