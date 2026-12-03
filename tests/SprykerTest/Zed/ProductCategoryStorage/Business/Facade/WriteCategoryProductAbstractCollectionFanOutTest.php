<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductCategoryStorage\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryStoreTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\ProductCategoryStorage\Persistence\Map\SpyProductAbstractCategoryStorageTableMap;
use Orm\Zed\ProductCategoryStorage\Persistence\SpyProductAbstractCategoryStorageQuery;
use Spryker\Client\Kernel\Container;
use Spryker\Client\Queue\QueueDependencyProvider;
use Spryker\Shared\ProductCategoryStorage\ProductCategoryStorageConfig as SharedProductCategoryStorageConfig;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\ProductCategoryStorage\Business\ProductCategoryStorageBusinessFactory;
use Spryker\Zed\ProductCategoryStorage\Business\ProductCategoryStorageFacade;
use Spryker\Zed\ProductCategoryStorage\ProductCategoryStorageConfig;
use SprykerTest\Zed\ProductCategoryStorage\ProductCategoryStorageBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductCategoryStorage
 * @group Business
 * @group Facade
 * @group WriteCategoryProductAbstractCollectionFanOutTest
 * Add your own group annotations below this line
 */
class WriteCategoryProductAbstractCollectionFanOutTest extends Unit
{
    protected const string STORE_DE = 'DE';

    protected const string LOCALE_DE = 'de_DE';

    protected const string LOCALE_EN = 'en_US';

    protected const int NUMBER_OF_PRODUCT_ABSTRACTS = 3;

    protected ProductCategoryStorageBusinessTester $tester;

    protected CategoryTransfer $categoryTransfer;

    /**
     * @var list<int>
     */
    protected array $productAbstractIds = [];

    /**
     * @var list<array{string, array<\Generated\Shared\Transfer\EventEntityTransfer>}>
     */
    protected array $triggeredEvents = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(QueueDependencyProvider::QUEUE_ADAPTERS, function (Container $container) {
            return [
                $this->tester->getLocator()->rabbitMq()->client()->createQueueAdapter(),
                $container->getLocator()->symfonyMessenger()->client()->createQueueAdapter(),
            ];
        });

        $storeTransfer = $this->tester->haveStore([
            StoreTransfer::NAME => static::STORE_DE,
            StoreTransfer::AVAILABLE_LOCALE_ISO_CODES => [static::LOCALE_DE, static::LOCALE_EN],
        ]);
        $this->categoryTransfer = $this->tester->haveLocalizedCategory([
            CategoryTransfer::PARENT_CATEGORY_NODE => $this->tester->getRootCategoryNode()->toArray(),
        ]);
        $this->tester->haveCategoryStoreRelation($this->categoryTransfer->getIdCategoryOrFail(), $storeTransfer->getIdStoreOrFail());

        for ($index = 0; $index < static::NUMBER_OF_PRODUCT_ABSTRACTS; $index++) {
            $idProductAbstract = $this->tester->haveFullProduct()->getFkProductAbstractOrFail();
            $this->tester->assignProductToCategory($this->categoryTransfer->getIdCategoryOrFail(), $idProductAbstract);
            $this->productAbstractIds[] = $idProductAbstract;
        }

