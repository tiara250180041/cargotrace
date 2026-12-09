
# Test Evidence

## 1. Automated Test Summary

The project was tested using Laravel's automated test suite.

| Item | Result |
|---|---|
| Test command | `php artisan test` |
| Framework | Laravel 12 |
| PHP version | PHP 8.3 |
| Database for tests | In-memory SQLite |
| Tests passed | 145 |
| Assertions passed | 1,994 |
| Duration | 2.90 seconds |
| Overall result | PASS |

**Test result: 145 passed (1,994 assertions).**

## 2. Manual HTTP Verification

The following manual HTTP checks are recorded as verified on a freshly seeded database:

- Web login works.
- All application pages return HTTP 200 for the administrator account.
- REST API responses include HTTP 200, 401, 404, and 422 using the documented JSON format.
- The Docker container entrypoint (`docker/entrypoint.sh`) runs migrations, seeds the database once, and starts the application.

## 3. Automated Test Details

The following output records the automated test results.

```text
PASS  Tests\Unit\EtaServiceTest
  ✓ eta equal to expected is on time
  ✓ early arrival is on time
  ✓ severity boundaries with data set "1 minute late => l o w"
  ✓ severity boundaries with data set "exactly 6h => l o w"
  ✓ severity boundaries with data set "6h 1m => m e d i u m"
  ✓ severity boundaries with data set "exactly 24h => m e d i u m"
  ✓ severity boundaries with data set "24h 1m => h i g h"
  ✓ severity boundaries with data set "3 days => h i g h"
  ✓ group threshold is configurable
  ✓ grace period ignores small delays
  ✓ reason explains the values used
  ✓ format duration

PASS  Tests\Unit\ShipmentStatusTest
  ✓ valid happy path transitions
  ✓ invalid transitions are rejected with data set "skip booking"
  ✓ invalid transitions are rejected with data set "skip to delivered"
  ✓ invalid transitions are rejected with data set "backwards"
  ✓ invalid transitions are rejected with data set "delivered back to created"
  ✓ invalid transitions are rejected with data set "delivered to in transit"
  ✓ invalid transitions are rejected with data set "cancel after pickup"
  ✓ invalid transitions are rejected with data set "cancelled reopened"
  ✓ terminal statuses
  ✓ exception status flow

PASS  Tests\Feature\AuthApiTest
  ✓ register creates a customer and returns a token
  ✓ register cannot choose the admin role
  ✓ register validation errors return 422
  ✓ login with valid credentials returns a token
  ✓ login with invalid credentials returns 401
  ✓ disabled user cannot login
  ✓ protected endpoints require authentication
  ✓ token grants access and logout revokes it

PASS  Tests\Feature\CurrencyAndCountryWeatherTest
  ✓ converts rupiah to dollar and gives the inverse rate
  ✓ converts dollar to rupiah
  ✓ same currency needs no external call
  ✓ currency validation and auth
  ✓ currency server error returns 503 without details
  ✓ currency timeout returns 503
  ✓ currency empty rate returns 503
  ✓ location weather success
  ✓ location weather failure and unknown location
  ✓ weather and fx page lists every country
  ✓ countries dataset is consistent
  ✓ bulk country weather uses one request and maps results by country
  ✓ bulk country weather validation and failure
  ✓ rates for every country
  ✓ tools page requires login

PASS  Tests\Feature\DashboardAndWebTest
  ✓ dashboard api reflects database content
  ✓ dashboard is scoped for customers
  ✓ guests are redirected to login
  ✓ web login and logout
  ✓ web register creates customer
  ✓ customer sees only own shipments in web
  ✓ admin only pages are forbidden for operators and customers
  ✓ customer cannot post web tracking or exception
  ✓ admin cannot demote self and role change works for others
  ✓ seeded demo data renders all pages for each role
  ✓ csv export and tracking lookup
  ✓ demo data is consistent
  ✓ web route names are not shadowed by api routes

PASS  Tests\Feature\EtaShipmentTest
  ✓ in transit with late eta is delayed
  ✓ in transit without eta and before expected is on time
  ✓ overdue shipment becomes delayed as time passes
  ✓ delivered is judged by actual arrival
  ✓ cancelled shipments are never delayed

PASS  Tests\Feature\ExceptionApiTest
  ✓ operator can report an exception
  ✓ exception validation
  ✓ status flow and resolution time
  ✓ customer can read own exceptions but not change them

PASS  Tests\Feature\ExternalApiTest
  ✓ geocoding success
  ✓ geocoding empty result is handled
  ✓ geocoding server error returns 503 without leaking details
  ✓ geocoding timeout returns 503
  ✓ geocoding is staff only and validated
  ✓ weather success uses latest position and is cached
  ✓ weather failure and empty data
  ✓ weather respects shipment ownership
  ✓ location without position returns message

PASS  Tests\Feature\SecurityTest
  ✓ passwords are hashed
  ✓ user password and token are hidden in json
  ✓ mass assignment cannot set protected user fields
  ✓ mass assignment cannot set protected shipment fields
  ✓ xss payload is escaped on the web page
  ✓ api errors never contain stack traces
  ✓ seed if empty command seeds once

PASS  Tests\Feature\ShipmentApiTest
  ✓ operator can create a shipment
  ✓ validation errors return 422
  ✓ arrival must be after departure and locations must differ
  ✓ customer cannot create a shipment
  ✓ client cannot forge protected fields
  ✓ customer only sees own shipments
  ✓ staff sees all shipments with pagination
  ✓ search filter and sort
  ✓ search is safe against sql injection
  ✓ show includes delay reason
  ✓ operator can update but status is not editable
  ✓ updating eta recalculates delay
  ✓ operator cannot update a delivered shipment but admin can
  ✓ only admin can delete
  ✓ unknown shipment returns clean 404 json
  ✓ carriers and locations permissions

PASS  Tests\Feature\TrackingApiTest
  ✓ valid transition updates status and writes event
  ✓ invalid status transition is rejected
  ✓ unknown status value is rejected
  ✓ terminal status cannot be changed
  ✓ full lifecycle keeps history and timeline is chronological
  ✓ event time cannot go back before latest event
  ✓ event time cannot be in the future
  ✓ coordinates are validated
  ✓ late delivery marks shipment delayed with severity
  ✓ customer cannot add events or see other timelines
  ✓ email notification is sent only when enabled

Tests:    145 passed (1994 assertions)
Duration: 2.90s
```

## 4. Test Coverage Summary

The automated tests cover the following application areas:

- Authentication and API access control.
- Shipment creation, updates, validation, filtering, and authorization.
- Shipment status transitions and terminal statuses.
- Tracking event history and chronological timelines.
- ETA calculations, delay duration, and severity thresholds.
- Shipment exception reporting and resolution.
- Dashboard and web page behavior.
- External API success, timeout, and failure handling.
- Currency conversion and country weather features.
- Security, password hashing, mass-assignment protection, and XSS handling.
- Notifications and audit-related application behavior.

## 5. How to Run the Tests

Run the following command from the project root directory:

```bash
php artisan test
```

The test suite uses the configured testing environment and in-memory SQLite database.

## 6. Conclusion

Based on the recorded automated test output, the CargoTrace application passed 145 tests with 1,994 assertions in 2.90 seconds.

The test suite covers the main application functionality, including authentication, shipment management, tracking, ETA and delay calculations, exceptions, dashboard behavior, external integrations, and security.
