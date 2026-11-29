<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique()->index(); // e.g. CTX-2026-8941
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers');
            $table->foreignId('origin_id')->constrained('locations');
            $table->foreignId('destination_id')->constrained('locations');
            
            // Cargo profile
            $table->string('cargo_type')->default('Consumer Electronics'); // e.g. Smartphones & OLED Displays
            $table->decimal('total_weight_kg', 10, 2);
            $table->decimal('total_volume_cbm', 10, 2);
            $table->decimal('declared_value_usd', 14, 2)->nullable();
            
            // Status lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (or CANCELLED)
            $table->enum('status', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'])
                ->default('CREATED')
                ->index();
            
            // Schedule
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival')->nullable(); // Can be shifted due to delays
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            
            // Computed delay tracking
            $table->boolean('is_delayed')->default(false)->index();
            $table->integer('delay_hours')->default(0);
            $table->enum('delay_severity', ['NONE', 'LOW', 'MEDIUM', 'HIGH'])->default('NONE');
            $table->text('delay_reason')->nullable();
            
            // Operational Notes
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

