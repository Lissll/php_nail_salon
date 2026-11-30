<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('education')->nullable();
            $table->text('achievements')->nullable();
            $table->text('work_style')->nullable();
            $table->text('services_description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['education', 'achievements', 'work_style', 'services_description']);
        });
    }
};