<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FullTextSearch\Tests\Command;

use OC\FullTextSearch\Model\IndexDocument;
use OCA\FullTextSearch\Command\DocumentIndex;
use OCA\FullTextSearch\Exceptions\IndexDoesNotExistException;
use OCA\FullTextSearch\Model\Index;
use OCA\FullTextSearch\Model\PlatformWrapper;
use OCA\FullTextSearch\Model\ProviderWrapper;
use OCA\FullTextSearch\Service\IndexService;
use OCA\FullTextSearch\Service\PlatformService;
use OCA\FullTextSearch\Service\ProviderService;
use OCP\FullTextSearch\IFullTextSearchPlatform;
use OCP\FullTextSearch\IFullTextSearchProvider;
use OCP\FullTextSearch\Model\IIndex;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Test\TestCase;

class DocumentIndexTest extends TestCase {
	private IndexService&MockObject $indexService;
	private IFullTextSearchProvider&MockObject $provider;
	private IFullTextSearchPlatform&MockObject $platform;
	private DocumentIndex $command;

	#[\Override]
	protected function setUp(): void {
		parent::setUp();

		$this->indexService = $this->createMock(IndexService::class);
		$this->provider = $this->createMock(IFullTextSearchProvider::class);
		$this->platform = $this->createMock(IFullTextSearchPlatform::class);

		$providerService = $this->createMock(ProviderService::class);
		$providerService->method('getProvider')->with('files')
			->willReturn(new ProviderWrapper('files_fulltextsearch', $this->provider));

		$platformWrapper = new PlatformWrapper('fulltextsearch_elasticsearch', 'Platform');
		$platformWrapper->setPlatform($this->platform);
		$platformService = $this->createMock(PlatformService::class);
		$platformService->method('getPlatform')->willReturn($platformWrapper);

		$this->command = new DocumentIndex($providerService, $platformService, $this->indexService);
	}

	/**
	 * @return int[] status of the index when the provider fills the document, and when the platform indexes it
	 */
	private function runCommand(): array {
		$statuses = [];
		$this->provider->expects($this->once())->method('updateDocument')
			->willReturnCallback(function (IIndex $index) use (&$statuses): IndexDocument {
				$statuses[] = $index->getStatus();
				$document = new IndexDocument('files', '42');
				$document->setIndex($index);

				return $document;
			});
		$this->platform->expects($this->once())->method('indexDocument')
			->willReturnCallback(function (IndexDocument $document) use (&$statuses): IIndex {
				$statuses[] = $document->getIndex()->getStatus();

				return $document->getIndex();
			});

		$this->command->run(new ArrayInput(['userId' => 'alice', 'providerId' => 'files', 'documentId' => '42']), new NullOutput());

		return $statuses;
	}

	public function testIndexedDocumentIsFilledInFull(): void {
		$index = new Index('files', '42', 'local');
		$index->setStatus(IIndex::INDEX_OK, true);
		$this->indexService->method('getIndex')->with('files', '42', '')->willReturn($index);

		$this->assertSame([IIndex::INDEX_OK | IIndex::INDEX_FULL, IIndex::INDEX_OK | IIndex::INDEX_FULL], $this->runCommand());
	}

	public function testUnknownDocumentIsFilledInFull(): void {
		$this->indexService->method('getIndex')->willThrowException(new IndexDoesNotExistException());

		$this->assertSame([IIndex::INDEX_FULL, IIndex::INDEX_FULL], $this->runCommand());
	}
}
