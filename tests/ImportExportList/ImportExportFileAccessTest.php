<?php

use BitApps\Crm\Deps\BitApps\WPKit\Helpers\JSON;
use BitApps\Crm\Helpers\File;
use BitApps\Crm\Helpers\FileHandler;
use BitApps\Crm\Model\ImportExportList;
use BitApps\Crm\Services\ImportExportListService;

/**
 * Import and export CSVs hold contact data, so their folders must deny web
 * access and exports are fetched only through the logged-in download route.
 * That route ends in exit(), so only its refusal is tested over REST.
 *
 * @internal
 *
 * @coversNothing
 */
class ImportExportFileAccessTest extends BaseTestCase
{
    /**
     * @test
     *
     * @group api
     */
    public function downloadNeedsDataManagementCapability()
    {
        $userId = wp_create_user('export_access_' . wp_rand(), 'password', 'export_access_' . wp_rand() . '@example.test');
        $user = new WP_User($userId);
        $user->set_role('subscriber');
        $user->add_cap('bit_crm_menu');
        wp_set_current_user($userId);

        $this->call('GET', 'import-export-list/download', ['id' => 1, 'module' => 'lead']);

        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertEquals('NOT_AUTHORIZED', $response['code'] ?? null);
    }

    /**
     * @test
     *
     * @group api
     */
    public function downloadNeedsTheModulesExportCapability()
    {
        $userId = wp_create_user('export_access_' . wp_rand(), 'password', 'export_access_' . wp_rand() . '@example.test');
        $user = new WP_User($userId);
        $user->set_role('subscriber');
        $user->add_cap('bit_crm_menu');
        $user->add_cap('bit_crm_setting_data_management');
        $user->add_cap('bit_crm_contact_export');
        wp_set_current_user($userId);

        $this->call('GET', 'import-export-list/download', ['id' => 1, 'module' => 'lead']);

        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertEquals('NOT_AUTHORIZED', $response['code'] ?? null);
    }

    /**
     * @test
     *
     * @group api
     */
    public function protectDirectoryWritesDenyRulesAndKeepsExistingFiles()
    {
        $dir = trailingslashit(get_temp_dir()) . 'bit-crm-protect-' . wp_rand();
        wp_mkdir_p($dir);
        file_put_contents($dir . '/.htaccess', 'custom');

        FileHandler::protectDirectory($dir);

        $this->assertSame('custom', file_get_contents($dir . '/.htaccess'), 'an existing rule file is kept');
        $this->assertFileExists($dir . '/web.config');
        $this->assertFileExists($dir . '/index.php');

        $fresh = $dir . '/nested';
        FileHandler::protectDirectory($fresh);

        $this->assertStringContainsString('Require all denied', file_get_contents($fresh . '/.htaccess'), 'the directory is created and protected');

        foreach ([$fresh, $dir] as $path) {
            array_map('unlink', glob($path . '/{,.}[!.]*', GLOB_BRACE));
            rmdir($path);
        }
    }

    /**
     * @test
     *
     * @group api
     */
    public function migrationProtectsImportAndExportFolders()
    {
        require_once dirname(__DIR__, 2) . '/backend/db/Migrations/BitAppsCrmUploadsProtectionMigration.php';

        // Uploads outlive test runs: start from folders without the rules.
        foreach ([ImportExportList::IMPORT_DIR, ImportExportList::EXPORT_DIR, '/bit_crm/temp/'] as $subDir) {
            foreach (['.htaccess', 'web.config', 'index.php'] as $name) {
                wp_delete_file(FileHandler::getAbsoluteUploadPath($subDir) . $name);
            }
        }

        (new BitAppsCrmUploadsProtectionMigration())->up();

        foreach ([ImportExportList::IMPORT_DIR, ImportExportList::EXPORT_DIR, '/bit_crm/temp/'] as $subDir) {
            $dir = FileHandler::getAbsoluteUploadPath($subDir);

            $this->assertFileExists($dir . '.htaccess');
            $this->assertFileExists($dir . 'web.config');
            $this->assertFileExists($dir . 'index.php');
        }
    }

    /**
     * @test
     *
     * @group api
     */
    public function tempFoldersAreRemovedWithTheFilesAddOnsLeaveInThem()
    {
        $dir = trailingslashit(get_temp_dir()) . 'bit-crm-temp-' . wp_rand();
        wp_mkdir_p($dir);
        file_put_contents($dir . '/xrechnung-1.xml', '<xml/>');

        $this->assertFalse(File::removeDirectory($dir), 'the default keeps a folder that still has files');
        $this->assertTrue(File::removeDirectory($dir, true));
        $this->assertDirectoryDoesNotExist($dir);
    }

    /**
     * An import that stopped part way keeps its CSV until the record is deleted.
     *
     * @test
     *
     * @group api
     */
    public function deletingAnImportRecordRemovesItsFile()
    {
        $dir = trailingslashit(FileHandler::getAbsoluteUploadPath(ImportExportList::IMPORT_DIR));
        wp_mkdir_p($dir);
        $storedName = wp_generate_uuid4() . '.csv';
        file_put_contents($dir . $storedName, "email\nstuck@example.test\n");

        $importId = ImportExportListService::createImportRecord('contact_import_' . wp_generate_uuid4(), 'contact', 'contacts.csv', $storedName);

        $this->call('POST', 'import-export-list/delete', ['id' => $importId]);
        $response = JSON::maybeDecode($this->_last_response, true);

        $this->assertSame('success', $response['status']);
        $this->assertFileDoesNotExist($dir . $storedName);
    }
}
