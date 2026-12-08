# CargoTrace — Real-Time Logistics Telemetry & Consignment Visibility

**Live demo:** http://cargotracer.site.je · **Login:** https://cargotracer.site.je/login

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com) [![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/) [![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/) [![Sanctum](https://img.shields.io/badge/Sanctum-REST_API-orange?style=for-the-badge)](https://laravel.com/docs/sanctum) [![PHPUnit](https://img.shields.io/badge/Testing-PHPUnit_Suite-blue?style=for-the-badge)](https://phpunit.de/)

CargoTrace is a logistics monitoring and consignment tracking platform built for the Web Programming 2 final project (UAS). It follows high-value electronics consignments — AI GPU processors, silicon wafers, OLED display matrices, automotive ECU controllers, lithium battery modules — from East Asian manufacturing hubs to gateway ports in Europe and North America.

## Problem

Cross-continental consignments face three visibility bottlenecks:

- **Blind intermodal transits:** no consolidated telemetry when containers move from maritime carriers to air cargo terminals.
- **Cascading schedule delays:** bad weather or berth congestion goes undetected until factory lines are already starving for components.
- **Client information asymmetry:** consignment owners lack real-time access to verified arrival milestones and shipping documentation.

CargoTrace answers with one lifecycle, one delay rule, and one source of truth for every consignment.

## Features

- **Shipment lifecycle state machine:** `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`, with `DELIVERED` as a terminal state and invalid transitions rejected (HTTP 422). Rules are centralized in `ShipmentLifecycleService`.
- **Delay classification:** 0–6h `LOW`, >6–24h `MEDIUM`, >24h `HIGH`, against configurable per-group thresholds (scenario tuning).
- **Role-based access control:** Admin (full access), Logistics Operator (dispatch and tracking), Customer (only their own cargo), enforced server-side via `RoleMiddleware`.
- **REST API:** Sanctum token authentication for shipments, tracking events, exceptions, carriers, and locations. Postman collection: `postman/CargoTrace.postman_collection.json`.
- **Fleet radar:** interactive Leaflet map with shipping lanes, flight corridors, and waypoint history on OpenStreetMap tiles.
- **Delay evidence:** on-time delivery rate computed from delivered shipments only (`actual_arrival <= expected_arrival`).
- **Electronic Bill of Lading:** printable shipping document per consignment at `/shipments/{id}/bill-of-lading`.
- **Audit trail:** every mutation is logged with actor, role, old/new values, and IP address.
- **External data:** port weather via Open-Meteo (Laravel HTTP Client, 5-second timeout, cached offline fallback). Weather is informational only, never used as delay evidence.
- **Global Intelligence Suite:** Interactive FX currency converter with 12 benchmark currencies (`/currency`), worldwide maritime & corridor disruption news (`/news`), and real-time port/sea state telemetry across international gateways (`/weather`).
- **Decoupled service layer:** business logic lives in focused services (`ShipmentService`, `TrackingService`, `EtaService`, `DelayClassifierService`, `ExceptionService`, `CurrencyService`, `ExternalWeatherService`), separate from HTTP controllers and Blade views.

## Screenshots

| Command Center Dashboard | Live Fleet Radar (Open-Meteo Marine) |
| :---: | :---: |
| ![Dashboard](screenshots/dashboard.jpg) | ![Live Fleet Radar](screenshots/live-fleet-radar.jpg) |

| Shipments Directory | Global Marine & Port Weather |
| :---: | :---: |
| ![Shipments Directory](screenshots/shipments-directory.jpg) | ![Global Weather](screenshots/global-weather.jpg) |

## UAS evaluation criteria

| Criterion | Status | Where |
| :--- | :---: | :--- |
| MVC architecture & service layer | ✅ Implemented | `app/Http/Controllers/`, `app/Services/`, `resources/views/` |
| Relational database (10 tables) | ✅ Implemented | `database/migrations/` |
| Multi-role RBAC (3 roles) | ✅ Implemented | `app/Http/Middleware/RoleMiddleware.php` |
| Input integrity & validation | ✅ Implemented | Form requests, coordinate bounds (-90 to 90 lat, -180 to 180 long), CSRF |
| State machine & transition rules | ✅ Implemented | `ShipmentLifecycleService::ALLOWED_TRANSITIONS` |
| UI/UX (Cyber Dark theme) | ✅ Implemented | `#070b14` / `#0a0f1d` across auth, dashboard, radar, reports |
| REST API & token authentication | ✅ Implemented | `routes/api.php`, Laravel Sanctum |
| Postman API test collection | ✅ Implemented | `postman/CargoTrace.postman_collection.json` |
| Automated testing suite | ✅ Implemented | `tests/Feature/CargoTraceFeatureTest.php` (12 tests) |
| External API integration | ✅ Implemented | `ExternalWeatherService` + Open-Meteo |
| Statutory document printing | ✅ Implemented | e-B/L at `/shipments/{id}/bill-of-lading` |
| Cloud hosting readiness | ✅ Implemented | Pre-compiled Vite assets in `public/build`, Docker support |

## System Architecture

CargoTrace follows a decoupled **MVC + Service Layer** architecture separating HTTP transport, authorization, domain rules, and external integrations:

```mermaid
flowchart TD
    Client["Web Browser (Blade + Tailwind + Leaflet + Chart.js)"] -->|Session + CSRF| WebRoutes["routes/web.php + RoleMiddleware"]
    ApiClient["REST API Client / Postman"] -->|Sanctum Bearer Token| ApiRoutes["routes/api.php + auth:sanctum"]

    WebRoutes --> WebCtrl["Web Controllers<br/>(Dashboard, ShipmentWeb, LiveTracking, Intelligence, Scenario)"]
    ApiRoutes --> ApiCtrl["API Controllers<br/>(AuthApi, ShipmentApi, ResourceApi)"]

    WebCtrl --> Services
    ApiCtrl --> Services

    subgraph Services["Decoupled Domain Service Layer (app/Services)"]
        S1["ShipmentService & ShipmentLifecycleService<br/>(State Machine: CREATED -> DELIVERED)"]
        S2["TrackingService, EtaService & DelayClassifierService<br/>(Chronological Waypoints & SLA/ETA Rules)"]
        S3["ExceptionService, DistanceService & RiskService"]
        S4["ExternalWeatherService & CurrencyService<br/>(5s Timeout + Cache + Graceful Fallback)"]
    end

    Services --> DB[("MySQL 8.0<br/>10 Relational Tables")]
    S4 -->|HTTPS JSON| ExtWeather["Open-Meteo Forecast & Marine API"]
    S4 -->|HTTPS JSON| ExtFX["ExchangeRate API"]
```

## Project structure

```text
final_uas_web/
├── app/
│   ├── Http/Controllers/
│   │   ├── Api/                       # Sanctum REST API (Auth, Resource, Shipment)
│   │   ├── Auth/                      # Login & registration
│   │   ├── DashboardController.php    # Analytics, OTD & KPI aggregation
│   │   ├── LiveTrackingController.php # Fleet radar telemetry
│   │   ├── ScenarioController.php     # Threshold & delay scenario tuning
│   │   └── ShipmentWebController.php  # Consignment CRUD & e-B/L printing
│   ├── Http/Middleware/RoleMiddleware.php
│   ├── Models/                        # 10 entities: User, Carrier, Location, Shipment,
│   │                                  # ShipmentItem, TrackingEvent, ShipmentException,
│   │                                  # Notification, AuditLog, ScenarioConfig
│   └── Services/                      # Shipment, Tracking, Eta, DelayClassifier,
│                                      # Exception, ExternalWeather, ShipmentLifecycle
├── database/
│   ├── migrations/                    # 10 schema definitions
│   └── seeders/                       # Semiconductor & electronics seed data
├── public/build/                      # Pre-compiled Vite CSS & JS
├── resources/views/                   # Cyber Dark Blade templates
├── tests/Feature/CargoTraceFeatureTest.php
├── postman/CargoTrace.postman_collection.json
├── .env.example / .env.hosting.example
└── README.md
```

## Database & ERD

10 relational tables with foreign keys, cascade rules, and indexes.

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    CARRIERS ||--o{ SHIPMENTS : "transports (carrier_id)"
    LOCATIONS ||--o{ SHIPMENTS : "origin_id / destination_id"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains (shipment_id)"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs (shipment_id)"
    LOCATIONS ||--o{ TRACKING_EVENTS : "at (location_id)"
    USERS ||--o{ TRACKING_EVENTS : "recorded by (user_id)"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "has (shipment_id)"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by / resolved_by"
    USERS ||--o{ NOTIFICATIONS : "receives (user_id)"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers (shipment_id)"
    USERS ||--o{ AUDIT_LOGS : "actor (user_id)"

    USERS {
        bigint id PK
        string name
        string email UK
        enum role "admin | operator | customer"
        string password
    }
    CARRIERS {
        bigint id PK
        string name
        string code UK
        enum transport_mode "AIR | SEA | GROUND | EXPRESS"
    }
    LOCATIONS {
        bigint id PK
        string name
        string code UK
        string country
        decimal latitude
        decimal longitude
    }
    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        enum status "CREATED..DELIVERED"
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_arrival
        boolean is_delayed
        int delay_hours
    }
    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string item_name
        int quantity
        decimal unit_weight_kg
    }
    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        bigint user_id FK
        string status_code
        datetime recorded_at
    }
    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint reported_by FK
        bigint resolved_by FK
        string exception_type
        enum severity "LOW | MEDIUM | HIGH"
        enum status "OPEN | INVESTIGATING | RESOLVED"
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        boolean is_read
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string model_type
        string ip_address
    }
    SCENARIO_CONFIGS {
        bigint id PK
        string group_code UK
        int low_threshold_hours
        int high_threshold_hours
        boolean is_active
    }
```

| Table | Purpose |
| :--- | :--- |
| `users` | Accounts: `admin`, `operator`, `customer` (bcrypt passwords) |
| `carriers` | Multi-modal freight lines (`AIR`, `SEA`, `GROUND`, `EXPRESS`) |
| `locations` | Ports, airports, warehouses, customs facilities (lat/long, timezone) |
| `shipments` | Master consignment: status, delay, ETA, coordinates, risk score |
| `shipment_items` | Manifest line items (SKU, HS code, quantity, weight, price) |
| `tracking_events` | Chronological waypoint history (append-only) |
| `shipment_exceptions` | Disruption tickets: `OPEN → INVESTIGATING → RESOLVED` |
| `notifications` | In-app alerts (`INFO`, `WARNING`, `EXCEPTION`, `STATUS_CHANGE`) |
| `audit_logs` | Immutable action log with actor, old/new values, IP |
| `scenario_configs` | Group delay thresholds (`DEFAULT`, `GROUP_A`, `GROUP_B`, `GROUP_C`) |

Key relationships: a user owns shipments as customer; carriers transport shipments; locations serve as origin, destination, and waypoints; shipments have items, tracking events, exceptions, and notifications.

## Role-based access control

| Feature | Customer | Operator | Admin |
| :--- | :---: | :---: | :---: |
| Self-registration (`/register`) | ✅ Public | ❌ | ❌ |
| Dashboard (`/dashboard`) | ✅ Own cargo only | ✅ All | ✅ All |
| Consignment directory (`/shipments`) | ✅ Own cargo only | ✅ All | ✅ All |
| Create shipment | ✅ (auto-bound to self) | ✅ | ✅ |
| Exceptions (`/exceptions`) | ✅ Own cargo only | ✅ All | ✅ All |
| Global Intelligence (`/currency`, `/news`, `/weather`) | ✅ All | ✅ All | ✅ All |
| Update status & milestones | ❌ 403 | ✅ | ✅ |
| Report & resolve exceptions | ❌ 403 | ✅ | ✅ |
| Print Bill of Lading | ✅ Own cargo only | ✅ | ✅ |
| Export CSV reports | ❌ 403 | ✅ | ✅ |
| Scenario tuning (`/scenario`) | ❌ 403 | ❌ 403 | ✅ |
| Audit trail (`/audit`) | ❌ 403 | ❌ 403 | ✅ |
| Delete consignment (`DELETE /api/shipments/{id}`) | ❌ 403 | ❌ 403 | ✅ |

## Demo accounts

All demo accounts use password `password123`. For evaluation and local development only — never seed default credentials on a public server.

| Role | Name | Email |
| :--- | :--- | :--- |
| Admin | Alexander Vance | `admin@cargotrace.com` |
| Logistics Operator | Marcus Chen | `operator@cargotrace.com` |
| Customer | TechCorp Logistics | `techcorp@client.com` |
| Customer | Nexus Electronics | `nexuselec@client.com` |

## Setup

Prerequisites: PHP 8.3+ (`pdo_mysql`, `curl`, `mbstring`, `openssl`, `bcmath`, `xml`), Composer 2, MySQL 8.0+ (Laragon, XAMPP, or native service). Node.js 18+ is optional; production assets are pre-built.

```bash
cp .env.example .env        # on Windows: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh
php artisan db:seed
php artisan serve
```

Open http://127.0.0.1:8000. Database settings live in `.env` (`DB_HOST=127.0.0.1`, `DB_DATABASE=cargotrace_db`, `DB_USERNAME=root`, `DB_PASSWORD=`).

**Git & secrets:** `.env` and `.env.hosting` are excluded by `.gitignore` and must never be committed. Only `.env.example` and `.env.hosting.example` are in the repository.

## Tests

12 automated feature tests in `tests/Feature/CargoTraceFeatureTest.php`:

- `test_api_authentication_success_and_protection`
- `test_customer_can_only_view_own_shipment`
- `test_status_lifecycle_validation_and_terminal_lock`
- `test_deterministic_eta_delay_calculation`
- `test_scenario_preset_switch_and_delay_recalculation`
- `test_electronic_bill_of_lading_access`
- `test_chronological_tracking_event_validation`
- `test_indonesian_port_catalog_integrity`
- `test_public_user_registration_creates_customer`
- `test_strict_role_based_access_control_across_roles`
- `test_customer_can_create_shipment_via_web_and_api`
- `test_exception_full_investigation_lifecycle`

Plus the framework baseline tests (`tests/Unit/ExampleTest.php`, `tests/Feature/ExampleTest.php`).

```bash
php artisan test
php artisan test --filter CargoTraceFeatureTest   # single file
```

## REST API

Base URLs: live `http://cargotracer.site.je/api`, local `http://127.0.0.1:8000/api`. Protected endpoints require `Authorization: Bearer <token>` (Sanctum).

**Public:** `GET /health` · `POST /register` · `POST /login`

**Protected:** `POST /logout` · `GET /user` · `GET /shipments` (pagination, search, filters: `status`, `carrier_id`, `origin_id`, `destination_id`, `from_date`, `to_date`, `is_delayed`) · `POST /shipments` · `GET /shipments/{id}` · `PUT /shipments/{id}` · `DELETE /shipments/{id}` (Admin only) · `GET /shipments/{id}/tracking` · `POST /shipments/{id}/tracking` · `GET /shipments/{id}/exceptions` · `POST /shipments/{id}/exceptions` · `PATCH /exceptions/{id}` · `GET /carriers` · `POST /carriers` (Admin only) · `GET /locations` · `POST /locations` (Admin only) · `GET /locations/catalog`

Success responses use a standard envelope:

```json
{
  "status": "success",
  "data": { "...": "..." },
  "message": "Consignment retrieved successfully"
}
```

Validation errors return HTTP 422 with an `errors` object.

## Deployment

**Live — InfinityFree.** Web root `/htdocs/` serves the entry point, `.htaccess`, pre-built Vite assets, and static media. The Laravel core lives in `/htdocs/cargotrace_core/` (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`), isolated from direct web access. MySQL runs on `sql208.infinityfree.com` with the full 10-table schema and seeded demo data. Environment is configured via `.env.hosting` (referenced as `.env` inside `cargotrace_core/`, `APP_ENV=production`, `APP_DEBUG=false`).

**Alternatives.** Railway (Nixpacks/Docker, Nginx + PHP-FPM, MySQL service, `php artisan migrate --force` as release command) and Render (Docker Web Service with a `php:8.3-fpm-alpine` image + external MySQL) are both supported; the same `.env.example` variables apply.

## Known limitations

- Waypoint positions are interpolated along the great-circle route, not live AIS/ADS-B feeds.
- Weather data is informational only and never affects delay calculation; if the external API times out, cached fallback data is shown.
- Delay thresholds set via scenario tuning apply globally.

## Future work

- Maritime EDIFACT integration (EDI 310 freight receipts, EDI 214 carrier status messages).
- Mobile warehouse PWA for dock operators to scan consignment QR codes during offloading.
- Multi-tenant client portals with isolated domains and custom branding.

## Attribution

Laravel (MIT), Tailwind CSS (MIT), Leaflet & OpenStreetMap (BSD 2-Clause & ODbL), Chart.js (MIT), FontAwesome 6 Free (CC BY 4.0 & SIL OFL 1.1), Google Fonts — Plus Jakarta Sans & JetBrains Mono (SIL OFL), Open-Meteo (CC BY 4.0).
