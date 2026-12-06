<?php

use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */
$router->group('', function (Router $router) {
	$router->get('/', function () {
		echo '<!doctype html>'
			. '<html lang="en">'
			. '<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
			. '<title>Hello World</title></head>'
			. '<body><main><h1>Hello World!</h1></main></body>'
			. '</html>';
	});
}, [SecurityHeadersMiddleware::class]);
