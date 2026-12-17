<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite cannot add a CHECK constraint to an existing table.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE TABLE contacts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                singleton_key INTEGER NOT NULL DEFAULT 1 UNIQUE CHECK (singleton_key = 1),
                created_at DATETIME NULL, updated_at DATETIME NULL,
                primary_phone_number VARCHAR(255) NOT NULL,
                secondary_phone_number VARCHAR(255) NULL,
                email VARCHAR(255) NOT NULL, office_location TEXT NOT NULL,
                social_media_accounts TEXT NOT NULL,
                user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL
            )');

            return;
        }

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            // All contacts use the same key, so the unique constraint permits
            // no more than one contact record.
            $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
            $table->timestamps();
            $table->string('primary_phone_number')->nullable(false);
            $table->string('secondary_phone_number')->nullable(true);
            $table->string('email')->nullable(false);
            $table->string('office_location', 255);
            $table->json('social_media_accounts')->nullable(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::statement('ALTER TABLE contacts ADD CONSTRAINT contacts_singleton_check CHECK (singleton_key = 1)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