        SpyProductAbstractCategoryStorageQuery::create()->filterByFkProductAbstract_In($this->productAbstractIds)->delete();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->tester->cleanStaticProperty();
    }

    public function testWriteCollectionByCategoryNodeEventsWritesInPlaceWhenProductAbstractCountIsWithinThreshold(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getWrittenProductAbstractIds());
    }

    public function testWriteCollectionByCategoryNodeEventsTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS - 1, 2);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->getWrittenProductAbstractIds());
        $this->assertTriggeredPublishEvents([2, 1]);
    }

    public function testWriteCollectionByCategoryIsActiveAndCategoryKeyEventsTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(1, 1);
        $eventEntityTransfer = (new EventEntityTransfer())
            ->setId($this->categoryTransfer->getIdCategoryOrFail())
            ->setModifiedColumns([SpyCategoryTableMap::COL_IS_ACTIVE]);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryIsActiveAndCategoryKeyEvents([$eventEntityTransfer]);

        // Assert
        $this->assertSame([], $this->getWrittenProductAbstractIds());
        $this->assertTriggeredPublishEvents([1, 1, 1]);
    }

    public function testWriteCollectionByCategoryStoreEventsWritesInPlaceWhenProductAbstractCountIsWithinThreshold(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryStoreEvents([$this->createCategoryStoreEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getWrittenProductAbstractIds());
    }

    public function testWriteCollectionByCategoryStoreEventsTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS - 1, 2);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryStoreEvents([$this->createCategoryStoreEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->getWrittenProductAbstractIds());
        $this->assertTriggeredPublishEvents([2, 1]);
    }

    public function testWriteCollectionByCategoryNodeEventsCountsDistinctProductAbstractsWhenProductsSitInSeveralSubtreeCategories(): void
    {
        // Arrange
        $this->haveChildCategoryWithAllProductAbstracts();
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getWrittenProductAbstractIds());
    }

    public function testWriteCollectionByCategoryNodeEventsTriggersOneEventPerDistinctProductAbstractWhenProductsSitInSeveralSubtreeCategories(): void
    {
        // Arrange
        $this->haveChildCategoryWithAllProductAbstracts();
        $productCategoryStorageFacade = $this->createFacade(1, 10);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->getWrittenProductAbstractIds());
        $this->assertTriggeredPublishEvents([static::NUMBER_OF_PRODUCT_ABSTRACTS]);
    }

    public function testWriteCollectionByCategoryNodeEventsAlwaysTriggersPublishEventsWhenThresholdIsZero(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(0, 10);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->getWrittenProductAbstractIds());
        $this->assertTriggeredPublishEvents([static::NUMBER_OF_PRODUCT_ABSTRACTS]);
    }

    public function testWriteCollectionByCategoryNodeEventsWritesAllProductAbstractsWhenWriteCollectionBatchSizeIsNotPositive(): void
    {
        // Arrange
        $productCategoryStorageFacade = $this->createFacade(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1, 0);

        // Act
        $productCategoryStorageFacade->writeCollectionByCategoryNodeEvents([$this->createCategoryNodeEventEntityTransfer()]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getWrittenProductAbstractIds());
    }

    protected function createFacade(int $threshold, int $eventChunkSize, ?int $writeCollectionBatchSize = null): ProductCategoryStorageFacade
    {
        $productCategoryStorageConfigMock = $this->getMockBuilder(ProductCategoryStorageConfig::class)
            ->onlyMethods(['getCategoryProductAbstractPublishThreshold', 'getCategoryProductAbstractPublishEventChunkSize', 'getWriteCollectionBatchSize'])
            ->getMock();
        $productCategoryStorageConfigMock->method('getCategoryProductAbstractPublishThreshold')->willReturn($threshold);
        $productCategoryStorageConfigMock->method('getCategoryProductAbstractPublishEventChunkSize')->willReturn($eventChunkSize);
        $productCategoryStorageConfigMock->method('getWriteCollectionBatchSize')
            ->willReturn($writeCollectionBatchSize ?? (new ProductCategoryStorageConfig())->getWriteCollectionBatchSize());

        $eventFacadeMock = $this->createMock(EventFacadeInterface::class);
        $eventFacadeMock->method('triggerBulk')->willReturnCallback(function (string $eventName, array $eventEntityTransfers): void {
            $this->triggeredEvents[] = [$eventName, $eventEntityTransfers];
        });

        $productCategoryStorageBusinessFactory = new class ($eventFacadeMock) extends ProductCategoryStorageBusinessFactory {
            public function __construct(protected EventFacadeInterface $eventFacadeMock)
            {
            }

            public function getEventFacade(): EventFacadeInterface
            {
                return $this->eventFacadeMock;
            }
        };
        $productCategoryStorageBusinessFactory->setConfig($productCategoryStorageConfigMock);

        $productCategoryStorageFacade = new ProductCategoryStorageFacade();
        $productCategoryStorageFacade->setFactory($productCategoryStorageBusinessFactory);

        return $productCategoryStorageFacade;
    }

    /**
     * The product category lookup returns one row per product-category pair, so every product abstract comes back twice.
     */
    protected function haveChildCategoryWithAllProductAbstracts(): void
    {
        $childCategoryTransfer = $this->tester->haveLocalizedCategory([
            CategoryTransfer::PARENT_CATEGORY_NODE => $this->categoryTransfer->getCategoryNodeOrFail()->toArray(),
        ]);

        foreach ($this->productAbstractIds as $idProductAbstract) {
            $this->tester->assignProductToCategory($childCategoryTransfer->getIdCategoryOrFail(), $idProductAbstract);
        }
    }

    protected function createCategoryNodeEventEntityTransfer(): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setForeignKeys([SpyCategoryNodeTableMap::COL_FK_CATEGORY => $this->categoryTransfer->getIdCategoryOrFail()]);
    }

    protected function createCategoryStoreEventEntityTransfer(): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setForeignKeys([SpyCategoryStoreTableMap::COL_FK_CATEGORY => $this->categoryTransfer->getIdCategoryOrFail()]);
    }

    /**
     * @return list<int>
     */
    protected function getWrittenProductAbstractIds(): array
    {
        $productAbstractIds = SpyProductAbstractCategoryStorageQuery::create()
            ->filterByFkProductAbstract_In($this->productAbstractIds)
            ->select([SpyProductAbstractCategoryStorageTableMap::COL_FK_PRODUCT_ABSTRACT])
            ->distinct()
            ->find()
            ->getData();

        $productAbstractIds = array_map('intval', $productAbstractIds);
        sort($productAbstractIds);

        return $productAbstractIds;
    }

    /**
     * @param list<int> $expectedChunkSizes
     */
    protected function assertTriggeredPublishEvents(array $expectedChunkSizes): void
    {
        $chunkSizes = [];
        $productAbstractIds = [];

        foreach ($this->triggeredEvents as [$eventName, $eventEntityTransfers]) {
            $this->assertSame(SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, $eventName);
            $chunkSizes[] = count($eventEntityTransfers);

            foreach ($eventEntityTransfers as $eventEntityTransfer) {
                $productAbstractIds[] = $eventEntityTransfer->getIdOrFail();
            }
        }

        sort($productAbstractIds);

        $this->assertSame($expectedChunkSizes, $chunkSizes);
        $this->assertSame($this->productAbstractIds, $productAbstractIds);
    }
}
