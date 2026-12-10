<?php
declare(strict_types=1);

final class Trip
{
    public function __construct(private PDO $pdo) {}

    public function all(string $search = '', array $filters = []): array
    {
        $sql = 'SELECT t.*, u.username AS driver_name,
                       (t.seats_available - COALESCE(SUM(CASE WHEN b.status = "confirmed" THEN b.seats_booked ELSE 0 END), 0)) AS seats_left
                FROM trips t
                JOIN users u ON u.user_id = t.driver_id
                LEFT JOIN bookings b ON b.trip_id = t.trip_id
                WHERE t.departure_time >= NOW()';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (t.origin LIKE :q OR t.destination LIKE :q OR u.username LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }
        if (!empty($filters['date'])) {
            $sql .= ' AND DATE(t.departure_time) = :trip_date';
            $params['trip_date'] = $filters['date'];
        }
        if (isset($filters['max_fare']) && $filters['max_fare'] !== '') {
            $sql .= ' AND t.fare <= :max_fare';
            $params['max_fare'] = (float)$filters['max_fare'];
        }
        if (($filters['availability'] ?? '') === 'available') {
            $sql .= ' AND (t.seats_available - COALESCE((SELECT SUM(b2.seats_booked) FROM bookings b2 WHERE b2.trip_id=t.trip_id AND b2.status="confirmed"),0)) > 0';
        }
        $sql .= ' GROUP BY t.trip_id ORDER BY t.departure_time ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, u.username AS driver_name FROM trips t JOIN users u ON u.user_id=t.driver_id WHERE t.trip_id=?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $driverId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO trips (driver_id, origin, destination, departure_time, seats_available, fare)
             VALUES (:driver_id, :origin, :destination, :departure_time, :seats_available, :fare)'
        );
        $stmt->execute([
            'driver_id' => $driverId,
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'departure_time' => str_replace('T', ' ', $data['departure_time']) . ':00',
            'seats_available' => $data['seats_available'],
            'fare' => $data['fare'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $driverId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE trips SET origin=:origin, destination=:destination, departure_time=:departure_time,
             seats_available=:seats_available, fare=:fare
             WHERE trip_id=:id AND driver_id=:driver_id'
        );
        return $stmt->execute([
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'departure_time' => str_replace('T', ' ', $data['departure_time']) . ':00',
            'seats_available' => $data['seats_available'],
            'fare' => $data['fare'],
            'id' => $id,
            'driver_id' => $driverId,
        ]);
    }

    public function delete(int $id, int $driverId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM trips WHERE trip_id=? AND driver_id=?');
        return $stmt->execute([$id, $driverId]);
    }

    public function ownedBy(int $driverId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM trips WHERE driver_id=? ORDER BY departure_time DESC');
        $stmt->execute([$driverId]);
        return $stmt->fetchAll();
    }

    public function stats(): array
    {
        return $this->pdo->query(
            'SELECT COUNT(*) AS total_trips,
                    SUM(departure_time >= NOW()) AS upcoming_trips,
                    SUM(departure_time >= NOW() AND seats_available > COALESCE(
                        (SELECT SUM(b.seats_booked) FROM bookings b
                         WHERE b.trip_id = trips.trip_id AND b.status = \"confirmed\"), 0
                    )) AS open_trips
             FROM trips'
        )->fetch() ?: ['total_trips' => 0, 'upcoming_trips' => 0, 'open_trips' => 0];
    }
}
