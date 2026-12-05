<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->unsignedBigInteger('tunjangan_masa_kerja')->default(0)->after('uang_makan');
            $table->unsignedBigInteger('tunjangan_jabatan')->default(0)->after('tunjangan_masa_kerja');
        });

        Schema::table('gaji_bulanans', function (Blueprint $table) {
            $table->unsignedBigInteger('tunjangan_masa_kerja')->default(0)->after('uang_makan');
            $table->unsignedBigInteger('tunjangan_jabatan')->default(0)->after('tunjangan_masa_kerja');
        });

        $prefixes = [
            'view', 'view_any', 'create', 'update', 'restore', 'restore_any',
            'replicate', 'reorder', 'delete', 'delete_any', 'force_delete', 'force_delete_any',
        ];
        $names = ['page_GrafikGaji'];

        foreach (['jabatan', 'karyawan', 'gaji::bulanan'] as $entity) {
            foreach ($prefixes as $prefix) {
                $names[] = $prefix.'_'.$entity;
            }
        }

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (['super_admin', 'owner', 'hrd'] as $roleName) {
            Role::findOrCreate($roleName, 'web')->givePermissionTo($names);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('gaji_bulanans', function (Blueprint $table) {
            $table->dropColumn(['tunjangan_masa_kerja', 'tunjangan_jabatan']);
        });

        Schema::table('karyawans', function (Blueprint $table) {
            $table->dropColumn(['tunjangan_masa_kerja', 'tunjangan_jabatan']);
        });
    }
};
