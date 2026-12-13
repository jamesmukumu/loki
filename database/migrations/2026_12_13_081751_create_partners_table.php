<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('name')->unique(true)->nullable(false)->index();
            $table->string('slug')->unique(true)->nullable(false)->index();
            $table->tinyText('image_path');
            $table->string('website_link')->nullable(false)->unique(true);
            $table->boolean('published')->default(false)->nullable(false);
            $table->string('contact_email')->nullable(false)->unique(true);
            $table->string('contact_phone')->nullable(false)->unique(true);
            $table->foreignId('user_id')->nullable(false)->constrained()->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
