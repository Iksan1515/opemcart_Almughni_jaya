<?php

function oc_load_wasmer_config(string $application): void {
	if (defined('DIR_APPLICATION')) {
		return;
	}

	$db_hostname = getenv('DB_HOST');
	$db_username = getenv('DB_USERNAME');
	$db_password = getenv('DB_PASSWORD');
	$db_database = getenv('DB_NAME');

	if ($db_hostname === false && $db_username === false && $db_password === false && $db_database === false) {
		return;
	}

	if ($db_hostname === false || $db_hostname === '' || $db_username === false || $db_username === '' || $db_password === false || $db_database === false || $db_database === '') {
		throw new \RuntimeException('Wasmer database environment configuration is incomplete.');
	}

	$db_port = getenv('DB_PORT');
	$db_port = $db_port === false || $db_port === '' ? '3306' : $db_port;

	if (!ctype_digit($db_port) || (int)$db_port < 1 || (int)$db_port > 65535) {
		throw new \RuntimeException('Wasmer database port must be a valid TCP port.');
	}

	$db_prefix = getenv('DB_PREFIX') ?: 'oc_';

	if (!preg_match('/\A[a-z0-9_]*\z/', $db_prefix)) {
		throw new \RuntimeException('Wasmer database table prefix contains unsupported characters.');
	}

	$host = $_SERVER['HTTP_HOST'] ?? '';

	if (!preg_match('/\A[a-zA-Z0-9.-]+(?::[0-9]{1,5})?\z/', $host)) {
		throw new \RuntimeException('Unable to determine the public host for the Wasmer application.');
	}

	$forwarded_protocol = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
	$scheme = $forwarded_protocol === 'https' || (!in_array($forwarded_protocol, ['http', 'https'], true) && (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')) ? 'https' : 'http';
	$http_server = $scheme . '://' . $host . '/upload/';
	$dir_opencart = dirname(__DIR__) . DIRECTORY_SEPARATOR;
	$dir_system = $dir_opencart . 'system' . DIRECTORY_SEPARATOR;

	define('APPLICATION', $application);
	define('HTTP_SERVER', $application === 'Admin' ? $http_server . 'admin/' : $http_server);
	define('HTTP_CATALOG', $http_server);
	define('OPENCART_SERVER', 'https://www.opencart.com/');

	define('DIR_OPENCART', $dir_opencart);
	define('DIR_APPLICATION', DIR_OPENCART . ($application === 'Admin' ? 'admin/' : 'catalog/'));
	define('DIR_EXTENSION', DIR_OPENCART . 'extension/');
	define('DIR_IMAGE', DIR_OPENCART . 'image/');
	define('DIR_SYSTEM', $dir_system);
	define('DIR_CATALOG', DIR_OPENCART . 'catalog/');
	define('DIR_STORAGE', DIR_SYSTEM . 'storage/');
	define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
	define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
	define('DIR_CONFIG', DIR_SYSTEM . 'config/');
	define('DIR_CACHE', DIR_STORAGE . 'cache/');
	define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
	define('DIR_LOGS', DIR_STORAGE . 'logs/');
	define('DIR_SESSION', DIR_STORAGE . 'session/');
	define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

	define('DB_DRIVER', 'mysqli');
	define('DB_HOSTNAME', $db_hostname);
	define('DB_USERNAME', $db_username);
	define('DB_PASSWORD', $db_password);
	define('DB_DATABASE', $db_database);
	define('DB_PORT', (int)$db_port);
	define('DB_PREFIX', $db_prefix);
	define('DB_SSL_KEY', getenv('DB_SSL_KEY') ?: '');
	define('DB_SSL_CERT', getenv('DB_SSL_CERT') ?: '');
	define('DB_SSL_CA', getenv('DB_SSL_CA') ?: '');
	define('DB_SSL', true);
	define('WASMER_ENV_CONFIG', true);
}
