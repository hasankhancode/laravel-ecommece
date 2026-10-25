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
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Null when the shop moved the order rather than a member of staff. The link
            // is kept even after that account is deleted, so the trail never loses a step.
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();

            // Null on the row an order starts with: there was no status before it.
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
