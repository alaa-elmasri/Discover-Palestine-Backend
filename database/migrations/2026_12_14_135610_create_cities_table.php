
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
        Schema::create('cities', function (Blueprint $table) {

            // Primary Key
            $table->increments('id');

            // City Names
            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            // URL Slug
            $table->string('slug', 180);

            // City Information
            $table->string('region', 150);
            $table->text('short_description');
            $table->longText('description');

            // City Image and Map
            $table->text('image');
            $table->text('map_url');

            // Publishing Status
            $table->enum('status', ['draft', 'published'])
                  ->default('draft');

            // Timestamps
            $table->dateTime('created_at')->useCurrent();

            $table->dateTime('updated_at')
                  ->useCurrent()
                  ->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
