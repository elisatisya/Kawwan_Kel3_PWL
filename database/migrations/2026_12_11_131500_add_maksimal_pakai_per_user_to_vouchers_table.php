<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('vouchers', 'maksimal_pakai_per_user')) {
                $table->unsignedInteger('maksimal_pakai_per_user')->nullable()->after('kuota');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('vouchers', 'maksimal_pakai_per_user')) {
                $table->dropColumn('maksimal_pakai_per_user');
            }
        });
    }
};
