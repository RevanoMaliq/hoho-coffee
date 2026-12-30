<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('letter', 2);                        // awalan nomor antrean, mis. T-042
            $table->string('name', 60);
            $table->string('area', 60)->nullable();
            $table->string('address');
            $table->string('landmark')->nullable();
            $table->string('phone', 30)->nullable();            // WhatsApp gerai
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('maps_url')->nullable();
            $table->string('grabfood_url')->nullable();
            $table->string('gofood_url')->nullable();
            $table->json('features')->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('rating_count')->nullable();
            $table->string('rating_source')->nullable();
            $table->unsignedTinyInteger('bar_count')->default(1); // barista yang meracik bersamaan
            $table->boolean('has_delivery')->default(true);
            $table->boolean('has_tables')->default(true);
            $table->dateTime('paused_until')->nullable();
            $table->string('data_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Jam tutup yang lebih kecil dari jam buka berarti tutup setelah tengah malam.
        Schema::create('store_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');             // 1 Senin sampai 7 Minggu
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->unique(['store_id', 'weekday']);
        });

        Schema::create('store_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete(); // null: semua gerai
            $table->date('date')->index();
            $table->string('reason', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('store_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20);
            $table->string('token', 24)->unique();              // isi kode QR di meja
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['store_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_tables');
        Schema::dropIfExists('store_closures');
        Schema::dropIfExists('store_hours');
        Schema::dropIfExists('stores');
    }
};
