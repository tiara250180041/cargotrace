<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Synthetic but consistent demo data (documented in README -> "Demo data").
 *
 * Scenario (example "Group A"): container freight Southeast Asia -> Europe via Colombo and Suez.
 * Carrier names and companies are fictional. Re-running the seeder is safe on a fresh database
 * (use `php artisan migrate:fresh --seed`).
 */
class DemoSeeder extends Seeder
{
    /** Sea route waypoints between SEA origins and EU destinations (shared by all shipments). */
    private const WAYPOINTS = [
        ['Colombo Port', 'Colombo', 'Sri Lanka', 6.9500, 79.8500],
        ['Suez Canal (Port Said)', 'Port Said', 'Mesir', 31.2600, 32.3000],
        ['Piraeus Port', 'Piraeus', 'Yunani', 37.9400, 23.6400],
    ];

    public function run(): void
    {
        mt_srand(2026); // deterministic demo data

        // ---- Users (password for every demo account: "password") ----
        $admin = $this->user('Ayu Administrator', 'admin@cargotrace.test', UserRole::ADMIN);
        $operator = $this->user('Oka Operator', 'operator@cargotrace.test', UserRole::OPERATOR);
        $this->user('Olivia Operator', 'operator2@cargotrace.test', UserRole::OPERATOR);

        $customers = collect([
            ['Chandra Customer', 'customer@cargotrace.test', 'Nusantara Textiles'],
            ['Dewi Santoso', 'dewi@cargotrace.test', 'Borneo Furniture Co.'],
            ['Eko Prasetyo', 'eko@cargotrace.test', 'Java Coffee Traders'],
            ['Fiona Tan', 'fiona@cargotrace.test', 'Lion City Electronics'],
        ])->map(fn ($c) => $this->user($c[0], $c[1], UserRole::CUSTOMER, $c[2]));

        // ---- Carriers (fictional) ----
        $carriers = collect([
            ['OceanLink Freight', 'OCEAN', 'ops@oceanlink.example'],
            ['AsiaEuro Express', 'AEEX', 'desk@asiaeuro.example'],
            ['Nordic Cargo Lines', 'NORD', 'support@nordiccargo.example'],
        ])->map(fn ($c) => Carrier::firstOrCreate(['code' => $c[1]], ['name' => $c[0], 'contact_email' => $c[2], 'is_active' => true]));

        // ---- Locations & routes per transport mode ----
        // Each route set: origins, intermediate stops (position updates), destinations, transit time, vehicle word.
        $routeSets = [
            TransportMode::SEA->value => [
                'plan' => [
                    ShipmentStatus::CREATED->value => 3, ShipmentStatus::BOOKED->value => 3, ShipmentStatus::PICKED_UP->value => 3,
                    ShipmentStatus::IN_TRANSIT->value => 12, ShipmentStatus::DELIVERED->value => 8, ShipmentStatus::CANCELLED->value => 1,
                ],
                'transit_days' => 21, 'vehicle' => 'Vessel',
                'origins' => [
                    ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8223],
                    ['Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1020, 106.8800],
                    ['Port Klang', 'Klang', 'Malaysia', 3.0000, 101.3900],
                    ['Laem Chabang Port', 'Chonburi', 'Thailand', 13.0830, 100.8830],
                ],
                'stops' => self::WAYPOINTS,
                'destinations' => [
                    ['Port of Rotterdam', 'Rotterdam', 'Belanda', 51.9490, 4.1420],
                    ['Port of Hamburg', 'Hamburg', 'Jerman', 53.5460, 9.9660],
                    ['Port of Antwerp', 'Antwerp', 'Belgia', 51.2600, 4.3600],
                ],
            ],
            TransportMode::AIR->value => [
                'plan' => [
                    ShipmentStatus::CREATED->value => 1, ShipmentStatus::BOOKED->value => 1, ShipmentStatus::PICKED_UP->value => 1,
                    ShipmentStatus::IN_TRANSIT->value => 4, ShipmentStatus::DELIVERED->value => 2,
                ],
                'transit_days' => 2, 'vehicle' => 'Aircraft',
                'origins' => [
                    ['Soekarno-Hatta Airport', 'Jakarta', 'Indonesia', -6.1256, 106.6559, 'AIRPORT'],
                    ['Changi Airport', 'Singapore', 'Singapore', 1.3644, 103.9915, 'AIRPORT'],
                ],
                'stops' => [
                    ['Dubai International Airport', 'Dubai', 'Uni Emirat Arab', 25.2532, 55.3657, 'AIRPORT'],
                    ['Istanbul Airport', 'Istanbul', 'Turki', 41.2753, 28.7519, 'AIRPORT'],
                ],
                'destinations' => [
                    ['Amsterdam Schiphol Airport', 'Amsterdam', 'Belanda', 52.3105, 4.7683, 'AIRPORT'],
                    ['Frankfurt Airport', 'Frankfurt', 'Jerman', 50.0379, 8.5622, 'AIRPORT'],
                ],
            ],
            TransportMode::LAND->value => [
                'plan' => [
                    ShipmentStatus::CREATED->value => 1, ShipmentStatus::BOOKED->value => 1, ShipmentStatus::PICKED_UP->value => 1,
                    ShipmentStatus::IN_TRANSIT->value => 4, ShipmentStatus::DELIVERED->value => 2,
                ],
                'transit_days' => 3, 'vehicle' => 'Truck',
                'origins' => [
                    ['Jakarta Distribution Center', 'Jakarta', 'Indonesia', -6.2000, 106.8450, 'WAREHOUSE'],
                    ['Bandung Depot', 'Bandung', 'Indonesia', -6.9175, 107.6191, 'WAREHOUSE'],
                ],
                'stops' => [
                    ['Cirebon Transit Hub', 'Cirebon', 'Indonesia', -6.7063, 108.5570, 'CITY'],
                    ['Semarang Hub', 'Semarang', 'Indonesia', -6.9667, 110.4167, 'WAREHOUSE'],
                ],
                'destinations' => [
                    ['Surabaya Warehouse', 'Surabaya', 'Indonesia', -7.2575, 112.7521, 'WAREHOUSE'],
                    ['Malang Distribution Hub', 'Malang', 'Indonesia', -7.9666, 112.6326, 'WAREHOUSE'],
                ],
            ],
        ];

        $eta = app(EtaService::class);
        $now = now();
        $n = 0;

        foreach ($routeSets as $modeValue => $set) {
            $origins = collect($set['origins'])->map(fn ($l) => $this->location($l));
            $destinations = collect($set['destinations'])->map(fn ($l) => $this->location($l));
            $waypoints = collect($set['stops'])->map(fn ($l) => $this->location($l));
            $transitDays = $set['transit_days'];
            $f = $transitDays / 21;   // time scale relative to the 21-day sea voyage (sea stays exactly as before)

            foreach ($set['plan'] as $statusValue => $count) {
                for ($k = 0; $k < $count; $k++) {
                    $n++;
                    $status = ShipmentStatus::from($statusValue);
                    $origin = $origins[$n % $origins->count()];
                    $destination = $destinations[$n % $destinations->count()];
                    $days = fn (float $d) => (int) round($d * 24 * $f);   // "days" scaled to hours

                    $departure = match ($status) {
                        ShipmentStatus::CREATED => $now->copy()->addHours($days(6 + $k)),
                        ShipmentStatus::BOOKED => $now->copy()->addHours($days(3 + $k)),
                        ShipmentStatus::PICKED_UP => $now->copy()->addHours(2)->subHours(6 + $k),
                        ShipmentStatus::IN_TRANSIT => $now->copy()->subHours($days(3 + $k)),
                        ShipmentStatus::DELIVERED => $now->copy()->subHours($days(26 + $k * 2)),
                        ShipmentStatus::CANCELLED => $now->copy()->addHours($days(10)),
                    };
                    $expectedArrival = $departure->copy()->addDays($transitDays);

                    $shipment = new Shipment([
                        'reference_number' => 'PO-'.(7000 + $n),
                        'customer_id' => $customers[$n % $customers->count()]->id,
                        'carrier_id' => $carriers[$n % $carriers->count()]->id,
                        'transport_mode' => $modeValue,
                        'origin_id' => $origin->id,
                        'destination_id' => $destination->id,
                        'cargo_type' => ['CONTAINER', 'GENERAL', 'REFRIGERATED', 'FRAGILE'][$n % 4],
                        'weight_kg' => 4000 + ($n * 733 % 9000),
                        'volume_cbm' => 20 + ($n * 7 % 40),
                        'expected_departure_at' => $departure,
                        'expected_arrival_at' => $expectedArrival,
                    ]);
                    $shipment->shipment_number = sprintf('CT-%06d', $n);
                    $shipment->current_status = $status;
                    $shipment->created_by = $operator->id;

                    // ETA: some in-transit shipments are running late (hours late: 3, 8, 20, 30, 55 ...)
                    if ($status === ShipmentStatus::IN_TRANSIT || $status === ShipmentStatus::PICKED_UP) {
                        $late = [0, 0, 3, 8, 0, 20, 30, 0, 55, 5, 0, 14][$k % 12];
                        $shipment->estimated_arrival_at = $expectedArrival->copy()->addHours((int) round($late * max($f, 0.25)));
                    }
                    if ($status === ShipmentStatus::DELIVERED) {
                        $arrived = $expectedArrival->copy()->addHours([-10, 2, 0, 30, -4, 9, 0, 40][$k % 8]);
                        $shipment->actual_arrival_at = $arrived->greaterThan($now) ? $now->copy()->subHour() : $arrived;
                    }
                    $shipment->save();
                    $eta->apply($shipment, $now);
                    $shipment->save();

                    $shipment->items()->createMany([
                        ['description' => 'Barang berpalet', 'quantity' => 10 + $k, 'weight_kg' => 1200],
                        ['description' => 'Bahan kemasan', 'quantity' => 4, 'weight_kg' => 300],
                    ]);

                    $this->events($shipment, $status, $origin, $waypoints, $destination, $departure, $transitDays, $operator, $now, $set['vehicle']);
                }
            }
        }

        // Extra reference locations so the map shows more than the shipment routes.
        foreach ([
            ['Port of Shanghai', 'Shanghai', 'Tiongkok', 30.6260, 122.0640, 'PORT'],
            ['Port of Tanjung Perak', 'Surabaya', 'Indonesia', -7.2000, 112.7300, 'PORT'],
            ['Ngurah Rai Airport', 'Denpasar', 'Indonesia', -8.7482, 115.1675, 'AIRPORT'],
            ['Hong Kong International Airport', 'Hong Kong', 'Hong Kong', 22.3080, 113.9185, 'AIRPORT'],
            ['Medan Warehouse', 'Medan', 'Indonesia', 3.5952, 98.6722, 'WAREHOUSE'],
        ] as $extra) {
            $this->location($extra);
        }

        // ---- Exceptions ----
        $inTransit = Shipment::where('current_status', ShipmentStatus::IN_TRANSIT->value)->orderBy('id')->get();
        $cases = [
            [0, ExceptionType::CUSTOMS_HOLD, Severity::HIGH, ExceptionStatus::OPEN, 'Bea cukai meminta dokumen tambahan.'],
            [1, ExceptionType::WEATHER_DELAY, Severity::MEDIUM, ExceptionStatus::INVESTIGATING, 'Storm in the Gulf of Aden; vessel slowing down.'],
            [2, ExceptionType::PORT_CONGESTION, Severity::LOW, ExceptionStatus::RESOLVED, 'Queue at Colombo, berth assigned.'],
            [3, ExceptionType::DOCUMENTATION_ISSUE, Severity::MEDIUM, ExceptionStatus::RESOLVED, 'Missing certificate of origin; supplied by customer.'],
            [4, ExceptionType::CUSTOMS_HOLD, Severity::MEDIUM, ExceptionStatus::OPEN, 'Inspeksi acak.'],
            [5, ExceptionType::DAMAGED, Severity::HIGH, ExceptionStatus::INVESTIGATING, 'Dua palet dilaporkan rusak.'],
        ];
        foreach ($cases as [$idx, $type, $severity, $status, $description]) {
            $shipment = $inTransit[$idx] ?? null;
            if (! $shipment) {
                continue;
            }
            $detected = $now->copy()->subDays(2)->subHours($idx);
            ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type, 'severity' => $severity, 'status' => $status,
                'description' => $description,
                'resolution_note' => $status === ExceptionStatus::RESOLVED ? 'Diselesaikan bersama pengangkut.' : null,
                'detected_at' => $detected,
                'resolved_at' => $status === ExceptionStatus::RESOLVED ? $detected->copy()->addHours(7 + $idx * 5) : null,
                'reported_by' => $operator->id,
                'resolved_by' => $status === ExceptionStatus::RESOLVED ? $operator->id : null,
            ]);
            TrackingEvent::create([
                'shipment_id' => $shipment->id, 'user_id' => $operator->id,
                'event_type' => TrackingEvent::TYPE_EXCEPTION, 'status' => $shipment->current_status,
                'occurred_at' => $detected, 'description' => "Exception raised: {$type->label()} ({$severity->value}).",
                'is_exception' => true,
            ]);
            UserNotification::create([
                'user_id' => $shipment->customer_id, 'shipment_id' => $shipment->id, 'type' => 'exception_opened',
                'title' => 'Pengecualian pada pengirimanmu', 'message' => "{$type->label()} dilaporkan pada pengiriman {$shipment->shipment_number}.",
            ]);
        }

        // Notifications for delayed shipments
        Shipment::where('is_delayed', true)->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])->limit(4)->get()
            ->each(fn ($s) => UserNotification::create([
                'user_id' => $s->customer_id, 'shipment_id' => $s->id, 'type' => 'shipment_delayed',
                'title' => 'Pengiriman terlambat', 'message' => "Pengiriman {$s->shipment_number} terlambat ".EtaService::formatDuration($s->delay_minutes).'.',
            ]));

        $admin->appNotifications()->create(['type' => 'info', 'title' => 'Selamat datang di CargoTrace', 'message' => 'Data demo sudah dimasukkan.']);
    }

    private function user(string $name, string $email, UserRole $role, ?string $company = null): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill(['name' => $name, 'role' => $role, 'company' => $company, 'is_active' => true]);
        $user->password = 'password';
        $user->save();

        return $user;
    }

    /** @param  array{0:string,1:string,2:string,3:float,4:float,5?:string}  $l */
    private function location(array $l): Location
    {
        return Location::firstOrCreate(
            ['name' => $l[0], 'city' => $l[1], 'country' => $l[2]],
            ['type' => $l[5] ?? 'PORT', 'latitude' => $l[3], 'longitude' => $l[4]]
        );
    }

    private function events(
        Shipment $shipment, ShipmentStatus $status, Location $origin, $waypoints, Location $destination,
        Carbon $departure, int $transitDays, User $operator, Carbon $now, string $vehicle = 'Vessel'
    ): void {
        $add = function (ShipmentStatus $s, Carbon $at, ?Location $loc, string $text, string $type = TrackingEvent::TYPE_STATUS_CHANGE) use ($shipment, $operator, $now) {
            if ($at->greaterThan($now)) {
                return;
            }
            TrackingEvent::create([
                'shipment_id' => $shipment->id, 'location_id' => $loc?->id, 'user_id' => $operator->id,
                'event_type' => $type, 'status' => $s, 'occurred_at' => $at,
                'latitude' => $loc?->latitude, 'longitude' => $loc?->longitude, 'description' => $text,
            ]);
        };

        $created = $departure->copy()->subDays(8)->min($now->copy()->subHour());
        $add(ShipmentStatus::CREATED, $created, $origin, 'Pengiriman dibuat.');

        if ($status === ShipmentStatus::CREATED) {
            return;
        }
        if ($status === ShipmentStatus::CANCELLED) {
            $add(ShipmentStatus::CANCELLED, $created->copy()->addHours(5), $origin, 'Dibatalkan atas permintaan pelanggan.');

            return;
        }

        $add(ShipmentStatus::BOOKED, $created->copy()->addHours(12), $origin, 'Dipesan ke pengangkut.');
        if ($status === ShipmentStatus::BOOKED) {
            return;
        }

        $add(ShipmentStatus::PICKED_UP, $departure->copy()->subHours(1), $origin, 'Kargo diambil dan masuk gerbang.');
        if ($status === ShipmentStatus::PICKED_UP) {
            return;
        }

        // The vehicle departs, then position updates at each waypoint.
        $add(ShipmentStatus::IN_TRANSIT, $departure, $origin, "{$vehicle} departed.");
        $stops = $waypoints->all();
        foreach ($stops as $i => $stop) {
            $at = $departure->copy()->addHours((int) round(($i + 1) / (count($stops) + 1) * $transitDays * 24));
            $add(ShipmentStatus::IN_TRANSIT, $at, $stop, "Passed {$stop->name}.", TrackingEvent::TYPE_LOCATION_UPDATE);
        }

        if ($status === ShipmentStatus::DELIVERED && $shipment->actual_arrival_at) {
            $add(ShipmentStatus::DELIVERED, $shipment->actual_arrival_at, $destination, 'Diserahkan ke penerima.');
        }
    }
}
