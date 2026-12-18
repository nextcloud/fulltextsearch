<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Service;

use Exception;
use OC\FullTextSearch\Model\IndexDocument;
use OCA\FullTextSearch\Model\Index;
use OCA\FullTextSearch\Service\IndexesService;
use OCA\FullTextSearch\Service\IndexService;
use OCA\FullTextSearch\Service\PlatformService;
use OCA\FullTextSearch\Service\ProviderService;
use OCP\Files\StorageNotAvailableException;
use OCP\FullTextSearch\IFullTextSearchPlatform;
use OCP\FullTextSearch\IFullTextSearchProvider;
use OCP\FullTextSearch\Model\IIndex;
use OCP\FullTextSearch\Model\IIndexOptions;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class IndexServiceTest extends TestCase {
	private IndexesService&MockObject $indexesService;
	private IFullTextSearchPlatform&MockObject $platform;
	private IFullTextSearchProvider&MockObject $provider;
	private IndexService $service;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();

		$this->indexesService = $this->createMock(IndexesService::class);
		$this->platform = $this->createMock(IFullTextSearchPlatform::class);
		$this->provider = $this->createMock(IFullTextSearchProvider::class);

		$this->service = new IndexService(
			$this->indexesService,
			$this->createMock(ProviderService::class),
			$this->createMock(PlatformService::class),
		);
	}

	private function queuedIndex(): Index {
		$index = new Index('files', '42', 'collection');
		$index->setStatus(IIndex::INDEX_CONTENT);
		return $index;
	}

	public function testDocumentOfUnavailableStorageStaysQueued(): void {
		$index = $this->queuedIndex();
		$this->provider->method('updateDocument')->willThrowException(new StorageNotAvailableException());

		$this->platform->expects($this->never())->method('deleteIndexes');
		$this->platform->expects($this->never())->method('indexDocument');
		$this->indexesService->expects($this->never())->method('deleteIndex');
		$this->indexesService->expects($this->never())->method('update');

		$this->service->updateDocument($this->platform, $this->provider, $index);

		$this->assertTrue($index->isStatus(IIndex::INDEX_CONTENT));
	}

	private function indexedDocument(int $status): IndexDocument {
		$index = new Index('files', '42', 'collection');
		$index->setStatus($status, true);
		$this->indexesService->method('getIndex')->with('files', '42', 'collection')->willReturn($index);

		return new IndexDocument('files', '42');
	}

	private function compareWithCurrentIndex(IndexDocument $document, bool $force = false): array {
		$options = $this->createMock(IIndexOptions::class);
		$options->method('getOption')->willReturn('');
		$options->method('getOptionBool')->with('force', false)->willReturn($force);

		return $this->service->updateDocumentsWithCurrIndex($this->provider, 'collection', [$document], $options);
	}

	public function testChangedDocumentIsIndexedInFull(): void {
		$document = $this->indexedDocument(IIndex::INDEX_OK);
		$this->provider->method('isDocumentUpToDate')->willReturn(false);

		$this->assertSame([$document], $this->compareWithCurrentIndex($document));
		$this->assertTrue($document->getIndex()->isStatus(IIndex::INDEX_META));
		$this->assertTrue($document->getIndex()->isStatus(IIndex::INDEX_CONTENT));
		$this->assertTrue($document->getIndex()->isStatus(IIndex::INDEX_PARTS));
	}

	public function testUpToDateDocumentIsSkipped(): void {
		$document = $this->indexedDocument(IIndex::INDEX_OK);
		$this->provider->method('isDocumentUpToDate')->willReturn(true);

		$this->assertSame([], $this->compareWithCurrentIndex($document));
		$this->assertSame(IIndex::INDEX_OK, $document->getIndex()->getStatus());
	}

	public function testQueuedDocumentKeepsItsStatus(): void {
		$document = $this->indexedDocument(IIndex::INDEX_OK | IIndex::INDEX_META);
		$this->provider->expects($this->never())->method('isDocumentUpToDate');

		$this->assertSame([$document], $this->compareWithCurrentIndex($document));
		$this->assertSame(IIndex::INDEX_OK | IIndex::INDEX_META, $document->getIndex()->getStatus());
	}

	public function testForcedDocumentIsIndexedInFull(): void {
		$document = $this->indexedDocument(IIndex::INDEX_OK);
		$this->provider->expects($this->never())->method('isDocumentUpToDate');

		$this->assertSame([$document], $this->compareWithCurrentIndex($document, true));
		$this->assertSame(IIndex::INDEX_OK | IIndex::INDEX_FULL, $document->getIndex()->getStatus());
	}

	public function testMissingDocumentIsRemoved(): void {
		$index = $this->queuedIndex();
		$this->provider->method('updateDocument')->willThrowException(new Exception());

		$this->platform->expects($this->once())->method('deleteIndexes')->with([$index]);
		$this->indexesService->expects($this->once())->method('deleteIndex')->with($index);

		$this->service->updateDocument($this->platform, $this->provider, $index);
	}
}
