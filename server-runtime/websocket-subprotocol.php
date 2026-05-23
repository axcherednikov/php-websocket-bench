<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

ini_set('memory_limit', '512M');

if (!extension_loaded('websocket')) {
    fwrite(STDERR, "The websocket extension is not loaded.\n");
    fwrite(STDERR, "Run with: php -d extension=/path/to/websocket.so server-runtime/websocket-subprotocol.php\n");
    exit(1);
}

$extensionEnv = getenv('WEBSOCKET_EXTENSION');
$extension = $extensionEnv !== false && $extensionEnv !== '' ? $extensionEnv : dirname(__DIR__, 2) . '/php-websocket/modules/websocket.so';
if (!is_file($extension)) {
    fwrite(STDERR, "Built extension not found at {$extension}.\n");
    fwrite(STDERR, "Set WEBSOCKET_EXTENSION=/path/to/websocket.so when the extension checkout is elsewhere.\n");
    exit(1);
}

require __DIR__ . '/common.php';

$adapterVersion = phpversion('websocket');

runServerAcceptBenchmark(
	'ext-websocket',
	$adapterVersion !== false ? $adapterVersion : 'loaded',
	__DIR__ . '/servers/websocket-subprotocol.php',
	['-n', '-d', 'extension=' . $extension],
	[],
	'subprotocol',
);
