<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('item_name'); // e.g. NVIDIA RTX 5090 Semiconductor Pallet
            $table->string('sku', 50)->nullable();
            $table->string('hs_code', 20)->nullable(); // Harmonized System Code for electronics
            $table->integer('quantity');
            $table->string('package_type')->default('CARTON'); // PALLET, CRATE, CARTON
            $table->decimal('unit_weight_kg', 8, 2);
            $table->decimal('total_weight_kg', 10, 2);
            $table->decimal('unit_price_usd', 10, 2)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};

