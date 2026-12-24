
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
        Schema::create('comments', function (Blueprint $table) {

            // Primary Key
            $table->increments('id');

            // Related User
            $table->unsignedInteger('user_id');

            // Related Content
            $table->unsignedInteger('content_id');

            // Comment Text
            $table->text('comment');

            // Comment Status
            $table->enum('status', [
                'pending',
                'approved',
                'hidden'
            ])->default('pending');

            // Timestamps
            $table->dateTime('created_at')->useCurrent();

            $table->dateTime('updated_at')
                  ->useCurrent()
                  ->useCurrentOnUpdate();

            // Foreign Keys
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->cascadeOnDelete();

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
        Schema::dropIfExists('comments');
    }
};
