<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Carbon\Carbon;

class CargoTraceFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin_test@cargotrace.com',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'email' => 'operator_test@cargotrace.com',
            'role' => 'operator',
        ]);

        $this->customer = User::factory()->create([
            'email' => 'customer_test@client.com',
            'role' => 'customer',
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Maersk High-Tech',
            'code' => 'MAEU_TEST',
            'type' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'name' => 'Port of Shenzhen',
            'code' => 'CNSZX_T',
            'type' => 'PORT',
            'city' => 'Shenzhen',
            'country' => 'China',
            'country_code' => 'CN',
            'latitude' => 22.5833,
            'longitude' => 114.2833,
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Rotterdam',
            'code' => 'NLRTM_T',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'latitude' => 51.9567,
            'longitude' => 4.0200,
        ]);
    }

    /**
     * Test 1: Authentication login success and unauthenticated rejection.
     */
    public function test_api_authentication_success_and_protection(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin_test@cargotrace.com',
            'password' => 'password', // Default factory password
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['data' => ['token', 'user']]);

        // Attempting to access protected shipment route without token
        $unauth = $this->getJson('/api/shipments');
        $unauth->assertStatus(401);
    }

    /**
     * Test 2: Customer Authorization Isolation (Customer only views their own shipments).
     */
    public function test_customer_can_only_view_own_shipment(): void
    {
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-TEST-001',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'OLED Displays',
            'total_weight_kg' => 1000,
            'total_volume_cbm' => 5,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ]);

        // Customer attempts to access other customer's shipment
        $response = $this->actingAs($this->customer, 'sanctum')
                         ->getJson("/api/shipments/{$shipment->id}");

        $response->assertStatus(403);

        // Operator has full clearance
        $operatorResponse = $this->actingAs($this->operator, 'sanctum')
                                 ->getJson("/api/shipments/{$shipment->id}");

        $operatorResponse->assertStatus(200)
                         ->assertJsonPath('data.shipment_number', 'CTX-TEST-001');
    }

    /**
     * Test 3: Status Transition State Machine Rules.
     * Valid: CREATED -> BOOKED. Invalid: CREATED -> DELIVERED (Must throw exception).
     */
    public function test_status_lifecycle_validation_and_terminal_lock(): void
    {
        /** @var ShipmentService $shipmentService */
        $shipmentService = app(ShipmentService::class);

        $shipment = $shipmentService->createShipment([
            'shipment_number' => 'CTX-STAT-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Microchips',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 2,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
        ], [], $this->operator);

        $this->assertEquals('CREATED', $shipment->status);

        // Valid transition
        $updated = $shipmentService->updateStatus($shipment, 'BOOKED', [], $this->operator);
        $this->assertEquals('BOOKED', $updated->status);

        // Invalid direct jump (BOOKED -> DELIVERED)
        $this->expectException(InvalidArgumentException::class);
        $shipmentService->updateStatus($updated, 'DELIVERED', [], $this->operator);
    }

    /**
     * Test 4: Deterministic ETA & Delay calculation (Slide 8).
     */
    public function test_deterministic_eta_delay_calculation(): void
    {
        /** @var EtaService $etaService */
        $etaService = app(EtaService::class);

        $expectedArrival = Carbon::parse('2026-11-15 12:00:00');

        // Case 1: On time
        $resultOnTime = $etaService->evaluateDelay($expectedArrival, Carbon::parse('2026-11-15 11:00:00'));
        $this->assertFalse($resultOnTime['is_delayed']);
        $this->assertEquals('NONE', $resultOnTime['delay_severity']);

        // Case 2: Low delay (4 hours > expected)
        $resultLow = $etaService->evaluateDelay($expectedArrival, Carbon::parse('2026-11-15 16:00:00'));
        $this->assertTrue($resultLow['is_delayed']);
        $this->assertEquals(4, $resultLow['delay_hours']);
        $this->assertEquals('LOW', $resultLow['delay_severity']);

        // Case 3: Medium delay (12 hours > expected)
        $resultMedium = $etaService->evaluateDelay($expectedArrival, Carbon::parse('2026-11-16 00:00:00'));
        $this->assertTrue($resultMedium['is_delayed']);
        $this->assertEquals(12, $resultMedium['delay_hours']);
        $this->assertEquals('MEDIUM', $resultMedium['delay_severity']);

        // Case 4: High delay (30 hours > expected)
        $resultHigh = $etaService->evaluateDelay($expectedArrival, Carbon::parse('2026-11-16 18:00:00'));
        $this->assertTrue($resultHigh['is_delayed']);
        $this->assertEquals(30, $resultHigh['delay_hours']);
        $this->assertEquals('HIGH', $resultHigh['delay_severity']);
    }

    /**
     * Test 5: Scenario Preset Switching & Live Delay Re-calculation (UAS Tahap 4 & 9).
     */
    public function test_scenario_preset_switch_and_delay_recalculation(): void
    {
        // 1. Reset scenario config to DEFAULT (low: 6, high: 24)
        $this->actingAs($this->admin)->post(route('scenario.reset'));

        // 2. Create active shipment with 30 hours delay
        $departure = Carbon::parse('2026-11-20 08:00:00');
        $expected = Carbon::parse('2026-11-25 08:00:00');
        $delayedEta = Carbon::parse('2026-11-26 14:00:00'); // +30 hours

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-SCENARIO-RECALC-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Server Racks',
            'total_weight_kg' => 2000,
            'total_volume_cbm' => 10,
            'status' => 'IN_TRANSIT',
            'expected_departure' => $departure,
            'expected_arrival' => $expected,
            'estimated_arrival' => $delayedEta,
            'is_delayed' => true,
            'delay_hours' => 30,
            'delay_severity' => 'HIGH', // Under DEFAULT (> 24h is HIGH)
        ]);

        // 3. Admin switches scenario preset to GROUP_B (low: 18, high: 36)
        $response = $this->actingAs($this->admin)
                         ->post(route('scenario.update'), ['preset' => 'GROUP_B']);

        $response->assertRedirect(route('scenario.index'));
        $this->assertDatabaseHas('scenario_configs', [
            'group_code' => 'GROUP_B',
            'low_threshold_hours' => 18,
            'high_threshold_hours' => 36,
        ]);

        // 4. Shipment must be automatically recalculated: 30 hours <= 36h is now MEDIUM severity
        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(30, $shipment->delay_hours);
        $this->assertEquals('MEDIUM', $shipment->delay_severity);
    }

    /**
     * Test 6: Electronic Bill of Lading (e-B/L) Accessibility.
     */
    public function test_electronic_bill_of_lading_access(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-BOL-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Server Motherboards',
            'total_weight_kg' => 1200,
            'total_volume_cbm' => 4,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(4),
        ]);

        $response = $this->actingAs($this->customer)
                         ->get(route('shipments.bol', $shipment->id));

        $response->assertStatus(200)
                 ->assertSee('ELECTRONIC BILL OF LADING')
                 ->assertSee('CTX-BOL-001');
    }

    /**
     * Test 7: Chronological Tracking Event Ordering Verification.
     */
    public function test_chronological_tracking_event_validation(): void
    {
        /** @var \App\Services\ShipmentLifecycleService $lifecycle */
        $lifecycle = app(\App\Services\ShipmentLifecycleService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-TIME-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Lithium Cells',
            'total_weight_kg' => 800,
            'total_volume_cbm' => 2,
            'status' => 'BOOKED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Event 1 at 10:00
        $lifecycle->appendTrackingEvent($shipment, [
            'event_type' => 'BOOKED',
            'event_time' => Carbon::parse('2026-11-20 10:00:00'),
            'location_name' => 'Berth 1',
        ], $this->operator);

        // Event 2 with backdated timestamp 08:00 (Should throw chronological exception)
        $this->expectException(\InvalidArgumentException::class);
        $lifecycle->appendTrackingEvent($shipment, [
            'event_type' => 'IN_TRANSIT_CHECKPOINT',
            'event_time' => Carbon::parse('2026-11-20 08:00:00'),
            'location_name' => 'High Seas',
        ], $this->operator);
    }

    /**
     * Test 8: Indonesian Port Catalog integrity.
     */
    public function test_indonesian_port_catalog_integrity(): void
    {
        $this->assertCount(38, \App\Services\IndonesianPortCatalog::PROVINCES);
        $this->assertNotEmpty(\App\Services\IndonesianPortCatalog::PRESETS);
    }

    /**
     * Test 9: Public User Registration Flow.
     */
    public function test_public_user_registration_creates_customer(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alice Shipper',
            'email' => 'alice@shipper.com',
            'company_name' => 'Alice Global Trading',
            'phone' => '+62812345678',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@shipper.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('customer', $user->role);
        $this->assertEquals('Alice Global Trading', $user->company_name);
    }

    /**
     * Test 9b: Public API Registration Security (Rejects Operator/Admin & Strictly Enforces Customer).
     */
    public function test_public_api_registration_cannot_register_as_operator_or_admin(): void
    {
        // 1. Attempting to register as Operator via public API must be rejected with 422
        $operatorAttempt = $this->postJson('/api/register', [
            'name' => 'Malicious Actor',
            'email' => 'hacker_op@attacker.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'operator',
        ]);

        $operatorAttempt->assertStatus(422)
                        ->assertJsonValidationErrors(['role']);
        $this->assertDatabaseMissing('users', ['email' => 'hacker_op@attacker.com']);

        // 2. Attempting to register as Admin via public API must be rejected with 422
        $adminAttempt = $this->postJson('/api/register', [
            'name' => 'Privilege Escalator',
            'email' => 'hacker_admin@attacker.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $adminAttempt->assertStatus(422)
                     ->assertJsonValidationErrors(['role']);
        $this->assertDatabaseMissing('users', ['email' => 'hacker_admin@attacker.com']);

        // 3. Valid public registration (without role parameter) safely defaults to customer
        $validCustomer = $this->postJson('/api/register', [
            'name' => 'Legitimate Client',
            'email' => 'client_api@company.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'company_name' => 'Acme Semiconductor Ltd',
        ]);

        $validCustomer->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'client_api@company.com',
            'role' => 'customer',
        ]);
    }

    /**
     * Test 10: Strict RBAC Route Access Isolation across Roles.
     */
    public function test_strict_role_based_access_control_across_roles(): void
    {
        // 1. Customer cannot access Operator/Admin routes
        $this->actingAs($this->customer);
        $this->get('/scenario')->assertStatus(403);
        $this->get('/audit')->assertStatus(403);
        $this->get('/reports')->assertStatus(403);

        // Customer CAN access their own dashboard, shipments, radar, and network reference
        $this->get('/dashboard')->assertStatus(200);
        $this->get('/shipments')->assertStatus(200);
        $this->get('/carriers')->assertStatus(200);
        $this->get('/tracking/live-radar')->assertStatus(200);

        // 2. Operator can access operations but NOT admin scenario/audit
        $this->actingAs($this->operator);
        $this->get('/carriers')->assertStatus(200);
        $this->get('/reports')->assertStatus(200);
        $this->get('/scenario')->assertStatus(403);
        $this->get('/audit')->assertStatus(403);

        // 3. Admin has full access to scenario and audit
        $this->actingAs($this->admin);
        $this->get('/scenario')->assertStatus(200);
        $this->get('/audit')->assertStatus(200);
    }

    /**
     * Test 11: All Customers Can Create Consignments via Web and API (Self-Service Fulfillment).
     */
    public function test_customer_can_create_shipment_via_web_and_api(): void
    {
        // 1. Web GET /shipments/create (Accessible to customer)
        $this->actingAs($this->customer)
             ->get('/shipments/create')
             ->assertStatus(200);

        // 2. Web POST /shipments
        $webRes = $this->actingAs($this->customer)
             ->post('/shipments', [
                 'carrier_id' => $this->carrier->id,
                 'origin_id' => $this->origin->id,
                 'destination_id' => $this->destination->id,
                 'cargo_type' => 'Customer Direct Consignment',
                 'total_weight_kg' => 150.5,
                 'total_volume_cbm' => 2.5,
                 'expected_departure' => now()->toDateString(),
                 'expected_arrival' => now()->addDays(3)->toDateString(),
                 'item_names' => ['Microcontroller Batch #1'],
                 'quantities' => [10],
                 'unit_weights' => [15.05],
             ]);

        $webRes->assertStatus(302);
        $this->assertDatabaseHas('shipments', [
            'customer_id' => $this->customer->id,
            'cargo_type' => 'Customer Direct Consignment',
        ]);

        // 3. API POST /api/shipments
        $apiRes = $this->actingAs($this->customer, 'sanctum')
             ->postJson('/api/shipments', [
                 'carrier_id' => $this->carrier->id,
                 'origin_id' => $this->origin->id,
                 'destination_id' => $this->destination->id,
                 'cargo_type' => 'API Customer Consignment',
                 'total_weight_kg' => 200,
                 'total_volume_cbm' => 3.0,
                 'expected_departure' => now()->toDateString(),
                 'expected_arrival' => now()->addDays(4)->toDateString(),
             ]);

        $apiRes->assertStatus(201)
               ->assertJsonPath('status', 'success')
               ->assertJsonPath('data.customer_id', $this->customer->id);

        $this->assertDatabaseHas('shipments', [
            'customer_id' => $this->customer->id,
            'cargo_type' => 'API Customer Consignment',
        ]);
    }

    /**
     * Test 12: Exception Complete Flow OPEN -> INVESTIGATING -> RESOLVED (UAS Audit P2.6).
     */
    public function test_exception_full_investigation_lifecycle(): void
    {
        /** @var \App\Services\ExceptionService $exceptionService */
        $exceptionService = app(\App\Services\ExceptionService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-EXC-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Optical Sensors',
            'total_weight_kg' => 300,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // 1. Log Exception (OPEN)
        $exc = $exceptionService->logException($shipment, [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Secondary customs tariff inspection required at port terminal.',
        ], $this->operator);

        $this->assertEquals('OPEN', $exc->status);

        // 2. Investigate (INVESTIGATING)
        $investigated = $exceptionService->investigateException($exc, 'Customs liaison dispatched.', $this->operator);
        $this->assertEquals('INVESTIGATING', $investigated->status);

        // 3. Resolve (RESOLVED)
        $resolved = $exceptionService->resolveException($investigated, 'Tariff code validated and cargo released.', $this->operator);
        $this->assertEquals('RESOLVED', $resolved->status);
        $this->assertNotNull($resolved->resolved_at);
    }

    /**
     * Test 13: Chronological time validation rejects backdated tracking events (UAS Tahap 2).
     */
    public function test_chronological_time_validation_rejects_older_timestamp(): void
    {
        /** @var \App\Services\TrackingService $trackingService */
        $trackingService = app(\App\Services\TrackingService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-TIME-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Lithium Batteries',
            'total_weight_kg' => 200,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Event 1 at 12:00
        $t1 = Carbon::parse('2026-11-20 12:00:00');
        $trackingService->recordEvent($shipment, [
            'event_type' => 'IN_TRANSIT_CHECKPOINT',
            'location_name' => 'Strait of Malacca',
            'latitude' => 2.5,
            'longitude' => 101.5,
            'description' => 'Checkpoint 1 passed.',
            'event_time' => $t1,
        ], $this->operator);

        // Event 2 with backdated timestamp 11:00 (1 hour before Event 1)
        $this->expectException(InvalidArgumentException::class);
        $trackingService->recordEvent($shipment, [
            'event_type' => 'IN_TRANSIT_CHECKPOINT',
            'location_name' => 'Singapore Port',
            'latitude' => 1.3,
            'longitude' => 103.8,
            'description' => 'Backdated checkpoint.',
            'event_time' => Carbon::parse('2026-11-20 11:00:00'),
        ], $this->operator);
    }

    /**
     * Test 14: Lifecycle tracking event updates shipment status consistently and prevents duplicate audit logs (UAS Tahap 2).
     */
    public function test_tracking_event_triggers_lifecycle_status_update_and_single_audit_log(): void
    {
        /** @var \App\Services\TrackingService $trackingService */
        $trackingService = app(\App\Services\TrackingService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-LIFE-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Monitors',
            'total_weight_kg' => 150,
            'total_volume_cbm' => 1,
            'status' => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
        ]);

        // Recording event with lifecycle state BOOKED
        $trackingService->recordEvent($shipment, [
            'event_type' => 'BOOKED',
            'location_name' => 'Booking Office',
            'description' => 'Carrier booked consignment space.',
            'event_time' => now(),
        ], $this->operator);

        $shipment->refresh();
        $this->assertEquals('BOOKED', $shipment->status);

        // Ensure audit log is created for status transition without duplicate
        $logs = \App\Models\AuditLog::where('entity_id', $shipment->id)
            ->where('action', 'SHIPMENT_STATUS_TRANSITION')
            ->get();
        $this->assertCount(1, $logs);
    }

    /**
     * Test 15: Terminal statuses DELIVERED and CANCELLED lock consignment progression (UAS Tahap 2).
     */
    public function test_terminal_statuses_lock_consignment_from_further_transitions(): void
    {
        /** @var \App\Services\ShipmentService $shipmentService */
        $shipmentService = app(\App\Services\ShipmentService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-TERM-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Turbine Blades',
            'total_weight_kg' => 5000,
            'total_volume_cbm' => 20,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ]);

        // Transition to DELIVERED (Terminal)
        $delivered = $shipmentService->updateStatus($shipment, 'DELIVERED', [
            'location_name' => 'Port of Rotterdam Terminal A',
            'description' => 'Delivered to consignee warehouse.',
        ], $this->operator);

        $this->assertEquals('DELIVERED', $delivered->status);
        $this->assertNotNull($delivered->actual_arrival);

        // Attempting to transition from terminal DELIVERED to CANCELLED or any other state must fail
        $this->expectException(InvalidArgumentException::class);
        $shipmentService->updateStatus($delivered, 'CANCELLED', [], $this->operator);
    }

    /**
     * Test 16: Interactive Waypoint Advancement uses TrackingService and updates coordinates & notifications (UAS Tahap 2).
     */
    public function test_advance_waypoint_uses_tracking_service_and_updates_coordinates(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-AIS-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Solar Panels',
            'total_weight_kg' => 800,
            'total_volume_cbm' => 4,
            'status' => 'IN_TRANSIT',
            'current_latitude' => 22.5833,
            'current_longitude' => 114.2833,
            'speed_knots' => 18.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(4),
        ]);

        $initialLat = $shipment->current_latitude;
        $initialLng = $shipment->current_longitude;

        $response = $this->actingAs($this->operator)
                         ->post(route('tracking.advance.waypoint', $shipment->id));

        $response->assertStatus(200)
                 ->assertJson(['status' => 'success']);

        $shipment->refresh();

        // Coordinates must have advanced
        $this->assertNotEquals($initialLat, $shipment->current_latitude);
        $this->assertNotEquals($initialLng, $shipment->current_longitude);

        // Tracking event must exist
        $latestEvent = $shipment->trackingEvents()->orderByDesc('event_time')->first();
        $this->assertNotNull($latestEvent);
        $this->assertEquals('IN_TRANSIT_CHECKPOINT', $latestEvent->event_type);
        $this->assertEquals($shipment->current_latitude, $latestEvent->latitude);
        $this->assertEquals($shipment->current_longitude, $latestEvent->longitude);

        // Customer notification must exist
        $notification = \App\Models\Notification::where('shipment_id', $shipment->id)->first();
        $this->assertNotNull($notification);
        $this->assertEquals($this->customer->id, $notification->user_id);
    }

    /**
     * Test 17: Exception status transition rules (OPEN -> INVESTIGATING -> RESOLVED, OPEN -> RESOLVED) and terminal lock (UAS Tahap 3).
     */
    public function test_exception_status_transition_rules_and_terminal_lock(): void
    {
        /** @var \App\Services\ExceptionService $exceptionService */
        $exceptionService = app(\App\Services\ExceptionService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-EXC-RULE',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Precision Tools',
            'total_weight_kg' => 400,
            'total_volume_cbm' => 2,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Case A: OPEN directly to RESOLVED
        $excDirect = $exceptionService->logException($shipment, [
            'type' => 'WEATHER_DELAY',
            'severity' => 'MEDIUM',
            'description' => 'Gale warning cleared quickly.',
        ], $this->operator);
        $this->assertEquals('OPEN', $excDirect->status);

        $resolvedDirect = $exceptionService->resolveException($excDirect, 'Weather cleared within 2 hours.', $this->operator);
        $this->assertEquals('RESOLVED', $resolvedDirect->status);

        // Cannot revert RESOLVED back to INVESTIGATING or OPEN
        $this->expectException(InvalidArgumentException::class);
        $exceptionService->investigateException($resolvedDirect, 'Attempting to re-open.', $this->operator);
    }

    /**
     * Test 18: API PATCH /api/exceptions/{id} enforces valid status and rejects invalid transitions with 422 (UAS Tahap 3).
     */
    public function test_api_patch_exception_validates_status_and_rejects_invalid_transitions(): void
    {
        /** @var \App\Services\ExceptionService $exceptionService */
        $exceptionService = app(\App\Services\ExceptionService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-API-EXC',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Telecom Servers',
            'total_weight_kg' => 600,
            'total_volume_cbm' => 3,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        $exc = $exceptionService->logException($shipment, [
            'type' => 'PORT_CONGESTION',
            'severity' => 'HIGH',
            'description' => 'Terminal berth backlog.',
        ], $this->operator);

        // 1. Missing status field -> 422
        $resNoStatus = $this->actingAs($this->operator, 'sanctum')
                            ->patchJson("/api/exceptions/{$exc->id}", []);
        $resNoStatus->assertStatus(422);

        // 2. Invalid status string -> 422
        $resBadStatus = $this->actingAs($this->operator, 'sanctum')
                             ->patchJson("/api/exceptions/{$exc->id}", ['status' => 'UNKNOWN_STATUS']);
        $resBadStatus->assertStatus(422);

        // 3. Valid transition: OPEN -> INVESTIGATING -> 200
        $resInvestigate = $this->actingAs($this->operator, 'sanctum')
                               ->patchJson("/api/exceptions/{$exc->id}", [
                                   'status' => 'INVESTIGATING',
                                   'notes' => 'Contacting terminal manager.',
                               ]);
        $resInvestigate->assertStatus(200)
                       ->assertJsonPath('data.status', 'INVESTIGATING');

        // 4. Invalid reverse transition: INVESTIGATING -> OPEN -> 422
        $resRevertOpen = $this->actingAs($this->operator, 'sanctum')
                              ->patchJson("/api/exceptions/{$exc->id}", [
                                  'status' => 'OPEN',
                              ]);
        $resRevertOpen->assertStatus(422);

        // 5. Valid transition: INVESTIGATING -> RESOLVED -> 200
        $resResolve = $this->actingAs($this->operator, 'sanctum')
                           ->patchJson("/api/exceptions/{$exc->id}", [
                               'status' => 'RESOLVED',
                               'resolution_notes' => 'Berth allocated, discharge in progress.',
                           ]);
        $resResolve->assertStatus(200)
                   ->assertJsonPath('data.status', 'RESOLVED');

        // 6. Invalid transition from terminal RESOLVED -> INVESTIGATING -> 422
        $resRevertResolved = $this->actingAs($this->operator, 'sanctum')
                                  ->patchJson("/api/exceptions/{$exc->id}", [
                                      'status' => 'INVESTIGATING',
                                  ]);
        $resRevertResolved->assertStatus(422);
    }

    /**
     * Test 19: Customers are strictly unauthorized from creating or managing exceptions (UAS Tahap 3).
     */
    public function test_customer_cannot_manage_exceptions(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-CUST-EXC',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Apparel',
            'total_weight_kg' => 100,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        /** @var \App\Services\ExceptionService $exceptionService */
        $exceptionService = app(\App\Services\ExceptionService::class);
        $exc = $exceptionService->logException($shipment, [
            'type' => 'DAMAGED',
            'severity' => 'LOW',
            'description' => 'Minor carton tear.',
        ], $this->operator);

        // Customer attempts API POST -> 403
        $this->actingAs($this->customer, 'sanctum')
             ->postJson("/api/shipments/{$shipment->id}/exceptions", [
                 'type' => 'DAMAGED',
                 'severity' => 'LOW',
                 'description' => 'Customer trying to file exception.',
             ])->assertStatus(403);

        // Customer attempts API PATCH -> 403
        $this->actingAs($this->customer, 'sanctum')
             ->patchJson("/api/exceptions/{$exc->id}", [
                 'status' => 'RESOLVED',
                 'resolution_notes' => 'Customer trying to resolve.',
             ])->assertStatus(403);

        // Customer CAN view scoped Web route /exceptions (read-only for their own consignments)
        $this->actingAs($this->customer)
             ->get('/exceptions')
             ->assertStatus(200);
    }

    /**
     * Test 20: Audit logs and customer notifications are recorded on each exception stage (UAS Tahap 3).
     */
    public function test_exception_lifecycle_notifications_and_audit_trail(): void
    {
        /** @var \App\Services\ExceptionService $exceptionService */
        $exceptionService = app(\App\Services\ExceptionService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-AUDIT-EXC',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Sensors',
            'total_weight_kg' => 250,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Stage 1: Report (OPEN)
        $exc = $exceptionService->logException($shipment, [
            'type' => 'DOCUMENTATION_ISSUE',
            'severity' => 'MEDIUM',
            'description' => 'Export declaration mismatch.',
        ], $this->operator);

        // Stage 2: Investigate (INVESTIGATING)
        $investigated = $exceptionService->investigateException($exc, 'Broker amending paperwork.', $this->operator);

        // Stage 3: Resolve (RESOLVED)
        $resolved = $exceptionService->resolveException($investigated, 'Paperwork endorsed by customs.', $this->operator);

        // Check Notifications: Customer should have 3 notifications
        $notifications = \App\Models\Notification::where('shipment_id', $shipment->id)
                                                 ->where('user_id', $this->customer->id)
                                                 ->get();
        $this->assertCount(3, $notifications);

        // Check Audit Logs: Should have 3 logs (REPORTED, INVESTIGATING, RESOLVED)
        $this->assertTrue(\App\Models\AuditLog::where('entity_id', $exc->id)->where('action', 'EXCEPTION_REPORTED')->exists());
        $this->assertTrue(\App\Models\AuditLog::where('entity_id', $exc->id)->where('action', 'EXCEPTION_INVESTIGATING')->exists());
        $this->assertTrue(\App\Models\AuditLog::where('entity_id', $exc->id)->where('action', 'EXCEPTION_RESOLVED')->exists());
    }

    /**
     * Test 21: ETA update timeline validation rejects dates earlier than departure or terminal consignment (UAS Tahap 4).
     */
    public function test_eta_update_timeline_validation_rejects_earlier_than_departure_or_terminal_consignment(): void
    {
        /** @var \App\Services\ShipmentService $shipmentService */
        $shipmentService = app(\App\Services\ShipmentService::class);

        $departure = Carbon::parse('2026-12-01 10:00:00');
        $expected = Carbon::parse('2026-12-05 10:00:00');

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-TIME-VAL',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Industrial Pumps',
            'total_weight_kg' => 1200,
            'total_volume_cbm' => 5,
            'status' => 'IN_TRANSIT',
            'expected_departure' => $departure,
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected,
        ]);

        // Attempting to set ETA earlier than departure must fail
        $earlierDate = '2026-11-30 08:00:00';
        try {
            $shipmentService->updateEta($shipment, $earlierDate, 'Impossible speed', $this->operator);
            $this->fail('Expected InvalidArgumentException was not thrown for ETA earlier than departure.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('cannot be earlier than departure', $e->getMessage());
        }

        // Deliver shipment (Terminal)
        $shipmentService->updateStatus($shipment, 'DELIVERED', [
            'location_name' => 'Destination Berth',
            'description' => 'Delivered to consignee',
        ], $this->operator);

        // Attempting to update ETA on DELIVERED shipment must fail
        try {
            $shipmentService->updateEta($shipment->fresh(), '2026-12-06 12:00:00', 'Post-delivery edit', $this->operator);
            $this->fail('Expected InvalidArgumentException was not thrown for updating ETA on terminal shipment.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('terminal state', $e->getMessage());
        }
    }

    /**
     * Test 22: ETA update records SHIPMENT_ETA_UPDATED in audit log and notifies customer (UAS Tahap 4).
     */
    public function test_eta_update_records_audit_log_and_customer_notification(): void
    {
        /** @var \App\Services\ShipmentService $shipmentService */
        $shipmentService = app(\App\Services\ShipmentService::class);

        $departure = Carbon::parse('2026-12-01 10:00:00');
        $expected = Carbon::parse('2026-12-05 10:00:00');

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-ETA-AUD',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Precision Glass',
            'total_weight_kg' => 450,
            'total_volume_cbm' => 2,
            'status' => 'IN_TRANSIT',
            'expected_departure' => $departure,
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected,
        ]);

        // Delay of 8 hours (between default 6h low and 24h high => MEDIUM severity)
        $delayedEta = '2026-12-05 18:00:00';
        $updated = $shipmentService->updateEta($shipment, $delayedEta, 'Typhoon diversion', $this->operator);

        $this->assertTrue($updated->is_delayed);
        $this->assertEquals(8, $updated->delay_hours);
        $this->assertEquals('MEDIUM', $updated->delay_severity);

        // Check Audit Log exists with action SHIPMENT_ETA_UPDATED
        $audit = \App\Models\AuditLog::where('entity_id', $shipment->id)
                                    ->where('action', 'SHIPMENT_ETA_UPDATED')
                                    ->first();
        $this->assertNotNull($audit);
        $this->assertEquals($this->operator->id, $audit->user_id);
        $this->assertEquals(8, $audit->new_values['delay_hours']);

        // Check Customer Notification exists with type WARNING
        $notif = \App\Models\Notification::where('shipment_id', $shipment->id)
                                         ->where('user_id', $this->customer->id)
                                         ->where('type', 'WARNING')
                                         ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Typhoon diversion', $notif->message);
    }

    /**
     * Test 23: DELIVERED shipment strictly uses actual_arrival for delay & on-time evaluation (UAS Tahap 4).
     */
    public function test_delivered_shipment_evaluates_delay_using_actual_arrival(): void
    {
        /** @var \App\Services\TrackingService $trackingService */
        $trackingService = app(\App\Services\TrackingService::class);
        /** @var \App\Services\EtaService $etaService */
        $etaService = app(\App\Services\EtaService::class);

        $departure = Carbon::parse('2026-12-01 10:00:00');
        $expected = Carbon::parse('2026-12-05 12:00:00');

        // Case A: Shipment arrived early (On-time)
        $shipmentOnTime = Shipment::create([
            'shipment_number' => 'CTX-DELIV-ONTIME',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Cold-Chain',
            'total_weight_kg' => 200,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => $departure,
            'expected_arrival' => $expected,
            'estimated_arrival' => Carbon::parse('2026-12-05 18:00:00'), // Prior estimated was late
            'is_delayed' => true,
        ]);

        // Deliver at 11:00 (1 hour before expected 12:00)
        $trackingService->recordEvent($shipmentOnTime, [
            'event_type' => 'DELIVERED',
            'location_name' => 'Destination Warehouse Dock',
            'description' => 'Unloaded and signed for by consignee.',
            'event_time' => Carbon::parse('2026-12-05 11:00:00'),
        ], $this->operator);

        $shipmentOnTime->refresh();
        $this->assertEquals('DELIVERED', $shipmentOnTime->status);
        $this->assertNotNull($shipmentOnTime->actual_arrival);
        // Actual arrival was early -> is_delayed must be false, severity NONE!
        $this->assertFalse($shipmentOnTime->is_delayed);
        $this->assertEquals(0, $shipmentOnTime->delay_hours);
        $this->assertEquals('NONE', $shipmentOnTime->delay_severity);

        // evaluateShipment helper must match
        $eval = $etaService->evaluateShipment($shipmentOnTime);
        $this->assertFalse($eval['is_delayed']);
        $this->assertEquals('NONE', $eval['delay_severity']);
    }

    /**
     * Test 24: Dashboard OTD displays N/A when zero DELIVERED shipments exist, and strictly calculates on-time rate from database (UAS Tahap 5).
     */
    public function test_dashboard_otd_returns_na_when_zero_delivered_and_updates_accurately(): void
    {
        // 1. Initial State: Only IN_TRANSIT shipment, 0 DELIVERED
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-DASH-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Robotics Parts',
            'total_weight_kg' => 300,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        $response = $this->actingAs($this->operator)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertViewHas('onTimeRate', null);
        $response->assertSee('N/A');
        $response->assertSee('No Deliveries');

        // 2. Deliver on-time: 1 DELIVERED, actual <= expected -> OTD must be 100.0%
        $shipment->update([
            'status' => 'DELIVERED',
            'actual_arrival' => now()->addDay(),
        ]);

        $responseDelivered = $this->actingAs($this->operator)->get('/dashboard');
        $responseDelivered->assertStatus(200);
        $responseDelivered->assertViewHas('onTimeRate', 100.0);
        $responseDelivered->assertSee('100%');
        $responseDelivered->assertSee('On-Time');

        // 3. Add second shipment delivered late: 2 DELIVERED, 1 on-time -> OTD must be 50.0%
        Shipment::create([
            'shipment_number' => 'CTX-DASH-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Lithium Modules',
            'total_weight_kg' => 200,
            'total_volume_cbm' => 1,
            'status' => 'DELIVERED',
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->subDays(2),
            'actual_arrival' => now()->subDay(), // 1 day after expected!
        ]);

        $responseTwo = $this->actingAs($this->operator)->get('/dashboard');
        $responseTwo->assertStatus(200);
        $responseTwo->assertViewHas('onTimeRate', 50.0);
        $responseTwo->assertSee('50%');
    }

    /**
     * Test 25: Reports filtering and CSV export maintain consistent filters and strict customer isolation (UAS Tahap 5).
     */
    public function test_reports_filter_and_csv_export_consistency_and_customer_isolation(): void
    {
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        // Shipment 1: Customer's IN_TRANSIT
        Shipment::create([
            'shipment_number' => 'CTX-REP-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'OLEDs',
            'total_weight_kg' => 100,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Shipment 2: Customer's DELIVERED
        Shipment::create([
            'shipment_number' => 'CTX-REP-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Flash Memory',
            'total_weight_kg' => 150,
            'total_volume_cbm' => 1,
            'status' => 'DELIVERED',
            'expected_departure' => now()->subDays(3),
            'expected_arrival' => now()->subDay(),
            'actual_arrival' => now()->subDay(),
        ]);

        // Shipment 3: Other Customer's DELIVERED
        Shipment::create([
            'shipment_number' => 'CTX-REP-OTHER',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Microcontrollers',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 2,
            'status' => 'DELIVERED',
            'expected_departure' => now()->subDays(3),
            'expected_arrival' => now()->subDay(),
            'actual_arrival' => now()->subDay(),
        ]);

        // 1. Customer data isolation on dashboard: only sees own shipments, never other customers'
        $customerDashboard = $this->actingAs($this->customer)->get('/dashboard');
        $customerDashboard->assertStatus(200);
        $customerDashboard->assertSee('CTX-REP-001');
        $customerDashboard->assertSee('CTX-REP-002');
        $customerDashboard->assertDontSee('CTX-REP-OTHER');

        // Customer cannot access operator reports route
        $this->actingAs($this->customer)->get('/reports')->assertStatus(403);
        $this->actingAs($this->customer)->get(route('reports.export'))->assertStatus(403);

        // 2. Operator views reports with filter status=DELIVERED: sees DELIVERED shipments, not IN_TRANSIT
        $operatorView = $this->actingAs($this->operator)->get('/reports?status=DELIVERED');
        $operatorView->assertStatus(200);
        $operatorView->assertSee('CTX-REP-002');
        $operatorView->assertSee('CTX-REP-OTHER');
        $operatorView->assertDontSee('CTX-REP-001');

        // 3. Operator exports CSV with filter status=DELIVERED: CSV stream matches exactly
        $operatorCsv = $this->actingAs($this->operator)->get(route('reports.export', ['status' => 'DELIVERED']));
        $operatorCsv->assertStatus(200);
        $operatorCsv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        $opCsvContent = $operatorCsv->streamedContent();
        $this->assertStringContainsString('CTX-REP-002', $opCsvContent);
        $this->assertStringContainsString('CTX-REP-OTHER', $opCsvContent);
        $this->assertStringNotContainsString('CTX-REP-001', $opCsvContent);
    }

    /**
     * Test 26: Live Telemetry explicitly labels simulation and maintains coordinate consistency with shipment database (UAS Tahap 6).
     */
    public function test_live_telemetry_service_returns_simulated_coordinates_consistent_with_shipment(): void
    {
        /** @var \App\Services\LiveTelemetryService $telemetryService */
        $telemetryService = app(\App\Services\LiveTelemetryService::class);
        /** @var \App\Http\Controllers\LiveTrackingController $radarController */
        $radarController = app(\App\Http\Controllers\LiveTrackingController::class);

        // Shipment with explicit recorded waypoint coordinates
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-RADAR-SIM',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Radar Sensors',
            'total_weight_kg' => 450,
            'total_volume_cbm' => 2,
            'status' => 'IN_TRANSIT',
            'current_latitude' => 25.12345,
            'current_longitude' => 110.54321,
            'speed_knots' => 17.5,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(3),
        ]);

        $telemetry = $telemetryService->getRealtimeTelemetry($shipment);

        // Coordinates must match the recorded database coordinates
        $this->assertEquals(25.12345, $telemetry['latitude']);
        $this->assertEquals(110.54321, $telemetry['longitude']);
        $this->assertEquals(17.5, $telemetry['speed_knots']);
        $this->assertTrue($telemetry['is_simulated']);
        $this->assertEquals('SIMULATED_DEMO', $telemetry['telemetry_mode']);

        // Oceanic corridor zones must provide live/cached Open-Meteo marine telemetry without hardcoded sample labels
        $stormZones = $radarController->getActiveStormZones();
        $this->assertNotEmpty($stormZones);
        foreach ($stormZones as $storm) {
            $this->assertArrayHasKey('wind_kts', $storm);
            $this->assertArrayHasKey('wave_height_m', $storm);
            $this->assertContains($storm['severity'], ['LOW', 'MEDIUM', 'HIGH']);
            $this->assertStringNotContainsString('DEMO / SAMPLE', $storm['name']);
        }
    }

    /**
     * Test 27: Customer is strictly isolated on Live Radar views and real-time polling API (UAS Tahap 6).
     */
    public function test_customer_isolation_on_live_radar_and_telemetry_polling(): void
    {
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $customerShipment = Shipment::create([
            'shipment_number' => 'CTX-RADAR-MINE',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Client Gadgets',
            'total_weight_kg' => 150,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        $otherShipment = Shipment::create([
            'shipment_number' => 'CTX-RADAR-THEIRS',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Secret Enterprise Hardware',
            'total_weight_kg' => 900,
            'total_volume_cbm' => 4,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // 1. Customer accesses Live Radar Web view
        $radarView = $this->actingAs($this->customer)->get('/tracking/live-radar');
        $radarView->assertStatus(200);
        $radarView->assertSee('CTX-RADAR-MINE');
        $radarView->assertDontSee('CTX-RADAR-THEIRS');

        // 2. Customer polls Fleet Telemetry API
        $pollFleet = $this->actingAs($this->customer, 'sanctum')->getJson('/api/live-telemetry/fleet');
        $pollFleet->assertStatus(200);
        $shipmentNumbers = collect($pollFleet->json('data'))->pluck('shipment_number')->all();
        $this->assertContains('CTX-RADAR-MINE', $shipmentNumbers);
        $this->assertNotContains('CTX-RADAR-THEIRS', $shipmentNumbers);

        // 3. Customer attempts to poll single shipment owned by another customer -> 403 Forbidden
        $pollForbidden = $this->actingAs($this->customer, 'sanctum')->getJson("/api/live-telemetry/shipment/{$otherShipment->id}");
        $pollForbidden->assertStatus(403);

        // 4. Customer polls their own single shipment -> 200 OK
        $pollOwn = $this->actingAs($this->customer, 'sanctum')->getJson("/api/live-telemetry/shipment/{$customerShipment->id}");
        $pollOwn->assertStatus(200)
                 ->assertJsonPath('shipment_number', 'CTX-RADAR-MINE');
    }

    /**
     * Test 31: CurrencyService explicitly tags static fallback rates when offline (UAS Tahap 7).
     */
    public function test_currency_service_fallback_tags_and_metadata(): void
    {
        /** @var \App\Services\CurrencyService $currencyService */
        $currencyService = app(\App\Services\CurrencyService::class);

        $latestRates = $currencyService->latest();
        $this->assertIsArray($latestRates);
        $this->assertArrayHasKey('is_fallback', $latestRates);
        $this->assertArrayHasKey('data_source', $latestRates);

        $eurDetails = $currencyService->getRateDetails('EUR');
        $this->assertEquals('EUR', $eurDetails['code']);
        $this->assertGreaterThan(0, $eurDetails['rate_to_usd']);
        $this->assertGreaterThan(0, $eurDetails['rate_from_usd']);
        $this->assertArrayHasKey('is_fallback', $eurDetails);
        $this->assertArrayHasKey('data_source_label', $eurDetails);
    }

    /**
     * Test 32: ShipmentService stores accurate exchange_rate_to_usd and sums costs consistently (UAS Tahap 7).
     */
    public function test_shipment_service_stores_accurate_exchange_rate_and_consistent_costs(): void
    {
        /** @var \App\Services\ShipmentService $shipmentService */
        $shipmentService = app(\App\Services\ShipmentService::class);
        /** @var \App\Services\CurrencyService $currencyService */
        $currencyService = app(\App\Services\CurrencyService::class);

        $data = [
            'shipment_number' => 'CTX-FX-EUR-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Robotics Components',
            'total_weight_kg' => 2000,
            'total_volume_cbm' => 8,
            'declared_value_usd' => 100000,
            'currency' => 'EUR',
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(5)->toDateTimeString(),
        ];

        $items = [
            [
                'item_name' => 'Robotic Servo Joint',
                'quantity' => 10,
                'unit_weight_kg' => 20,
            ]
        ];

        $shipment = $shipmentService->createShipment($data, $items, $this->operator);

        // 1. Verify currency and stored exchange rate
        $this->assertEquals('EUR', $shipment->currency);
        $this->assertEquals(1.085, $shipment->exchange_rate_to_usd);

        // 2. Verify cost sum consistency: freight + insurance + customs == total_transaction_amount
        $expectedSum = round($shipment->freight_cost + $shipment->insurance_cost + $shipment->customs_duty_cost, 2);
        $this->assertEquals($expectedSum, $shipment->total_transaction_amount);

        // 3. Verify USD conversion respects stored rate exactly
        $usdEquivalent = $currencyService->convertShipmentToUsd($shipment);
        $expectedUsd = round($shipment->total_transaction_amount * 1.085, 2);
        $this->assertEquals($expectedUsd, $usdEquivalent);
        $this->assertEquals($expectedUsd, $shipment->usd_equivalent);
    }

    /**
     * Test 33: Historical transactions strictly use stored exchange rates to prevent alteration (UAS Tahap 7).
     */
    public function test_historical_transactions_use_stored_rate_not_volatile_service_rates(): void
    {
        /** @var \App\Services\CurrencyService $currencyService */
        $currencyService = app(\App\Services\CurrencyService::class);

        // Create shipment with a custom historical rate locked in at 1.15
        $historicalShipment = Shipment::create([
            'shipment_number' => 'CTX-HIST-EUR-999',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Legacy Consignment',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 2,
            'currency' => 'EUR',
            'exchange_rate_to_usd' => 1.150000, // Stored historical rate
            'freight_cost' => 1000.00,
            'insurance_cost' => 50.00,
            'customs_duty_cost' => 200.00,
            'total_transaction_amount' => 1250.00,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now()->subDays(10),
            'expected_arrival' => now()->subDays(5),
        ]);

        // Rate used must strictly be 1.150000 (1250.00 * 1.15 = 1437.50 USD), NOT standard 1.085
        $usdVal = $currencyService->convertShipmentToUsd($historicalShipment);
        $this->assertEquals(1437.50, $usdVal);
        $this->assertEquals(1437.50, $historicalShipment->usd_equivalent);

        // Legacy shipment with null or 0 exchange rate gracefully falls back without error
        $legacyShipment = Shipment::create([
            'shipment_number' => 'CTX-LEGACY-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Legacy Consignment 2',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 2,
            'currency' => 'IDR',
            'exchange_rate_to_usd' => 0.0,
            'total_transaction_amount' => 10000000.00,
            'status' => 'DELIVERED',
            'expected_departure' => now()->subDays(20),
            'expected_arrival' => now()->subDays(15),
        ]);

        // IDR benchmark rate is 0.000062 (10,000,000 * 0.000062 = 620.00 USD)
        $legacyUsd = $currencyService->convertShipmentToUsd($legacyShipment);
        $this->assertEquals(620.00, $legacyUsd);
    }

    /**
     * Test 34: VoyageCostEstimator provides clean USD benchmarks and converted currency metrics (UAS Tahap 7).
     */
    public function test_voyage_cost_estimator_for_shipment_maintains_usd_benchmarks_and_converted_equivalents(): void
    {
        /** @var \App\Services\VoyageCostEstimator $estimator */
        $estimator = app(\App\Services\VoyageCostEstimator::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-VOYAGE-EST-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'distance_km' => 5000,
            'cargo_type' => 'Electronic Transceivers',
            'total_weight_kg' => 3000,
            'total_volume_cbm' => 10,
            'declared_value_usd' => 200000,
            'currency' => 'EUR',
            'exchange_rate_to_usd' => 1.085,
            'status' => 'BOOKED',
            'expected_departure' => now()->addDays(2),
            'expected_arrival' => now()->addDays(12),
        ]);

        $estimates = $estimator->estimateForShipment($shipment);

        // 1. USD Benchmarks
        $this->assertArrayHasKey('total_operating_cost_usd', $estimates);
        $this->assertArrayHasKey('gross_revenue_usd', $estimates);
        $this->assertArrayHasKey('net_margin_usd', $estimates);

        // 2. Converted transactional metrics
        $this->assertEquals('EUR', $estimates['currency']);
        $this->assertEquals(1.085, $estimates['exchange_rate_to_usd']);
        $this->assertArrayHasKey('total_operating_cost_converted', $estimates);
        $this->assertArrayHasKey('gross_revenue_converted', $estimates);
        $this->assertArrayHasKey('net_margin_converted', $estimates);

        $expectedConvertedOpEx = round($estimates['total_operating_cost_usd'] / 1.085, 2);
        $this->assertEquals($expectedConvertedOpEx, $estimates['total_operating_cost_converted']);
    }

    /**
     * Test 35: Soft delete preserves shipment data, sets deleted_at, and creates an audit log (UAS Tahap 8).
     */
    public function test_soft_delete_preserves_shipment_in_database_and_records_audit_log(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-DEL-AUDIT-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Archival Cargo',
            'total_weight_kg' => 100,
            'total_volume_cbm' => 1,
            'status' => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Customer attempts to delete -> 403 Forbidden
        $customerDelete = $this->actingAs($this->customer, 'sanctum')->deleteJson("/api/shipments/{$shipment->id}");
        $customerDelete->assertStatus(403);

        // Administrator deletes shipment -> 200 OK
        $adminDelete = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/shipments/{$shipment->id}");
        $adminDelete->assertStatus(200);

        // Verify soft delete in DB: not found in default query, found in withTrashed()
        $this->assertNull(Shipment::find($shipment->id));
        $softDeleted = Shipment::withTrashed()->find($shipment->id);
        $this->assertNotNull($softDeleted);
        $this->assertNotNull($softDeleted->deleted_at);

        // Verify AuditLog creation
        $log = \App\Models\AuditLog::where('entity_id', $shipment->id)
            ->where('action', 'SHIPMENT_DELETED')
            ->first();
        $this->assertNotNull($log);
        $this->assertEquals($this->admin->id, $log->user_id);
    }

    /**
     * Test 36: Customer cannot access other customer's shipment details, tracking, exceptions, or BOL (UAS Tahap 8).
     */
    public function test_customer_cannot_access_other_customers_shipment_details_or_tracking_via_api(): void
    {
        $otherCustomer = User::factory()->create([
            'role' => 'customer',
            'email' => 'other_sec_cust@example.com',
            'company_name' => 'Other Security Corp',
        ]);

        $foreignShipment = Shipment::create([
            'shipment_number' => 'CTX-SEC-FOREIGN-99',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Confidential High-Value Wafers',
            'total_weight_kg' => 800,
            'total_volume_cbm' => 3,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
        ]);

        // 1. API: Show shipment -> 403 Forbidden
        $showResponse = $this->actingAs($this->customer, 'sanctum')->getJson("/api/shipments/{$foreignShipment->id}");
        $showResponse->assertStatus(403);

        // 2. API: Tracking events -> 403 Forbidden
        $trackResponse = $this->actingAs($this->customer, 'sanctum')->getJson("/api/shipments/{$foreignShipment->id}/tracking");
        $trackResponse->assertStatus(403);

        // 3. API: Exceptions list -> 403 Forbidden
        $excResponse = $this->actingAs($this->customer, 'sanctum')->getJson("/api/shipments/{$foreignShipment->id}/exceptions");
        $excResponse->assertStatus(403);

        // 4. Web: Bill of Lading view -> 403 Forbidden
        $bolResponse = $this->actingAs($this->customer)->get("/shipments/{$foreignShipment->id}/bill-of-lading");
        $bolResponse->assertStatus(403);
    }

    /**
     * Test 37: Unauthenticated requests to protected endpoints return 401 Unauthorized (UAS Tahap 8).
     */
    public function test_unauthenticated_api_requests_are_rejected_with_401(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401);
        $this->getJson('/api/carriers')->assertStatus(401);
        $this->getJson('/api/live-telemetry/fleet')->assertStatus(401);
    }

    /**
     * Test 38: Server-side validation rejects invalid coordinate ranges and missing dependencies (UAS Tahap 8).
     */
    public function test_server_side_validation_rejects_invalid_coordinates_and_invalid_foreign_keys(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-VAL-COORD-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Validation Testing Cargo',
            'total_weight_kg' => 200,
            'total_volume_cbm' => 1,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        // Latitude > 90 must fail validation with 422
        $invalidLat = $this->actingAs($this->operator, 'sanctum')->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'IN_TRANSIT_CHECKPOINT',
            'location_name' => 'Invalid North Pole Plus',
            'latitude' => 125.5,
            'longitude' => 10.0,
            'description' => 'Impossible latitude coordinate',
        ]);
        $invalidLat->assertStatus(422)
                   ->assertJsonValidationErrors(['latitude']);

        // Longitude > 180 must fail validation with 422
        $invalidLng = $this->actingAs($this->operator, 'sanctum')->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'IN_TRANSIT_CHECKPOINT',
            'location_name' => 'Invalid Pacific Fringe',
            'latitude' => 10.0,
            'longitude' => 240.0,
            'description' => 'Impossible longitude coordinate',
        ]);
        $invalidLng->assertStatus(422)
                   ->assertJsonValidationErrors(['longitude']);
    }

    /**
     * Test 39: Status lifecycle cannot be skipped via Service or API (UAS Tahap 9).
     * Rule: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED.
     * Jumps such as CREATED -> IN_TRANSIT or BOOKED -> DELIVERED must be rejected with 422.
     */
    public function test_status_lifecycle_cannot_be_skipped_via_service_or_api(): void
    {
        /** @var \App\Services\ShipmentService $shipmentService */
        $shipmentService = app(\App\Services\ShipmentService::class);

        $shipment = Shipment::create([
            'shipment_number' => 'CTX-NO-SKIP-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Aircraft Avionics',
            'total_weight_kg' => 600,
            'total_volume_cbm' => 2,
            'status' => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
        ]);

        // 1. Illegal jump: CREATED -> IN_TRANSIT via API must return 422
        $skipResponse = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'IN_TRANSIT',
        ]);
        $skipResponse->assertStatus(422)
                     ->assertJson(['status' => 'error']);
        $this->assertStringContainsString('Invalid status transition', $skipResponse->json('message'));

        // 2. Illegal jump: CREATED -> DELIVERED via Service must throw InvalidArgumentException
        try {
            $shipmentService->updateStatus($shipment, 'DELIVERED', [], $this->operator);
            $this->fail('Expected InvalidArgumentException was not thrown for CREATED -> DELIVERED jump.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Invalid status transition', $e->getMessage());
        }

        // 3. Valid Step 1: CREATED -> BOOKED -> 200 OK
        $step1 = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'BOOKED',
        ]);
        $step1->assertStatus(200);
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        // 4. Illegal jump from BOOKED: BOOKED -> DELIVERED -> 422
        $skipStep2 = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'DELIVERED',
        ]);
        $skipStep2->assertStatus(422);

        // 5. Valid Step 2: BOOKED -> PICKED_UP -> 200 OK
        $step2 = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'PICKED_UP',
        ]);
        $step2->assertStatus(200);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->status);

        // 6. Valid Step 3: PICKED_UP -> IN_TRANSIT -> 200 OK
        $step3 = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'IN_TRANSIT',
        ]);
        $step3->assertStatus(200);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status);

        // 7. Valid Step 4: IN_TRANSIT -> DELIVERED -> 200 OK (Terminal)
        $step4 = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'DELIVERED',
        ]);
        $step4->assertStatus(200);
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);

        // 8. Terminal verification: DELIVERED cannot transition further
        $postTerminal = $this->actingAs($this->operator, 'sanctum')->patchJson("/api/shipments/{$shipment->id}", [
            'status' => 'CANCELLED',
        ]);
        $postTerminal->assertStatus(422);
    }

    /**
     * Test 40: API authorization rules and standard HTTP status code conformance (UAS Tahap 9).
     */
    public function test_api_authorization_and_standard_response_codes(): void
    {
        // 401 Unauthorized: Unauthenticated request
        $this->getJson('/api/shipments')->assertStatus(401);

        // 403 Forbidden: Customer attempting operator actions
        $shipment = Shipment::create([
            'shipment_number' => 'CTX-RESP-CODE-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Sensors',
            'total_weight_kg' => 150,
            'total_volume_cbm' => 1,
            'status' => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ]);

        $this->actingAs($this->customer, 'sanctum')
             ->patchJson("/api/shipments/{$shipment->id}", ['status' => 'BOOKED'])
             ->assertStatus(403);

        // 404 Not Found: Requesting non-existent consignment ID
        $this->actingAs($this->operator, 'sanctum')
             ->getJson('/api/shipments/9999999')
             ->assertStatus(404);

        // 422 Unprocessable Entity: Missing required parameters
        $this->actingAs($this->operator, 'sanctum')
             ->postJson('/api/shipments', [])
             ->assertStatus(422);

        // 200 OK: Authorized operator reading resource
        $this->actingAs($this->operator, 'sanctum')
             ->getJson("/api/shipments/{$shipment->id}")
             ->assertStatus(200)
             ->assertJson(['status' => 'success']);
    }
}

