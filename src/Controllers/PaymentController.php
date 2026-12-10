<?php
namespace App\Controllers;
use App\Models\Payment;
use App\Models\Booking;
use App\Services\Validator;

class PaymentController {
    private Payment $payments;
    private Booking $bookings;

    public function __construct() {
        $this->payments = new Payment();
        $this->bookings = new Booking();
    }

    public function payments(): void {require_login();render('payments/index',['items'=>$this->payments->all()]);}

    public function paymentForm(): void {require_login();$id=(int)($_GET['id']??$_POST['id']??0);$item=$id?$this->payments->find($id):null;if($id&&!$item){http_response_code(404);render('error',['message'=>'Payment not found.']);return;}if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$d=$_POST;$errors=Validator::payment($d);if($errors){render('payments/form',['item'=>$d,'errors'=>$errors,'bookings'=>$this->bookings->all()]);return;}try{if($id)$this->payments->update($id,$d);else$this->payments->create($d);flash('success',$id?'Payment updated.':'Payment recorded.');redirect('payments');}catch(\Throwable $e){flash('error','Payment could not be saved. A booking may already have a payment.');redirect('payments');}}render('payments/form',['item'=>$item??[],'errors'=>[],'bookings'=>$this->bookings->all()]);}

    public function paymentDelete(): void {require_login();if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST required');}verify_csrf();$this->payments->delete((int)$_POST['id']);flash('success','Payment deleted.');redirect('payments');}
}
