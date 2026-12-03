<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            if (!Schema::hasColumn('artikel', 'sumber')) {
                $table->string('sumber', 150)->nullable()->after('link');
            }
            $table->string('judul', 500)->change();
            $table->string('link', 1000)->change();
            $table->text('isi')->nullable()->change();
            $table->text('gambar')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            if (Schema::hasColumn('artikel', 'sumber')) {
                $table->dropColumn('sumber');
            }
            $table->string('judul', 255)->change();
            $table->string('link', 255)->change();
            $table->text('isi')->nullable(false)->change();
            $table->string('gambar', 255)->nullable()->change();
        });
    }
};
