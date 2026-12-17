<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class DeprecationMiddleware
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		if (ApiVersionMiddleware::versionPourRequete($this->app) !== 1) {
			return;
		}
		$response = $this->app->response();
		$response->header('Deprecation', 'true');
		$response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
		$response->header('Link', '</api/v2/livraisons>; rel="successor-version"');
	}
}
