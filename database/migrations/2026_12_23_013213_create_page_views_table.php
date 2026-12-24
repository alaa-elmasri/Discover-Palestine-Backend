<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();

            $table->string('visitor_id', 64)->index();
            $table->string('session_id', 64)->index();

            // users.id من نوع UNSIGNED INTEGER وليس BIGINT
            $table->unsignedInteger('user_id')->nullable();

            $table->string('page_type', 30)->index();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->string('page_slug', 180)->nullable();

            $table->timestamp('viewed_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['page_type', 'page_id']);
            $table->index(['visitor_id', 'viewed_at']);
            $table->index(['session_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
