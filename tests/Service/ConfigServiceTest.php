<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Service;

use OCA\FullTextSearch\Service\ConfigService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IConfig;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class ConfigServiceTest extends TestCase {
	private IEventDispatcher&MockObject $eventDispatcher;
	private ConfigService $service;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();

		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->service = new ConfigService(
			$this->createMock(IAppConfig::class),
			$this->createMock(IConfig::class),
			$this->eventDispatcher,
		);
	}

	public function testSetConfigLogsSavedKeys(): void {
		$events = [];
		$this->eventDispatcher->method('dispatchTyped')
			->willReturnCallback(static function (CriticalActionPerformedEvent $event) use (&$events): void {
				$events[] = $event;
			});

		$this->service->setConfig(['search_platform' => 'OCA\Platform', 'unknown' => 'x', 'tick_ttl' => 1800]);

		$this->assertCount(1, $events);
		$this->assertSame('Full text search settings were changed: %s', $events[0]->getLogMessage());
		$this->assertSame(['keys' => 'search_platform, tick_ttl'], $events[0]->getParameters());
		$this->assertSame('fulltextsearch.settings.updated', $events[0]->getOperation());
	}

	public function testSetConfigWithoutKnownKeysLogsNothing(): void {
		$this->eventDispatcher->expects($this->never())->method('dispatchTyped');

		$this->service->setConfig(['unknown' => 'x']);
	}
}
