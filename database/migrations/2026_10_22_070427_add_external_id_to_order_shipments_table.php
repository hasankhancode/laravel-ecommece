<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The provider's own id for the parcel. Pathao's consignment is what it prints; Steadfast
     * returns both a consignment and a shorter tracking code, and the code is what the
     * customer quotes. `tracking_id` stays that, and this keeps the provider's handle.
     */
    public function up(): void
    {
        Schema::table('order_shipments', function (Blueprint $table) {
            $table->string('external_id')->nullable()->after('courier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_shipments', function (Blueprint $table) {
            $table->dropColumn('external_id');
        });
    }
};
