<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Named `app_notifications` (not `notifications`) to avoid clashing with
     * Laravel's native notification system (the Notifiable trait on User).
     */
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 60);                    // announcement|payment_overdue|absence|report_card
            $table->string('title', 191);
            $table->text('body')->nullable();
            $table->json('data')->nullable();              // ex: { payment_id, student_id }
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('school_id');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
