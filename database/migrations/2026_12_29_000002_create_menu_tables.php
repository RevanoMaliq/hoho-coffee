<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 40);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 60)->unique();
            $table->string('name', 60);
            $table->string('description', 200)->nullable();
            $table->unsignedInteger('price');
            $table->string('price_source', 20)->default('gerai'); // gerai, gofood-2023, ulasan, perkiraan
            $table->string('kind', 10)->default('minuman');       // minuman menyalakan lampu di kartu
            $table->string('art', 40)->nullable();                // kunci ilustrasi, dipakai bila belum ada foto
            $table->string('photo_path')->nullable();
            $table->json('tags')->nullable();
            $table->json('taste')->nullable();                    // kopi, manis, susu, segar: 0 sampai 5
            $table->json('contains')->nullable();
            $table->string('note', 160)->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('search_text', 500)->default('');
            $table->softDeletes();
            $table->timestamps();
            $table->index(['is_active', 'sort']);
        });

        Schema::create('option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 40);
            $table->string('hint', 80)->nullable();
            $table->boolean('is_multiple')->default(false);       // boleh memilih lebih dari satu
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('option_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->unsignedInteger('price')->default(0);
            $table->string('effect', 20)->nullable();             // perubahan pada gambar dan ukuran rasa
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('option_group_product', function (Blueprint $table) {
            $table->foreignId('option_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['option_group_id', 'product_id']);
        });

        // Menu yang sedang habis di satu gerai. "until" kosong berarti sampai dinyalakan lagi.
        Schema::create('product_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->dateTime('until')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'store_id']);
        });
    }

    public function down(): void
    {
        foreach (['product_stops', 'option_group_product', 'options', 'option_groups', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
