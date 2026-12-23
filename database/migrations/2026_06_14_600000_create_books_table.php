<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('title', 255);
            $table->string('author', 191)->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('category', 100)->nullable();
            $table->year('published_year')->nullable();
            $table->string('language', 10)->default('fr');
            $table->unsignedSmallInteger('total_copies')->default(1);
            $table->unsignedSmallInteger('available_copies')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->unique(['school_id', 'isbn'], 'books_school_isbn_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
