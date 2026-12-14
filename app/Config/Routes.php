<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Yuk::index');

// Detail tempat (dibuka dari kartu hasil)
$routes->get('tempat/(:any)', 'Yuk::detail/$1');

foreach (['jelajah', 'hemat', 'malam', 'diskusi', 'hub', 'transit', 'rute', 'mushola', 'kluster', 'nilai'] as $r) {
    $routes->get($r, 'Yuk::' . $r);
}