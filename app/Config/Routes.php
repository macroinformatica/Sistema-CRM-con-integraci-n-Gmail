<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// --- Autenticación (igual que en el proyecto original) ---
$routes->get('/', 'AuthController::index');
$routes->post('/auth/login', 'AuthController::login');
$routes->get('/logout', 'AuthController::logout');

$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::sendResetLink');
$routes->get('reset-password/(:segment)', 'AuthController::resetPassword/$1');
$routes->post('reset-password/(:segment)', 'AuthController::updatePassword/$1');

// --- Zona protegida: plantilla admin + sidebar ---
$routes->group('', ['filter' => 'AuthCheck'], function ($routes) {
    $routes->get('/dashboard', 'Admin\DashboardController::index');

    $routes->get('profile', 'Admin\ProfileController::edit');
    $routes->post('profile/update', 'Admin\ProfileController::update');
    $routes->post('profile/change-password', 'Admin\ProfileController::changePassword');

    // --- Capa 2: importación de contactos desde Excel/CSV ---
    $routes->get('contactos/importar', 'Admin\ContactImportController::index');
    $routes->get('contactos/importar/nuevo', 'Admin\ContactImportController::form');
    $routes->post('contactos/importar/subir', 'Admin\ContactImportController::upload');
    $routes->get('contactos/importar/reporte/(:num)', 'Admin\ContactImportController::report/$1');

    // A partir de aquí agrega las rutas de los módulos de tu nuevo proyecto.
});
