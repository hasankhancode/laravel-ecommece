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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Who it is for, and the member of staff who took it down when it came in
            // over the phone.
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();

            /*
             | Who to deliver to, written down as it was at the time. A customer renamed
             | or moved later must not rewrite an order that has already been invoiced,
             | so the order carries its own copy rather than reading through the link.
             */
            $table->string('name');
            $table->string('phone', 32);
            $table->text('address');

            $table->string('status', 20)->default('new');
            $table->string('payment_method', 30)->nullable();

            // `note` is printed on the invoice; `comments` is the staff's own record of
            // what has happened to the order.
            $table->text('note')->nullable();
            $table->text('comments')->nullable();

            /*
             | Money. Derived from the items on save and stored, so a listing, a total or
             | a report never has to join the items back to find out what an order was
             | worth, and a product repriced later cannot change an order already taken.
             */
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_charge', 10, 2)->default(0);
            $table->string('discount_type', 10)->default('none');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->decimal('paid', 10, 2)->default(0);

            $table->timestamps();

            // A deleted order waits in the bin: the row is kept for 29 days and only
            // then removed for good.
            $table->softDeletes();

            // The orders list reads one of two ways: everything, newest first, or one
            // status at a time, newest first. Equality column first, then the sort.
            $table->index('created_at');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
