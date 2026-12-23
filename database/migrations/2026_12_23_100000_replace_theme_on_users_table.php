<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('theme');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_mode', 8)->default('auto');
            $table->string('theme_accent', 7)->default('#AAC8F0');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['theme_mode', 'theme_accent']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('theme', 4)->default('6');
        });
    }
};
