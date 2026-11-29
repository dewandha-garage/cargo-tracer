<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            // Distance metrics
            $table->decimal('distance_km', 10, 2)->nullable()->default(0)->after('destination_id');
            $table->decimal('distance_nm', 10, 2)->nullable()->default(0)->after('distance_km');

            // Multi-Factor Risk Assessment Score & Level
            $table->integer('risk_score')->default(15)->after('is_delayed'); // 0 - 100
            $table->enum('risk_level', ['LOW', 'MEDIUM', 'HIGH'])->default('LOW')->after('risk_score');
            $table->text('risk_recommendation')->nullable()->after('risk_level');

            // Carbon emissions estimate (Green Logistics)
            $table->decimal('estimated_co2_tonnes', 8, 2)->nullable()->default(0)->after('risk_recommendation');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'distance_km',
                'distance_nm',
                'risk_score',
                'risk_level',
                'risk_recommendation',
                'estimated_co2_tonnes',
            ]);
        });
    }
};
