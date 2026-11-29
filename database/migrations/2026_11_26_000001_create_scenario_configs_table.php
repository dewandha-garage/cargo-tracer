<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('scenario_configs')) {
            Schema::create('scenario_configs', function (Blueprint $table) {
                $table->id();
                $table->string('group_code', 32)->default('DEFAULT')->index();
                $table->string('route_corridor', 180)->default('Southeast Asia → Europe (Maritime & Air)');
                $table->unsignedInteger('low_threshold_hours')->default(6);
                $table->unsignedInteger('high_threshold_hours')->default(24);
                $table->string('primary_exception', 48)->default('PORT_CONGESTION');
                $table->string('kpi_focus', 120)->default('Average Delay Duration (hours)');
                $table->timestamps();
            });

            // Seed initial active scenario configuration
            DB::table('scenario_configs')->insert([
                'group_code' => 'DEFAULT',
                'route_corridor' => 'Jakarta / Surabaya → Singapore → Rotterdam / Hamburg',
                'low_threshold_hours' => 6,
                'high_threshold_hours' => 24,
                'primary_exception' => 'PORT_CONGESTION',
                'kpi_focus' => 'Average Delay Duration (hours)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scenario_configs');
    }
};
