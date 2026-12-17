<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('info');
            $table->string('title');
            $table->text('body');
            $table->date('event_date')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['type', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
