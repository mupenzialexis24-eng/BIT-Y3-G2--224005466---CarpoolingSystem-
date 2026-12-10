<?php namespace App\Models;
use App\Support\Database;
use PDO;
abstract class BaseModel { protected PDO $db; public function __construct(){ $this->db=Database::connection(); } }
