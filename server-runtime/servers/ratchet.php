<?php

/*
 * Copyright (c) 2026 Aleksandr Cherednikov
 * Licensed under the MIT License. See LICENSE for details.
 */


declare(strict_types=1);

use Ratchet\ConnectionInterface;
use Ratchet\Http\HttpServer;
use Ratchet\MessageComponentInterface;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;
use React\EventLoop\LoopInterface;
use React\Socket\SocketServer;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/bootstrap.php';

final class RatchetAcceptCloseComponent implements MessageComponentInterface
{
	private int $accepted = 0;
	private ?int $startedAt = null;

	public function __construct(
		private readonly int $connections,
		private readonly LoopInterface $loop,
	) {
	}

	public function onOpen(ConnectionInterface $conn): void
	{
		if ($this->startedAt === null) {
			$this->startedAt = hrtime(true);
		}

		$this->accepted++;

		if ($this->accepted >= $this->connections) {
			serverAcceptBenchmarkWriteResult($this->accepted, (hrtime(true) - $this->startedAt) / 1e9);
			$this->loop->addTimer(0.001, $this->loop->stop(...));
		}
	}

	public function onMessage(ConnectionInterface $from, $msg): void
	{
	}

	public function onClose(ConnectionInterface $conn): void
	{
	}

	public function onError(ConnectionInterface $conn, Exception $e): void
	{
		$conn->close();
	}

	public function accepted(): int
	{
		return $this->accepted;
	}

	public function startedAt(): ?int
	{
		return $this->startedAt;
	}
}

$loop = Loop::get();
$component = new RatchetAcceptCloseComponent(serverAcceptBenchmarkConnections(), $loop);
$socket = new SocketServer('127.0.0.1:' . serverAcceptBenchmarkPort(), [], $loop);
$server = new IoServer(new HttpServer(new WsServer($component)), $socket, $loop);
$server->run();

serverAcceptBenchmarkWriteFallbackResult($component->accepted(), $component->startedAt());
