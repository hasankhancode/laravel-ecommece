<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One shipment per order, enforced here rather than in application code: "not two
     * couriers" and "not twice to the same courier" are the same rule.
     */
    public function up(): void
    {
        Schema::create('order_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained()->restrictOnDelete();

            // The location the parcel was booked into. City and zone are required by
            // Pathao, area is not, and all three are the courier's own ids.
            $table->unsignedBigInteger('city_id')->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('area_id')->nullable();

            $table->string('tracking_id')->nullable();
            $table->string('courier_status')->nullable();
            $table->decimal('delivery_fee', 10, 2)->nullable();

            // pending, created, manual, failed, unknown. A boolean would lose the
            // difference between "the courier said no" and "we never heard back".
            $table->string('state')->default('pending');
            $table->text('last_error')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_shipments');
    }
};
