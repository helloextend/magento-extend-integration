<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Test\Unit\Service\Api;

use Extend\Integration\Service\Api\ActiveEnvironmentURLBuilder;
use Extend\Integration\Service\Api\ProductOfferDetails;
use Extend\Integration\Service\Api\ProductProtectionOffer;
use Extend\Integration\ViewModel\EnvironmentAndExtendStoreUuid;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ProductProtectionOfferTest extends TestCase
{
    private const API_URL = 'https://api.helloextend.com';
    private const STORE_UUID = 'e47efe24-e454-4eac-95da-f210ce1d1e91';
    private const OFFER = [
        'plans' => [
            'adh' => [
                ['id' => 'plan-adh-1y', 'price' => 1299],
            ],
            'base' => [
                ['id' => 'plan-base-1y', 'price' => 899],
                ['id' => 'plan-base-2y', 'price' => 1499],
            ],
            'recommended' => 'base',
        ],
    ];

    /**
     * @var Curl|MockObject
     */
    private $curlMock;

    /**
     * @var SerializerInterface|MockObject
     */
    private $serializerMock;

    /**
     * @var ActiveEnvironmentURLBuilder|MockObject
     */
    private $urlBuilderMock;

    /**
     * @var EnvironmentAndExtendStoreUuid|MockObject
     */
    private $storeUuidMock;

    /**
     * @var ProductOfferDetails|MockObject
     */
    private $productOfferDetailsMock;

    /**
     * @var CacheInterface|MockObject
     */
    private $cacheMock;

    /**
     * @var RemoteAddress|MockObject
     */
    private $remoteAddressMock;

    /**
     * @var int[]
     */
    private $timeouts = [];

    /**
     * @var array[]
     */
    private $sentHeaders = [];

    /**
     * @var ProductProtectionOffer
     */
    private $testSubject;

    /**
     * @var string[]
     */
    private $requestedUrls = [];

    protected function setUp(): void
    {
        $this->curlMock = $this->createMock(Curl::class);
        $this->curlMock->method('get')->willReturnCallback(function ($url) {
            $this->requestedUrls[] = $url;
        });
        $curlFactoryMock = $this->createMock(CurlFactory::class);
        $curlFactoryMock->method('create')->willReturn($this->curlMock);

        $this->serializerMock = $this->createMock(SerializerInterface::class);
        $this->serializerMock->method('serialize')->willReturnCallback(function ($data) {
            return json_encode($data);
        });
        $this->urlBuilderMock = $this->createMock(ActiveEnvironmentURLBuilder::class);
        $this->storeUuidMock = $this->createMock(EnvironmentAndExtendStoreUuid::class);
        $this->productOfferDetailsMock = $this->createMock(ProductOfferDetails::class);
        $this->cacheMock = $this->createMock(CacheInterface::class);
        $this->remoteAddressMock = $this->createMock(RemoteAddress::class);
        $this->curlMock->method('setHeaders')->willReturnCallback(function ($headers) {
            $this->sentHeaders[] = $headers;
        });
        $this->curlMock->method('setTimeout')->willReturnCallback(function ($seconds) {
            $this->timeouts[] = $seconds;
        });

        $this->testSubject = new ProductProtectionOffer(
            $curlFactoryMock,
            $this->serializerMock,
            $this->createStub(LoggerInterface::class),
            $this->urlBuilderMock,
            $this->storeUuidMock,
            $this->productOfferDetailsMock,
            $this->cacheMock,
            $this->remoteAddressMock
        );
    }

    public function testLooksUpTheOfferWithTheCatalogPriceAndCategoryFromMagento()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU 1', 3200, ['Gear & Bags']);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU 1'));
        $this->assertSame(
            [self::API_URL . '/offers?storeId=' . self::STORE_UUID
                . '&productId=SKU+1&price=3200&category=Gear+%26+Bags'],
            $this->requestedUrls
        );
    }

    public function testOmitsTheCategoryWhenTheProductHasNone()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1'));
        $this->assertSame(
            [self::API_URL . '/offers?storeId=' . self::STORE_UUID . '&productId=SKU-1&price=3200'],
            $this->requestedUrls
        );
    }

    public function testTriesTheCartItemPriceAndTheSecondCategoryUntilThePlanPriceMatches()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, ['Parent', 'Own']);
        $this->curlMock->method('getStatus')->willReturn(200);
        $this->curlMock->method('getBody')->willReturn('offer-body');
        $offers = [
            ['plans' => ['base' => [['id' => 'plan-base-2y', 'price' => 999]]]],
            ['plans' => ['base' => []]],
            self::OFFER,
        ];
        $this->serializerMock->method('unserialize')->willReturnCallback(function () use (&$offers) {
            return array_shift($offers);
        });

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1', null, [3456, 3200]));
        $base = self::API_URL . '/offers?storeId=' . self::STORE_UUID . '&productId=SKU-1';
        $this->assertSame(
            [
                $base . '&price=3200&category=Parent',
                $base . '&price=3456&category=Parent',
                $base . '&price=3200&category=Own',
            ],
            $this->requestedUrls
        );
    }

    public function testFindsPlansUnderAnyCoverageType()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-adh-1y', 1299, 'SKU-1'));
    }

    public function testReturnsFalseWhenThePlanIsOfferedAtADifferentPrice()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertFalse($this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1'));
    }

    public function testReturnsNullWhenThePlanIsNotInTheOffer()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertNull($this->testSubject->planPriceMatches('plan-not-offered', 899, 'SKU-1'));
    }

    public function testStopsAfterAFailedOfferRequest()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, ['Parent', 'Own']);
        $this->setOfferResponse(500, self::OFFER);

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-1y', 899, 'SKU-1'));
        $this->assertCount(1, $this->requestedUrls);
    }

    public function testAnswersFromTheCacheWithoutARequest()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->cacheMock->method('load')->willReturn('cached-plan-prices');
        $this->serializerMock->method('unserialize')->with('cached-plan-prices')->willReturn(['plan-base-2y' => 1499]);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1'));
        $this->assertFalse($this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1'));
        $this->assertSame([], $this->requestedUrls);
    }

    public function testCachesThePlanPricesOfASuccessfulRequest()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);
        $saved = [];
        $this->cacheMock->method('save')->willReturnCallback(function ($data, $key, $tags, $lifetime) use (&$saved) {
            $saved[] = [$data, $lifetime];
            return true;
        });

        $this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1');

        $this->assertSame(
            [['{"plan-adh-1y":1299,"plan-base-1y":899,"plan-base-2y":1499}', 120]],
            $saved
        );
    }

    public function testStopsAfterFourRequestsAndReportsThePriceAsUnverified()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, ['One', 'Two', 'Three']);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1', null, [3300]));
        $this->assertCount(4, $this->requestedUrls);
    }

    public function testLooksUpTheOfferWithoutAPriceOrCategoryWhenMagentoHasNeither()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', null, ['Bags']);
        $this->setOfferResponse(200, self::OFFER);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1'));
        $this->assertSame(
            [self::API_URL . '/offers?storeId=' . self::STORE_UUID . '&productId=SKU-1'],
            $this->requestedUrls
        );
    }

    public function testGivesEachRequestNoMoreThanTheFiveSecondBudget()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, ['Parent', 'Own']);
        $this->setOfferResponse(200, self::OFFER);

        $this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1');

        $this->assertSame([5, 5], $this->timeouts);
    }

    public function testReturnsNullWhenALaterRequestFailsAfterThePlanWasFoundAtAnotherPrice()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, ['Parent', 'Own']);
        $statuses = [200, 500];
        $this->curlMock->method('getStatus')->willReturnCallback(function () use (&$statuses) {
            return array_shift($statuses);
        });
        $this->curlMock->method('getBody')->willReturn('offer-body');
        $this->serializerMock->method('unserialize')->willReturn(self::OFFER);

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1'));
        $this->assertCount(2, $this->requestedUrls);
    }

    public function testReturnsNullWhenTheOfferRequestThrows()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->curlMock->method('getStatus')->willThrowException(new \Exception('connection timed out'));

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-1y', 899, 'SKU-1'));
    }

    public function testReturnsNullWithoutARequestWhenTheStoreIsNotConnected()
    {
        $this->urlBuilderMock->method('getApiURL')->willReturn(self::API_URL);
        $this->storeUuidMock->method('getExtendStoreUuid')->willReturn('');
        $this->setProductDetails('SKU-1', 3200, []);

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-1y', 899, 'SKU-1'));
        $this->assertSame([], $this->requestedUrls);
    }

    public function testUsesTheLeadOfferWhenALeadTokenIsGiven()
    {
        $this->setEnvironment('prod');
        $this->productOfferDetailsMock->expects($this->never())->method('get');
        $this->setOfferResponse(200, self::OFFER + ['lead' => ['referenceId' => 'SKU-1']]);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-1y', 899, 'SKU-1', 'lead/token'));
        $this->assertSame([self::API_URL . '/leads/lead%2Ftoken/offers'], $this->requestedUrls);
    }

    public function testDoesNotAcceptALeadOfferForAnotherProduct()
    {
        $this->setEnvironment('prod');
        $this->setOfferResponse(200, self::OFFER + ['lead' => ['referenceId' => 'SKU-1']]);

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-1y', 899, 'PRICIER-SKU', 'lead-token'));
    }

    public function testDoesNotLookUpALeadOfferWithoutAProduct()
    {
        $this->setEnvironment('prod');

        $this->assertNull($this->testSubject->planPriceMatches('plan-base-1y', 899, null, 'lead-token'));
        $this->assertSame([], $this->requestedUrls);
    }

    public function testSendsTheShoppersAddressSoExtendFiltersOffersByTheirLocation()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->remoteAddressMock->method('getRemoteAddress')->willReturn('203.0.113.7');
        $this->setOfferResponse(200, self::OFFER);

        $this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1');

        $this->assertSame(
            [['Accept' => 'application/json; version=2022-02-01;', 'X-Extend-Client-IP' => '203.0.113.7']],
            $this->sentHeaders
        );
    }

    public function testSendsNoClientAddressWhenMagentoHasNoValidOne()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->remoteAddressMock->method('getRemoteAddress')->willReturn(false);
        $this->setOfferResponse(200, self::OFFER);

        $this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1');

        $this->assertSame([['Accept' => 'application/json; version=2022-02-01;']], $this->sentHeaders);
    }

    public function testCachesOffersSeparatelyForEachShopperAddress()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $addresses = ['203.0.113.7', '203.0.113.7', '203.0.113.7', '198.51.100.9', '198.51.100.9', '198.51.100.9'];
        $this->remoteAddressMock->method('getRemoteAddress')->willReturnCallback(function () use (&$addresses) {
            return array_shift($addresses);
        });
        $this->setOfferResponse(200, self::OFFER);
        $keys = [];
        $this->cacheMock->method('load')->willReturnCallback(function ($key) use (&$keys) {
            $keys[] = $key;
            return false;
        });

        $this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1');
        $this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1');

        $this->assertCount(2, $keys);
        $this->assertNotSame($keys[0], $keys[1]);
    }

    public function testResolvesTheStoreSettingsOncePerLookup()
    {
        $this->urlBuilderMock->expects($this->once())->method('getApiURL')->willReturn(self::API_URL);
        $this->urlBuilderMock->expects($this->once())->method('getIntegrationURL')->willReturn('https://x.example');
        $this->urlBuilderMock->method('getEnvironmentFromURL')->willReturn('prod');
        $this->storeUuidMock->expects($this->once())->method('getExtendStoreUuid')->willReturn(self::STORE_UUID);
        $this->setProductDetails('SKU-1', 3200, ['One', 'Two']);
        $this->setOfferResponse(200, self::OFFER);

        $this->testSubject->planPriceMatches('plan-base-2y', 100, 'SKU-1', null, [3300]);

        $this->assertCount(4, $this->requestedUrls);
    }

    public function testReportsTheStoresVerificationSetting()
    {
        $settings = [true, false];
        $this->storeUuidMock->method('isProductProtectionOfferPriceVerificationEnabled')
            ->willReturnCallback(function () use (&$settings) {
                return array_shift($settings);
            });

        $this->assertTrue($this->testSubject->isVerificationEnabled());
        $this->assertFalse($this->testSubject->isVerificationEnabled());
    }

    public function testTreatsACacheFailureAsAMiss()
    {
        $this->setEnvironment('prod');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->cacheMock->method('load')->willThrowException(new \Exception('cache backend down'));
        $this->cacheMock->method('save')->willThrowException(new \Exception('cache backend down'));
        $this->setOfferResponse(200, self::OFFER);

        $this->assertTrue($this->testSubject->planPriceMatches('plan-base-2y', 1499, 'SKU-1'));
    }

    public function testSkipsStoreVerificationInDevelopmentEnvironments()
    {
        $this->setEnvironment('dev');
        $this->setProductDetails('SKU-1', 3200, []);
        $this->setOfferResponse(200, self::OFFER);

        $this->testSubject->planPriceMatches('plan-base-1y', 899, 'SKU-1');

        $this->assertSame(
            [self::API_URL . '/offers?storeId=' . self::STORE_UUID . '&productId=SKU-1&price=3200&skipVerify=true'],
            $this->requestedUrls
        );
    }

    private function setProductDetails(string $sku, ?int $priceCents, array $categories): void
    {
        $this->productOfferDetailsMock
            ->method('get')
            ->with($sku)
            ->willReturn(['pricesCents' => $priceCents === null ? [] : [$priceCents], 'categories' => $categories]);
    }

    private function setEnvironment(string $environment): void
    {
        $this->urlBuilderMock->method('getApiURL')->willReturn(self::API_URL);
        $this->urlBuilderMock->method('getIntegrationURL')->willReturn('https://integration.example');
        $this->urlBuilderMock->method('getEnvironmentFromURL')->willReturn($environment);
        $this->storeUuidMock->method('getExtendStoreUuid')->willReturn(self::STORE_UUID);
    }

    private function setOfferResponse(int $status, array $offer): void
    {
        $this->curlMock->method('getStatus')->willReturn($status);
        $this->curlMock->method('getBody')->willReturn('offer-body');
        $this->serializerMock->method('unserialize')->with('offer-body')->willReturn($offer);
    }
}
