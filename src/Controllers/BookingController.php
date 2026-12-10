<?php
namespace App\Controllers;

use App\Models\Booking;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\Validator;
use DomainException;
use Throwable;

/** HTTP coordinator only: reads input, invokes services/models and chooses a response. */
class BookingController
{
    private Booking $bookings;
    private Trip $trips;
    private BookingService $bookingService;

    public function __construct()
    {
        $this->bookings = new Booking();
        $this->trips = new Trip();
        $this->bookingService = new BookingService($this->bookings, $this->trips);
    }

    public function bookings(): void
    {
        require_login();
        render('bookings/index', ['items' => $this->bookings->all()]);
    }

    public function bookingForm(): void
    {
        require_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $item = $id ? $this->bookings->find($id) : null;
        if ($id && !$item) {
            http_response_code(404);
            render('error', ['message' => 'Booking not found.']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $data = $_POST;
            $data['passenger_id'] = (int) current_user()['user_id'];
            if (!$id) $data['status'] = 'pending';
            else $data['booking_id'] = $id;
            $errors = Validator::booking($data);
            if ($errors) {
                render('bookings/form', ['item' => $data, 'errors' => $errors, 'trips' => $this->trips->all()]);
                return;
            }
            try {
                if ($id) $this->bookingService->update($id, $data);
                else $this->bookingService->create($data);
                flash('success', $id ? 'Booking updated.' : 'Seat booked successfully.');
                redirect('bookings');
            } catch (Throwable $error) {
                flash('error', $error instanceof DomainException ? $error->getMessage() : 'Booking could not be saved.');
                redirect('bookings');
            }
        }

        render('bookings/form', ['item' => $item ?? [], 'errors' => [], 'trips' => $this->trips->all()]);
    }

    public function bookingDelete(): void
    {
        require_login();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('POST required');
        }
        verify_csrf();
        try {
            $this->bookingService->delete((int) ($_POST['id'] ?? 0));
            flash('success', 'Booking deleted and available seats restored.');
        } catch (Throwable $error) {
            flash('error', $error instanceof DomainException ? $error->getMessage() : 'Booking cannot be deleted while a payment refers to it.');
        }
        redirect('bookings');
    }
}
