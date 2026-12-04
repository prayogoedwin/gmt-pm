<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('nama');
            $table->string('deskripsi')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nip');
            $table->string('nama');
            $table->string('email')->nullable();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->unsignedBigInteger('uang_makan')->default(0);
            $table->date('tanggal_masuk')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();

            $table->unique('nip');
        });

        Schema::create('gaji_bulanans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('karyawan_id')->constrained('karyawans')->cascadeOnDelete();
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->unsignedBigInteger('uang_makan')->default(0);
            $table->unsignedBigInteger('bonus_bulanan')->default(0);
            $table->unsignedBigInteger('bonus_tahunan')->default(0);
            $table->unsignedBigInteger('bonus_lainnya')->default(0);
            $table->unsignedBigInteger('thr')->default(0);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_dibayarkan')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['karyawan_id', 'bulan', 'tahun']);
        });

        Schema::create('simpeg_audits', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('actor')->nullable();
            $table->string('role')->nullable();
            $table->string('action');
            $table->text('detail')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('roles') && ! DB::table('roles')->where('name', 'hrd')->where('guard_name', 'web')->exists()) {
            DB::table('roles')->insert([
                'name' => 'hrd',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('simpeg_audits');
        Schema::dropIfExists('gaji_bulanans');
        Schema::dropIfExists('karyawans');
        Schema::dropIfExists('jabatans');
        DB::table('roles')->where('name', 'hrd')->where('guard_name', 'web')->delete();
    }
};
