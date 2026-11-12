<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReportSampleSeeder;
use Database\Seeders\UnitSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RbacDemoUsersSeeder;
use Database\Seeders\ClassificationSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['roles', 'units', 'letters', 'classifications'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // Seed base permissions and units first
        (new PermissionSeeder)->run();

        // Map role → permissions
        (new RolePermissionSeeder)->run();

        // Create super admin, then demo RBAC users
        (new UserSeeder)->run();
        
        // Seed classifications
        (new ClassificationSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
