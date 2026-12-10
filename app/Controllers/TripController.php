<?php
declare(strict_types=1);

final class TripController
{
    public function __construct(private Trip $trips) {}

    private function validate(array $input): array
    {
        $data = [
            'origin' => trim($input['origin'] ?? ''),
            'destination' => trim($input['destination'] ?? ''),
            'departure_time' => trim($input['departure_time'] ?? ''),
            'seats_available' => filter_var($input['seats_available'] ?? null, FILTER_VALIDATE_INT),
            'fare' => filter_var($input['fare'] ?? null, FILTER_VALIDATE_FLOAT),
        ];
        $errors = [];
        if ($data['origin'] === '' || mb_strlen($data['origin']) > 120) $errors[] = 'Origin is required (maximum 120 characters).';
        if ($data['destination'] === '' || mb_strlen($data['destination']) > 120) $errors[] = 'Destination is required (maximum 120 characters).';
        if ($data['origin'] !== '' && strcasecmp($data['origin'], $data['destination']) === 0) $errors[] = 'Origin and destination must be different.';
        if (!validate_datetime($data['departure_time']) || strtotime($data['departure_time']) <= time()) $errors[] = 'Choose a valid future departure date and time.';
        if ($data['seats_available'] === false || $data['seats_available'] < 1 || $data['seats_available'] > 20) $errors[] = 'Seats must be between 1 and 20.';
        if ($data['fare'] === false || $data['fare'] < 0 || $data['fare'] > 10000000) $errors[] = 'Enter a valid fare (zero or more).';
        return [$data, $errors];
    }

    public function index(): void
    {
        $q = trim($_GET['q'] ?? '');
        $filters = [
            'date' => trim($_GET['date'] ?? ''),
            'max_fare' => trim($_GET['max_fare'] ?? ''),
            'availability' => trim($_GET['availability'] ?? ''),
        ];
        render('trips/index', [
            'trips' => $this->trips->all($q, $filters),
            'q' => $q,
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $user = require_role('driver');
        if (is_post()) {
            verify_csrf();
            [$data, $errors] = $this->validate($_POST);
            if ($errors) {
                render('trips/form', ['errors' => $errors, 'trip' => $data, 'heading' => 'Offer a ride']);
                return;
            }
            $this->trips->create((int)$user['user_id'], $data);
            flash('success', 'Your trip has been published.');
            redirect('trips/mine');
        }
        render('trips/form', ['errors' => [], 'trip' => [], 'heading' => 'Offer a ride']);
    }

    public function edit(): void
    {
        $user = require_role('driver');
        $id = (int)($_GET['id'] ?? 0);
        $trip = $this->trips->find($id);
        if (!$trip || (int)$trip['driver_id'] !== (int)$user['user_id']) {
            http_response_code(404); exit('Trip not found.');
        }
        if (is_post()) {
            verify_csrf();
            [$data, $errors] = $this->validate($_POST);
            if ($errors) {
                render('trips/form', ['errors' => $errors, 'trip' => array_merge($trip, $data), 'heading' => 'Edit trip']);
                return;
            }
            $this->trips->update($id, (int)$user['user_id'], $data);
            flash('success', 'Trip updated.');
            redirect('trips/mine');
        }
        $trip['departure_time'] = date('Y-m-d\TH:i', strtotime($trip['departure_time']));
        render('trips/form', ['errors' => [], 'trip' => $trip, 'heading' => 'Edit trip']);
    }

    public function mine(): void
    {
        $user = require_role('driver');
        render('trips/mine', ['trips' => $this->trips->ownedBy((int)$user['user_id'])]);
    }

    public function delete(): void
    {
        $user = require_role('driver');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $this->trips->delete((int)($_POST['id'] ?? 0), (int)$user['user_id']);
        flash('success', 'Trip deleted if it belonged to your account and had no bookings.');
        redirect('trips/mine');
    }

    public function apiSearch(): void
    {
        $q = trim($_GET['q'] ?? '');
        $filters = [
            'date' => trim($_GET['date'] ?? ''),
            'max_fare' => trim($_GET['max_fare'] ?? ''),
            'availability' => trim($_GET['availability'] ?? ''),
        ];
        if ($filters['date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date'])) {
            json_response(['ok' => false, 'error' => 'Invalid departure date.'], 422);
        }
        if ($filters['max_fare'] !== '' && (!is_numeric($filters['max_fare']) || (float)$filters['max_fare'] < 0)) {
            json_response(['ok' => false, 'error' => 'Enter a valid maximum fare.'], 422);
        }
        $results = $this->trips->all($q, $filters);
        $items = array_map(static fn($t) => [
            'trip_id' => (int)$t['trip_id'],
            'origin' => $t['origin'],
            'destination' => $t['destination'],
            'departure_time' => date('d M Y, H:i', strtotime($t['departure_time'])),
            'seats_left' => (int)$t['seats_left'],
            'fare' => (float)$t['fare'],
            'driver_name' => $t['driver_name'],
            'driver_id' => (int)$t['driver_id'],
        ], $results);
        json_response([
            'ok' => true,
            'data' => [
                'trips' => $items,
                'count' => count($items),
                'csrf_token' => csrf_token(),
                'can_book' => current_user() !== null && current_user()['role'] === 'passenger',
                'logged_in' => current_user() !== null,
            ],
        ]);
    }

    public function apiStats(): void
    {
        json_response(['ok' => true, 'data' => $this->trips->stats()]);
    }

    public function apiBook(): void
    {
        $user = require_role('passenger');
        if (!is_post()) json_response(['ok' => false, 'error' => 'POST required.'], 405);
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
            json_response(['ok' => false, 'error' => 'Your session expired. Refresh the page and try again.'], 419);
        }
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
        $tripId = (int)($input['trip_id'] ?? 0);
        $seats = filter_var($input['seats_booked'] ?? null, FILTER_VALIDATE_INT);
        $trip = $this->trips->find($tripId);
        if (!$trip || strtotime($trip['departure_time']) <= time() || $seats === false || $seats < 1 || $seats > 8) {
            json_response(['ok' => false, 'error' => 'Please choose a valid trip and seat quantity.'], 422);
        }
        if ((int)$trip['driver_id'] === (int)$user['user_id']) {
            json_response(['ok' => false, 'error' => 'You cannot book your own trip.'], 403);
        }
        try {
            $id = (new Booking(db()))->create($tripId, (int)$user['user_id'], $seats);
            json_response(['ok' => true, 'data' => ['booking_id' => $id, 'message' => 'Your seats have been booked.'] ], 201);
        } catch (Throwable $e) {
            json_response(['ok' => false, 'error' => $e instanceof RuntimeException ? $e->getMessage() : 'Booking failed. Please try again.'], 422);
        }
    }}
