<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Model;

use Extend\Integration\Service\Extend;
use Extend\Integration\Service\Api\Integration;
use Extend\Integration\Service\Api\ProductOfferDetails;
use Extend\Integration\Service\Api\ProductProtectionOffer;
use Extend\Integration\Api\ProductProtectionInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\ItemFactory;
use Magento\Quote\Model\Quote\Item\OptionFactory;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Exception;

class ProductProtection extends \Magento\Framework\Model\AbstractModel implements
    ProductProtectionInterface
{
    const PLAN_TYPE_CODE = 'plan_type';
    const TERM_CODE = 'term';
    const LIST_PRICE_CODE = 'list_price';
    const OFFER_PLAN_ID_CODE = 'offer_plan_id';
    const LEAD_TOKEN_CODE = 'lead_token';
    const ASSOCIATED_PRODUCT_SKU_CODE = 'associated_product_sku';
    const ASSOCIATED_PRODUCT_NAME_CODE = 'associated_product_name';
    const PLAN_ID_CODE = 'plan_id';
    const LEAD_QUANTITY_CODE = 'lead_quantity';

    const CUSTOM_OPTION_CODES = [
        self::PLAN_TYPE_CODE,
        self::TERM_CODE,
        self::LIST_PRICE_CODE,
        self::OFFER_PLAN_ID_CODE,
        self::LEAD_TOKEN_CODE,
        self::ASSOCIATED_PRODUCT_SKU_CODE,
        self::ASSOCIATED_PRODUCT_NAME_CODE,
        self::PLAN_ID_CODE,
        self::LEAD_QUANTITY_CODE,
    ];

    /**
     * @var ItemFactory
     */
    private ItemFactory $itemFactory;
    /**
     * @var OptionFactory
     */
    private OptionFactory $itemOptionFactory;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var CartRepositoryInterface
     */
    private CartRepositoryInterface $quoteRepository;
    /**
     * @var Session
     */
    private Session $checkoutSession;
    /**
     * @var Integration
     */
    private Integration $integration;
    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;
    /**
     * @var ProductRepositoryInterface
     */
    private ProductRepositoryInterface $productRepository;

    /**
     * @var SerializerInterface
     */
    private SerializerInterface $serializer;

    /**
     * @var MaskedQuoteIdToQuoteIdInterface
     */
    private MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId;

    /**
     * @var ProductProtectionOffer
     */
    private ProductProtectionOffer $productProtectionOffer;

    /**
     * @var ProductOfferDetails
     */
    private ProductOfferDetails $productOfferDetails;

    /**
     * @return void
     */
    public function __construct(
        CartRepositoryInterface $quoteRepository,
        ProductRepositoryInterface $productRepository,
        ItemFactory $itemFactory,
        OptionFactory $itemOptionFactory,
        Session $checkoutSession,
        Integration $integration,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        SerializerInterface $serializer,
        MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        ProductProtectionOffer $productProtectionOffer,
        ProductOfferDetails $productOfferDetails
    ) {
        $this->logger = $logger;
        $this->quoteRepository = $quoteRepository;
        $this->itemFactory = $itemFactory;
        $this->itemOptionFactory = $itemOptionFactory;
        $this->checkoutSession = $checkoutSession;
        $this->integration = $integration;
        $this->storeManager = $storeManager;
        $this->productRepository = $productRepository;
        $this->serializer = $serializer;
        $this->maskedQuoteIdToQuoteId = $maskedQuoteIdToQuoteId;
        $this->productProtectionOffer = $productProtectionOffer;
        $this->productOfferDetails = $productOfferDetails;
    }

    /**
     * Set plan_id
     *
     * @param string $planId
     * @return void
     */
    public function setPlanId(?string $planId)
    {
        $this->setData(self::PLAN_ID, $planId);
    }

    /**
     * Set plan_type
     *
     * @param string $planType
     * @return void
     */
    public function setPlanType(?string $planType)
    {
        $this->setData(self::PLAN_TYPE, $planType);
    }

    /**
     * Set associated_product
     *
     * @param string $associatedProduct
     * @return void
     */
    public function setAssociatedProduct(?string $associatedProduct)
    {
        $this->setData(self::ASSOCIATED_PRODUCT, $associatedProduct);
    }

    /**
     * Set term
     *
     * @param string $term
     * @return void
     */
    public function setTerm(?string $term)
    {
        $this->setData(self::TERM, $term);
    }

    /**
     * Set offer_plan_id
     *
     * @param string $offerPlanId
     * @return void
     */
    public function setOfferPlanId(?string $offerPlanId)
    {
        $this->setData(self::OFFER_PLAN_ID, $offerPlanId);
    }

    /**
     * Set lead_token
     *
     * @param string $leadToken
     * @return void
     */
    public function setLeadToken(?string $leadToken)
    {
        $this->setData(self::LEAD_TOKEN, $leadToken);
    }

    /**
     * Set lead_quantity
     *
     * @param int $leadQuantity
     * @return void
     */
    public function setLeadQuantity(?int $leadQuantity)
    {
        $this->setData(self::LEAD_QUANTITY, $leadQuantity);
    }

    /**
     * Set list_price
     *
     * @param string $listPrice
     * @return void
     */
    public function setListPrice(?string $listPrice)
    {
        $this->setData(self::LIST_PRICE, $listPrice);
    }

    /**
     * Get plan_id
     *
     * @return string
     */
    public function getPlanId(): ?string
    {
        return $this->getData(self::PLAN_ID);
    }

    /**
     * Get plan_type
     *
     * @return string
     */
    public function getPlanType(): ?string
    {
        return $this->getData(self::PLAN_TYPE);
    }

    /**
     * Get associated_product
     *
     * @return string
     */
    public function getAssociatedProduct(): ?string
    {
        return $this->getData(self::ASSOCIATED_PRODUCT);
    }

    /**
     * Get term
     *
     * @return string
     */
    public function getTerm(): ?string
    {
        return $this->getData(self::TERM);
    }

    /**
     * Get offer_plan_id
     *
     * @return string
     */
    public function getOfferPlanId(): ?string
    {
        return $this->getData(self::OFFER_PLAN_ID);
    }

    /**
     * Get lead_token
     *
     * @return string
     */
    public function getLeadToken(): ?string
    {
        return $this->getData(self::LEAD_TOKEN);
    }

    /**
     * Get lead_quantity
     *
     * @return int
     */
    public function getLeadQuantity(): ?int
    {
        return $this->getData(self::LEAD_QUANTITY);
    }

    /**
     * Get list_price
     *
     * @return string
     */
    public function getListPrice(): ?string
    {
        return $this->getData(self::LIST_PRICE);
    }

    /**
     * Upsert product protection in cart
     *
     * @param int|null $quantity
     * @param string|null $cartId
     * @param string|null $cartItemId
     * @param string|null $productId
     * @param string|null $planId
     * @param int|null $price
     * @param int|null $term
     * @param string|null $coverageType
     * @param string|null $leadToken
     * @param string|null $listPrice
     * @param string|null $orderOfferPlanId
     * @return void
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    private function upsert(
        ?int $quantity = null,
        ?string $cartId = null,
        ?string $cartItemId = null,
        ?string $productId = null,
        ?string $planId = null,
        ?int $price = null,
        ?int $term = null,
        ?string $coverageType = null,
        ?string $leadToken = null,
        ?string $listPrice = null,
        ?string $orderOfferPlanId = null
    ): void {
        try {
            if (isset($price) && $price <= 0) {
                throw new LocalizedException(
                    new Phrase('Cannot add/update product protection with a price of 0 or less')
                );
            }

            if (isset($quantity) && $quantity < 0) {
                throw new LocalizedException(
                    new Phrase('Cannot add/update product protection with a negative quantity')
                );
            }

            $unmaskedCartId = null;

            if ($cartId) {
                try {
                    $unmaskedCartId = $this->maskedQuoteIdToQuoteId->execute($cartId);
                    $quote = $this->quoteRepository->get($unmaskedCartId);
                } catch (NoSuchEntityException $exception) {
                    throw new LocalizedException(new Phrase('Cart not found'));
                }
            } else {
                $quote = $this->checkoutSession->getQuote();
            }

            if (isset($cartItemId)) {
                // if quantity is 0, remove the item from the quote
                if ($quantity === 0) {
                    $quote->removeItem($cartItemId);
                    $this->quoteRepository->save($quote->collectTotals());
                    return;
                }

                $item = $quote->getItemById($cartItemId);

                if ($item &&
                    $item->getProduct() &&
                    !Extend::isProductionProtectionSku($item->getProduct()->getSku())
                ) {
                    throw new LocalizedException(
                        new Phrase('Cannot update non product-protection item')
                    );
                }
            }

            if ($quantity === 0 && !isset($cartItemId)) {
                throw new LocalizedException(
                    new Phrase('Cannot remove product protection without cart item id')
                );
            }

            // this might be null if there is no quote persisted to the DB yet, so
            // only need to look through quote items if it is NOT null
            $currentQuoteItems = $quote->getItems();

            // Check whether a product protection item already exists in the cart
            if ((!isset($item) || $item === false) && isset($currentQuoteItems)) {
                $existingItem = $this->findPlanItem($currentQuoteItems, $planId, $productId);
                if ($existingItem) {
                    $item = $existingItem;
                }
            }

            // if we are adding pp, or we didn't find an existing item, create a new one
            if (!isset($item) || $item === false) {
                // ensure that we have the required properties to create the protection plan
                if (!isset($quantity) ||
                    !isset($productId) ||
                    !isset($planId) ||
                    !isset($price) ||
                    !isset($term) ||
                    !isset($coverageType)
                ) {
                    throw new LocalizedException(
                        new Phrase('Missing required parameters to add product protection to cart.')
                    );
                }
                $item = $this->itemFactory->create();
            }

            try {
                $product = $this->productRepository->get(Extend::WARRANTY_PRODUCT_SKU);
            } catch (NoSuchEntityException $e) {
                $product = $this->productRepository->get(Extend::WARRANTY_PRODUCT_LEGACY_SKU);
            }

            $item->setProduct($product);

            // When adding plans to the cart (i.e. not normalization)
            // handle setting of quantity if the plan already exists in the cart
            // and we need to add the additional quantity to the existing plan item quantity
            if (!$cartItemId && $item->getQty() > 0) {
                $quantity = $item->getQty() + $quantity;
            }
            $item->setQty($quantity);

            if (isset($price)) {
                $item
                    ->setCustomPrice($price / 100)
                    ->setOriginalCustomPrice($price / 100)
                    ->getProduct()
                    ->setIsSuperMode(true);
            }

            $this->processOptions(
                $cartItemId,
                $leadToken,
                $quantity,
                $product,
                $item,
                $term,
                $productId,
                $planId,
                $coverageType,
                $listPrice,
                $orderOfferPlanId
            );

            // add the item to the quote and persist the quote so that the item <-> quote relationship is created
            $quote->addItem($item);
            $this->quoteRepository->save($quote);

            // fetch the quote once more so that the new item is loaded
            if ($unmaskedCartId) {
                $quote = $this->quoteRepository->get($unmaskedCartId);
            } else {
                $quote = $this->checkoutSession->getQuote();
            }

            //save the quote once more with the totals collected
            $this->quoteRepository->save($quote->collectTotals());
        } catch (Exception | LocalizedException $exception) {
            $this->logUpsertException($exception);
            // this is handled by magento error handler
            throw $exception;
        }
    }

    /**
     * @param Exception $exception
     * @return void
     */
    private function logUpsertException(Exception $exception): void
    {
        $this->logger->error(
            'Extend Product Protection Upsert Encountered the Following Exception ' .
                $exception->getMessage()
        );
        $this->integration->logErrorToLoggingService(
            $exception->getMessage(),
            $this->storeManager->getStore()->getId(),
            'error',
            $exception
        );
    }

    /**
     * Upsert product protection in cart via checkout session
     * Utilizes checkout session which is only available for calls made from the storefront
     *
     * @param int|null $quantity
     * @param string|null $cartItemId
     * @param string|null $productId
     * @param string|null $planId
     * @param int|null $price
     * @param int|null $term
     * @param string|null $coverageType
     * @param string|null $leadToken
     * @param string|null $listPrice
     * @param string|null $orderOfferPlanId
     * @return void
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function upsertSession(
        ?int $quantity = null,
        ?string $cartItemId = null,
        ?string $productId = null,
        ?string $planId = null,
        ?int $price = null,
        ?int $term = null,
        ?string $coverageType = null,
        ?string $leadToken = null,
        ?string $listPrice = null,
        ?string $orderOfferPlanId = null
    ): void {
        try {
            if (isset($price) && $price > 0) {
                $listPrice = $this->assertPriceMatchesOffer($price, $cartItemId, $productId, $planId, $leadToken);
            } elseif (!isset($price)) {
                $this->assertPricedFieldsUnchanged($cartItemId, $productId, $planId, $leadToken, $listPrice);
            }
        } catch (Exception $exception) {
            $this->logUpsertException($exception);
            throw $exception;
        }

        $this->upsert(
            $quantity,
            null,
            $cartItemId,
            $productId,
            $planId,
            $price,
            $term,
            $coverageType,
            $leadToken,
            $listPrice,
            $orderOfferPlanId
        );
    }

    /**
     * The storefront route is anonymous, so the price it sends is checked against Extend's offer for the plan.
     *
     * Returns the list price to store with the plan, read from Magento because the stored value is sent to
     * Extend as the product's list price. A lead offer stores none.
     *
     * @param int $price
     * @param string|null $cartItemId
     * @param string|null $productId
     * @param string|null $planId
     * @param string|null $leadToken
     * @return string|null
     * @throws LocalizedException
     */
    private function assertPriceMatchesOffer(
        int $price,
        ?string $cartItemId,
        ?string $productId,
        ?string $planId,
        ?string $leadToken
    ): ?string {
        $quote = $this->checkoutSession->getQuote();
        $this->assertBaseCurrency($quote);
        $item = isset($cartItemId) ? $quote->getItemById($cartItemId) : null;
        $planId = $planId ?? $this->getItemOptionValue($item, self::PLAN_ID_CODE);
        $productId = $productId ?? $this->getItemOptionValue($item, self::ASSOCIATED_PRODUCT_SKU_CODE);
        $leadToken = $leadToken ?? $this->getItemOptionValue($item, self::LEAD_TOKEN_CODE);

        if (!$this->productProtectionOffer->isVerificationEnabled()) {
            return $leadToken || !$productId ? null : $this->productOfferDetails->getListPrice($productId);
        }

        $priceMatches = $planId
            ? $this->productProtectionOffer->planPriceMatches(
                $planId,
                $price,
                $productId,
                $leadToken,
                $productId ? $this->getCartPricesCents($quote, $productId) : []
            )
            : null;

        if ($priceMatches === null) {
            throw new LocalizedException(new Phrase('Unable to verify the product protection price'));
        }

        if (!$priceMatches) {
            throw new LocalizedException(new Phrase('Product protection price does not match the offer'));
        }

        return $leadToken || !$productId ? null : $this->productOfferDetails->getListPrice($productId);
    }

    /**
     * Extend prices plans in the store's base currency, and the price is stored on the cart item as an amount in
     * the cart's currency, so a plan cannot be added while another currency is selected.
     *
     * @param mixed $quote
     * @return void
     * @throws LocalizedException
     */
    private function assertBaseCurrency($quote): void
    {
        $store = $this->storeManager->getStore();
        $baseCurrency = $store->getBaseCurrencyCode();
        $selectedCurrencies = array_filter([
            $quote->getData('quote_currency_code'),
            $store->getCurrentCurrencyCode(),
        ]);

        foreach ($selectedCurrencies as $selectedCurrency) {
            if ($selectedCurrency !== $baseCurrency) {
                throw new LocalizedException(
                    new Phrase('Product protection is not available in the selected currency')
                );
            }
        }
    }

    /**
     * Prices in cents of the product's own cart item, which is what the minicart offer sends to Extend.
     *
     * @param mixed $quote
     * @param string $productId
     * @return array
     */
    private function getCartPricesCents($quote, string $productId): array
    {
        $pricesCents = [];
        foreach ($quote->getAllVisibleItems() ?: [] as $quoteItem) {
            if ($quoteItem->getSku() !== $productId) {
                continue;
            }
            foreach ([$quoteItem->getCalculationPrice(), $quoteItem->getData('price_incl_tax')] as $itemPrice) {
                if (is_numeric($itemPrice) && (float) $itemPrice > 0) {
                    $pricesCents[] = (int) round(((float) $itemPrice) * 100);
                }
            }
        }

        return array_values(array_unique($pricesCents));
    }

    /**
     * An update without a price keeps the item's verified price, so it cannot change what that price was verified for.
     *
     * @param string|null $cartItemId
     * @param string|null $productId
     * @param string|null $planId
     * @param string|null $leadToken
     * @param string|null $listPrice
     * @return void
     * @throws LocalizedException
     */
    private function assertPricedFieldsUnchanged(
        ?string $cartItemId,
        ?string $productId,
        ?string $planId,
        ?string $leadToken,
        ?string $listPrice
    ): void {
        $requestedValues = array_filter(
            [
                self::PLAN_ID_CODE => $planId,
                self::ASSOCIATED_PRODUCT_SKU_CODE => $productId,
                self::LEAD_TOKEN_CODE => $leadToken,
                self::LIST_PRICE_CODE => $listPrice,
            ],
            function ($value) {
                return $value !== null;
            }
        );

        if (!$requestedValues) {
            return;
        }

        $quote = $this->checkoutSession->getQuote();
        $item = isset($cartItemId)
            ? $quote->getItemById($cartItemId)
            : $this->findPlanItem($quote->getItems() ?: [], $planId, $productId);

        // With no cart item id and no matching plan in the cart this is a new plan, which upsert rejects
        // because it has no price.
        if (!isset($cartItemId) && !$item) {
            return;
        }

        foreach ($requestedValues as $code => $requestedValue) {
            $storedValue = $this->getItemOptionValue($item, $code);
            $unchanged = $code === self::LIST_PRICE_CODE && is_numeric($requestedValue) && is_numeric($storedValue)
                ? (float) $requestedValue === (float) $storedValue
                : $requestedValue === $storedValue;

            if (!$unchanged) {
                throw new LocalizedException(
                    new Phrase('Cannot change the product protection plan without a price')
                );
            }
        }
    }

    /**
     * The plan item an upsert without a cart item id merges into: the same plan for the same product.
     *
     * @param iterable $quoteItems
     * @param string|null $planId
     * @param string|null $productId
     * @return mixed
     */
    private function findPlanItem($quoteItems, ?string $planId, ?string $productId)
    {
        foreach ($quoteItems as $quoteItem) {
            if (Extend::isProductionProtectionSku($quoteItem->getSku()) &&
                $quoteItem->getOptionByCode('plan_id') &&
                $quoteItem->getOptionByCode('plan_id')->getValue() == $planId &&
                $quoteItem->getOptionByCode('associated_product_sku') &&
                $quoteItem->getOptionByCode('associated_product_sku')->getValue() == $productId
            ) {
                return $quoteItem;
            }
        }

        return null;
    }

    /**
     * @param mixed $item
     * @param string $code
     * @return string|null
     */
    private function getItemOptionValue($item, string $code): ?string
    {
        if (!$item) {
            return null;
        }

        $option = $item->getOptionByCode($code);
        if (!$option || $option->getValue() === null || $option->getValue() === '') {
            return null;
        }

        return (string) $option->getValue();
    }

    /**
     * Upsert product protection in cart via cart id
     *
     * @param int|null $quantity
     * @param string|null $cartId
     * @param string|null $cartItemId
     * @param string|null $productId
     * @param string|null $planId
     * @param int|null $price
     * @param int|null $term
     * @param string|null $coverageType
     * @param string|null $leadToken
     * @param string|null $listPrice
     * @param string|null $orderOfferPlanId
     * @return void
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function upsertCartId(
        ?int $quantity = null,
        ?string $cartId = null,
        ?string $cartItemId = null,
        ?string $productId = null,
        ?string $planId = null,
        ?int $price = null,
        ?int $term = null,
        ?string $coverageType = null,
        ?string $leadToken = null,
        ?string $listPrice = null,
        ?string $orderOfferPlanId = null
    ): void {
        $this->upsert(
            $quantity,
            $cartId,
            $cartItemId,
            $productId,
            $planId,
            $price,
            $term,
            $coverageType,
            $leadToken,
            $listPrice,
            $orderOfferPlanId
        );
    }

    /**
     * Creates the product options for the product protection item
     * These options will not appear on the storefront/admin because the "option_ids" option is not included
     * They are converted to order extension attributes when retrieving an order
     *
     * @param $product
     * @param $item
     * @param $updatedOptions
     * @return array
     */
    private function createOptions($product, $item, $updatedOptions): array
    {
        $options = [];
        foreach (self::CUSTOM_OPTION_CODES as $optionCode) {
            $existingOption = $item->getOptionByCode($optionCode);
            // if the option is in the updated options/values, create a new option
            // if there is no update to the option, use the existing option
            if (isset($updatedOptions[$optionCode])) {
                $option = $this->itemOptionFactory->create();
                $option->setProduct($product);
                $option->setCode($optionCode);
                $option->setValue($updatedOptions[$optionCode]);
                $options[] = $option;
            } elseif (isset($existingOption)) {
                $options[] = $existingOption;
            }
        }
        return $options;
    }

    /**
     * Adds additional options to the product protection quote item
     * These are used to display the product protection information on the storefront/admin
     * They are also leveraged by the Magento SDK add-on (e.g. normalization)
     *
     * @param $item
     * @param $productId
     * @param $term
     * @param $leadToken
     * @param $leadQuantity
     */
    private function addAdditionalOptions($item, $productId, $term, $leadToken, $leadQuantity): void
    {
        $associatedProduct = $this->productRepository->get($productId);
        if (!$associatedProduct) {
            throw new LocalizedException(
                new Phrase('Product with SKU %1 does not exist', $productId)
            );
        }

        $numYears = $term / 12;
        $termText = "{$numYears} years";
        if ($term === 999) {
            $termText = 'Lifetime';
        } elseif ($term === 1) {
            $termText = '1 month';
        } elseif ($term % 12 !== 0) {
            $termText = "{$term} months";
        } elseif ($term === 12) {
            $termText = '1 year';
        }

        $additionalOptions = [
            [
                'label' => 'Associated Product',
                'value' => $productId,
            ],
            [
                'label' => 'Product Name',
                'value' => $associatedProduct->getName(),
            ],
            [
                'label' => 'Term',
                'value' => $termText,
            ],
        ];

        if ($leadToken) {
            $additionalOptions[] = [
                'label' => 'Lead Token',
                'value' => $leadToken,
            ];
        }

        if ($leadQuantity) {
            $additionalOptions[] = [
                'label' => 'Lead Quantity',
                'value' => $leadQuantity,
            ];
        }

        $item->addOption([
            'product_id' => $item->getProductId(),
            'code' => 'additional_options',
            'value' => $this->serializer->serialize($additionalOptions),
        ]);
    }

    /**
     * This function adds options unique to the Product Protection product as well as additional options customary to Magento
     *
     * @param $cartItemId
     * @param $leadToken
     * @param $quantity
     * @param $product
     * @param $item
     * @param $term
     * @param $productId
     * @param $planId
     * @param $coverageType
     * @param $listPrice
     * @param $orderOfferPlanId
     * @return void
     * @throws LocalizedException
     */
    private function processOptions(
        $cartItemId,
        $leadToken,
        $quantity,
        $product,
        $item,
        $term,
        $productId,
        $planId,
        $coverageType,
        $listPrice,
        $orderOfferPlanId
    ) {
        $optionValues = [
            self::PLAN_TYPE_CODE => $coverageType,
            self::TERM_CODE => $term,
            self::LIST_PRICE_CODE => $listPrice,
            self::OFFER_PLAN_ID_CODE => $orderOfferPlanId,
            self::LEAD_TOKEN => $leadToken,
            self::ASSOCIATED_PRODUCT_SKU_CODE => $productId,
            self::PLAN_ID_CODE => $planId,
        ];

        $leadQuantity = null;

        if (isset($leadToken) && !isset($cartItemId)) {
            $optionValues[self::LEAD_QUANTITY_CODE] = $quantity;
            $leadQuantity = $quantity;
        }

        $options = $this->createOptions($product, $item, $optionValues);
        $item->setOptions($options);

        if ((isset($leadToken) && isset($leadQuantity)) || isset($term) || isset($productId)) {
            $this->addAdditionalOptions($item, $productId, $term, $leadToken, $leadQuantity);
        }
    }
}
