<?php
namespace App\Controllers;
use App\Models\User;
use App\Services\Validator;

class UserController {
    private User $users;

    public function __construct() {
        $this->users = new User();
    }

    public function users(): void {require_admin();render('users/index',['items'=>$this->users->all()]);}

    public function userForm(): void {require_admin();$id=(int)($_GET['id']??$_POST['id']??0);$item=$id?$this->users->find($id):null;if($id&&!$item){http_response_code(404);render('error',['message'=>'User not found.']);return;}if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$d=$_POST;$errors=Validator::user($d,false);if($id===0&&strlen($d['password']??'')<8)$errors['password']='Password must contain at least 8 characters.';$existing=$this->users->findByEmail($d['email']??'');if($existing&&(int)$existing['user_id']!==$id)$errors['email']='Email already exists.';if($errors){render('users/form',['item'=>$d,'errors'=>$errors]);return;}try{if($id)$this->users->update($id,$d);else$this->users->create($d);flash('success','User saved.');redirect('users');}catch(\Throwable $e){flash('error','User could not be saved.');redirect('users');}}render('users/form',['item'=>$item??[],'errors'=>[]]);}

    public function userDelete(): void {require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST required');}verify_csrf();$id=(int)$_POST['id'];if($id===(int)current_user()['user_id']){flash('error','You cannot delete your own account.');redirect('users');}try{$this->users->delete($id);flash('success','User deleted.');}catch(\Throwable $e){flash('error','User cannot be deleted while trips or bookings refer to the account.');}redirect('users');}
}
