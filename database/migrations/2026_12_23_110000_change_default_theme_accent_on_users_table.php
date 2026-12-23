<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_accent', 7)->default('#A6C8F6')->change();
        });

        DB::table('users')->where('theme_accent', '#AAC8F0')->update(['theme_accent' => '#A6C8F6']);
    }

    public function down(): void
    {
        DB::table('users')->where('theme_accent', '#A6C8F6')->update(['theme_accent' => '#AAC8F0']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('theme_accent', 7)->default('#AAC8F0')->change();
        });
    }
};
