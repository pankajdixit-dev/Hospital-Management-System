<?php 
// this class contains configuration data

class Config{

	private static $envLoaded = false;

	/**
	 * Load environment variables from a local .env file if present (never overrides real env vars).
	 */
	private static function loadEnv(){
		if (self::$envLoaded) {
			return;
		}
		self::$envLoaded = true;

		$envPaths = [
			dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env',
			dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env',
		];

		foreach ($envPaths as $envPath) {
			if (!is_file($envPath) || !is_readable($envPath)) {
				continue;
			}
			$lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			if (!is_array($lines)) {
				continue;
			}
			foreach ($lines as $line) {
				$line = trim($line);
				if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
					continue;
				}
				list($key, $value) = explode('=', $line, 2);
				$key = trim($key);
				$value = trim($value);
				if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
					(substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
					$value = substr($value, 1, -1);
				}
				if ($key !== '' && getenv($key) === false && !isset($_ENV[$key]) && !isset($_SERVER[$key])) {
					putenv("$key=$value");
					$_ENV[$key] = $value;
					$_SERVER[$key] = $value;
				}
			}
		}
	}

	private static function env($key, $default = ''){
		self::loadEnv();
		$val = getenv($key);
		if ($val !== false && $val !== '') {
			return $val;
		}
		if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
			return $_ENV[$key];
		}
		if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
			return $_SERVER[$key];
		}
		return $default;
	}

	// Cloudflare D1 Configuration
	public static function getCfAccountId(){
		return self::env('CF_ACCOUNT_ID', '32cbc60d58af68dc6887fa102e910269');
	}

	public static function getCfDatabaseId(){
		return self::env('CF_D1_DATABASE_ID', 'cad09b26-2be8-4dd3-b788-d9447c4a2b31');
	}

	public static function getCfApiToken(){
		return self::env('CF_API_TOKEN', '');
	}

	public static function getCfD1BaseUrl(){
		$accountId = self::getCfAccountId();
		$databaseId = self::getCfDatabaseId();
		return "https://api.cloudflare.com/client/v4/accounts/{$accountId}/d1/database/{$databaseId}";
	}

	// Legacy / Compatibility getters
	public static function getHost(){
		return 'api.cloudflare.com';
	}

	public static function getPort(){
		return 443;
	}

	public static function getUser(){
		return self::getCfAccountId();
	}

	public static function getPass(){
		return self::getCfApiToken();
	}

	public static function getDbName(){
		return self::env('CF_D1_DATABASE_NAME', 'hpms');
	}

	public static function getSsl(){
		return true;
	}

	public static function getBaseUrl(){
		$val = self::env('BASE_URL', '');
		if ($val !== '') {
			return rtrim($val, '/');
		}
		return '';
	}

	// Constants for backwards compatibility
	const DB_HOST = "api.cloudflare.com";
	const DB_NAME = "hpms";
	const DB_USER = "32cbc60d58af68dc6887fa102e910269";
	const DB_PASSWORD = "";
	const DB_PORT = 443;

	// SYSTEM 
	const SYSTEM_NAME = "EMR - Hospital Management System";
	const SLOGAN = "EMR";

	public function __construct(){}

	// METHODS
	public static function redir($page){
		if (!headers_sent()) {
			header("Location: $page"); 
			exit();
		} else {
			echo "<script>window.location.href=" . json_encode($page) . ";</script>";
			echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($page) . "'></noscript>";
			exit();
		}
	}

	public static function includeD(){
	}

	public static function getMonth(){
		return 2419200;
	}

	public static function getWeek(){
		return 604800;
	}
}
