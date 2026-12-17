<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resident_bills', function (Blueprint $table) {
            $table->foreignId('due_id')->nullable()->constrained('dues')->nullOnDelete();
            $table->string('billing_period', 7)->nullable();
            $table->unique(['due_id', 'billing_period']);
        });
    }

    public function down(): void
    {
        Schema::table('resident_bills', function (Blueprint $table) {
            $table->dropUnique(['due_id', 'billing_period']);
            $table->dropConstrainedForeignId('due_id');
            $table->dropColumn('billing_period');
        });
    }
};
