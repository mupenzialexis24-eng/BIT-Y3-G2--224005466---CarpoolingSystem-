<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'RideShare | Online Carpooling') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e(app_url('home')) ?>">Ride<span>Share</span></a>
        <nav aria-label="Main navigation">
            <a href="<?= e(app_url('trips')) ?>">Find rides</a>
            <?php if (current_user()): ?>
                <?php if (current_user()['role'] === 'driver'): ?>
                    <a href="<?= e(app_url('trips/create')) ?>">Offer a ride</a>
                    <a href="<?= e(app_url('trips/mine')) ?>">My trips</a>
                <?php else: ?>
                    <a href="<?= e(app_url('bookings')) ?>">My bookings</a>
                    <a href="<?= e(app_url('payments')) ?>">Payments</a>
                <?php endif; ?>
                <span class="nav-user">Hi, <?= e(current_user()['username']) ?></span>
                <form class="inline-form" method="post" action="<?= e(app_url('logout')) ?>">
                    <?= csrf_field() ?><button class="nav-button" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(app_url('login')) ?>">Log in</a>
                <a class="nav-cta" href="<?= e(app_url('register')) ?>">Join now</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
<?php if ($message = get_flash()): ?>
    <div class="alert <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endif; ?>
