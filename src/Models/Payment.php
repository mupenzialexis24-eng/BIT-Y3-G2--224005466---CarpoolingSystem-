<?php namespace App\Models;
class Payment extends BaseModel {
 public function all(): array {return $this->db->query('SELECT p.*,b.passenger_id,b.trip_id FROM payments p JOIN bookings b ON b.booking_id=p.booking_id ORDER BY p.created_at DESC')->fetchAll();}
 public function find(int $id): ?array {$s=$this->db->prepare('SELECT * FROM payments WHERE payment_id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function create(array $d): int {$s=$this->db->prepare('INSERT INTO payments(booking_id,amount,method,status,paid_at) VALUES(:booking,:amount,:method,:status,:paid)');$s->execute(['booking'=>$d['booking_id'],'amount'=>$d['amount'],'method'=>$d['method'],'status'=>$d['status'],'paid'=>$d['status']==='paid'?date('Y-m-d H:i:s'):null]);return (int)$this->db->lastInsertId();}
 public function update(int $id,array $d): bool {$s=$this->db->prepare('UPDATE payments SET booking_id=:booking,amount=:amount,method=:method,status=:status,paid_at=:paid WHERE payment_id=:id');return $s->execute(['booking'=>$d['booking_id'],'amount'=>$d['amount'],'method'=>$d['method'],'status'=>$d['status'],'paid'=>$d['status']==='paid'?date('Y-m-d H:i:s'):null,'id'=>$id]);}
 public function delete(int $id): int {$s=$this->db->prepare('DELETE FROM payments WHERE payment_id=?');$s->execute([$id]);return $s->rowCount();}
}
