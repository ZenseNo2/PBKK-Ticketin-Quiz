<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- Publik ----------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------- Autentikasi ----------
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->post('auth/forgot', 'AuthController::processForgot');
    $routes->get('reset-password/(:alphanum)', 'AuthController::reset/$1');
    $routes->post('auth/reset', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);
$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

// ---------- Profil (semua role) ----------
$routes->get('profile', 'ProfileController::index', ['filter' => 'auth']);
$routes->put('profile', 'ProfileController::update', ['filter' => 'auth']);
$routes->put('profile/password', 'ProfileController::password', ['filter' => 'auth']);

// ---------- Customer ----------
$routes->group('customer', ['filter' => 'role:customer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::customer');
    $routes->get('checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('bookings/(:segment)/receipt', 'PaymentController::receipt/$1');
    $routes->get('bookings/(:segment)/tickets', 'ETicketController::bookingPdf/$1');
    $routes->post('payments', 'PaymentController::store');
    $routes->get('payments/(:segment)', 'PaymentController::show/$1');
    $routes->get('payments/(:segment)/status', 'PaymentController::status/$1');
    $routes->post('payments/(:segment)/proof', 'PaymentController::proof/$1');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulate/$1');
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)', 'ETicketController::show/$1');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
});

// ---------- Khusus admin ----------
$routes->group('admin', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->get('users/new', 'UserController::new');
    $routes->post('users', 'UserController::create');
    $routes->get('users/(:num)/edit', 'UserController::edit/$1');
    $routes->put('users/(:num)', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');
    $routes->delete('users/(:num)', 'UserController::delete/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->get('categories/new', 'CategoryController::new');
    $routes->post('categories', 'CategoryController::create');
    $routes->get('categories/(:num)/edit', 'CategoryController::edit/$1');
    $routes->put('categories/(:num)', 'CategoryController::update/$1');
    $routes->delete('categories/(:num)', 'CategoryController::delete/$1');

    $routes->get('settings', 'SettingController::index');
    $routes->put('settings', 'SettingController::update');
    $routes->get('activity', 'SettingController::activity');
});

// ---------- Portal pengelola: admin & organizer (organizer hanya event miliknya) ----------
$routes->group('admin', ['filter' => 'role:admin,organizer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::admin');

    $routes->get('events', 'EventController::adminIndex');
    $routes->get('events/new', 'EventController::new');
    $routes->post('events', 'EventController::create');
    $routes->get('events/(:num)', 'EventController::manage/$1');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');
    $routes->post('events/(:num)/status', 'EventController::status/$1');
    $routes->post('events/(:num)/officers', 'EventController::addOfficer/$1');
    $routes->delete('events/(:num)/officers/(:num)', 'EventController::removeOfficer/$1/$2');

    $routes->get('ticket-categories', 'TicketController::index');
    $routes->get('events/(:num)/tickets/new', 'TicketController::new/$1');
    $routes->post('events/(:num)/tickets', 'TicketController::create/$1');
    $routes->get('tickets/(:num)/edit', 'TicketController::edit/$1');
    $routes->put('tickets/(:num)', 'TicketController::update/$1');
    $routes->post('tickets/(:num)/toggle', 'TicketController::toggle/$1');
    $routes->delete('tickets/(:num)', 'TicketController::delete/$1');

    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->get('bookings/(:segment)', 'BookingController::adminShow/$1');
    $routes->post('bookings/(:segment)/refund', 'PaymentController::refund/$1');
    $routes->get('payments', 'PaymentController::index');
    $routes->get('payments/(:segment)', 'PaymentController::adminShow/$1');
    $routes->get('payments/(:segment)/proof', 'PaymentController::proofFile/$1');
    $routes->post('payments/(:segment)/verify', 'PaymentController::verify/$1');
    $routes->post('payments/(:segment)/reject', 'PaymentController::reject/$1');
    $routes->get('e-tickets', 'ETicketController::adminIndex');
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export', 'ReportController::export');
});

// ---------- Validasi tiket: officer, organizer, admin ----------
$routes->group('officer', ['filter' => 'role:admin,organizer,officer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::officer');
    $routes->get('scan', 'ValidationController::index');
    $routes->post('scan', 'ValidationController::check');
    $routes->get('history', 'ValidationController::history');
});

// ---------- Webhook: tanpa sesi & CSRF, wajib signature ----------
$routes->post('webhooks/payment', 'PaymentController::webhook');
