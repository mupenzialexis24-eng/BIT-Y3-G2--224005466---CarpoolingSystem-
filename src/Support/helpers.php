<?php
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $route, array $params=[]): string { return 'index.php?route='.rawurlencode($route).($params?'&'.http_build_query($params):''); }
function redirect(string $route): never { header('Location: '.url($route)); exit; }
function flash(string $type,string $message): void { $_SESSION['flash'][]=['type'=>$type,'message'=>$message]; }
function take_flashes(): array { $m=$_SESSION['flash']??[]; unset($_SESSION['flash']); return $m; }
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){ http_response_code(403); exit('Invalid security token. Refresh and try again.'); } }
function current_user(): ?array { return $_SESSION['user']??null; }
function require_login(): void { if(!current_user()){ flash('error','Please sign in first.'); redirect('login'); } }
function render(string $view,array $data=[]): void { extract($data); $viewFile=dirname(__DIR__).'/Views/'.$view.'.php'; require dirname(__DIR__).'/Views/layout.php'; }

function require_admin(): void { require_login(); if (current_user()['role'] !== 'admin') { http_response_code(403); render('error', ['message' => 'Administrator access is required.']); exit; } }
