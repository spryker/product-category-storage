<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductCategoryStorage\Business\Trigger;

use Generated\Shared\Transfer\EventEntityTransfer;
use Spryker\Shared\ProductCategoryStorage\ProductCategoryStorageConfig as SharedProductCategoryStorageConfig;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\ProductCategoryStorage\ProductCategoryStorageConfig;

/**
 * Re-enqueues product abstracts as product-level publish events in chunks, so each chunk is written
 * in a queue task of its own. Memory of one task grows with every product category storage entry it
 * writes, so a category event must not write the whole category subtree in one task.
 */
class ProductCategoryPublishEventTrigger implements ProductCategoryPublishEventTriggerInterface
{
    public function __construct(
        protected EventFacadeInterface $eventFacade,
        protected ProductCategoryStorageConfig $productCategoryStorageConfig
    ) {
    }

    /**
     * Builds one chunk at a time, so only the chunk about to be sent is held in memory.
     *
     * @param array<int> $productAbstractIds
     */
    public function triggerProductCategoryPublishEvents(array $productAbstractIds): void
    {
        $chunkSize = max(1, $this->productCategoryStorageConfig->getCategoryProductAbstractPublishEventChunkSize());
        $eventEntityTransfers = [];

        foreach ($productAbstractIds as $idProductAbstract) {
            $eventEntityTransfers[] = (new EventEntityTransfer())->setId($idProductAbstract);

            if (count($eventEntityTransfers) < $chunkSize) {
                continue;
            }

            $this->eventFacade->triggerBulk(SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, $eventEntityTransfers);
            $eventEntityTransfers = [];
        }

        if ($eventEntityTransfers !== []) {
            $this->eventFacade->triggerBulk(SharedProductCategoryStorageConfig::PRODUCT_CATEGORY_PUBLISH, $eventEntityTransfers);
        }
    }
}
