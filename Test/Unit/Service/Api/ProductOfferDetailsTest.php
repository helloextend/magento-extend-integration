<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Test\Unit\Service\Api;

use Extend\Integration\Service\Api\ProductOfferDetails;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProductOfferDetailsTest extends TestCase
{
    /**
     * @var ProductRepositoryInterface|MockObject
     */
    private $productRepositoryMock;

    /**
     * @var CategoryRepositoryInterface|MockObject
     */
    private $categoryRepositoryMock;

    /**
     * @var Configurable|MockObject
     */
    private $configurableMock;

    /**
     * @var CatalogHelper|MockObject
     */
    private $catalogHelperMock;

    /**
     * @var ProductOfferDetails
     */
    private $testSubject;

    protected function setUp(): void
    {
        $this->productRepositoryMock = $this->createMock(ProductRepositoryInterface::class);
        $this->categoryRepositoryMock = $this->createMock(CategoryRepositoryInterface::class);
        $this->configurableMock = $this->createMock(Configurable::class);
        $this->catalogHelperMock = $this->createMock(CatalogHelper::class);

        $this->categoryRepositoryMock->method('get')->willReturnCallback(function ($categoryId) {
            $names = [11 => 'Bags', 22 => 'Gear', 33 => 'Tops'];
            if (!isset($names[$categoryId])) {
                throw new NoSuchEntityException();
            }
            $category = $this->createMock(CategoryInterface::class);
            $category->method('getName')->willReturn($names[$categoryId]);
            return $category;
        });

        $this->testSubject = new ProductOfferDetails(
            $this->productRepositoryMock,
            $this->categoryRepositoryMock,
            $this->configurableMock,
            $this->catalogHelperMock
        );
    }

    public function testReturnsTheCatalogPriceInCentsAndTheFirstCategoryName()
    {
        $this->productRepositoryMock->method('get')->with('SKU-1')
            ->willReturn($this->createProductMock(5, '32.000000', [11, 22]));
        $this->configurableMock->method('getParentIdsByChild')->with(5)->willReturn([]);
        $this->stubTaxPrices(32.0, 32.0);

        $this->assertSame(['pricesCents' => [3200], 'categories' => ['Bags']], $this->testSubject->get('SKU-1'));
    }

    public function testAddsTheTaxInclusiveAndExclusivePricesTheStorefrontMayDisplay()
    {
        $this->productRepositoryMock->method('get')->with('SKU-1')
            ->willReturn($this->createProductMock(5, '100.00', []));
        $this->configurableMock->method('getParentIdsByChild')->willReturn([]);
        $this->stubTaxPrices(120.0, 100.0);

        $this->assertSame(['pricesCents' => [10000, 12000], 'categories' => []], $this->testSubject->get('SKU-1'));
    }

    public function testPutsEveryConfigurableParentsCategoryBeforeTheChildsOwnInParentIdOrder()
    {
        $this->productRepositoryMock->method('get')->with('CHILD')
            ->willReturn($this->createProductMock(5, '49.99', [11]));
        $this->configurableMock->method('getParentIdsByChild')->with(5)->willReturn(['12', '9']);
        $parents = [9 => $this->createProductMock(9, '0', [22]), 12 => $this->createProductMock(12, '0', [33])];
        $this->productRepositoryMock->method('getById')->willReturnCallback(function ($parentId) use ($parents) {
            return $parents[$parentId];
        });
        $this->stubTaxPrices(49.99, 49.99);

        $this->assertSame(
            ['pricesCents' => [4999], 'categories' => ['Gear', 'Tops', 'Bags']],
            $this->testSubject->get('CHILD')
        );
    }

    public function testSkipsAParentThatNoLongerExists()
    {
        $this->productRepositoryMock->method('get')->with('CHILD')
            ->willReturn($this->createProductMock(5, '49.99', [11]));
        $this->configurableMock->method('getParentIdsByChild')->willReturn([9]);
        $this->productRepositoryMock->method('getById')->willThrowException(new NoSuchEntityException());
        $this->stubTaxPrices(49.99, 49.99);

        $this->assertSame(['pricesCents' => [4999], 'categories' => ['Bags']], $this->testSubject->get('CHILD'));
    }

    public function testReturnsNoCategoryWhenTheCategoryNoLongerExists()
    {
        $this->productRepositoryMock->method('get')->with('SKU-1')
            ->willReturn($this->createProductMock(5, '32.00', [99]));
        $this->configurableMock->method('getParentIdsByChild')->willReturn([]);
        $this->stubTaxPrices(32.0, 32.0);

        $this->assertSame(['pricesCents' => [3200], 'categories' => []], $this->testSubject->get('SKU-1'));
    }

    public function testReturnsNoPriceForAProductWithoutAPositiveFinalPrice()
    {
        $this->productRepositoryMock->method('get')->with('SKU-1')
            ->willReturn($this->createProductMock(5, '0.0000', [11]));
        $this->configurableMock->method('getParentIdsByChild')->willReturn([]);

        $this->assertSame(['pricesCents' => [], 'categories' => ['Bags']], $this->testSubject->get('SKU-1'));
    }

    public function testReturnsNothingForAnUnknownSku()
    {
        $this->productRepositoryMock->method('get')->willThrowException(new NoSuchEntityException());

        $this->assertSame(['pricesCents' => [], 'categories' => []], $this->testSubject->get('missing'));
    }

    public function testGivesTheCatalogFinalPriceAsTheListPrice()
    {
        $this->productRepositoryMock->method('get')->with('SKU-1')
            ->willReturn($this->createProductMock(5, '45.000000', []));

        $this->assertSame('45.0000', $this->testSubject->getListPrice('SKU-1'));
    }

    public function testGivesNoListPriceForAnUnknownOrUnpricedProduct()
    {
        $this->productRepositoryMock->method('get')->willReturnCallback(function ($sku) {
            if ($sku === 'missing') {
                throw new NoSuchEntityException();
            }
            return $this->createProductMock(5, '0.0000', []);
        });

        $this->assertNull($this->testSubject->getListPrice('missing'));
        $this->assertNull($this->testSubject->getListPrice('free'));
    }

    private function stubTaxPrices(float $includingTax, float $excludingTax): void
    {
        $this->catalogHelperMock->method('getTaxPrice')->willReturnCallback(
            function ($product, $price, $withTax) use ($includingTax, $excludingTax) {
                return $withTax ? $includingTax : $excludingTax;
            }
        );
    }

    private function createProductMock(int $id, string $finalPrice, array $categoryIds)
    {
        $product = $this->createMock(Product::class);
        $product->method('getId')->willReturn($id);
        $product->method('getFinalPrice')->willReturn($finalPrice);
        $product->method('getCategoryIds')->willReturn($categoryIds);
        return $product;
    }
}
