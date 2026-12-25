<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('share_folders')->nullOnDelete();
            $table->string('name', 60);
            $table->timestamps();
        });

        Schema::table('shares', function (Blueprint $table) {
            $table->foreignId('folder_id')->nullable()->after('user_id')->constrained('share_folders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shares', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
        });

        Schema::dropIfExists('share_folders');
    }
};
