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
        Schema::create('delivery_areas', function (Blueprint $table) {
            $table->id();

            // One area is one price: two rows called "Inside Dhaka" would charge two
            // prices for one place, so the name is unique.
            $table->string('name')->unique();

            $table->decimal('charge', 10, 2);

            $table->text('description')->nullable();

            // The run order. Lower first, and a tie still lists deterministically by id.
            $table->unsignedInteger('sort_order')->default(0);

            $table->string('status')->default('active');

            $table->timestamps();

            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_areas');
    }
};
