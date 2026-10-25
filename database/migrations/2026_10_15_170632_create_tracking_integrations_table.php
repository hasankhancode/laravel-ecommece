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
        Schema::create('tracking_integrations', function (Blueprint $table) {
            $table->id();

            // Which platform this row is for. A plain string, read against the model's own
            // list, the way every other vocabulary in the console is held.
            $table->string('platform');

            $table->string('name');

            // The Pixel, Measurement or Container ID, depending on the platform. Unique
            // within a platform: two rows holding one pixel are the same pixel twice.
            $table->string('identifier');

            // Ciphertext is many times the length of the token it holds, so the column is
            // sized for the encrypted payload rather than for the credential.
            $table->text('access_token')->nullable();

            $table->string('test_event_code')->nullable();

            $table->boolean('server_side')->default(false);
            $table->boolean('active')->default(true);

            $table->timestamps();

            $table->unique(['platform', 'identifier']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_integrations');
    }
};
