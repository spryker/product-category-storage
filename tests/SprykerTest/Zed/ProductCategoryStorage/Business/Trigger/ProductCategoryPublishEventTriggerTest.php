<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductCategoryStorage\Business\Trigger;

use Codeception\Test\Unit;
use Spryker\Shared\ProductCategoryStorage\ProductCategoryStorageConfig as SharedProductCategoryStorageConfig;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\ProductCategoryStorage\Business\Trigger\ProductCategoryPublishEventTrigger;
use Spryker\Zed\ProductCategoryStorage\ProductCategoryStorageConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductCategoryStorage
 * @group Business
 * @group Trigger
 * @group ProductCategoryPublishEventTriggerTest
 * Add your own group annotations below this line
 */
class ProductCategoryPublishEventTriggerTest extends Unit
{
    /**
     * @var list<array{string, list<int>}>
     */
    protected array $triggeredEvents = [];

    public function testTriggerProductCategoryPublishEventsTriggersChunkedEventsWithAllProductAbstractIds(): void
    {
        // Arrange
        $productCategoryPublishEventTrigger = $this->createProductCategoryPublishEventTrigger(2);

        // Act
        $productCategoryPublishEventTrigger->triggerProductCategoryPublishEvents([11, 12, 13, 14, 15]);

        // Assert
        $this->assertSame(
            [
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [11, 12]],
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [13, 14]],
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [15]],
            ],
            $this->triggeredEvents,
        );
    }

    public function testTriggerProductCategoryPublishEventsUsesChunkSizeOfOneWhenConfiguredChunkSizeIsNotPositive(): void
    {
        // Arrange
        $productCategoryPublishEventTrigger = $this->createProductCategoryPublishEventTrigger(0);

        // Act
        $productCategoryPublishEventTrigger->triggerProductCategoryPublishEvents([11, 12]);

        // Assert
        $this->assertSame(
            [
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [11]],
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [12]],
            ],
            $this->triggeredEvents,
        );
    }

    public function testTriggerProductCategoryPublishEventsUsesChunkSizeOfOneWhenConfiguredChunkSizeIsNegative(): void
    {
        // Arrange
        $productCategoryPublishEventTrigger = $this->createProductCategoryPublishEventTrigger(-5);

        // Act
        $productCategoryPublishEventTrigger->triggerProductCategoryPublishEvents([11, 12]);

        // Assert
        $this->assertSame(
            [
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [11]],
                [SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, [12]],
            ],
            $this->triggeredEvents,
        );
    }

    public function testTriggerProductCategoryPublishEventsTriggersNothingWithoutProductAbstractIds(): void
    {
        // Arrange
        $productCategoryPublishEventTrigger = $this->createProductCategoryPublishEventTrigger(2);

        // Act
        $productCategoryPublishEventTrigger->triggerProductCategoryPublishEvents([]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
    }

    protected function createProductCategoryPublishEventTrigger(int $eventChunkSize): ProductCategoryPublishEventTrigger
    {
        $productCategoryStorageConfigMock = $this->createMock(ProductCategoryStorageConfig::class);
        $productCategoryStorageConfigMock->method('getCategoryProductAbstractPublishEventChunkSize')->willReturn($eventChunkSize);

        $eventFacadeMock = $this->createMock(EventFacadeInterface::class);
        $eventFacadeMock->method('triggerBulk')->willReturnCallback(function (string $eventName, array $eventEntityTransfers): void {
            $productAbstractIds = [];

            foreach ($eventEntityTransfers as $eventEntityTransfer) {
                $productAbstractIds[] = $eventEntityTransfer->getIdOrFail();
            }

            $this->triggeredEvents[] = [$eventName, $productAbstractIds];
        });

        return new ProductCategoryPublishEventTrigger($eventFacadeMock, $productCategoryStorageConfigMock);
    }
}
