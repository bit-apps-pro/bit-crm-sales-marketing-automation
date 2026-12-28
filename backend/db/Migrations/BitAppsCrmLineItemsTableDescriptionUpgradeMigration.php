<?php

use BitApps\Crm\Config;
use BitApps\Crm\Deps\BitApps\WPDatabase\Blueprint;
use BitApps\Crm\Deps\BitApps\WPDatabase\Connection;
use BitApps\Crm\Deps\BitApps\WPDatabase\Schema;
use BitApps\Crm\Deps\BitApps\WPKit\Migration\Migration;
use BitApps\Crm\Utils\Logger;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Widens line_items.description from VARCHAR(255), which cut longer descriptions off, to TEXT. Lossless.
 * Fresh installs get TEXT from the base CREATE.
 *
 * ORDERING: sorts after BitAppsCrmLineItemsTableMigration and before BitAppsCrmPluginOptions, which
 * stamps the new db_version at the end of the run.
 */
final class BitAppsCrmLineItemsTableDescriptionUpgradeMigration extends Migration
{
    private const TARGET_DB_VERSION = '1.0.8';

    public function up(): void
    {
        $installedDbVersion = Config::getOption('db_version');

        // No stamp at all means a fresh install: the base CREATE already has the new type.
        if (!$installedDbVersion || version_compare($installedDbVersion, self::TARGET_DB_VERSION, '>=')) {
            return;
        }

        // MigrationHelper calls up() without a try/catch, so an escaping exception is a fatal on every admin request.
        try {
            $table = Config::withDBPrefix('line_items');

            if (!$this->tableExists($table)) {
                return; // the base line_items migration has not created it yet
            }

            if ($this->getColumnType($table, 'description') === 'text') {
                return; // already widened by an earlier run
            }

            Schema::withPrefix(Connection::wpPrefix() . Config::VAR_PREFIX)->edit(
                'line_items',
                function (Blueprint $blueprint): void {
                    $blueprint->text('description')->nullable()->change();
                }
            );
        } catch (Throwable $th) {
            Logger::error($th);
        }
    }

    public function down(): void
    {
        // The column lives on the line_items table; its own migration drops it.
    }

    private function tableExists(string $table): bool
    {
        return (bool) Connection::get_var(
            Connection::prepare(
                'SELECT COUNT(1) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = %s',
                $table
            )
        );
    }

    private function getColumnType(string $table, string $column): string
    {
        $dataType = Connection::get_var(
            Connection::prepare(
                'SELECT DATA_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = %s AND column_name = %s',
                $table,
                $column
            )
        );

        return strtolower((string) $dataType);
    }
}
