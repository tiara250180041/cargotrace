# Test evidence

Command: `php artisan test` (PHP 8.3, Laravel 12, in-memory SQLite). Result: **Tests:    145 passed (1994 assertions)**

Also verified manually over HTTP on a freshly seeded database: web login, every page returns 200 for the admin account,
the REST API returns 200/401/404/422 in the documented JSON format, and the container entrypoint
(`docker/entrypoint.sh`) migrates, seeds once and serves.

```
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
  ✓ valid happy path transitions                                         0.01s  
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
  ✓ register creates a customer and returns a token                      0.21s  
  ✓ register cannot choose the admin role                                0.02s  
  ✓ register validation errors return 422                                0.02s  
  ✓ login with valid credentials returns a token                         0.03s  
  ✓ login with invalid credentials returns 401                           0.02s  
  ✓ disabled user cannot login                                           0.02s  
  ✓ protected endpoints require authentication                           0.02s  
  ✓ token grants access and logout revokes it                            0.02s  

   PASS  Tests\Feature\CurrencyAndCountryWeatherTest
  ✓ converts rupiah to dollar and gives the inverse rate                 0.06s  
  ✓ converts dollar to rupiah                                            0.02s  
  ✓ same currency needs no external call                                 0.02s  
  ✓ currency validation and auth                                         0.02s  
  ✓ currency server error returns 503 without details                    0.02s  
  ✓ currency timeout returns 503                                         0.01s  
  ✓ currency empty rate returns 503                                      0.01s  
  ✓ location weather success                                             0.02s  
  ✓ location weather failure and unknown location                        0.02s  
  ✓ weather and fx page lists every country                              0.04s  
  ✓ countries dataset is consistent                                      0.01s  
  ✓ bulk country weather uses one request and maps results by country    0.01s  
  ✓ bulk country weather validation and failure                          0.01s  
  ✓ rates for every country                                              0.01s  
  ✓ tools page requires login                                            0.01s  

   PASS  Tests\Feature\DashboardAndWebTest
  ✓ dashboard api reflects database content                              0.05s  
  ✓ dashboard is scoped for customers                                    0.04s  
  ✓ guests are redirected to login                                       0.02s  
  ✓ web login and logout                                                 0.22s  
  ✓ web register creates customer                                        0.01s  
  ✓ customer sees only own shipments in web                              0.04s  
  ✓ admin only pages are forbidden for operators and customers           0.08s  
  ✓ customer cannot post web tracking or exception                       0.03s  
  ✓ admin cannot demote self and role change works for others            0.02s  
  ✓ seeded demo data renders all pages for each role                     0.22s  
  ✓ csv export and tracking lookup                                       0.11s  
  ✓ demo data is consistent                                              0.10s  
  ✓ web route names are not shadowed by api routes                       0.01s  

   PASS  Tests\Feature\EtaShipmentTest
  ✓ in transit with late eta is delayed                                  0.02s  
  ✓ in transit without eta and before expected is on time                0.01s  
  ✓ overdue shipment becomes delayed as time passes                      0.01s  
  ✓ delivered is judged by actual arrival                                0.01s  
  ✓ cancelled shipments are never delayed                                0.01s  

   PASS  Tests\Feature\ExceptionApiTest
  ✓ operator can report an exception                                     0.02s  
  ✓ exception validation                                                 0.02s  
  ✓ status flow and resolution time                                      0.02s  
  ✓ customer can read own exceptions but not change them                 0.02s  

   PASS  Tests\Feature\ExternalApiTest
  ✓ geocoding success                                                    0.01s  
  ✓ geocoding empty result is handled                                    0.01s  
  ✓ geocoding server error returns 503 without leaking details           0.01s  
  ✓ geocoding timeout returns 503                                        0.01s  
  ✓ geocoding is staff only and validated                                0.01s  
  ✓ weather success uses latest position and is cached                   0.02s  
  ✓ weather failure and empty data                                       0.02s  
  ✓ weather respects shipment ownership                                  0.02s  
  ✓ location without position returns message                            0.02s  

   PASS  Tests\Feature\SecurityTest
  ✓ passwords are hashed                                                 0.02s  
  ✓ user password and token are hidden in json                           0.01s  
  ✓ mass assignment cannot set protected user fields                     0.01s  
  ✓ mass assignment cannot set protected shipment fields                 0.01s  
  ✓ xss payload is escaped on the web page                               0.02s  
  ✓ api errors never contain stack traces                                0.01s  
  ✓ seed if empty command seeds once                                     0.10s  

   PASS  Tests\Feature\ShipmentApiTest
  ✓ operator can create a shipment                                       0.03s  
  ✓ validation errors return 422                                         0.01s  
  ✓ arrival must be after departure and locations must differ            0.02s  
  ✓ customer cannot create a shipment                                    0.02s  
  ✓ client cannot forge protected fields                                 0.02s  
  ✓ customer only sees own shipments                                     0.05s  
  ✓ staff sees all shipments with pagination                             0.08s  
  ✓ search filter and sort                                               0.07s  
  ✓ search is safe against sql injection                                 0.04s  
  ✓ show includes delay reason                                           0.04s  
  ✓ operator can update but status is not editable                       0.03s  
  ✓ updating eta recalculates delay                                      0.03s  
  ✓ operator cannot update a delivered shipment but admin can            0.03s  
  ✓ only admin can delete                                                0.03s  
  ✓ unknown shipment returns clean 404 json                              0.01s  
  ✓ carriers and locations permissions                                   0.03s  

   PASS  Tests\Feature\TrackingApiTest
  ✓ valid transition updates status and writes event                     0.03s  
  ✓ invalid status transition is rejected                                0.02s  
  ✓ unknown status value is rejected                                     0.03s  
  ✓ terminal status cannot be changed                                    0.02s  
  ✓ full lifecycle keeps history and timeline is chronological           0.04s  
  ✓ event time cannot go back before latest event                        0.03s  
  ✓ event time cannot be in the future                                   0.02s  
  ✓ coordinates are validated                                            0.02s  
  ✓ late delivery marks shipment delayed with severity                   0.02s  
  ✓ customer cannot add events or see other timelines                    0.02s  
  ✓ email notification is sent only when enabled                         0.03s  

  Tests:    145 passed (1994 assertions)
  Duration: 2.90s
```
