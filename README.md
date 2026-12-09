# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a web-based shipment visibility and tracking platform developed for logistics companies and their customers. It centralizes shipment information, tracking progress, delivery estimates, operational exceptions, and location visualization in one application.

## Table of Contents

- [Project Overview](#project-overview)
- [Project Preview](#project-preview)
- [Key Features](#key-features)
- [User Roles and Permissions](#user-roles-and-permissions)
- [Technology Stack](#technology-stack)
- [System Requirements](#system-requirements)
- [Installation and Setup](#installation-and-setup)
- [Demo Accounts](#demo-accounts)
- [Database Design](#database-design)
- [Testing](#testing)
- [Deployment](#deployment)
- [API Documentation](#api-documentation)
- [Technical Documentation](#technical-documentation)
- [Security](#security)
- [Project Purpose](#project-purpose)

## 1. Project Overview

CargoTrace addresses common logistics challenges such as scattered shipment information, limited visibility of shipment progress, difficulty monitoring delivery delays, and the need for centralized operational information.

The platform provides shipment management, tracking history, delivery status monitoring, location visualization, ETA assessment, and exception management through a centralized application.

## 2. Project Preview

This section presents screenshots of the actual CargoTrace application.

Add your own screenshots to `docs/screenshots/` using the filenames shown below. The images will appear here after those files are added to the repository.

### Dashboard

![CargoTrace Dashboard](docs/screenshots/dashboard.png)

### Shipment Management

![CargoTrace Shipment Management](docs/screenshots/shipments.png)

### Shipment Tracking and Map

![CargoTrace Shipment Tracking and Map](docs/screenshots/tracking-map.png)

## 3. Key Features

- **Shipment Management:** Create, view, update, and manage shipment information.
- **Shipment Lifecycle:** Manage shipment status transitions from `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, to `DELIVERED`.
- **Tracking Timeline:** Record and display historical tracking events.
- **ETA and Delay Monitoring:** Monitor estimated arrival information, delay duration, and delay severity.
- **Exception Management:** Report, investigate, and resolve shipment exceptions.
- **Map Visualization:** Display shipment routes, locations, and tracking points using interactive maps.
- **Transport Modes:** Support air, sea, and land transportation.
- **External API Integration:** Provide geocoding, weather, currency exchange, and news information.
- **Dashboard:** Display shipment statistics and operational information.
- **Search and Filtering:** Search shipments using relevant fields and filters.
- **Notifications and Audit Logs:** Provide in-app notifications and records of important application changes.
- **REST API:** Provide API endpoints for application operations.
- **Role-Based Access:** Provide separate permissions for administrators, operators, and customers.

## 4. User Roles and Permissions

| Role | Responsibilities |
|---|---|
| Administrator | Manage users, carriers, locations, configuration, shipments, dashboard, and audit logs. |
| Operator | Create and update shipments, add tracking events, manage exceptions, and view operational shipments. |
| Customer | View their own shipments, shipment status, ETA, tracking timeline, map, notifications, and exceptions. |

Protected pages, routes, and API endpoints enforce authorization on the server side.

## 5. Technology Stack

| Component | Technology |
|---|---|
| Backend | PHP, Laravel 12 |
| Frontend | Blade Templates, Tailwind CSS, JavaScript |
| Database | MySQL |
| ORM | Laravel Eloquent |
| Authentication and API | Laravel Sanctum |
| External Requests | Laravel HTTP Client |
| Maps | Leaflet.js, OpenStreetMap |
| Charts | Chart.js |
| Testing | PHPUnit |
| API Testing | Postman |
| Version Control | Git and GitHub |
| Deployment | Railway |

## 6. System Requirements

- PHP 8.2 or a version compatible with the project's Composer dependencies
- Composer
- MySQL
- Git
- Node.js and npm (if frontend assets need to be installed or compiled)

Refer to `composer.json` and `package.json` for the dependency versions configured by the project.

## 7. Installation and Setup

### 7.1 Clone the Repository

```bash
git clone https://github.com/tiara250180041/cargotrace.git
cd cargotrace
```

### 7.2 Install PHP Dependencies

```bash
composer install
```

### 7.3 Configure the Environment

For Windows Command Prompt:

```bat
copy .env.example .env
```

Create a MySQL database named `cargotrace`, then configure the database connection in the `.env` file.

Generate the application key:

```bash
php artisan key:generate
```

### 7.4 Run Database Migrations and Seeders

```bash
php artisan migrate --seed
```

### 7.5 Install and Build Frontend Assets (if required)

```bash
npm install
npm run build
```

### 7.6 Start the Application

```bash
php artisan serve
```

Open the application in your browser:

<http://127.0.0.1:8000>

For detailed Windows setup instructions, see [PANDUAN_MENJALANKAN_WINDOWS.md](PANDUAN_MENJALANKAN_WINDOWS.md).

## 8. Demo Accounts

The following seeded accounts are available for local demonstration:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@cargotrace.test` | `password` |
| Operator | `operator@cargotrace.test` | `password` |
| Customer | `customer@cargotrace.test` | `password` |

These accounts are intended for local demonstration and testing only. Do not use these credentials for production accounts.

## 9. Database Design

The database design describes the main entities, their attributes, and the relationships used by CargoTrace.

### Entity Relationship Diagram (ERD)


```mermaid
erDiagram
    users ||--o{ shipments : customer_id
    users ||--o{ shipments : created_by
    carriers ||--o{ shipments : carrier_id
    locations ||--o{ shipments : origin_id
    locations ||--o{ shipments : destination_id
    shipments ||--|{ shipment_items : has_many
    shipments ||--o{ tracking_events : history
    shipments ||--o{ shipment_exceptions : has_many
    locations ||--o{ tracking_events : optional_location
    users ||--o{ tracking_events : author
    users ||--o{ notifications : has_many
    shipments ||--o{ notifications : optional
    users ||--o{ audit_logs : actor
    shipments ||--o{ payments : has_many
    users ||--o{ payments : has_many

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
```


For the written database relationships and table structures, see [ERD and Data Dictionary](docs/ERD.md).

## 10. Testing

Run the automated test suite using:

```bash
php artisan test
```

The recorded test evidence reports:

- **145 tests passed**
- **1,994 assertions passed**
- **2.90 seconds execution time**

The automated tests cover authentication, shipment management, tracking, ETA and delay calculations, exceptions, dashboard behavior, external integrations, and security.

Detailed results are available in [docs/TEST_EVIDENCE.md](docs/TEST_EVIDENCE.md).

## 11. Deployment

CargoTrace is deployed using Railway.

**Live Application:**  
<https://cargotrace-production-91013eb6.up.railway.app>

Deployment configuration and instructions are documented in [docs/DEPLOY.md](docs/DEPLOY.md).

## 12. API Documentation

The Postman collection is provided in the `postman/` directory.

The REST API supports operations related to:

- Authentication
- Shipment management
- Tracking events
- Shipment exceptions
- Carriers and locations
- Dashboard and supporting integrations

Import the Postman collection into Postman to explore and test the available endpoints.

## 13. Technical Documentation

The following technical documents are included in the repository:

| Document | Description |
|---|---|
| [ERD and Data Dictionary](docs/ERD.md) | Database relationships and table structures |
| [System Architecture](docs/ARCHITECTURE.md) | Application layers and system workflows |
| [Test Evidence](docs/TEST_EVIDENCE.md) | Automated testing results |
| [Deployment Documentation](docs/DEPLOY.md) | Deployment configuration and instructions |
| [Known Limitations and Future Work](docs/LIMITATIONS.md) | Current limitations and possible improvements |
| [Source Code Attribution](docs/ATTRIBUTION.md) | External resources and source attribution |
| [Requirements Checklist](docs/REQUIREMENTS_CHECKLIST.md) | Mapping of project requirements to implementation |

## 14. Security

The application applies security practices including:

- Password hashing.
- Authentication and authorization.
- Server-side request validation.
- Role-based access restrictions.
- Mass-assignment protection.
- Protection against common web security risks.
- Environment configuration and secret management through `.env`.

Sensitive environment files and private credentials must not be committed to the public repository.

## 15. Project Purpose

CargoTrace was developed as a Web Programming 2 final project to demonstrate the development of a shipment visibility and tracking platform using Laravel, MySQL, REST API, external service integration, software testing, and deployment.
