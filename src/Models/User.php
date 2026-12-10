<?php namespace App\Models;
class User extends BaseModel {
 public function findByEmail(string $email): ?array { $s=$this->db->prepare('SELECT * FROM users WHERE email=:email');$s->execute(['email'=>$email]);return $s->fetch()?:null; }
 public function find(int $id): ?array { $s=$this->db->prepare('SELECT user_id,username,email,role,phone,created_at FROM users WHERE user_id=?');$s->execute([$id]);return $s->fetch()?:null; }
 public function all(): array { return $this->db->query('SELECT user_id,username,email,role,phone,created_at FROM users ORDER BY user_id DESC')->fetchAll(); }
 public function create(array $d): int { $s=$this->db->prepare('INSERT INTO users(username,email,password_hash,role,phone) VALUES(:username,:email,:hash,:role,:phone)');$s->execute(['username'=>$d['username'],'email'=>$d['email'],'hash'=>password_hash($d['password'],PASSWORD_DEFAULT),'role'=>$d['role'],'phone'=>$d['phone']?:null]);return (int)$this->db->lastInsertId(); }
 public function update(int $id,array $d): bool { $sql='UPDATE users SET username=:username,email=:email,role=:role,phone=:phone';$p=['username'=>$d['username'],'email'=>$d['email'],'role'=>$d['role'],'phone'=>$d['phone']?:null,'id'=>$id];if(!empty($d['password'])){$sql.=',password_hash=:hash';$p['hash']=password_hash($d['password'],PASSWORD_DEFAULT);} $s=$this->db->prepare($sql.' WHERE user_id=:id');return $s->execute($p); }
 public function delete(int $id): int { $s=$this->db->prepare('DELETE FROM users WHERE user_id=?');$s->execute([$id]);return $s->rowCount(); }
}
