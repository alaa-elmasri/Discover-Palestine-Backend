<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_usage', function (Blueprint $table) {
            $table->id();

            $table->date('usage_date')->unique();

            $table->unsignedInteger('characters_used')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_usage');
    }
};
