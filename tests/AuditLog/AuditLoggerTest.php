<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\AuditLog;

use OCA\FullTextSearch\AuditLog\AuditLogger;
use OCA\FullTextSearch\AuditLog\Operation;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class AuditLoggerTest extends TestCase {
	private IEventDispatcher&MockObject $eventDispatcher;
	private AuditLogger $auditLogger;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->auditLogger = new AuditLogger($this->eventDispatcher);
	}

	public function testLog(): void {
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->with($this->callback(function (CriticalActionPerformedEvent $event): bool {
				$this->assertSame('Collection %s was reset', $event->getLogMessage());
				$this->assertSame(['collection' => 'crawler'], $event->getParameters());
				$this->assertFalse($event->getObfuscateParameters());
				$this->assertTrue(AuditEvents::hasOperation($event, 'fulltextsearch.collection.reset'));
				return true;
			}));

		$this->auditLogger->log(Operation::CollectionReset, 'Collection %s was reset', ['collection' => 'crawler']);
	}
}
