<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tablesNeedSoftDeletes = ['roles', 'units', 'letters', 'classifications'];

        foreach ($tablesNeedSoftDeletes as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        $driver = DB::connection()->getDriverName();

        $uniqueIndexes = [
            ['table' => 'users', 'name' => 'users_email_unique', 'columns' => 'email'],
            ['table' => 'units', 'name' => 'units_code_unique', 'columns' => 'code'],
            ['table' => 'reports', 'name' => 'reports_number_unique', 'columns' => 'number'],
            ['table' => 'report_evidences', 'name' => 'report_evidences_object_key_unique', 'columns' => 'object_key'],
            ['table' => 'report_evidences', 'name' => 'report_evidences_report_id_checksum_unique', 'columns' => 'report_id, checksum'],
            ['table' => 'assets', 'name' => 'assets_code_unique', 'columns' => 'code'],
            ['table' => 'assets', 'name' => 'assets_serial_number_unique', 'columns' => 'serial_number'],
            ['table' => 'asset_categories', 'name' => 'asset_categories_slug_unique', 'columns' => 'slug'],
            ['table' => 'report_categories', 'name' => 'report_categories_slug_unique', 'columns' => 'slug'],
            ['table' => 'asset_attachments', 'name' => 'asset_attachments_object_key_unique', 'columns' => 'object_key'],
        ];

        // 1. MariaDB / MySQL:
        // MariaDB does not support Partial Unique Indexes (WHERE deleted_at IS NULL).
        // Replace full-table UNIQUE indexes with standard non-unique INDEXes so soft-deleted rows
        // never trigger "1062 Duplicate entry", while active uniqueness is enforced by the application.
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($uniqueIndexes as $idx) {
                if (Schema::hasTable($idx['table']) && Schema::hasColumn($idx['table'], 'deleted_at')) {
                    $existing = DB::select(
                        "SHOW INDEX FROM `{$idx['table']}` WHERE Key_name = ? AND Non_unique = 0",
                        [$idx['name']]
                    );

                    if (! empty($existing)) {
                        DB::statement(
                            "ALTER TABLE `{$idx['table']}` DROP INDEX `{$idx['name']}`, ADD INDEX `{$idx['name']}` ({$idx['columns']})"
                        );
                    }
                }
            }
        }

        // 2. PostgreSQL:
        // Replace full-table UNIQUE constraints with Partial Unique Indexes (WHERE deleted_at IS NULL).
        if ($driver === 'pgsql') {
            $pgIndexes = array_merge($uniqueIndexes, [
                ['table' => 'classifications', 'name' => 'classifications_name_unique', 'columns' => 'name'],
            ]);

            foreach ($pgIndexes as $idx) {
                if (Schema::hasTable($idx['table']) && Schema::hasColumn($idx['table'], 'deleted_at')) {
                    DB::statement("ALTER TABLE {$idx['table']} DROP CONSTRAINT IF EXISTS {$idx['name']}");
                    DB::statement("DROP INDEX IF EXISTS {$idx['name']}");
                    DB::statement("CREATE UNIQUE INDEX {$idx['name']} ON {$idx['table']} ({$idx['columns']}) WHERE deleted_at IS NULL");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        $uniqueIndexes = [
            ['table' => 'users', 'name' => 'users_email_unique', 'columns' => 'email'],
            ['table' => 'units', 'name' => 'units_code_unique', 'columns' => 'code'],
            ['table' => 'reports', 'name' => 'reports_number_unique', 'columns' => 'number'],
            ['table' => 'report_evidences', 'name' => 'report_evidences_object_key_unique', 'columns' => 'object_key'],
            ['table' => 'report_evidences', 'name' => 'report_evidences_report_id_checksum_unique', 'columns' => 'report_id, checksum'],
            ['table' => 'assets', 'name' => 'assets_code_unique', 'columns' => 'code'],
            ['table' => 'assets', 'name' => 'assets_serial_number_unique', 'columns' => 'serial_number'],
            ['table' => 'asset_categories', 'name' => 'asset_categories_slug_unique', 'columns' => 'slug'],
            ['table' => 'report_categories', 'name' => 'report_categories_slug_unique', 'columns' => 'slug'],
            ['table' => 'asset_attachments', 'name' => 'asset_attachments_object_key_unique', 'columns' => 'object_key'],
        ];

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($uniqueIndexes as $idx) {
                if (Schema::hasTable($idx['table'])) {
                    $existing = DB::select(
                        "SHOW INDEX FROM `{$idx['table']}` WHERE Key_name = ? AND Non_unique = 1",
                        [$idx['name']]
                    );

                    if (! empty($existing)) {
                        DB::statement(
                            "ALTER TABLE `{$idx['table']}` DROP INDEX `{$idx['name']}`, ADD UNIQUE INDEX `{$idx['name']}` ({$idx['columns']})"
                        );
                    }
                }
            }
        }

        if ($driver === 'pgsql') {
            foreach ($uniqueIndexes as $idx) {
                if (Schema::hasTable($idx['table'])) {
                    DB::statement("DROP INDEX IF EXISTS {$idx['name']}");
                    DB::statement("ALTER TABLE {$idx['table']} ADD CONSTRAINT {$idx['name']} UNIQUE ({$idx['columns']})");
                }
            }

            DB::statement("DROP INDEX IF EXISTS classifications_name_unique");
        }

        $tablesNeedSoftDeletes = ['roles', 'units', 'letters', 'classifications'];

        foreach ($tablesNeedSoftDeletes as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
