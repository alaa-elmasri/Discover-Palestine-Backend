<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {

            $table->increments('id');

            $table->unsignedInteger('user_id');

            $table->unsignedInteger('content_id');

            $table->unsignedTinyInteger('rating');

            $table->dateTime('created_at')->useCurrent();

            $table->dateTime('updated_at')
                  ->useCurrent()
                  ->useCurrentOnUpdate();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

            $table->foreign('content_id')
                  ->references('id')
                  ->on('contents')
                  ->cascadeOnDelete();

            $table->unique(['user_id', 'content_id']);

            $table->index('content_id');
        });

        // Ensure rating is between 1 and 5
        DB::statement("
            ALTER TABLE ratings
            ADD CONSTRAINT ratings_rating_range
            CHECK (rating BETWEEN 1 AND 5)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
