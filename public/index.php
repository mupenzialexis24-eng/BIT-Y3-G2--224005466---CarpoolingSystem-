<?php
declare(strict_types=1);
$configFile = dirname(__DIR__) . '/config.php';
if (!file_exists($configFile)) { http_response_code(500); exit('Configuration missing. Copy config.example.php to config.php and set database credentials.'); }
$config = require $configFile;
ini_set('display_errors', $config['app']['environment'] === 'development' ? '1' : '0');
error_reporting(E_ALL);
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
session_start();
require dirname(__DIR__) . '/src/Support/helpers.php';
// Lightweight PSR-4-style autoloading: App\Controllers\TripController -> src/Controllers/TripController.php
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    }
});
use App\Controllers\{HomeController, AuthController, DashboardController, TripController, BookingController, PaymentController, UserController, ApiController};
// One front controller maps each URL to a controller action (Day 8 MVC pattern).
$routes = [
    'home' => [HomeController::class, 'home'],
    'register' => [AuthController::class, 'register'],
    'login' => [AuthController::class, 'login'],
    'logout' => [AuthController::class, 'logout'],
    'dashboard' => [DashboardController::class, 'dashboard'],
    'trips' => [TripController::class, 'trips'],
    'trip-form' => [TripController::class, 'tripForm'],
    'trip-delete' => [TripController::class, 'tripDelete'],
    'bookings' => [BookingController::class, 'bookings'],
    'booking-form' => [BookingController::class, 'bookingForm'],
    'booking-delete' => [BookingController::class, 'bookingDelete'],
    'payments' => [PaymentController::class, 'payments'],
    'payment-form' => [PaymentController::class, 'paymentForm'],
    'payment-delete' => [PaymentController::class, 'paymentDelete'],
    'users' => [UserController::class, 'users'],
    'user-form' => [UserController::class, 'userForm'],
    'user-delete' => [UserController::class, 'userDelete'],
    'api/trips' => [ApiController::class, 'apiTrips'],
];
$route = $_GET['route'] ?? 'home';
if (!isset($routes[$route])) { http_response_code(404); render('error', ['message' => 'The page you requested was not found.']); exit; }
try {
    [$controllerClass, $action] = $routes[$route];
    (new $controllerClass())->$action();
} catch (Throwable $e) {
    error_log(date('c') . ' ' . $e . PHP_EOL, 3, dirname(__DIR__) . '/storage/logs/app.log');
    http_response_code(500);
    if ($config['app']['environment'] === 'development') echo '<pre>' . e($e->getMessage()) . '</pre>';
    else render('error', ['message' => 'Something went wrong. Please try again later.']);
}
