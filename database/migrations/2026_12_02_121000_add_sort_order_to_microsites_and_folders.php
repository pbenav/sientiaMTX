<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('microsites', function (Blueprint $table) {
            if (!Schema::hasColumn('microsites', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('folder_id')->index();
            }
        });

        Schema::table('microsite_folders', function (Blueprint $table) {
            if (!Schema::hasColumn('microsite_folders', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('icon')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('microsites', function (Blueprint $table) {
            if (Schema::hasColumn('microsites', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });

        Schema::table('microsite_folders', function (Blueprint $table) {
            if (Schema::hasColumn('microsite_folders', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });
    }
};
