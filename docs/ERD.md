## 9. Database Design

The database design describes the main entities, their attributes, and the relationships used by CargoTrace.

### Entity Relationship Diagram (ERD)

The following diagram illustrates the database entities and their relationships in CargoTrace.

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
    shipments ||--o{ payments : "shipment_id (1:N)"
    users ||--o{ payments : "user_id (1:N)"

    users {
        bigint id PK
        string email UK
        string role
        boolean is_active
    }

    carriers {
        bigint id PK
        string code UK
    }

    locations {
        bigint id PK
        decimal latitude
        decimal longitude
    }

    shipments {
        bigint id PK
        string shipment_number UK
        string current_status
        datetime expected_arrival_at
        datetime estimated_arrival_at
        datetime actual_arrival_at
        boolean is_delayed
        int delay_minutes
        string delay_severity
        datetime deleted_at
    }

    tracking_events {
        bigint id PK
        string status
        datetime occurred_at
        decimal latitude
        decimal longitude
        boolean is_exception
    }

    shipment_exceptions {
        bigint id PK
        string type
        string severity
        string status
        datetime detected_at
        datetime resolved_at
    }

    shipment_items {
        bigint id PK
    }

    notifications {
        bigint id PK
        timestamp read_at
    }

    audit_logs {
        bigint id PK
        string action
        json old_values
        json new_values
    }

    payments {
        bigint id PK
        bigint shipment_id FK
        bigint user_id FK
    }