<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('school_id');
            $table->string('phone', 20)->nullable();
            $table->string('national_id', 20)->nullable();
            $table->string('address')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->string('qualification', 191)->nullable(); // ex: "Licence Maths", "Master Physique"
            $table->string('speciality', 191)->nullable();
            $table->enum('contract_type', ['permanent', 'temporary', 'contractor'])->nullable();
            $table->date('hire_date')->nullable();
            $table->unsignedSmallInteger('weekly_hours')->nullable(); // heures contractuelles/semaine
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('school_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
