<?php
namespace App\Controllers;
use App\Models\Trip;
use App\Services\Validator;

class HomeController {
    private Trip $trips;

    public function __construct() {
        $this->trips = new Trip();
    }

    public function home(): void {render('home',['trips'=>$this->trips->all()]);}
}
