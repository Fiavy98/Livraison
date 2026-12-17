<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class ApiVersionMiddleware
{
	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$version = self::versionPourRequete($this->app);
		if ($version !== null) {
			$this->app->response()->header('X-API-Version', (string) $version);
		}
	}

	public static function versionPourRequete(Engine $app): ?int
	{
		$path = parse_url($app->request()->url, PHP_URL_PATH) ?: '';
		if ($path === '/api/v1' || strpos($path, '/api/v1/') === 0) {
			return 1;
		}
		if ($path === '/api/v2' || strpos($path, '/api/v2/') === 0) {
			return 2;
		}
		if ($path === '/api/livraisons' || strpos($path, '/api/livraisons/') === 0) {
			return self::versionPourAccept((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
		}
		return null;
	}

	public static function versionPourAccept(string $accept): int
	{
		$choix = 1;
		$meilleureQualite = 0.0;
		foreach (explode(',', $accept) as $mediaType) {
			$parts = array_map('trim', explode(';', $mediaType));
			if (!preg_match('/^application\/vnd\.livraison\.v([12])\+json$/i', $parts[0], $match)) {
				continue;
			}
			$qualite = 1.0;
			foreach (array_slice($parts, 1) as $parameter) {
				if (preg_match('/^q\s*=\s*(0(?:\.\d+)?|1(?:\.0+)?)$/i', $parameter, $q)) {
					$qualite = (float) $q[1];
				}
			}
			if ($qualite > $meilleureQualite) {
				$choix = (int) $match[1];
				$meilleureQualite = $qualite;
			}
		}
		return $choix;
	}
}
