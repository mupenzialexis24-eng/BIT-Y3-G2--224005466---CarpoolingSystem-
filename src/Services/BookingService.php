<?php
namespace App\Services;

use App\Models\Booking;
use App\Models\Trip;
use App\Support\Database;
use DomainException;
use Throwable;

/** Business rules and transaction coordination for booking inventory. */
class BookingService
{
    private $db;

    public function __construct(
        private Booking $bookings,
        private Trip $trips
    ) {
        $this->db = Database::connection();
    }

    public function create(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $trip = $this->trips->inventoryForUpdate((int) $data['trip_id']);
            $seats = (int) $data['seats_booked'];
            if (!$trip || $trip['status'] !== 'open' || (int) $trip['seats_available'] < $seats) {
                throw new DomainException('This ride is unavailable or does not have enough seats.');
            }

            $id = $this->bookings->insertRecord($data);
            $this->trips->updateInventory((int) $trip['trip_id'], (int) $trip['seats_available'] - $seats, (string) $trip['status']);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function update(int $bookingId, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $booking = $this->bookings->findForUpdate($bookingId);
            if (!$booking) throw new DomainException('Booking was not found.');
            if ((int) $booking['trip_id'] !== (int) $data['trip_id']) {
                throw new DomainException('A booking cannot be moved to a different ride. Cancel it and create a new booking.');
            }

            $trip = $this->trips->inventoryForUpdate((int) $booking['trip_id']);
            if (!$trip) throw new DomainException('The selected ride no longer exists.');

            $oldConsumesSeat = in_array($booking['status'], ['pending', 'confirmed'], true);
            $newConsumesSeat = in_array($data['status'], ['pending', 'confirmed'], true);
            $oldSeats = $oldConsumesSeat ? (int) $booking['seats_booked'] : 0;
            $newSeats = $newConsumesSeat ? (int) $data['seats_booked'] : 0;
            $newAvailable = (int) $trip['seats_available'] + $oldSeats - $newSeats;

            if ($newAvailable < 0) throw new DomainException('There are not enough available seats for this change.');
            if ($newConsumesSeat && $trip['status'] === 'cancelled') throw new DomainException('This ride has been cancelled.');

            $saved = $this->bookings->updateRecord($bookingId, $data);
            $this->trips->updateInventory((int) $trip['trip_id'], $newAvailable, (string) $trip['status']);
            $this->db->commit();
            return $saved;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function delete(int $bookingId): int
    {
        $this->db->beginTransaction();
        try {
            $booking = $this->bookings->findForUpdate($bookingId);
            if (!$booking) throw new DomainException('Booking was not found.');
            $trip = $this->trips->inventoryForUpdate((int) $booking['trip_id']);
            if (!$trip) throw new DomainException('The related ride was not found.');

            $deleted = $this->bookings->deleteRecord($bookingId);
            if (in_array($booking['status'], ['pending', 'confirmed'], true)) {
                $this->trips->updateInventory((int) $trip['trip_id'], (int) $trip['seats_available'] + (int) $booking['seats_booked'], (string) $trip['status']);
            }
            $this->db->commit();
            return $deleted;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
