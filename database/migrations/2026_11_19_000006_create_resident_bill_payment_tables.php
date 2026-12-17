<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_bills', function (Blueprint $table) {
            $table->id();
            $table->string('category', 100);
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->date('due_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('bill_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_bill_id')->constrained('resident_bills')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('resident_name');
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('cash_transaction_id')->nullable()->unique()->constrained('cash_transactions')->nullOnDelete();
            $table->timestamps();
            $table->unique(['resident_bill_id', 'resident_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('bill_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_payment_id')->constrained()->cascadeOnDelete();
            $table->string('order_id', 64)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('creating');
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('gateway_transaction_id')->nullable();
            $table->string('payment_type')->nullable();
            $table->timestamps();
            $table->index(['bill_payment_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_payment_attempts');
        Schema::dropIfExists('bill_payments');
        Schema::dropIfExists('resident_bills');
    }
};
