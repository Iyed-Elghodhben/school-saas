<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('school_class_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon … 6=Sat
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index('school_id');
            $table->index(['academic_year_id', 'school_class_id', 'day_of_week'], 'ts_year_class_day');
            $table->index(['academic_year_id', 'teacher_id', 'day_of_week'],      'ts_year_teacher_day');
            $table->index(['academic_year_id', 'room_id', 'day_of_week'],         'ts_year_room_day');

            $table->foreign('academic_year_id')->references('id')->on('academic_years')->cascadeOnDelete();
            $table->foreign('school_class_id')->references('id')->on('school_classes')->cascadeOnDelete();
            $table->foreign('subject_id')->references('id')->on('subjects')->cascadeOnDelete();
            $table->foreign('teacher_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
    }
};
