<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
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

$server->on('Handshake', static function (Request $request, Response $response) use ($connections, &$accepted, &$startedAt): bool {
	if ($startedAt === null) {
		$startedAt = hrtime(true);
	}

	$key = $request->header['sec-websocket-key'] ?? '';
	$accept = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
	$requested = $request->header['sec-websocket-protocol'] ?? '';
	$protocols = array_map('trim', explode(',', $requested));

	$response->status(101);
	$response->header('Upgrade', 'websocket');
	$response->header('Connection', 'Upgrade');
	$response->header('Sec-WebSocket-Accept', $accept);

	if (in_array('bench.v1', $protocols, true)) {
		$response->header('Sec-WebSocket-Protocol', 'bench.v1');
	}

	$response->end();
	$accepted++;

	if ($accepted >= $connections) {
		serverAcceptBenchmarkWriteResult($accepted, (hrtime(true) - $startedAt) / 1e9);
	}

	return true;
});

$server->on('Open', static function (Server $server, Request $request) use ($connections, &$accepted): void {
	if ($accepted >= $connections) {
		$server->after(1, static fn() => $server->shutdown());
	}

	$server->close($request->fd);
});

$server->on('Message', static function (): void {
});

$server->start();
