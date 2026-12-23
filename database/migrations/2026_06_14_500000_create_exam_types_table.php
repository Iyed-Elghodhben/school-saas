<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->string('name_ar', 100)->nullable();
            $table->decimal('default_coefficient', 4, 2)->default(1.00);
            $table->unsignedTinyInteger('max_score')->default(20);
            $table->timestamps();

            $table->index('school_id');
            $table->unique(['school_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_types');
    }
};
