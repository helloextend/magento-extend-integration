<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Service\Api;

use Extend\Integration\ViewModel\EnvironmentAndExtendStoreUuid;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class ProductProtectionOffer
{
    private const TIMEOUT_SECONDS = 5;
    private const MAX_REQUESTS = 4;
    private const CACHE_KEY_PREFIX = 'extend_pp_offer_';
    private const CACHE_SECONDS = 120;
    private const ACCEPT_HEADER = 'application/json; version=2022-02-01;';
    private const CLIENT_IP_HEADER = 'X-Extend-Client-IP';
    private const SKIP_VERIFY_ENVIRONMENTS = ['dev', 'platformsandbox'];

    private CurlFactory $curlFactory;
    private SerializerInterface $serializer;
    private LoggerInterface $logger;
    private ActiveEnvironmentURLBuilder $activeEnvironmentURLBuilder;
    private EnvironmentAndExtendStoreUuid $environmentAndExtendStoreUuid;
    private ProductOfferDetails $productOfferDetails;
    private CacheInterface $cache;
    private RemoteAddress $remoteAddress;

    /**
     * @param CurlFactory $curlFactory
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     * @param ActiveEnvironmentURLBuilder $activeEnvironmentURLBuilder
     * @param EnvironmentAndExtendStoreUuid $environmentAndExtendStoreUuid
     * @param ProductOfferDetails $productOfferDetails
     * @param CacheInterface $cache
     * @param RemoteAddress $remoteAddress
     */
    public function __construct(
        CurlFactory $curlFactory,
        SerializerInterface $serializer,
        LoggerInterface $logger,
        ActiveEnvironmentURLBuilder $activeEnvironmentURLBuilder,
        EnvironmentAndExtendStoreUuid $environmentAndExtendStoreUuid,
        ProductOfferDetails $productOfferDetails,
        CacheInterface $cache,
        RemoteAddress $remoteAddress
    ) {
        $this->curlFactory = $curlFactory;
        $this->serializer = $serializer;
        $this->logger = $logger;
        $this->activeEnvironmentURLBuilder = $activeEnvironmentURLBuilder;
        $this->environmentAndExtendStoreUuid = $environmentAndExtendStoreUuid;
        $this->productOfferDetails = $productOfferDetails;
        $this->cache = $cache;
        $this->remoteAddress = $remoteAddress;
    }

    /**
     * Whether the store has plan price verification turned on.
     *
     * @return bool
     */
    public function isVerificationEnabled(): bool
    {
        return $this->environmentAndExtendStoreUuid->isProductProtectionOfferPriceVerificationEnabled();
    }

    /**
     * Whether Extend offers the plan at this price: true or false when the plan was found, null when it was not.
     *
     * The product price and category sent to Extend come from Magento, never from the request, because Extend
     * prices a category-matched product from them.
     *
     * @param string $planId
     * @param int $price
     * @param string|null $productId
     * @param string|null $leadToken
     * @param array $cartPricesCents prices in cents of the product's cart item, when it is in the cart
     * @return bool|null
     */
    public function planPriceMatches(
        string $planId,
        int $price,
        ?string $productId = null,
        ?string $leadToken = null,
        array $cartPricesCents = []
    ): ?bool {
        if ($leadToken && !$productId) {
            return null;
        }

        $urlGroups = $leadToken
            ? [[$this->buildLeadOfferUrl($leadToken)]]
            : $this->buildOfferUrlGroups($productId, $cartPricesCents);
        $leadProductId = $leadToken ? $productId : null;

        $offerPrices = [];
        $requests = 0;
        $complete = $this->collectOfferPrices($urlGroups, $planId, $price, $leadProductId, $offerPrices, $requests);
        if (in_array($price, $offerPrices, true)) {
            return true;
        }

        $this->logger->warning('Extend offer price check did not pass', [
            'planId' => $planId,
            'productId' => $productId,
            'price' => $price,
            'offerPrices' => $offerPrices,
            'offerRequests' => $requests,
            'lookupComplete' => $complete,
        ]);

        return $offerPrices && $complete ? false : null;
    }

    /**
     * Collects the prices Extend offers the plan at, stopping at a match. Returns false when a request failed,
     * the time ran out or the request limit was reached before every offer was read.
     *
     * @param array $urlGroups
     * @param string $planId
     * @param int $price
     * @param string|null $leadProductId
     * @param array $offerPrices
     * @param int $requests
     * @return bool
     */
    private function collectOfferPrices(
        array $urlGroups,
        string $planId,
        int $price,
        ?string $leadProductId,
        array &$offerPrices,
        int &$requests
    ): bool {
        $deadline = microtime(true) + self::TIMEOUT_SECONDS;
        foreach ($urlGroups as $urls) {
            foreach (array_filter($urls) as $url) {
                $planPrices = $this->getCachedPlanPrices($url, $leadProductId);
                if ($planPrices === null) {
                    $secondsLeft = (int) ceil($deadline - microtime(true));
                    if ($requests >= self::MAX_REQUESTS || $secondsLeft <= 0) {
                        return false;
                    }
                    $requests++;
                    $planPrices = $this->fetchPlanPrices($url, $secondsLeft, $leadProductId);
                    if ($planPrices === null) {
                        return false;
                    }
                }

                if (!isset($planPrices[$planId])) {
                    continue;
                }
                $offerPrices[] = $planPrices[$planId];
                if ($planPrices[$planId] === $price) {
                    return true;
                }
            }
        }

        return true;
    }

    /**
     * Offer requests grouped by category, each group holding one request per product price, most likely first.
     *
     * The catalog prices cover the product page, modal and cart page offers; the minicart sends the cart item's
     * price. Every value is read from Magento.
     *
     * @param string|null $productId
     * @param array $cartPricesCents
     * @return array
     */
    private function buildOfferUrlGroups(?string $productId, array $cartPricesCents): array
    {
        if (!$productId) {
            return [];
        }

        $details = $this->productOfferDetails->get($productId);
        $prices = array_values(array_unique(array_filter(
            array_merge($details['pricesCents'], $cartPricesCents),
            function ($priceCents) {
                return is_int($priceCents) && $priceCents > 0;
            }
        ))) ?: [null];
        $categories = $details['categories'] ?: [null];

        $apiUrl = $this->activeEnvironmentURLBuilder->getApiURL();
        $extendStoreUuid = $this->environmentAndExtendStoreUuid->getExtendStoreUuid();
        if (!$apiUrl || !$extendStoreUuid) {
            return [];
        }
        $baseQuery = ['storeId' => $extendStoreUuid, 'productId' => $productId];
        $skipVerify = $this->shouldSkipVerify();

        $groups = [];
        foreach ($categories as $category) {
            $urls = [];
            foreach ($prices as $priceCents) {
                $query = $baseQuery;
                if ($priceCents !== null) {
                    $query['price'] = $priceCents;
                    if ($category !== null) {
                        $query['category'] = $category;
                    }
                }
                if ($skipVerify) {
                    $query['skipVerify'] = 'true';
                }
                $urls[] = $apiUrl . Integration::EXTEND_SDK_ENDPOINTS['offers'] . '?' . http_build_query($query);
            }
            $groups[] = $urls;
        }

        return $groups;
    }

    /**
     * @param string $leadToken
     * @return string|null
     */
    private function buildLeadOfferUrl(string $leadToken): ?string
    {
        $apiUrl = $this->activeEnvironmentURLBuilder->getApiURL();
        if (!$apiUrl) {
            return null;
        }

        return $apiUrl . sprintf(Integration::EXTEND_SDK_ENDPOINTS['lead_offers'], rawurlencode($leadToken));
    }

    /**
     * @return bool
     */
    private function shouldSkipVerify(): bool
    {
        $environment = $this->activeEnvironmentURLBuilder->getEnvironmentFromURL(
            $this->activeEnvironmentURLBuilder->getIntegrationURL()
        );

        return in_array($environment, self::SKIP_VERIFY_ENVIRONMENTS, true);
    }

    /**
     * @param string $url
     * @param string|null $leadProductId
     * @return array|null
     */
    private function getCachedPlanPrices(string $url, ?string $leadProductId): ?array
    {
        try {
            $cached = $this->cache->load($this->getCacheKey($url, $leadProductId));
            $planPrices = $cached ? $this->serializer->unserialize($cached) : null;
        } catch (\Exception $exception) {
            return null;
        }

        return is_array($planPrices) ? $planPrices : null;
    }

    /**
     * @param string $url
     * @param string|null $leadProductId
     * @return string
     */
    private function getCacheKey(string $url, ?string $leadProductId): string
    {
        return self::CACHE_KEY_PREFIX . hash('sha256', $url . '|' . $leadProductId . '|' . $this->getShopperIp());
    }

    /**
     * Extend filters offers by location. Without the shopper's address it would use this server's.
     *
     * @return string|null
     */
    private function getShopperIp(): ?string
    {
        $ip = $this->remoteAddress->getRemoteAddress();

        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }

    /**
     * Plan id to price in cents for one offer request, or null when the request failed.
     *
     * A lead offer is for the product the lead was created for, so it yields no plans for any other product.
     *
     * @param string $url
     * @param int $timeoutSeconds
     * @param string|null $leadProductId
     * @return array|null
     */
    private function fetchPlanPrices(string $url, int $timeoutSeconds, ?string $leadProductId): ?array
    {
        try {
            $curl = $this->curlFactory->create();
            $curl->setTimeout($timeoutSeconds);
            $headers = ['Accept' => self::ACCEPT_HEADER];
            $shopperIp = $this->getShopperIp();
            if ($shopperIp !== null) {
                $headers[self::CLIENT_IP_HEADER] = $shopperIp;
            }
            $curl->setHeaders($headers);
            $curl->get($url);

            $status = (int) $curl->getStatus();
            if ($status !== 200) {
                $this->logger->warning('Extend offer lookup returned an unsuccessful status', ['status' => $status]);
                return null;
            }

            $offer = $this->serializer->unserialize($curl->getBody());
            if (!is_array($offer)) {
                return null;
            }

            $isForAnotherProduct = $leadProductId !== null
                && (string) ($offer['lead']['referenceId'] ?? '') !== $leadProductId;
            $planPrices = $isForAnotherProduct ? [] : $this->extractPlanPrices($offer);
            $this->saveToCache($url, $leadProductId, $planPrices);

            return $planPrices;
        } catch (\Exception $exception) {
            $this->logger->warning('Extend offer lookup failed', ['exception' => $exception->getMessage()]);
            return null;
        }
    }

    /**
     * @param string $url
     * @param string|null $leadProductId
     * @param array $planPrices
     * @return void
     */
    private function saveToCache(string $url, ?string $leadProductId, array $planPrices): void
    {
        try {
            $this->cache->save(
                $this->serializer->serialize($planPrices),
                $this->getCacheKey($url, $leadProductId),
                [],
                self::CACHE_SECONDS
            );
        } catch (\Exception $exception) {
            $this->logger->warning(
                'Extend offer lookup could not be cached',
                ['exception' => $exception->getMessage()]
            );
        }
    }

    /**
     * @param array $offer
     * @return array
     */
    private function extractPlanPrices(array $offer): array
    {
        $plansByCoverageType = $offer['plans'] ?? [];
        if (!is_array($plansByCoverageType)) {
            return [];
        }

        $planPrices = [];
        foreach ($plansByCoverageType as $plans) {
            if (!is_array($plans)) {
                continue;
            }
            foreach ($plans as $plan) {
                if (is_array($plan) && isset($plan['id'], $plan['price'])) {
                    $planPrices[(string) $plan['id']] = (int) $plan['price'];
                }
            }
        }

        return $planPrices;
    }
}
