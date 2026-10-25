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
        Schema::create('sliders', function (Blueprint $table) {
            $table->id();

            // One slide is one image. The banner is cropped to the shape the console
            // renders before it is stored, so the column holds a WebP that is already
            // the right size; the original upload is never kept.
            $table->string('image_path');

            // Where the slide points, when it points anywhere. Kept loose because a
            // slide may link to a page of this shop (`/category/phones`) as easily as
            // to somewhere else.
            $table->string('link')->nullable();

            $table->string('status')->default('active');

            // The run order. Equal positions still list deterministically, by id.
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sliders');
    }
};
