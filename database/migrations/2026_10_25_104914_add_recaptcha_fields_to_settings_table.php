<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->boolean('recaptcha_enabled')->default(false)->after('sitemap_url');
            $table->string('recaptcha_site_key')->nullable()->after('recaptcha_enabled');
            $table->text('recaptcha_secret_key')->nullable()->after('recaptcha_site_key');
            $table->decimal('recaptcha_min_score', 3, 2)->default(0.50)->after('recaptcha_secret_key');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'recaptcha_enabled',
                'recaptcha_site_key',
                'recaptcha_secret_key',
                'recaptcha_min_score',
            ]);
        });
    }
};
