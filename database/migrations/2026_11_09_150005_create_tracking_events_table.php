<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Actor who recorded it
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            
            // Event specifics
            $table->string('event_type', 50); // e.g. PICKUP, DEPARTURE, ARRIVAL_PORT, CUSTOMS_INSPECTION, IN_TRANSIT_CHECKPOINT, OUT_FOR_DELIVERY, DELIVERED, EXCEPTION_OCCURRED
            $table->string('status_code', 50); // Corresponding shipment status or milestone
            $table->string('location_name'); // Human-readable checkpoint
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            
            $table->dateTime('event_time');
            $table->text('description');
            $table->boolean('is_exception')->default(false);
            $table->timestamps();

            $table->index(['shipment_id', 'event_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};

