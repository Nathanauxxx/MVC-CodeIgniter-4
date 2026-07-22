<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', static function () {
    return \Config\Services::response()->setJSON([
        'status' => 'online',
        'message' => 'API de Gestão de Propostas rodando com sucesso.',
        'version' => 'v1',
        'endpoints' => [
            'clientes' => '/api/v1/clientes',
            'propostas' => '/api/v1/propostas'
        ]
    ]);
});

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function ($routes) {
    // Clientes
    $routes->post('clientes', 'Clientes::create');
    $routes->get('clientes/(:num)', 'Clientes::show/$1');

    // Propostas
    $routes->get('propostas', 'Propostas::index');
    $routes->post('propostas', 'Propostas::create');
    $routes->get('propostas/(:num)', 'Propostas::show/$1');
    $routes->patch('propostas/(:num)', 'Propostas::update/$1');
    $routes->delete('propostas/(:num)', 'Propostas::delete/$1');
    
    // Status transistions
    $routes->post('propostas/(:num)/submit', 'Propostas::submit/$1');
    $routes->post('propostas/(:num)/approve', 'Propostas::approve/$1');
    $routes->post('propostas/(:num)/reject', 'Propostas::reject/$1');
    $routes->post('propostas/(:num)/cancel', 'Propostas::cancel/$1');
    
    // Auditoria
    $routes->get('propostas/(:num)/auditoria', 'Propostas::auditoria/$1');
});
