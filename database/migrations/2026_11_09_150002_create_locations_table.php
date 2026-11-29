<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Port of Shenzhen
            $table->string('code', 20)->unique(); // e.g. CNSZX
            $table->enum('type', ['PORT', 'AIRPORT', 'WAREHOUSE', 'DISTRIBUTION_CENTER', 'CUSTOMS_FACILITY'])->default('PORT');
            $table->string('city');
            $table->string('country');
            $table->string('country_code', 3);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('timezone')->default('UTC');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};

