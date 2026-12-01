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
 * Adds contacts.leitweg_id and companies.leitweg_id (a German public body's buyer reference) to
 * installs created before them. Fresh installs get the columns from the base CREATEs; existing rows stay NULL.
 *
 * ORDERING: sorts after the contacts and companies base migrations and before BitAppsCrmPluginOptions,
 * which stamps the new db_version at the end of the run.
 */
final class BitAppsCrmLeitwegIdUpgradeMigration extends Migration
{
    private const TARGET_DB_VERSION = '1.0.7';

    public function up(): void
    {
        $installedDbVersion = Config::getOption('db_version');

        // No stamp at all means a fresh install: the base CREATEs already have the column.
        if (!$installedDbVersion || version_compare($installedDbVersion, self::TARGET_DB_VERSION, '>=')) {
            return;
        }

        foreach (['contacts', 'companies'] as $tableName) {
            // MigrationHelper calls up() without a try/catch, so an escaping exception is a fatal on every admin request.
            try {
                $table = Config::withDBPrefix($tableName);

                if (!$this->tableExists($table) || $this->hasColumn($table, 'leitweg_id')) {
                    continue;
                }

                Schema::withPrefix(Connection::wpPrefix() . Config::VAR_PREFIX)->edit(
                    $tableName,
                    function (Blueprint $blueprint): void {
                        $blueprint->string('leitweg_id')->nullable();
                    }
                );
            } catch (Throwable $th) {
                Logger::error($th);
            }
        }
    }

    public function down(): void
    {
        // The columns live on the contacts and companies tables; their own migrations drop them.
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

    private function hasColumn(string $table, string $column): bool
    {
        return (bool) Connection::get_var(
            Connection::prepare(
                'SELECT COUNT(1) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = %s AND column_name = %s',
                $table,
                $column
            )
        );
    }
}
