# ERD & Data Dictionary

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (1:N)"
    users ||--o{ shipments : "created_by (1:N)"
    carriers ||--o{ shipments : "carrier_id (1:N)"
    locations ||--o{ shipments : "origin_id (1:N)"
    locations ||--o{ shipments : "destination_id (1:N)"
    shipments ||--|{ shipment_items : "has many"
    shipments ||--o{ tracking_events : "has many (history)"
    shipments ||--o{ shipment_exceptions : "has many"
    locations ||--o{ tracking_events : "location_id (optional)"
    users ||--o{ tracking_events : "user_id (author)"
    users ||--o{ notifications : "has many"
    shipments ||--o{ notifications : "optional"
    users ||--o{ audit_logs : "actor"

    users { bigint id PK
            string email UK
            string role "admin|operator|customer"
            boolean is_active }
    carriers { bigint id PK
               string code UK }
    locations { bigint id PK
                decimal latitude
                decimal longitude }
    shipments { bigint id PK
                string shipment_number UK
                string current_status
                datetime expected_arrival_at
                datetime estimated_arrival_at
                datetime actual_arrival_at
                boolean is_delayed
                int delay_minutes
                string delay_severity
                datetime deleted_at "soft delete" }
    tracking_events { bigint id PK
                      string status
                      datetime occurred_at
                      decimal latitude
                      decimal longitude
                      boolean is_exception }
    shipment_exceptions { bigint id PK
                          string type
                          string severity
                          string status
                          datetime detected_at
                          datetime resolved_at }
    shipment_items { bigint id PK }
    notifications { bigint id PK
                    timestamp read_at }
    audit_logs { bigint id PK
                 string action
                 json old_values
                 json new_values }
```

## Design decisions

* **User → Shipment is 1:N** (`customer_id`): a customer owns many shipments; a shipment has exactly one customer. A second
  1:N (`created_by`) records the operator who created it.
* **Shipment → TrackingEvent is 1:N and append-only.** History is never overwritten; `current_status` on `shipments` is a
  denormalised copy of the latest status so lists can be filtered/sorted without joins.
* **Delay columns are denormalised** (`is_delayed`, `delay_minutes`, `delay_severity`) and recomputed by `EtaService` on every
  relevant change and by the hourly `shipments:refresh-delays` command, so the dashboard and filters stay in SQL.
* **Soft delete only on `shipments`** (history/audit must survive). Foreign keys to users/carriers/locations use
  `RESTRICT`, so referenced master data cannot be deleted by accident.
* **Indexes:** `shipments(current_status)`, `(is_delayed)`, `(expected_arrival_at)`, `(customer_id, current_status)`;
  `tracking_events(shipment_id, occurred_at)`; `shipment_exceptions(status)`, `(shipment_id, status)`;
  `notifications(user_id, read_at)`; `audit_logs(entity_type, entity_id)`.
* **Unique constraints:** `users.email`, `carriers.code`, `shipments.shipment_number`, `shipments.reference_number`,
  `locations(name, city, country)`.
* Roles are a string column validated by a PHP enum (3 fixed roles; a roles table would be over-engineering).

## Data dictionary

### users
`id`, `name`, `email` (unique), `password` (bcrypt), `role` (`admin|operator|customer`), `company`, `is_active`, `email_verified_at`, `remember_token`, timestamps.

### carriers
`id`, `name`, `code` (unique), `contact_email`, `is_active`, timestamps.

### locations
`id`, `name`, `city`, `country`, `type` (`PORT|AIRPORT|WAREHOUSE|CITY`), `latitude` (±90), `longitude` (±180), timestamps. Unique (`name`,`city`,`country`).

### shipments
`id`, `shipment_number` (unique, `CT-NNNNNN`, maks. 15 karakter), `reference_number` (unique, nullable), `customer_id`, `carrier_id`, `origin_id`, `destination_id`, `created_by`,
`cargo_type`, `weight_kg`, `volume_cbm`, `expected_departure_at`, `expected_arrival_at`, `estimated_arrival_at` (current ETA), `actual_arrival_at`,
`current_status`, `is_delayed`, `delay_minutes`, `delay_severity`, timestamps, `deleted_at`.

### shipment_items
`id`, `shipment_id` (cascade), `description`, `quantity`, `weight_kg`, timestamps.

### tracking_events
`id`, `shipment_id`, `location_id` (nullable), `user_id` (nullable), `event_type` (`STATUS_CHANGE|LOCATION_UPDATE|EXCEPTION`), `status`, `occurred_at`, `latitude`, `longitude`, `description`, `is_exception`, timestamps.

### shipment_exceptions
`id`, `shipment_id`, `type`, `severity` (`LOW|MEDIUM|HIGH`), `status` (`OPEN|INVESTIGATING|RESOLVED`), `description`, `resolution_note`, `detected_at`, `resolved_at`, `reported_by`, `resolved_by`, timestamps.

### notifications
`id`, `user_id`, `shipment_id` (nullable), `type`, `title`, `message`, `read_at`, timestamps.

### audit_logs
`id`, `user_id` (nullable), `action`, `entity_type`, `entity_id`, `old_values` (json), `new_values` (json), `ip_address`, `created_at`.

### personal_access_tokens
Laravel Sanctum token table.
