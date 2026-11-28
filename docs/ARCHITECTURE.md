# Architecture

```mermaid
flowchart LR
    B[Browser<br/>Blade + Tailwind + Fetch] --> R[Routes + Middleware<br/>auth, role, throttle, CSRF]
    API[API client<br/>Postman / Sanctum token] --> R
    R --> C[Controllers<br/>Web + Api: HTTP only]
    C --> FR[Form Requests<br/>validation]
    C --> P[Policies<br/>authorization]
    C --> SVC
    subgraph SVC[Service layer]
      SS[ShipmentService]
      TS[TrackingService]
      ES[EtaService]
      XS[ExceptionService]
      DS[DashboardService]
      NS[NotificationService / AuditLogger]
    end
    SVC --> M[Eloquent models]
    M --> DB[(MySQL)]
    SVC --> G[GeocodingService] --> N1[Nominatim API]
    SVC --> W[WeatherService] --> N2[Open-Meteo API]
```

## Layers

| Layer | Location | Responsibility |
|---|---|---|
| Routes / middleware | `routes/`, `app/Http/Middleware` | URL map, authentication, role check, rate limiting |
| Controllers | `app/Http/Controllers/{Web,Api}` | Receive request, authorize, call a service, return view/JSON |
| Form Requests | `app/Http/Requests` | Input validation (shared by web and API) |
| Policies | `app/Policies` | Record-level authorization (ownership, terminal shipments) |
| Services | `app/Services` | Business rules and DB transactions |
| Enums | `app/Enums` | State machines (`ShipmentStatus`, `ExceptionStatus`) and fixed value sets |
| Models | `app/Models` | Relationships, casts, scopes (`visibleTo`, `filter`) |
| Resources | `app/Http/Resources` | JSON shape of the API |

## Key flows

**Add tracking event** — `POST /api/shipments/{id}/tracking` → `StoreTrackingEventRequest` (format) → `ShipmentPolicy::addTracking`
→ `TrackingService::addEvent` (transaction + row lock → validate transition → validate time order → insert event →
update shipment → `EtaService::apply` → audit log → notifications).

**Delay calculation** — `EtaService::assessShipment`: delivered → compare *actual* vs expected; otherwise compare
*ETA* (or *now* if the ETA has already passed) vs expected; severity by configured thresholds.

**Authorization** — three independent checks: (1) route middleware `role:`; (2) policy per record (`Gate::authorize`);
(3) query scope `Shipment::visibleTo($user)` on every list so customers can never fetch other customers' rows.
