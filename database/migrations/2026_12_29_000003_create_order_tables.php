<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pemilik kartu dikenali dari kunci acak di ponselnya. Yang disimpan hanya sidik kuncinya.
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('key_hash', 64)->unique();
            $table->string('name', 60)->nullable();
            $table->string('phone', 20)->nullable()->index();
            $table->unsignedSmallInteger('windows')->default(0);      // lampu menyala di kartu yang sedang berjalan
            $table->unsignedSmallInteger('rewards')->default(0);      // minuman gratis yang belum dipakai
            $table->unsignedInteger('drinks')->default(0);            // seluruh minuman yang pernah dibeli
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 60);
            $table->string('description', 160)->nullable();
            $table->string('kind', 10);                               // persen, nominal, ongkir
            $table->unsignedInteger('amount');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->unsignedSmallInteger('min_drinks')->default(0);
            $table->json('methods')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->time('from_time')->nullable();
            $table->time('to_time')->nullable();
            $table->unsignedInteger('quota')->nullable();
            $table->unsignedSmallInteger('per_member')->nullable();
            $table->boolean('is_first_order')->default(false);
            $table->boolean('is_group')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();                    // bagian rahasia dari tautan pesanan
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->date('day');                                      // hari kerja gerai, bukan selalu tanggal kalender
            $table->unsignedSmallInteger('number');                   // nomor antrean harian per gerai
            $table->foreignId('store_table_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('member_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // petugas yang mencatat di kasir
            $table->string('status', 20)->default('menunggu_bayar');
            $table->string('method', 10);
            $table->string('channel', 10)->default('web');
            $table->string('customer_name', 60);
            $table->string('customer_phone', 20)->nullable();
            $table->string('table_name', 20)->nullable();
            $table->string('address', 240)->nullable();
            $table->string('area', 60)->nullable();
            $table->decimal('distance_km', 5, 1)->nullable();
            $table->dateTime('scheduled_at')->nullable();             // null berarti secepatnya
            $table->dateTime('promised_at')->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('reward_discount')->default(0);
            $table->unsignedInteger('voucher_discount')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('total');
            $table->foreignId('voucher_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('voucher_code', 20)->nullable();
            $table->string('payment_method', 10);
            $table->string('payment_status', 20)->default('belum');
            $table->string('note', 200)->nullable();
            $table->unsignedSmallInteger('item_count');
            $table->unsignedSmallInteger('drink_count')->default(0);
            $table->boolean('is_group')->default(false);
            $table->boolean('is_demo')->default(false)->index();
            $table->string('cancel_reason', 160)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ready_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'day', 'number']);
            $table->index(['store_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        // Nama, harga, dan pilihan disalin supaya pesanan lama tidak berubah saat menu berubah.
        // Kunci asing diberi indeks sendiri karena SQLite tidak membuatkannya.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 10)->default('minuman');
            $table->string('name', 60);
            $table->string('art', 40)->nullable();
            $table->unsignedInteger('price');                         // harga satuan termasuk pilihan
            $table->unsignedSmallInteger('quantity');
            $table->json('options')->nullable();
            $table->string('note', 120)->nullable();
            $table->string('person', 40)->nullable();                 // milik siapa, untuk pesan bareng
            $table->dateTime('done_at')->nullable();                  // dicentang barista
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Buku catatan kartu: setiap lampu yang menyala dan setiap hadiah yang dipakai.
        Schema::create('stamps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->smallInteger('windows')->default(0);
            $table->smallInteger('rewards')->default(0);
            $table->string('note', 80);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');                     // 1 kurang, 2 lumayan, 3 enak
            $table->json('tags')->nullable();
            $table->string('message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('group_orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 24)->unique();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('title', 60);
            $table->string('status', 10)->default('terbuka');         // terbuka, terkunci, dipesan
            $table->timestamps();
        });

        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_order_id')->constrained()->cascadeOnDelete();
            $table->string('key_hash', 64);
            $table->string('name', 40);
            $table->boolean('is_host')->default(false);
            $table->boolean('is_ready')->default(false);
            $table->json('items')->nullable();                        // [{product, quantity, options, note}]
            $table->timestamps();
            $table->unique(['group_order_id', 'key_hash']);
        });
    }

    public function down(): void
    {
        foreach (['group_members', 'group_orders', 'feedback', 'stamps', 'order_events', 'order_items', 'orders', 'vouchers', 'members'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
