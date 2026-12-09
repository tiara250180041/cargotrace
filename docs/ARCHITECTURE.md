
# Architecture

## System Architecture

```mermaid
flowchart LR
    B[Browser<br/>Blade + Tailwind + Fetch] --> WR[Web Routes + Middleware<br/>web, auth, role, CSRF]
    API[Postman / API Client<br/>Sanctum Token] --> AR[API Routes + Middleware<br/>auth:sanctum, role, throttle]

    WR --> C[Controllers<br/>Web + API]
    AR --> C

    C --> FR[Form Requests<br/>Input Validation]
    C --> P[Policies<br/>Record Authorization]
    C --> SVC

    subgraph SVC[Service Layer]
      SS[ShipmentService]
      TS[TrackingService]
      ES[EtaService]
      XS[ExceptionService]
      DS[DashboardService]
      NS[NotificationService]
      AL[AuditLogger]
    end

    SVC --> M[Eloquent Models]
    M --> DB[(MySQL Database)]

    SVC --> G[GeocodingService]
    G --> N1[Nominatim API]

    SVC --> W[WeatherService]
    W --> N2[Open-Meteo API]
```

## Layers

| Layer | Location | Responsibility |
|---|---|---|
| Routes / middleware | `routes/`, `app/Http/Middleware` | URL mapping, authentication, role checks, and rate limiting |
| Controllers | `app/Http/Controllers/{Web,Api}` | Receive requests, authorize actions, call services, and return views or JSON |
| Form Requests | `app/Http/Requests` | Validate incoming request data |
| Policies | `app/Policies` | Record-level authorization and ownership checks |
| Services | `app/Services` | Business rules and database transactions |
| Enums | `app/Enums` | Shipment and exception status definitions |
| Models | `app/Models` | Database relationships, casts, and query scopes |
| Resources | `app/Http/Resources` | Standardize API JSON responses |

## External Integrations

| Integration | Service | Provider | Purpose |
|---|---|---|---|
| Geocoding | `GeocodingService` | Nominatim | Convert location queries into geographic coordinates |
| Weather | `WeatherService` | Open-Meteo | Retrieve weather information for shipment locations |

External API requests should handle connection failures, timeouts, and unsuccessful responses.

## Key Flows

**Add tracking event**

`POST /api/shipments/{id}/tracking` → `StoreTrackingEventRequest` → `ShipmentPolicy::addTracking` → `TrackingService::addEvent`.

The service performs a database transaction, locks the shipment row, validates the status transition and event time, inserts the tracking event, updates the shipment status, applies ETA calculations, and records audit logs and notifications.

**Delay calculation**

`EtaService::assessShipment` evaluates whether a shipment is delayed by comparing its actual arrival time or estimated arrival time against the expected arrival time. Delay severity is determined using configured thresholds.

**Authorization**

Authorization uses multiple checks:
1. Route middleware checks authentication and user roles.
2. Policies authorize access to individual records.
3. `Shipment::visibleTo($user)` restricts shipment queries according to user ownership and role.

These checks help prevent customers from accessing shipments belonging to other customers.
