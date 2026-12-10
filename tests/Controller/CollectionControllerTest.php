<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Controller;

use OCA\FullTextSearch\Controller\CollectionController;
use OCA\FullTextSearch\Service\CollectionService;
use OCP\AppFramework\OCS\OCSException;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class CollectionControllerTest extends TestCase {
	private CollectionService&MockObject $collectionService;
	private IEventDispatcher&MockObject $eventDispatcher;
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
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);

		$this->controller = new CollectionController(
			$this->createMock(IRequest::class),
			$userSession,
			$groupManager,
			$this->collectionService,
			$this->eventDispatcher,
		);
	}

	public function testResetCollectionIsLogged(): void {
		$this->collectionService->expects($this->once())->method('resetCollection')->with('crawler');
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->with($this->callback(static fn (CriticalActionPerformedEvent $event): bool
				=> $event->getLogMessage() === 'Full text search index queue of collection %s was reset'
				&& $event->getParameters() === ['collection' => 'crawler']
				&& $event->getOperation() === 'fulltextsearch.collection.reset'));

		$this->controller->resetCollection('crawler');
	}

	public function testFailedResetIsNotLogged(): void {
		$this->collectionService->method('resetCollection')->willThrowException(new \Exception('failed'));
		$this->eventDispatcher->expects($this->never())->method('dispatchTyped');

		$this->expectException(OCSException::class);
		$this->controller->resetCollection('crawler');
	}
}
