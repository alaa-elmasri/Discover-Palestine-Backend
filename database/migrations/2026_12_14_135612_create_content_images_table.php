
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
        Schema::create('content_images', function (Blueprint $table) {

            // Primary Key
            $table->increments('id');

            // Related Content
            $table->unsignedInteger('content_id');

            // Image Information
            $table->text('image_url');
            $table->string('alt_text', 255)->nullable();

            // Image Display Order
            $table->integer('sort_order')->default(0);

            // Foreign Key
            $table->foreign('content_id')
                  ->references('id')
                  ->on('contents')
                  ->cascadeOnDelete();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_images');
    }
};
