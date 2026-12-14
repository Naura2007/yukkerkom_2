<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Yuk::index');
foreach (['jelajah', 'hemat', 'malam', 'diskusi', 'hub', 'transit', 'rute', 'mushola', 'kluster', 'nilai'] as $r) {
    $routes->get($r, 'Yuk::' . $r);
}

$routes->get('live-query', 'LiveQuery::index');
$routes->post('live-query/run', 'LiveQuery::run');
