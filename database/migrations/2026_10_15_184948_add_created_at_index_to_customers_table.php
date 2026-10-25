<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The dashboard counts the customers who arrived inside a date range, and nothing else
     * in the console asks a customer a question about time. Without this the count reads
     * every row on every page load, which costs more each month than it does today.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
