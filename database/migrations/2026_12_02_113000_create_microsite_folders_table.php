<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('microsite_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->string('description', 255)->nullable();
            $table->string('color', 20)->default('#ec4899');
            $table->string('icon', 24)->default('📁');
            $table->timestamps();

            $table->unique(['team_id', 'slug']);
        });

        Schema::table('microsites', function (Blueprint $table) {
            $table->foreignId('folder_id')
                ->nullable()
                ->after('user_id')
                ->constrained('microsite_folders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('microsites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
        });

        Schema::dropIfExists('microsite_folders');
    }
};
