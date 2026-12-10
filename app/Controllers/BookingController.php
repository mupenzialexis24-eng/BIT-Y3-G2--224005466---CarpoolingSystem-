<?php
declare(strict_types=1);

final class BookingController
{
    public function __construct(private Booking $bookings, private Trip $trips) {}

    public function index(): void
    {
        $user = require_role('passenger');
        render('bookings/index', ['bookings' => $this->bookings->forPassenger((int)$user['user_id'])]);
    }

    public function create(): void
    {
        $user = require_role('passenger');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $tripId = (int)($_POST['trip_id'] ?? 0);
        $seats = filter_var($_POST['seats_booked'] ?? null, FILTER_VALIDATE_INT);
        $trip = $this->trips->find($tripId);
        if (!$trip || strtotime($trip['departure_time']) <= time() || $seats === false || $seats < 1 || $seats > 8) {
            flash('error', 'Invalid trip or seat quantity.');
            redirect('trips');
        }
        if ((int)$trip['driver_id'] === (int)$user['user_id']) {
            flash('error', 'You cannot book your own trip.');
            redirect('trips');
        }
        try {
            $this->bookings->create($tripId, (int)$user['user_id'], $seats);
            flash('success', 'Your seats have been booked.');
        } catch (Throwable $e) {
            flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Booking failed. Please try again.');
        }
        redirect('bookings');
    }

    public function update(): void
    {
        $user = require_role('passenger');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $id = (int)($_POST['booking_id'] ?? 0);
        $seats = filter_var($_POST['seats_booked'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($seats === false || $seats < 1 || $seats > 8 || !$this->bookings->updateSeats($id, (int)$user['user_id'], $seats)) {
                throw new RuntimeException('Booking could not be updated.');
            }
            flash('success', 'Booking updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('bookings');
    }

    public function cancel(): void
    {
        $user = require_role('passenger');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $this->bookings->cancel((int)($_POST['booking_id'] ?? 0), (int)$user['user_id']);
        flash('success', 'Booking cancelled.');
        redirect('bookings');
    }

    public function delete(): void
    {
        $user = require_role('passenger');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $this->bookings->delete((int)($_POST['booking_id'] ?? 0), (int)$user['user_id']);
        flash('success', 'Booking deleted if no payment record prevents deletion.');
        redirect('bookings');
    }
}
