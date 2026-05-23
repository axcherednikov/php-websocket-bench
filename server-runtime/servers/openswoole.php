<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

use OpenSwoole\Http\Request;
use OpenSwoole\WebSocket\Server;

require __DIR__ . '/bootstrap.php';

$connections = serverAcceptBenchmarkConnections();

$server = new Server('127.0.0.1', serverAcceptBenchmarkPort(), Server::SIMPLE_MODE);
$server->set([
	'worker_num' => 1,
	'log_file' => '/dev/null',
]);

$accepted = 0;
$startedAt = null;

$server->on('Open', static function (Server $server, Request $request) use ($connections, &$accepted, &$startedAt): void {
	if ($startedAt === null) {
		$startedAt = hrtime(true);
	}

	$accepted++;

	if ($accepted >= $connections) {
		serverAcceptBenchmarkWriteResult($accepted, (hrtime(true) - $startedAt) / 1e9);
		$server->after(1, static fn() => $server->shutdown());
	}

	$server->close($request->fd);
});

$server->on('Message', static function (): void {
});

$server->start();
