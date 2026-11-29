<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'distance_km',
        'distance_nm',
        'cargo_type',
        'total_weight_kg',
        'total_volume_cbm',
        'declared_value_usd',
        'currency',
        'exchange_rate_to_usd',
        'freight_cost',
        'insurance_cost',
        'customs_duty_cost',
        'total_transaction_amount',
        'status',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'actual_arrival',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_reason',
        'risk_score',
        'risk_level',
        'risk_recommendation',
        'estimated_co2_tonnes',
        'notes',
        'current_latitude',
        'current_longitude',
        'speed_knots',
        'heading_degrees',
        'last_ping_at',
    ];

    protected $casts = [
        'expected_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_departure' => 'datetime',
        'actual_arrival' => 'datetime',
        'last_ping_at' => 'datetime',
        'is_delayed' => 'boolean',
        'delay_hours' => 'integer',
        'risk_score' => 'integer',
        'distance_km' => 'float',
        'distance_nm' => 'float',
        'estimated_co2_tonnes' => 'float',
        'total_weight_kg' => 'float',
        'total_volume_cbm' => 'float',
        'declared_value_usd' => 'float',
        'freight_cost' => 'float',
        'insurance_cost' => 'float',
        'customs_duty_cost' => 'float',
        'total_transaction_amount' => 'float',
        'current_latitude' => 'float',
        'current_longitude' => 'float',
        'speed_knots' => 'float',
        'heading_degrees' => 'float',
    ];

    /**
     * Get USD equivalent for the shipment's total transaction amount.
     * Uses the shipment's stored exchange_rate_to_usd for historical integrity,
     * with graceful backwards-compatibility for legacy database records.
     */
    public function getUsdEquivalentAttribute(): float
    {
        if (strtoupper($this->currency ?? 'USD') === 'USD') {
            return (float) $this->total_transaction_amount;
        }

        $rate = (float) ($this->exchange_rate_to_usd ?? 0);
        if ($rate <= 0) {
            $rate = \App\Services\CurrencyService::SUPPORTED_CURRENCIES[strtoupper($this->currency)]['rate_to_usd'] ?? 1.0;
        }

        return round((float) $this->total_transaction_amount * $rate, 2);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier()
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin()
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents()
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc');
    }

    public function latestTrackingEvent()
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_time');
    }

    public function exceptions()
    {
        return $this->hasMany(ShipmentException::class)->orderBy('detected_at', 'desc');
    }

    public function openExceptions()
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
