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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();

            // The code a customer types. Unique, and stored upper-cased, so `coffee10` and
            // `COFFEE10` are one coupon rather than two.
            $table->string('code', 64)->unique();

            $table->string('name');

            $table->text('description')->nullable();

            // What the coupon does. `flat` and `percentage` read discount_value;
            // `free_delivery` waives the delivery charge and reads neither.
            $table->string('discount_type');
            $table->decimal('discount_value', 10, 2)->nullable();

            // Percentage only: the most this coupon will ever take off.
            $table->decimal('max_discount', 10, 2)->nullable();

            $table->decimal('min_order_value', 10, 2)->nullable();

            // Where it applies: everything, a set of products, or a set of categories.
            // Which one is in play is `scope`; the ids live in the two pivots.
            $table->string('scope')->default('all');

            // Rules the console edits now and a checkout enforces later. The usage count is
            // stored here and only ever read by the console today: nothing redeems a coupon.
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            // The window. A null end is open on that end; a null start is open from the off.
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->string('status')->default('active');

            $table->timestamps();

            $table->index('status');
            $table->index('ends_at');
        });

        Schema::create('coupon_product', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->primary(['coupon_id', 'product_id']);
        });

        Schema::create('coupon_category', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();

            $table->primary(['coupon_id', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_category');
        Schema::dropIfExists('coupon_product');
        Schema::dropIfExists('coupons');
    }
};
