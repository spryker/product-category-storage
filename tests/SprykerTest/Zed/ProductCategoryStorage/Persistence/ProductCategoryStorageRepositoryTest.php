<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductCategoryStorage\Persistence;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\Zed\ProductCategoryStorage\Persistence\ProductCategoryStorageRepository;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductCategoryStorage
 * @group Persistence
 * @group ProductCategoryStorageRepositoryTest
 * Add your own group annotations below this line
 */
class ProductCategoryStorageRepositoryTest extends Unit
{
    /**
     * @var string
     */
    protected const STORE_NAME_DE = 'DE';

    /**
     * @var int
     */
    protected const ID_CATEGORY_NODE_UNKNOWN = -1;

    /**
     * @var \SprykerTest\Zed\ProductCategoryStorage\ProductCategoryStoragePersistenceTester
     */
    protected $tester;

    public function testGetAllCategoryNodeAggregationsOrderedByDescendantWillReturnCategoriesInCorrectOrder(): void
    {
        // Arrange
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE]);
        $rootCategoryNodeTransfer = $this->tester->getRootCategoryNode();

        $categoryTransferLevelOne = $this->tester->haveLocalizedCategoryTransferWithStoreRelation(
            $rootCategoryNodeTransfer,
            $storeTransfer,
        );
        $categoryTransferLevelTwo = $this->tester->haveLocalizedCategoryTransferWithStoreRelation(
            $categoryTransferLevelOne->getCategoryNode(),
            $storeTransfer,
        );
        $categoryTransferLevelThree = $this->tester->haveLocalizedCategoryTransferWithStoreRelation(
            $categoryTransferLevelTwo->getCategoryNode(),
            $storeTransfer,
        );

        // Act
        $categoryNodeAggregationTransfers = (new ProductCategoryStorageRepository())->getAllCategoryNodeAggregationsOrderedByDescendant();

        // Assert
        $groupedCategoryNodeAggregationTransfers = $this->getCategoryNodeAggregationTransfersGroupedByIdCategoryNodeDescendant($categoryNodeAggregationTransfers);
        $idCategoryNodeLevelThree = $categoryTransferLevelThree->getCategoryNode()->getIdCategoryNode();

        $this->assertArrayHasKey($idCategoryNodeLevelThree, $groupedCategoryNodeAggregationTransfers);
        $this->assertCount(6, $groupedCategoryNodeAggregationTransfers[$idCategoryNodeLevelThree]);
        $this->assertSame(
            $idCategoryNodeLevelThree,
            (int)$groupedCategoryNodeAggregationTransfers[$idCategoryNodeLevelThree][0]->getIdCategoryNode(),
        );
        $this->assertSame(
            $categoryTransferLevelTwo->getCategoryNode()->getIdCategoryNode(),
            (int)$groupedCategoryNodeAggregationTransfers[$idCategoryNodeLevelThree][3]->getIdCategoryNode(),
        );
        $this->assertSame(
            $categoryTransferLevelOne->getCategoryNode()->getIdCategoryNode(),
            (int)$groupedCategoryNodeAggregationTransfers[$idCategoryNodeLevelThree][5]->getIdCategoryNode(),
        );
    }

    public function testGetAllCategoryIdsByCategoryNodeIdReturnsFlatListOfCategoryIdsOfTheNodeSubtree(): void
    {
        // Arrange
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE]);
        $rootCategoryNodeTransfer = $this->tester->getRootCategoryNode();
        $parentCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($rootCategoryNodeTransfer, $storeTransfer);
        $categoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($parentCategoryTransfer->getCategoryNodeOrFail(), $storeTransfer);
        $childCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($categoryTransfer->getCategoryNodeOrFail(), $storeTransfer);
        $siblingCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($parentCategoryTransfer->getCategoryNodeOrFail(), $storeTransfer);

        // Act
        $categoryIds = (new ProductCategoryStorageRepository())->getAllCategoryIdsByCategoryNodeId(
            $categoryTransfer->getCategoryNodeOrFail()->getIdCategoryNodeOrFail(),
        );

        // Assert
        $this->assertTrue(array_is_list($categoryIds));
        $this->assertContainsOnly('scalar', $categoryIds);
        $categoryIds = array_map('intval', $categoryIds);
        $this->assertContains($categoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertContains($childCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertNotContains($parentCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertNotContains($siblingCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
    }

    public function testGetAllCategoryIdsByCategoryNodeIdReturnsEmptyArrayForUnknownCategoryNode(): void
    {
        // Act
        $categoryIds = (new ProductCategoryStorageRepository())->getAllCategoryIdsByCategoryNodeId(static::ID_CATEGORY_NODE_UNKNOWN);

        // Assert
        $this->assertSame([], $categoryIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsFlatListOfAssignedProductAbstractIds(): void
    {
        // Arrange
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE]);
        $rootCategoryNodeTransfer = $this->tester->getRootCategoryNode();
        $categoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($rootCategoryNodeTransfer, $storeTransfer);
        $childCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($categoryTransfer->getCategoryNodeOrFail(), $storeTransfer);
        $otherCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($rootCategoryNodeTransfer, $storeTransfer);

        $expectedProductAbstractIds = [
            $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail()),
            $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail()),
            $this->haveProductAbstractInCategory($childCategoryTransfer->getIdCategoryOrFail()),
        ];
        $otherProductAbstractId = $this->haveProductAbstractInCategory($otherCategoryTransfer->getIdCategoryOrFail());

        // Act
        $productAbstractIds = (new ProductCategoryStorageRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
            $childCategoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertTrue(array_is_list($productAbstractIds));
        $this->assertContainsOnly('scalar', $productAbstractIds);
        $productAbstractIds = array_map('intval', $productAbstractIds);
        $this->assertEqualsCanonicalizing($expectedProductAbstractIds, $productAbstractIds);
        $this->assertNotContains($otherProductAbstractId, $productAbstractIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsEmptyArrayForCategoryWithoutProducts(): void
    {
        // Arrange
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE]);
        $categoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($this->tester->getRootCategoryNode(), $storeTransfer);

        // Act
        $productAbstractIds = (new ProductCategoryStorageRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertSame([], $productAbstractIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsProductAbstractAssignedToSeveralCategoriesOnce(): void
    {
        // Arrange
        $storeTransfer = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE]);
        $categoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($this->tester->getRootCategoryNode(), $storeTransfer);
        $childCategoryTransfer = $this->tester->haveLocalizedCategoryTransferWithStoreRelation($categoryTransfer->getCategoryNodeOrFail(), $storeTransfer);
        $idProductAbstract = $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail());
        $this->tester->assignProductToCategory($childCategoryTransfer->getIdCategoryOrFail(), $idProductAbstract);

        // Act
        $productAbstractIds = (new ProductCategoryStorageRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
            $childCategoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertSame([$idProductAbstract], array_map('intval', $productAbstractIds));
    }

    protected function haveProductAbstractInCategory(int $idCategory): int
    {
        $idProductAbstract = $this->tester->haveProduct()->getFkProductAbstractOrFail();
        $this->tester->assignProductToCategory($idCategory, $idProductAbstract);

        return $idProductAbstract;
    }

    /**
     * @param array<\Generated\Shared\Transfer\CategoryNodeAggregationTransfer> $categoryNodeAggregationTransfers
     *
     * @return array<int, array<<\Generated\Shared\Transfer\CategoryNodeAggregationTransfer>>>
     */
    protected function getCategoryNodeAggregationTransfersGroupedByIdCategoryNodeDescendant(array $categoryNodeAggregationTransfers): array
    {
        $groupedCategoryNodeAggregationTransfers = [];
        foreach ($categoryNodeAggregationTransfers as $categoryNodeAggregationTransfer) {
            $idCategoryNodeDescendant = $categoryNodeAggregationTransfer->getIdCategoryNodeDescendant();

            $groupedCategoryNodeAggregationTransfers[$idCategoryNodeDescendant][] = $categoryNodeAggregationTransfer;
        }

        return $groupedCategoryNodeAggregationTransfers;
    }
}
