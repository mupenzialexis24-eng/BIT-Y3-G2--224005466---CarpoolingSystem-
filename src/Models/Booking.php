<?php
namespace App\Models;

/** Data-access model: SQL and persistence only. */
class Booking extends BaseModel
{
    public function all(): array
    {
        return $this->db->query(
            'SELECT b.*, t.origin, t.destination, t.departure_time, u.username AS passenger_name
             FROM bookings b
             JOIN trips t ON t.trip_id = b.trip_id
             JOIN users u ON u.user_id = b.passenger_id
             ORDER BY b.booked_at DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE booking_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE booking_id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function insertRecord(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO bookings (trip_id, passenger_id, seats_booked, status)
             VALUES (:trip_id, :passenger_id, :seats_booked, :status)'
        );
        $stmt->execute([
            'trip_id' => $data['trip_id'],
            'passenger_id' => $data['passenger_id'],
            'seats_booked' => $data['seats_booked'],
            'status' => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateRecord(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE bookings SET seats_booked = :seats_booked, status = :status
             WHERE booking_id = :id'
        );
        return $stmt->execute([
            'seats_booked' => $data['seats_booked'],
            'status' => $data['status'],
            'id' => $id,
        ]);
    }

    public function deleteRecord(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM bookings WHERE booking_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount();
    }
}
