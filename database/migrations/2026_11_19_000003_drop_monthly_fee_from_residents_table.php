<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('residents', 'monthly_fee')) {
            Schema::table('residents', function (Blueprint $table) {
                $table->dropColumn('monthly_fee');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('residents', 'monthly_fee')) {
            Schema::table('residents', function (Blueprint $table) {
                $table->unsignedBigInteger('monthly_fee')->default(0);
            });
        }
    }
};
