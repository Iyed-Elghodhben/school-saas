<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_parents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_user_id');
            $table->string('relationship', 50)->default('parent'); // père, mère, tuteur
            $table->timestamps();

            $table->index('school_id');
            $table->unique(['student_id', 'parent_user_id'], 'sp_student_parent_unique');
            $table->foreign('parent_user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_parents');
    }
};
