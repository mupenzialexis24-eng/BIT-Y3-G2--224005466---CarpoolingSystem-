<?php
namespace App\Controllers;
use App\Models\Trip;
use App\Services\Validator;

class ApiController {
    private Trip $trips;

    public function __construct() {
        $this->trips = new Trip();
    }

    public function apiTrips(): void {header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');try{$data=$this->trips->search(trim($_GET['q']??''));echo json_encode(['data'=>$data,'meta'=>['count'=>count($data)]],JSON_THROW_ON_ERROR);}catch(\Throwable $e){http_response_code(500);echo json_encode(['message'=>'Unable to search trips.']);}}
}
