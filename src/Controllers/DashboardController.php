<?php
namespace App\Controllers;
use App\Models\Trip;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\Validator;

class DashboardController {
    private Trip $trips;
    private Booking $bookings;
    private Payment $payments;

    public function __construct() {
        $this->trips = new Trip();
        $this->bookings = new Booking();
        $this->payments = new Payment();
    }

    public function dashboard(): void {require_login();render('dashboard',['trips'=>$this->trips->all(),'bookings'=>$this->bookings->all(),'payments'=>$this->payments->all()]);}
}
