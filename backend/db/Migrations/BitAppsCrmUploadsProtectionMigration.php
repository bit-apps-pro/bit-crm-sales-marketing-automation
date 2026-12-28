<?php

use BitApps\Crm\Deps\BitApps\WPKit\Migration\Migration;
use BitApps\Crm\Helpers\FileHandler;
use BitApps\Crm\Model\ImportExportList;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Earlier releases left the import, export and temp folders open to the web,
 * so a CSV with contact data or an invoice file was served to anyone with its URL. Add the deny rules
 * to existing installs; files already there become private too. Safe to re-run.
 */
final class BitAppsCrmUploadsProtectionMigration extends Migration
{
    public function up(): void
    {
        FileHandler::protectDirectory(FileHandler::getAbsoluteUploadPath(ImportExportList::IMPORT_DIR));
        FileHandler::protectDirectory(FileHandler::getAbsoluteUploadPath(ImportExportList::EXPORT_DIR));
        // Invoice and quote emails build their attachments here.
        FileHandler::protectDirectory(FileHandler::getAbsoluteUploadPath('/bit_crm/temp/'));
    }

    public function down(): void {}
}
