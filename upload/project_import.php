<?php

$expected_token = getenv('OPENCART_IMPORT_TOKEN');
$provided_token = $_SERVER['HTTP_X_OPENCART_IMPORT_TOKEN'] ?? '';

if ($expected_token === false || $expected_token === '' || !hash_equals($expected_token, $provided_token)) {
	http_response_code(404);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	exit('POST required');
}

if (is_file(__DIR__ . '/config.php')) {
	require_once(__DIR__ . '/config.php');
}

require_once(__DIR__ . '/system/wasmer-config.php');
oc_load_wasmer_config('Catalog');

$sql = file_get_contents('php://input');

if ($sql === false || $sql === '' || strlen($sql) > 5000000) {
	http_response_code(400);
	exit('Invalid SQL payload');
}

$connection = mysqli_init();

if (!$connection) {
	throw new \RuntimeException('Could not initialize the database connection.');
}

$connection->ssl_set(DB_SSL_KEY, DB_SSL_CERT, DB_SSL_CA, null, null);
$flags = MYSQLI_CLIENT_SSL;

if (DB_SSL_CA) {
	$flags |= MYSQLI_CLIENT_SSL_VERIFY_SERVER_CERT;
} elseif (defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
	$flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
} else {
	throw new \RuntimeException('The MySQLi client cannot verify the database TLS connection.');
}

if (!$connection->real_connect(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT, null, $flags)) {
	throw new \RuntimeException('Could not connect to the OpenCart database.');
}

$connection->set_charset('utf8mb4');
$connection->query("SET SESSION sql_mode = ''");

if (!$connection->multi_query($sql)) {
	http_response_code(500);
	error_log('Project database import failed: ' . $connection->errno . ' ' . $connection->error);
	exit('Database import failed');
}

do {
	$result = $connection->store_result();

	if ($result instanceof \mysqli_result) {
		$result->free();
	}

	if (!$connection->more_results()) {
		break;
	}

	if (!$connection->next_result()) {
		http_response_code(500);
		error_log('Project database import failed: ' . $connection->errno . ' ' . $connection->error);
		exit('Database import failed');
	}
} while (true);

$connection->close();

header('Content-Type: text/plain; charset=utf-8');
echo 'Database import completed';
