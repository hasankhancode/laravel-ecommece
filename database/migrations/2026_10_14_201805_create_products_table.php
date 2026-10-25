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
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->nullable()->unique();
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();

            $table->decimal('original_price', 10, 2);
            $table->string('discount_type', 10)->default('none');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('price', 10, 2);

            $table->boolean('in_stock')->default(true);
            $table->boolean('free_delivery')->default(false);
            $table->boolean('published')->default(false);

            $table->string('keywords')->nullable();

            $table->timestamps();

            $table->index(['published', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
