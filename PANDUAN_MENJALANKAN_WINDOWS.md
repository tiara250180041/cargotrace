# CargoTrace — Global Shipment Visibility & Tracking Platform

## 1. Project Overview

CargoTrace is a web-based shipment visibility and logistics management platform developed as a Web Programming 2 final project.

The application provides a centralized platform for managing shipments, monitoring delivery progress, viewing tracking events, and handling logistics exceptions. It supports three user roles: Administrator, Logistics Operator, and Customer.

## 2. Problem Statement

Shipment and logistics management can become challenging when shipment information, delivery progress, and exception reports are not organized in one centralized system.

Customers need a convenient way to monitor their shipment status and estimated arrival time. Meanwhile, logistics operators need tools to manage shipment activities, update tracking information, and handle delivery exceptions. Administrators also need an overview of shipment operations, users, carriers, and locations.

CargoTrace was developed to address these needs through an integrated web application that provides shipment management, tracking timelines, ETA monitoring, map visualization, and operational dashboards.

## 3. User Roles and Permissions

CargoTrace provides three main user roles:

### Administrator
- Manage users and application configuration.
- Manage carriers and locations.
- View all shipments and dashboard statistics.
- Access audit log information.

### Logistics Operator
- Create and update shipment information.
- Add shipment tracking events.
- Manage shipment exceptions.
- View operational shipments.

### Customer
- View their own shipments.
- Monitor shipment status and estimated arrival time (ETA).
- View shipment tracking timelines and route maps.
- View relevant notifications and shipment exceptions.

Access to application features is controlled according to user roles and authorization rules.

## 4. Main Features

### Shipment Management
Manage shipment information, including shipment numbers, customers, carriers, origins, destinations, cargo details, and delivery schedules.

### Shipment Tracking
Display shipment status and historical tracking events in a chronological timeline.

### Shipment Lifecycle
Manage shipment progress through defined statuses:

`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`

Shipment status transitions are subject to application business rules and validation.

### ETA and Delay Monitoring
Display estimated arrival information and identify shipments that experience delivery delays.

### Exception Management
Report, monitor, and manage shipment-related exceptions.

### Map Visualization
Display shipment routes and location information through map visualization.

### Dashboard and Reports
Present shipment statistics, operational information, charts, and report data.

### Notifications
Display notifications related to shipment activities and relevant updates.

### External Integrations
Provide supporting information through external services, including:
- Weather information.
- Currency exchange information.
- Geocoding and location search.

### REST API
Provide API endpoints for authentication, shipment management, tracking, exceptions, reference data, dashboard, and external integrations.

## 5. Technology Stack

| Technology | Version / Description |
|---|---|
| PHP | 8.2 or newer |
| Laravel | 12 |
| Laravel Sanctum | 4 |
| MySQL | 8 |
| Composer | PHP dependency management |
| PHPUnit | 11 |
| Blade | Laravel templating |
| JavaScript | Client-side functionality |
| CSS | Application styling |

## 6. System Requirements

Before installing CargoTrace, make sure the following requirements are available:

- PHP 8.2 or newer.
- Composer.
- MySQL 8.
- Git.
- Internet connection.

For Windows users, XAMPP or Laragon can be used to provide PHP and MySQL.

## 7. Installation Guide

### Step 1 — Clone the Repository

```bash
git clone https://github.com/tiara250180041/cargotrace.git
cd cargotrace
```

Make sure the terminal is opened inside the project directory containing `artisan` and `composer.json`.

### Step 2 — Install Dependencies

```bash
composer install
```

### Step 3 — Configure Environment

For Windows:

```bash
copy .env.example .env
```

For Linux or macOS:

```bash
cp .env.example .env
```

### Step 4 — Create the Database

Start MySQL and create a database named:

```text
cargotrace
```

Configure the database connection in the `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Adjust the database username and password according to your local MySQL configuration.

### Step 5 — Generate Application Key

```bash
php artisan key:generate
```

### Step 6 — Run Migrations and Seeders

```bash
php artisan migrate --seed
```

This command creates the database tables and loads the available demo data.

### Step 7 — Start the Development Server

```bash
php artisan serve
```

Open the application in your browser:

http://127.0.0.1:8000

## 8. Demo Accounts

The application provides the following demo accounts:

All demo accounts use the password:

`password`

| Role | Email |
|---|---|
| Administrator | admin@cargotrace.test |
| Logistics Operator | operator@cargotrace.test |
| Customer | customer@cargotrace.test |

These accounts are intended for application demonstration and testing.

## 9. Automated Testing

CargoTrace includes automated tests using PHPUnit and Laravel's testing framework.

Run the test suite with:

```bash
php artisan test
```

The test files are located in:

```text
tests/
```

Feature test coverage includes:
- Authentication and API access.
- Shipment management.
- Tracking events.
- Shipment exceptions.
- ETA and shipment rules.
- Security-related behavior.
- Dashboard and web functionality.
- External API integrations.
- Weather and currency functionality.

Test results should be verified by running the test suite in the configured development environment.

## 10. API Documentation and Postman

A Postman collection is provided in the `postman` directory.

The collection contains API requests for:

- Authentication and user access.
- Shipment listing and management.
- Shipment tracking.
- Exception management.
- Carrier and location reference data.
- Dashboard and notifications.
- Map and geocoding services.
- Weather information.
- Currency conversion.

Before sending requests, configure the `base_url` variable in Postman.

For local testing:

```text
http://localhost:8000
```

For deployed application testing, use the live application URL if the corresponding API endpoint is available.

## 11. Deployment

CargoTrace is deployed using Railway.

**Live Application:**

https://cargotrace-production-91013eb6.up.railway.app

The application can be accessed through the deployment URL using the available demo accounts.

Additional deployment information is provided in:

`docs/DEPLOY.md`

## 12. Project Documentation

Additional technical documentation is available in the `docs` directory.

| Document | Description |
|---|---|
| `ARCHITECTURE.md` | Application architecture |
| `ERD.md` | Entity Relationship Diagram |
| `DEPLOY.md` | Deployment instructions |
| `TEST_EVIDENCE.md` | Testing evidence |
| `REQUIREMENTS_CHECKLIST.md` | Project requirements checklist |
| `LIMITATIONS.md` | Known limitations and future improvements |
| `ATTRIBUTION.md` | External libraries, templates, and code attribution |

The Postman collection is available separately in the `postman` directory.

## 13. Security

Security considerations implemented in the application include authentication, role-based access control, server-side authorization, and request validation.

Sensitive application configuration should be stored in environment variables.

The `.env` file and private API credentials must not be committed to the public repository.

## 14. Limitations and Future Improvements

CargoTrace is an academic shipment visibility and logistics management project.

The application uses recorded shipment tracking events and available location information to display shipment progress. It does not represent a physical GPS tracking device or a live integration with real shipping carriers.

Future improvements may include:
- Integration with real carrier tracking services.
- Physical GPS tracking integration.
- More advanced notification services.
- Additional shipment analytics.
- Further improvements to API integrations.

For additional information, see `docs/LIMITATIONS.md`.

## 15. Project Purpose

CargoTrace was developed as a Web Programming 2 final project to demonstrate the implementation of a Laravel-based web application, database management, REST API development, authentication and authorization, shipment tracking, external API integration, automated testing, and application deployment.
