<?php namespace App\Models;
class Trip extends BaseModel {
 public function all(string $q=''): array { $sql="SELECT t.*,u.username AS driver_name FROM trips t JOIN users u ON u.user_id=t.driver_id WHERE (:q='' OR t.origin LIKE :like_origin OR t.destination LIKE :like_destination OR u.username LIKE :like_driver) ORDER BY t.departure_time";$s=$this->db->prepare($sql);$s->execute(['q'=>$q,'like_origin'=>"%$q%",'like_destination'=>"%$q%",'like_driver'=>"%$q%"]);return $s->fetchAll(); }
 public function find(int $id): ?array {$s=$this->db->prepare('SELECT t.*,u.username AS driver_name FROM trips t JOIN users u ON u.user_id=t.driver_id WHERE trip_id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function create(array $d): int {$s=$this->db->prepare('INSERT INTO trips(driver_id,origin,destination,departure_time,seats_available,fare,description,status) VALUES(:driver,:origin,:destination,:departure,:seats,:fare,:description,:status)');$s->execute($this->params($d));return (int)$this->db->lastInsertId();}
 public function update(int $id,array $d): bool {$p=$this->params($d);unset($p['driver']);$p['id']=$id;$s=$this->db->prepare('UPDATE trips SET origin=:origin,destination=:destination,departure_time=:departure,seats_available=:seats,fare=:fare,description=:description,status=:status WHERE trip_id=:id');return $s->execute($p);}
 private function params(array $d): array {return ['driver'=>$d['driver_id'],'origin'=>$d['origin'],'destination'=>$d['destination'],'departure'=>$d['departure_time'],'seats'=>$d['seats_available'],'fare'=>$d['fare'],'description'=>$d['description']?:null,'status'=>$d['status']];}
 public function delete(int $id): int {$s=$this->db->prepare('DELETE FROM trips WHERE trip_id=?');$s->execute([$id]);return $s->rowCount();}

    /** Lock inventory during a booking service transaction. */
    public function inventoryForUpdate(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT trip_id, seats_available, status FROM trips WHERE trip_id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Persist inventory after the BookingService has applied its business rules. */
    public function updateInventory(int $id, int $seatsAvailable, string $currentStatus = 'open'): void
    {
        // A cancelled ride must remain cancelled even when seats are restored.
        $status = $currentStatus === 'cancelled' ? 'cancelled' : ($seatsAvailable === 0 ? 'full' : 'open');
        $stmt = $this->db->prepare('UPDATE trips SET seats_available = :seats, status = :status WHERE trip_id = :id');
        $stmt->execute(['seats' => $seatsAvailable, 'status' => $status, 'id' => $id]);
    }

 public function search(string $q): array
 {
     $sql = "SELECT t.*, u.username AS driver_name FROM trips t JOIN users u ON u.user_id=t.driver_id
             WHERE t.status='open' AND t.seats_available > 0
               AND (:q='' OR t.origin LIKE :origin OR t.destination LIKE :destination OR u.username LIKE :driver)
             ORDER BY t.departure_time ASC";
     $stmt = $this->db->prepare($sql);
     $like = '%' . $q . '%';
     $stmt->execute(['q'=>$q, 'origin'=>$like, 'destination'=>$like, 'driver'=>$like]);
     return $stmt->fetchAll();
 }
}
