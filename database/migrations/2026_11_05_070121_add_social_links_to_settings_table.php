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
        Schema::table('settings', function (Blueprint $table) {
            $table->string('social_facebook', 2048)->nullable()->after('business_address');
            $table->string('social_instagram', 2048)->nullable()->after('social_facebook');
            $table->string('social_youtube', 2048)->nullable()->after('social_instagram');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['social_facebook', 'social_instagram', 'social_youtube']);
        });
    }
};
