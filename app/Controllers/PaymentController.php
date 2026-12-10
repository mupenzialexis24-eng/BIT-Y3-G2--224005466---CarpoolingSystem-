<?php
declare(strict_types=1);

final class PaymentController
{
    public function __construct(private Payment $payments, private Booking $bookings, private PDO $pdo) {}

    public function index(): void
    {
        $user = require_role('passenger');
        render('payments/index', ['payments' => $this->payments->forPassenger((int)$user['user_id']),
            'bookings' => $this->bookings->forPassenger((int)$user['user_id'])]);
    }

    public function create(): void
    {
        $user = require_role('passenger');
        if (!is_post()) { http_response_code(405); exit('Method not allowed.'); }
        verify_csrf();
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $method = $_POST['method'] ?? '';
        $allowed = ['Mobile Money', 'Cash', 'Bank Transfer'];
        $booking = $this->bookings->find($bookingId);
        if (!$booking || (int)$booking['passenger_id'] !== (int)$user['user_id'] ||
            $booking['status'] !== 'confirmed' || !in_array($method, $allowed, true) ||
            $this->payments->hasPayment($bookingId)) {
            flash('error', 'Payment record could not be created. Check the booking and payment method.');
            redirect('payments');
        }
        $stmt = $this->pdo->prepare('SELECT t.fare FROM trips t JOIN bookings b ON b.trip_id=t.trip_id WHERE b.booking_id=?');
        $stmt->execute([$bookingId]);
        $fare = (float)$stmt->fetchColumn();
        $amount = $fare * (int)$booking['seats_booked'];
        $this->payments->create($bookingId, $amount, $method);
        flash('success', 'Demo payment record saved. No money was transferred.');
        redirect('payments');
    }
}
