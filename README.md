# CargoTrace — Global Shipment Visibility & Tracking Platform

## 1. Project Overview

CargoTrace is a web-based shipment visibility and tracking platform developed for logistics companies and their customers.

The system addresses problems such as scattered shipment information, limited visibility of shipment progress, difficulty monitoring delivery delays, and the need for centralized operational information.

CargoTrace provides shipment management, tracking history, delivery status monitoring, location visualization, and exception management through a centralized application.

## 2. Project Features

The project provides the following features:

- **Shipment Management:** Create, view, and manage shipment information.
- **Shipment Lifecycle:** Manage shipment status transitions from CREATED, BOOKED, PICKED_UP, IN_TRANSIT, to DELIVERED.
- **Tracking Timeline:** Record and display historical tracking events.
- **ETA and Delay Monitoring:** Monitor estimated arrival information and delivery delays.
- **Exception Management:** Record and manage shipment exceptions.
- **Map Visualization:** Display shipment locations and tracking points on a map.
- **External API Integration:** Integrate external services for supporting location or weather information.
- **Dashboard:** Display shipment and operational information.
- **Search and Filtering:** Help users find shipment information.
- **Notifications and Audit Logs:** Support relevant notifications and records of important changes.
- **REST API:** Provide API endpoints for application operations.

## 3. User Roles and Permissions

| Role | Responsibilities |
|---|---|
| Administrator | Manage users and configuration, manage carriers and locations, and view all shipments, dashboard, and audit logs. |
| Operator | Create and update shipments, add tracking events, manage exceptions, and view operational shipments. |
| Customer | View their own shipments, shipment status, ETA, tracking timeline, map, relevant notifications, and exceptions. |

All protected pages, routes, and API endpoints must enforce authorization on the server side.

## 4. Technology Stack

The project uses the following technologies:

- Backend: PHP and Laravel 12
- Frontend: Blade Templates and Tailwind CSS
- Database: MySQL
- ORM: Laravel Eloquent
- Authentication and API: Laravel Sanctum
- External Requests: Laravel HTTP Client
- Map: Leaflet.js and OpenStreetMap
- Testing: PHPUnit
- API Testing: Postman
- Version Control: Git and GitHub
- Deployment: Railway

## 5. Installation and Setup

### Requirements

- PHP 8.2 or a compatible version required by the project dependencies
- Composer
- MySQL
- Git

### Clone the Repository

```bash
git clone https://github.com/tiara250180041/cargotrace.git
cd cargotrace
```

### Install Dependencies

```bash
composer install
```

### Configure Environment

For Windows Command Prompt:

```bash
copy .env.example .env
```

Create a MySQL database named `cargotrace` and configure the database connection in the `.env` file.

Generate the application key:

```bash
php artisan key:generate
```

### Run Database Migrations and Seeders

```bash
php artisan migrate --seed
```

### Start the Application

```bash
php artisan serve
```

Open the application in your browser:

`http://127.0.0.1:8000`

For detailed Windows setup instructions, see [PANDUAN_MENJALANKAN_WINDOWS.md](PANDUAN_MENJALANKAN_WINDOWS.md).

## 6. Demo Accounts

The following seeded accounts are available for local demonstration:

| Role | Email | Password |
|---|---|---|
| Administrator | admin@cargotrace.test | password |
| Operator | operator@cargotrace.test | password |
| Customer | customer@cargotrace.test | password |

These accounts are intended for local demonstration and testing.

## 7. Testing

Run the automated test suite using:

```bash
php artisan test
```

The project includes automated tests for application functionality, API behavior, authentication, validation, and authorization.

Test documentation and evidence are available in [docs/TEST_EVIDENCE.md](docs/TEST_EVIDENCE.md).

## 8. Deployment

CargoTrace is deployed using Railway.

**Live Application:**

https://cargotrace-production-91013eb6.up.railway.app

Deployment configuration and instructions are documented in [docs/DEPLOY.md](docs/DEPLOY.md).

## 9. API Documentation

The Postman collection is provided in the [postman](postman/) directory.

The API supports application operations related to authentication, shipments, tracking, exceptions, and supporting resources.

## 10. Technical Documentation

The following technical documents are provided in the repository:

- [ERD and Data Model](docs/ERD.md)
- [System Architecture](docs/ARCHITECTURE.md)
- [Test Evidence](docs/TEST_EVIDENCE.md)
- [Deployment Documentation](docs/DEPLOY.md)
- [Known Limitations and Future Work](docs/LIMITATIONS.md)
- [Source Code Attribution](docs/ATTRIBUTION.md)
- [Requirements Checklist](docs/REQUIREMENTS_CHECKLIST.md)

## 11. Security

The application applies security practices including:

- Password hashing.
- Authentication and authorization.
- Server-side request validation.
- Protection of environment configuration and API keys.
- Access restrictions based on user roles.

Sensitive environment files and private credentials must not be committed to the public repository.

## 12. Project Purpose

CargoTrace was developed as a Web Programming 2 final project to demonstrate the development of a shipment visibility and tracking platform using Laravel, MySQL, REST API, external service integration, software testing, and deployment.
