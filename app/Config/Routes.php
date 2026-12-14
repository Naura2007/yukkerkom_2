<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Yuk::index');
$routes->get('tempat/(:any)', 'Yuk::detail/$1');
foreach (['jelajah', 'hemat', 'malam', 'diskusi', 'hub', 'transit', 'rute', 'mushola', 'rekomendasi', 'kluster', 'nilai'] as $r) {
    $routes->get($r, 'Yuk::' . $r);
}

$routes->get('live-query', 'LiveQuery::index');
$routes->post('live-query/run', 'LiveQuery::run');