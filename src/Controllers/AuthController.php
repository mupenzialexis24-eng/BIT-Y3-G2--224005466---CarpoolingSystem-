<?php
namespace App\Controllers;
use App\Models\User;
use App\Services\Validator;

class AuthController {
    private User $users;

    public function __construct() {
        $this->users = new User();
    }

    public function register(): void {if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$d=$_POST;$d['role']=in_array($d['role']??'',['driver','passenger'],true)?$d['role']:'passenger';$errors=Validator::user($d);if($this->users->findByEmail($d['email']??''))$errors['email']='Email is already registered.';if($errors){render('auth/register',['errors'=>$errors,'old'=>$d]);return;}try{$id=$this->users->create($d);session_regenerate_id(true);$_SESSION['user']=$this->users->find($id);flash('success','Account created. Welcome!');redirect('dashboard');}catch(\Throwable $e){flash('error','Registration could not be completed.');redirect('register');}}render('auth/register',['errors'=>[],'old'=>[]]);}

    public function login(): void {if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$u=$this->users->findByEmail(trim($_POST['email']??''));if($u&&password_verify($_POST['password']??'',$u['password_hash'])){session_regenerate_id(true);$_SESSION['user']=$this->users->find((int)$u['user_id']);flash('success','Signed in successfully.');redirect('dashboard');}render('auth/login',['error'=>'Email or password is incorrect.']);return;}render('auth/login',['error'=>null]);}

    public function logout(): void {require_login();verify_csrf();$_SESSION=[];session_regenerate_id(true);flash('success','You have signed out.');redirect('home');}
}
