<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['users', 'appointments', 'services', 'service_combos', 'promo_codes', 'daily_service_promotions'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->softDeletes());
            }
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->timestamps();
        });

        DB::table('roles')->insert([
            ['slug' => 'admin', 'name' => 'Администратор', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'manager', 'name' => 'Менеджер', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'master', 'name' => 'Мастер', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'client', 'name' => 'Клиент', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('appointment_extras', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('duration')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('appointment_extra_pivot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_extra_id')->constrained('appointment_extras');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('contact_settings', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('working_hours')->nullable();
            $table->text('map_url')->nullable();
            $table->timestamps();
        });

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        DB::table('appointment_extras')->insert([
            ['name' => 'Усложнённый дизайн', 'description' => 'Роспись и сложные декоративные элементы', 'price' => 500, 'duration' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Втирка', 'description' => 'Зеркальный или жемчужный эффект', 'price' => 250, 'duration' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Стразы', 'description' => 'Декор стразами (до 10 шт.)', 'price' => 200, 'duration' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Френч', 'description' => 'Классический или цветной френч', 'price' => 300, 'duration' => 15, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Снятие покрытия', 'description' => 'Снятие материала другого салона', 'price' => 300, 'duration' => 15, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('contact_settings');
        Schema::dropIfExists('appointment_extra_pivot');
        Schema::dropIfExists('appointment_extras');
        Schema::dropIfExists('roles');

        foreach (['users', 'appointments', 'services', 'service_combos', 'promo_codes', 'daily_service_promotions'] as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $b) => $b->dropSoftDeletes());
            }
        }
    }
};