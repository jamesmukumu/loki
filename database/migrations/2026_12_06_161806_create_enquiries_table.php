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
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('name')->nullable(false);
            $table->string('email')->nullable(false);
            $table->string('phone_number')->nullable(false);
            $table->enum('service_needed', ['web development', 'mobile_app_development', 'erp_system', 'cms_system', 'pos_system', 'cloud_computing&hosting', 'custom_software'])->nullable(false)->default('custom_software');
            $table->mediumText('message')->nullable(false);
            $table->boolean('is_resolved')->nullable(false)->default(false);
            $table->integer('ref')->nullable(false);
            $table->foreignId('user_id')->nullable(true)->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
