<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->enum('level', ['1P','2P','3P','4P','5P','6P','7','8','9','1S','2S','3S','4S']);
            $table->string('section', 50); // A, B, Sciences, Lettres...
            $table->string('name', 100);   // ex: "1ère Primaire A"
            $table->string('name_ar', 100)->nullable();
            $table->unsignedSmallInteger('max_capacity')->default(30);
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('academic_year_id');
            $table->unique(['school_id', 'academic_year_id', 'level', 'section']);

            $table->foreign('academic_year_id')->references('id')->on('academic_years')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_classes');
    }
};
