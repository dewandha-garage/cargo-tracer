<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            // Multi-currency transaction fields
            $table->string('currency', 5)->default('USD')->after('declared_value_usd'); // USD, EUR, JPY, GBP, IDR, SGD, CNY
            $table->decimal('exchange_rate_to_usd', 12, 6)->default(1.000000)->after('currency');
            $table->decimal('freight_cost', 14, 2)->default(0)->after('exchange_rate_to_usd');
            $table->decimal('insurance_cost', 14, 2)->default(0)->after('freight_cost');
            $table->decimal('customs_duty_cost', 14, 2)->default(0)->after('insurance_cost');
            $table->decimal('total_transaction_amount', 14, 2)->default(0)->after('customs_duty_cost');

            // Real-time tracking coordinates & telemetry
            $table->decimal('current_latitude', 10, 7)->nullable()->after('notes');
            $table->decimal('current_longitude', 10, 7)->nullable()->after('current_latitude');
            $table->decimal('speed_knots', 6, 2)->nullable()->default(0)->after('current_longitude');
            $table->decimal('heading_degrees', 6, 2)->nullable()->default(0)->after('speed_knots');
            $table->dateTime('last_ping_at')->nullable()->after('heading_degrees');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'currency',
                'exchange_rate_to_usd',
                'freight_cost',
                'insurance_cost',
                'customs_duty_cost',
                'total_transaction_amount',
                'current_latitude',
                'current_longitude',
                'speed_knots',
                'heading_degrees',
                'last_ping_at',
            ]);
        });
    }
};
