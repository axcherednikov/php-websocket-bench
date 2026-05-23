<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

use Amp\Http\Server\DefaultErrorHandler;
use Amp\Http\Server\Request;
use Amp\Http\Server\Response;
use Amp\Http\Server\SocketHttpServer;
use Amp\Socket\InternetAddress;
use Amp\Websocket\Parser\Rfc6455ParserFactory;
use Amp\Websocket\Server\Rfc6455Acceptor;
use Amp\Websocket\Server\Rfc6455ClientFactory;
use Amp\Websocket\Server\Websocket;
use Amp\Websocket\Server\WebsocketAcceptor;
use Amp\Websocket\Server\WebsocketClientHandler;
use Amp\Websocket\WebsocketClient;
use Psr\Log\NullLogger;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/bootstrap.php';

$logger = new NullLogger();
$server = SocketHttpServer::createForDirectAccess($logger);
$connections = serverAcceptBenchmarkConnections();

$acceptor = new class implements WebsocketAcceptor {
	private Rfc6455Acceptor $inner;

	public function __construct()
	{
		$this->inner = new Rfc6455Acceptor();
	}

	public function handleHandshake(Request $request): Response
	{
		$response = $this->inner->handleHandshake($request);

		$requested = $request->getHeader('sec-websocket-protocol') ?? '';
		$protocols = array_map('trim', explode(',', $requested));
		if (in_array('bench.v1', $protocols, true)) {
			$response->setHeader('sec-websocket-protocol', 'bench.v1');
		}

		return $response;
	}
};

$handler = new class($connections) implements WebsocketClientHandler {
	private int $accepted = 0;

	private int|float|null $startedAt = null;

	public function __construct(private readonly int $connections)
	{
	}

	public function handleClient(WebsocketClient $client, Request $request, Response $response): void
	{
		if ($this->startedAt === null) {
			$this->startedAt = hrtime(true);
		}

		$this->accepted++;
		$client->close();

		if ($this->accepted >= $this->connections) {
			serverAcceptBenchmarkWriteResult($this->accepted, (hrtime(true) - $this->startedAt) / 1e9);
		}
	}
};

$websocket = new Websocket(
	httpServer: $server,
	logger: $logger,
	acceptor: $acceptor,
	clientHandler: $handler,
	clientFactory: new Rfc6455ClientFactory(
		heartbeatQueue: null,
		rateLimit: null,
		parserFactory: new Rfc6455ParserFactory(
			validateUtf8: true,
			messageSizeLimit: PHP_INT_MAX,
			frameSizeLimit: PHP_INT_MAX,
		),
	),
);

$server->expose(new InternetAddress('127.0.0.1', serverAcceptBenchmarkPort()));
$server->start($websocket, new DefaultErrorHandler());

Amp\trapSignal([SIGTERM, SIGINT]);
$server->stop();
