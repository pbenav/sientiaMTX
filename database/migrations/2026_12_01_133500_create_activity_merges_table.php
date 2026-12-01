<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_merges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_activity_id')->constrained('activities')->cascadeOnDelete();
            $table->unsignedBigInteger('source_activity_id')->index();
            $table->string('source_title');
            $table->string('source_type', 50)->default('task');
            $table->foreignId('merged_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot')->nullable();
            $table->timestamp('reverted_at')->nullable();
            $table->foreignId('reverted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['target_activity_id', 'reverted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_merges');
    }
};
