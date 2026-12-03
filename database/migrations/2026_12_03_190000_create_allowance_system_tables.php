<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('activity_attachments')) {
            Schema::table('activity_attachments', function (Blueprint $table) {
                if (!Schema::hasColumn('activity_attachments', 'category')) {
                    $table->string('category', 32)->default('attachment')->after('label')->index();
                }
                if (!Schema::hasColumn('activity_attachments', 'receipt_type')) {
                    $table->string('receipt_type', 64)->nullable()->after('category');
                }
                if (!Schema::hasColumn('activity_attachments', 'amount')) {
                    $table->decimal('amount', 10, 2)->nullable()->after('receipt_type');
                }
                if (!Schema::hasColumn('activity_attachments', 'sha256')) {
                    $table->string('sha256', 64)->nullable()->after('amount');
                }
            });
        }

        if (!Schema::hasTable('user_allowance_settings')) {
            Schema::create('user_allowance_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('entity_name')->nullable();
                $table->string('municipality')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('beneficiary_treatment', 32)->default('D./Dña.');
                $table->string('beneficiary_name_default')->nullable();
                $table->string('beneficiary_role_default')->default('Concejal/Funcionario/Personal municipal');
                $table->string('authorizer_treatment', 32)->default('D./Dña.');
                $table->string('authorizer_name')->nullable();
                $table->string('authorizer_role')->nullable();
                $table->string('left_signature_label')->default('LA ALCALDESA');
                $table->string('right_signature_label')->default('El CONCEJAL O FUNCIONARIO.');
                $table->string('default_vehicle_plate', 32)->nullable();
                $table->decimal('km_rate', 8, 4)->default(0.2600);
                $table->decimal('half_diet_rate', 8, 2)->default(20.42);
                $table->decimal('full_diet_rate', 8, 2)->default(40.82);
                $table->decimal('overnight_rate', 8, 2)->default(64.27);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_allowance_settings');

        if (Schema::hasTable('activity_attachments')) {
            Schema::table('activity_attachments', function (Blueprint $table) {
                foreach (['sha256', 'amount', 'receipt_type', 'category'] as $col) {
                    if (Schema::hasColumn('activity_attachments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
