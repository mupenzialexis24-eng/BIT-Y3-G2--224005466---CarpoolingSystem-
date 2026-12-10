<?php
declare(strict_types=1);

final class Payment
{
    public function __construct(private PDO $pdo) {}

    public function forPassenger(int $passengerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, b.booking_id, t.origin, t.destination
             FROM payments p JOIN bookings b ON b.booking_id=p.booking_id
             JOIN trips t ON t.trip_id=b.trip_id
             WHERE b.passenger_id=? ORDER BY p.payment_id DESC'
        );
        $stmt->execute([$passengerId]);
        return $stmt->fetchAll();
    }

    public function create(int $bookingId, float $amount, string $method): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payments (booking_id, amount, method, paid_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$bookingId, $amount, $method]);
        return (int)$this->pdo->lastInsertId();
    }

    public function hasPayment(int $bookingId): bool
    {
        $stmt = $this->pdo->prepare('SELECT payment_id FROM payments WHERE booking_id=? LIMIT 1');
        $stmt->execute([$bookingId]);
        return (bool)$stmt->fetch();
    }
}
