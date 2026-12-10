<?php
declare(strict_types=1);

final class Booking
{
    public function __construct(private PDO $pdo) {}

    public function forPassenger(int $passengerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*, t.origin, t.destination, t.departure_time, t.fare, u.username AS driver_name
             FROM bookings b JOIN trips t ON t.trip_id=b.trip_id
             JOIN users u ON u.user_id=t.driver_id
             WHERE b.passenger_id=? ORDER BY b.booking_id DESC'
        );
        $stmt->execute([$passengerId]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM bookings WHERE booking_id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $tripId, int $passengerId, int $seats): int
    {
        $this->pdo->beginTransaction();
        try {
            $tripStmt = $this->pdo->prepare('SELECT seats_available FROM trips WHERE trip_id=? FOR UPDATE');
            $tripStmt->execute([$tripId]);
            $trip = $tripStmt->fetch();
            if (!$trip) {
                throw new RuntimeException('Trip not found.');
            }
            $bookedStmt = $this->pdo->prepare(
                'SELECT COALESCE(SUM(seats_booked),0) AS total FROM bookings WHERE trip_id=? AND status="confirmed"'
            );
            $bookedStmt->execute([$tripId]);
            $booked = (int)$bookedStmt->fetch()['total'];
            if ($seats < 1 || $booked + $seats > (int)$trip['seats_available']) {
                throw new RuntimeException('Not enough seats are available.');
            }
            $stmt = $this->pdo->prepare(
                'INSERT INTO bookings (trip_id, passenger_id, seats_booked, status) VALUES (?, ?, ?, "confirmed")'
            );
            $stmt->execute([$tripId, $passengerId, $seats]);
            $id = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateSeats(int $bookingId, int $passengerId, int $seats): bool
    {
        $booking = $this->find($bookingId);
        if (!$booking || (int)$booking['passenger_id'] !== $passengerId || $booking['status'] !== 'confirmed') {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $tripStmt = $this->pdo->prepare('SELECT seats_available FROM trips WHERE trip_id=? FOR UPDATE');
            $tripStmt->execute([(int)$booking['trip_id']]);
            $trip = $tripStmt->fetch();
            $sumStmt = $this->pdo->prepare(
                'SELECT COALESCE(SUM(seats_booked),0) AS total FROM bookings
                 WHERE trip_id=? AND status="confirmed" AND booking_id<>?'
            );
            $sumStmt->execute([(int)$booking['trip_id'], $bookingId]);
            $otherSeats = (int)$sumStmt->fetch()['total'];
            if ($seats < 1 || !$trip || $otherSeats + $seats > (int)$trip['seats_available']) {
                throw new RuntimeException('Requested seat count is not available.');
            }
            $stmt = $this->pdo->prepare('UPDATE bookings SET seats_booked=? WHERE booking_id=? AND passenger_id=?');
            $stmt->execute([$seats, $bookingId, $passengerId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function cancel(int $bookingId, int $passengerId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE bookings SET status="cancelled" WHERE booking_id=? AND passenger_id=?'
        );
        return $stmt->execute([$bookingId, $passengerId]);
    }

    public function delete(int $bookingId, int $passengerId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM bookings WHERE booking_id=? AND passenger_id=?');
        return $stmt->execute([$bookingId, $passengerId]);
    }
}
