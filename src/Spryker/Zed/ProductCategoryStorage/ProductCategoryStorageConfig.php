<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductCategoryStorage;

use Spryker\Shared\ProductCategoryStorage\ProductCategoryStorageConstants;
use Spryker\Zed\Kernel\AbstractBundleConfig;

class ProductCategoryStorageConfig extends AbstractBundleConfig
{
    /**
     * @var int
     */
    protected const WRITE_COLLECTION_DEFAULT_BATCH_SIZE = 1000;

    protected const int CATEGORY_PRODUCT_ABSTRACT_PUBLISH_THRESHOLD = 1000;

    protected const int CATEGORY_PRODUCT_ABSTRACT_PUBLISH_EVENT_CHUNK_SIZE = 1000;

    /**
     * @api
     *
     * @deprecated Use {@link \Spryker\Zed\SynchronizationBehavior\SynchronizationBehaviorConfig::isSynchronizationEnabled()} instead.
     *
     * @return bool
     */
    public function isSendingToQueue(): bool
    {
        return true;
    }

    /**
     * @api
     *
     * @return string|null
     */
    public function getProductCategorySynchronizationPoolName(): ?string
    {
        return null;
    }

    /**
     * @api
     *
     * @return string|null
     */
    public function getEventQueueName(): ?string
    {
        return null;
    }

    /**
     * Specification:
     * - Returns the number of product abstract ids in the batch to be written.
     *
     * @api
     *
     * @return int
     */
    public function getWriteCollectionBatchSize(): int
    {
        return $this->get(
            ProductCategoryStorageConstants::WRITE_COLLECTION_BATCH_SIZE,
            static::WRITE_COLLECTION_DEFAULT_BATCH_SIZE,
        );
    }

    /**
     * Specification:
     * - Maximum number of product abstracts that a category, category node, category attribute, category URL or category store event writes in place, in the same queue task.
     * - A category event affects the product abstracts of the category and of all its descendant categories. For a top-level category that can be the whole catalog.
     * - Above this number, nothing is written here. Each product abstract is re-enqueued as its own
     *   `ProductCategory.category.publish` event. The events are sent in bulks of {@link getCategoryProductAbstractPublishEventChunkSize()},
     *   so each bulk is written in a queue task of its own.
     * - The product abstracts are counted after duplicates are removed.
     *
     * @api
     */
    public function getCategoryProductAbstractPublishThreshold(): int
    {
        return static::CATEGORY_PRODUCT_ABSTRACT_PUBLISH_THRESHOLD;
    }

    /**
     * Specification:
     * - Number of product abstracts per `ProductCategory.category.publish` bulk event
     *   when a category event exceeds {@link getCategoryProductAbstractPublishThreshold()}.
     *
     * @api
     */
    public function getCategoryProductAbstractPublishEventChunkSize(): int
    {
        return static::CATEGORY_PRODUCT_ABSTRACT_PUBLISH_EVENT_CHUNK_SIZE;
    }
}
