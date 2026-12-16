<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Service\Api;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;
use Magento\Framework\Exception\NoSuchEntityException;

class ProductOfferDetails
{
    private const MAX_CATEGORIES = 3;

    /**
     * @var ProductRepositoryInterface
     */
    private ProductRepositoryInterface $productRepository;

    /**
     * @var CategoryRepositoryInterface
     */
    private CategoryRepositoryInterface $categoryRepository;

    /**
     * @var Configurable
     */
    private Configurable $configurable;

    /**
     * @var CatalogHelper
     */
    private CatalogHelper $catalogHelper;

    /**
     * @param ProductRepositoryInterface $productRepository
     * @param CategoryRepositoryInterface $categoryRepository
     * @param Configurable $configurable
     * @param CatalogHelper $catalogHelper
     */
    public function __construct(
        ProductRepositoryInterface $productRepository,
        CategoryRepositoryInterface $categoryRepository,
        Configurable $configurable,
        CatalogHelper $catalogHelper
    ) {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->configurable = $configurable;
        $this->catalogHelper = $catalogHelper;
    }

    /**
     * The catalog prices in cents and the category names the storefront may send to Extend for a SKU.
     *
     * The simple product page sends the final price as stored; a configurable product's swatches send the
     * display price, which includes tax when the catalog shows prices with tax. A configurable product's page
     * sends the parent's category with the child's SKU, so parents' categories come before the product's own.
     *
     * @param string $sku
     * @return array
     */
    public function get(string $sku): array
    {
        try {
            $product = $this->productRepository->get($sku);
        } catch (NoSuchEntityException $exception) {
            return ['pricesCents' => [], 'categories' => []];
        }

        return [
            'pricesCents' => $this->getPricesCents($product),
            'categories' => $this->getCategoryNames($product),
        ];
    }

    /**
     * The catalog final price for a SKU as a decimal amount, or null when the product has none.
     *
     * @param string $sku
     * @return string|null
     */
    public function getListPrice(string $sku): ?string
    {
        try {
            $finalPrice = (float) $this->productRepository->get($sku)->getFinalPrice();
        } catch (NoSuchEntityException $exception) {
            return null;
        }

        return $finalPrice > 0 ? number_format($finalPrice, 4, '.', '') : null;
    }

    /**
     * @param \Magento\Catalog\Api\Data\ProductInterface $product
     * @return array
     */
    private function getPricesCents($product): array
    {
        $finalPrice = (float) $product->getFinalPrice();
        if ($finalPrice <= 0) {
            return [];
        }

        $pricesCents = [];
        $prices = [
            $finalPrice,
            $this->catalogHelper->getTaxPrice($product, $finalPrice, true),
            $this->catalogHelper->getTaxPrice($product, $finalPrice, false),
        ];
        foreach ($prices as $price) {
            $priceCents = (int) round(((float) $price) * 100);
            if ($priceCents > 0 && !in_array($priceCents, $pricesCents, true)) {
                $pricesCents[] = $priceCents;
            }
        }

        return $pricesCents;
    }

    /**
     * @param \Magento\Catalog\Api\Data\ProductInterface $product
     * @return array
     */
    private function getCategoryNames($product): array
    {
        $products = [];
        $parentIds = array_map('intval', $this->configurable->getParentIdsByChild($product->getId()) ?: []);
        sort($parentIds);
        foreach ($parentIds as $parentId) {
            try {
                $products[] = $this->productRepository->getById($parentId);
            } catch (NoSuchEntityException $exception) {
                continue;
            }
        }
        $products[] = $product;

        $names = [];
        foreach ($products as $categorizedProduct) {
            $categoryIds = $categorizedProduct->getCategoryIds();
            if (!$categoryIds) {
                continue;
            }
            try {
                $name = (string) $this->categoryRepository->get(reset($categoryIds))->getName();
            } catch (NoSuchEntityException $exception) {
                continue;
            }
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return array_slice($names, 0, self::MAX_CATEGORIES);
    }
}
