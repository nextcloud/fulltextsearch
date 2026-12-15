<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Controller;

use OCA\FullTextSearch\AuditLog\AuditLogger;
use OCA\FullTextSearch\AuditLog\Operation;
use OCA\FullTextSearch\Controller\CollectionController;
use OCA\FullTextSearch\Service\CollectionService;
use OCP\AppFramework\OCS\OCSException;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class CollectionControllerTest extends TestCase {
	private CollectionService&MockObject $collectionService;
	private AuditLogger&MockObject $auditLogger;
	private CollectionController $controller;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('admin');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$groupManager = $this->createMock(IGroupManager::class);
		$groupManager->method('isAdmin')->willReturn(true);
		$this->collectionService = $this->createMock(CollectionService::class);
		$this->auditLogger = $this->createMock(AuditLogger::class);

		$this->controller = new CollectionController(
			$this->createMock(IRequest::class),
			$userSession,
			$groupManager,
			$this->collectionService,
			$this->auditLogger,
		);
	}

	public function testResetCollectionIsLogged(): void {
		$this->collectionService->expects($this->once())->method('resetCollection')->with('crawler');
		$this->auditLogger->expects($this->once())
			->method('log')
			->with(Operation::CollectionReset, 'Full text search index queue of collection %s was reset', ['collection' => 'crawler']);

		$this->controller->resetCollection('crawler');
	}

	public function testFailedResetIsNotLogged(): void {
		$this->collectionService->method('resetCollection')->willThrowException(new \Exception('failed'));
		$this->auditLogger->expects($this->never())->method('log');

		$this->expectException(OCSException::class);
		$this->controller->resetCollection('crawler');
	}
}
