<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('timetable_slot_id');
            $table->unsignedBigInteger('student_id');
            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late', 'early_departure']);
            $table->boolean('justified')->default(false);
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->timestamps();

            // One record per student per slot per date
            $table->unique(['timetable_slot_id', 'student_id', 'date'], 'att_slot_student_date');

            $table->index('school_id');
            $table->index(['school_id', 'student_id'], 'att_school_student');
            $table->index(['school_id', 'date'],        'att_school_date');

            $table->foreign('timetable_slot_id')->references('id')->on('timetable_slots')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
            $table->foreign('validated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
