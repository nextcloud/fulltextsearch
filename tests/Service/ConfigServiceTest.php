<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Service;

use OCA\FullTextSearch\AuditLog\AuditLogger;
use OCA\FullTextSearch\AuditLog\Operation;
use OCA\FullTextSearch\Service\ConfigService;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class ConfigServiceTest extends TestCase {
	private AuditLogger&MockObject $auditLogger;
	private ConfigService $service;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();

		$this->auditLogger = $this->createMock(AuditLogger::class);
		$this->service = new ConfigService(
			$this->createMock(IAppConfig::class),
			$this->createMock(IConfig::class),
			$this->auditLogger,
		);
	}

	public function testSetConfigLogsSavedKeys(): void {
		$this->auditLogger->expects($this->once())
			->method('log')
			->with(Operation::SettingsUpdated, 'Full text search settings were changed: %s', ['keys' => 'search_platform, tick_ttl']);

		$this->service->setConfig(['search_platform' => 'OCA\Platform', 'unknown' => 'x', 'tick_ttl' => 1800]);
	}

	public function testSetConfigWithoutKnownKeysLogsNothing(): void {
		$this->auditLogger->expects($this->never())->method('log');

		$this->service->setConfig(['unknown' => 'x']);
	}
}
