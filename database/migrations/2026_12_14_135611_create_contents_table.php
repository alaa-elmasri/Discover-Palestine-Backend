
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
        Schema::create('contents', function (Blueprint $table) {

            // Primary Key
            $table->increments('id');

            // Content Type
            $table->enum('type', [
                'landmark',
                'food',
                'clothing',
                'handicraft'
            ]);

            // Content Titles
            $table->string('title_ar', 200);
            $table->string('title_en', 200);

            // URL Slug
            $table->string('slug', 200);

            // Related City
            $table->unsignedInteger('city_id')->nullable();

            // Content Descriptions
            $table->text('short_description');
            $table->longText('description');

            // Main Image URL
            $table->text('image');

            // Additional Data
            $table->json('extra_data')->nullable();

            // Publishing Status
            $table->enum('status', ['draft', 'published'])
                  ->default('draft');

            // Timestamps
            $table->dateTime('created_at')->useCurrent();

            $table->dateTime('updated_at')
                  ->useCurrent()
                  ->useCurrentOnUpdate();

            // Foreign Key
            $table->foreign('city_id')
                  ->references('id')
                  ->on('cities')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
