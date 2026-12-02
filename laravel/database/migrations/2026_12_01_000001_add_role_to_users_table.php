<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The live MySQL schema (created by Prisma) already has users.role.
 * Fresh Laravel installs did not, which made every role check fail open.
 * This adds the column only when it is missing — safe on both.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 32)->default('VIEWER')->after('image');
                $table->index('role');
            });

            // Existing Spatie "Super Admin" holders keep full access.
            if (Schema::hasTable('model_has_roles') && Schema::hasTable('roles')) {
                $ids = DB::table('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereIn('roles.name', ['Super Admin', 'SUPER_ADMIN'])
                    ->pluck('model_has_roles.model_id');
                DB::table('users')->whereIn('id', $ids)->update(['role' => 'SUPER_ADMIN']);
            }
        }
    }

    public function down(): void
    {
        // Intentionally left in place: dropping it would remove access control data.
    }
};
