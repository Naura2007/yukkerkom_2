<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Yuk::index');
$routes->get('tempat/(:any)', 'Yuk::detail/$1');
foreach (['jelajah', 'hemat', 'malam', 'diskusi', 'hub', 'transit', 'rute', 'mushola', 'rekomendasi', 'kluster'] as $r) {
    $routes->get($r, 'Yuk::' . $r);
}
