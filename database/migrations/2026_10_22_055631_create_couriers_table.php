<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One row per courier. A static row is seeded rather than created from the console:
     * its name and logo belong to the application, and only its configuration belongs to
     * the shop. Secrets are encrypted by the model, never by the column.
     */
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('driver')->default('manual');
            $table->string('logo_path')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('is_static')->default(false);

            // What a static courier needs to talk to its API.
            $table->string('api_base_url')->nullable();
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('store_id')->nullable();
            $table->decimal('default_weight', 6, 2)->default(0.5);

            // The token the courier hands back, kept with the moment it lapses.
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
