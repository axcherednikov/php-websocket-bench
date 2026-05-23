<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;
use Workerman\Worker;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/bootstrap.php';

$roundDir = serverAcceptBenchmarkRoundDir();
$connections = serverAcceptBenchmarkConnections();

Worker::$daemonize = false;
Worker::$pidFile = $roundDir . '/workerman.pid';
Worker::$logFile = $roundDir . '/workerman.log';
Worker::$stdoutFile = '/dev/null';

$worker = new Worker('websocket://127.0.0.1:' . serverAcceptBenchmarkPort());
$worker->count = 1;

$accepted = 0;
$startedAt = null;

$worker->onWebSocketConnect = static function (TcpConnection $connection, Request $request): void {
	$header = $request->header('sec-websocket-protocol', '');
	$requested = is_string($header) ? $header : '';
	$protocols = array_map('trim', explode(',', $requested));

	if (in_array('bench.v1', $protocols, true)) {
		$connection->headers = ['Sec-WebSocket-Protocol: bench.v1'];
	}
};

$worker->onWebSocketConnected = static function (TcpConnection $connection) use ($connections, &$accepted, &$startedAt): void {
	if ($startedAt === null) {
		$startedAt = hrtime(true);
	}

	$accepted++;

	if ($accepted >= $connections) {
		serverAcceptBenchmarkWriteResult($accepted, (hrtime(true) - $startedAt) / 1e9);
		Workerman\Timer::add(0.001, static fn() => Worker::stopAll(), [], false);
	}

	$connection->close();
};

Worker::runAll();
