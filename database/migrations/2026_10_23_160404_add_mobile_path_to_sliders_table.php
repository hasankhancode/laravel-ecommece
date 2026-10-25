<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A slide holds two banners: the wide one the desktop home page runs, and the
     * square one phones get. Null means the row predates the split; the front end
     * then falls back to the wide banner.
     */
    public function up(): void
    {
        Schema::table('sliders', function (Blueprint $table): void {
            $table->string('mobile_path')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('sliders', function (Blueprint $table): void {
            $table->dropColumn('mobile_path');
        });
    }
};
