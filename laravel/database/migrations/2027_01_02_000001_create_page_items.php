<?php

use Database\Seeders\PageContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_items', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40);
            $table->string('collection', 40);
            $table->unsignedInteger('position')->default(0);
            $table->string('title', 160)->default('');
            $table->string('subtitle', 255)->default('');
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->index(['page', 'collection', 'position']);
        });

        // Seed the text blocks and lists that were hardcoded in the views so the
        // admin editor starts with the current website content.
        (new PageContentSeeder())->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('page_items');
    }
};
