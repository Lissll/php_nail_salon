<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedTinyInteger('discount_percent');
            $table->boolean('is_active')->default(true);
            $table->date('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->after('discount_percent')->constrained('promo_codes')->nullOnDelete();
            $table->unsignedTinyInteger('promo_discount_percent')->nullable()->after('promo_code_id');
            $table->string('promo_code_text', 40)->nullable()->after('promo_discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['promo_discount_percent', 'promo_code_text']);
        });
        Schema::dropIfExists('promo_codes');
    }
};