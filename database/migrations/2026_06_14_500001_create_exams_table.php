<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('school_class_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('exam_type_id');
            $table->unsignedBigInteger('teacher_id');
            $table->string('name', 150);
            $table->date('date');
            $table->unsignedTinyInteger('trimester'); // 1, 2, or 3
            $table->decimal('coefficient', 4, 2)->default(1.00);
            $table->unsignedTinyInteger('max_score')->default(20);
            $table->softDeletes();
            $table->timestamps();

            $table->index('school_id');
            $table->index(['school_id', 'school_class_id', 'trimester'], 'ex_class_trimester');
            $table->index(['school_id', 'subject_id', 'trimester'],      'ex_subject_trimester');

            $table->foreign('academic_year_id')->references('id')->on('academic_years')->cascadeOnDelete();
            $table->foreign('school_class_id')->references('id')->on('school_classes')->cascadeOnDelete();
            $table->foreign('subject_id')->references('id')->on('subjects')->cascadeOnDelete();
            $table->foreign('exam_type_id')->references('id')->on('exam_types')->restrictOnDelete();
            $table->foreign('teacher_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
