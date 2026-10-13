<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Test\Unit\Service\Api;

use Extend\Integration\Service\Api\Integration;
use Extend\Integration\Service\Api\MetadataBuilder;
use Extend\Integration\Service\Api\BatchProductObserverHandler;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Store\Model\Store;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Exception;

class BatchProductObserverHandlerTest extends TestCase
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var StoreManagerInterface|MockObject
     */
    private $storeManager;

    /**
     * @var Store|MockObject
     */
    private $store;

    /**
     * @var BatchProductObserverHandler|MockObject
     */
    private $batchProductObserverHandler;

    /**
     * @var Integration|MockObject
     */
    private $integration;

    /**
     * @var array
     */
    private $integrationEndpoint;

    /**
     * @var int[]
     */
    private $productIdsMock = [1, 2];

    /**
     * @var array
     */
    private $metadataMock;

    /**
     * @var MetadataBuilder|MockObject
     */
    private $metadataBuilder;

    /**
     * @var ProductRepositoryInterface|MockObject
     */
    private $productRepository;

    /**
     * @var ObjectManager
     */
    protected $objectManager;

    protected function setUp(): void
    {
        $this->logger = $this->getMockBuilder(LoggerInterface::class)->getMock();
        $this->integrationEndpoint = [
            'path' => Integration::EXTEND_INTEGRATION_ENDPOINTS['webhooks_products_delete'],
            'type' => 'middleware',
        ];
        $this->integration = $this->getMockBuilder(Integration::class)
            ->onlyMethods(['execute', 'logErrorToLoggingService'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->store = $this->getMockBuilder(Store::class)
            ->onlyMethods(['getId'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->metadataBuilder = $this->getMockBuilder(MetadataBuilder::class)
            ->onlyMethods(['execute'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->metadataMock = [
            [
                'X-Extend-Access-Token' => 'token',
                'Content-Type' => 'application/json',
                'X-Magento-Version' => '2.4.2',
            ],
            [
                'webhook_id' => '937ea8a4-69c9-4133-88a0-c1477a9123d6',
                'webhook_created_at' => time(),
                'topic' => 'products/delete',
                'magento_store_uuids' => ['acff4bd1-889c-431f-908e-24fea292337b'],
                'data' => [],
            ],
        ];

        $this->productRepository = $this->createMock(ProductRepositoryInterface::class);

        $this->objectManager = new ObjectManager($this);
        $this->batchProductObserverHandler = $this->objectManager->getObject(
            BatchProductObserverHandler::class,
            [
                'logger' => $this->logger,
                'integration' => $this->integration,
                'storeManager' => $this->storeManager,
                'metadataBuilder' => $this->metadataBuilder,
                'productRepository' => $this->productRepository,
            ]
        );
    }

    public function testExecutesIntegrationWithExpectedPayload()
    {
        $this->metadataBuilder
            ->expects($this->any())
            ->method('execute')
            ->willReturn($this->metadataMock);

        $numberOfProducts = count($this->productIdsMock);
        
        // Create product mocks and configure them
        $productMocks = [];
        foreach ($this->productIdsMock as $i => $productId) {
            $productMock = $this->getMockBuilder(Product::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getStoreIds'])
                ->getMock();
                
            $productMock->method('getStoreIds')
                ->willReturn([$i + 1]);
                
            $productMocks[$productId] = $productMock;
        }

        // Configure productRepository to return appropriate product mock for each ID
        $this->productRepository
            ->expects($this->exactly($numberOfProducts))
            ->method('getById')
            ->willReturnCallback(function ($productId) use ($productMocks) {
                return $productMocks[$productId] ?? null;
            });

        $this->integration
            ->expects($this->exactly($numberOfProducts))
            ->method('execute');

        $this->batchProductObserverHandler->execute(
            $this->integrationEndpoint,
            $this->productIdsMock,
            []
        );
    }

    public function testSendsEachProductWithHeadersFromItsOwnMetadataBuild()
    {
        $headersPerCall = [
            ['X-Extend-Access-Token' => 'pre-loop-token', 'Content-Type' => 'application/json'],
            ['X-Extend-Access-Token' => 'token-product-1', 'Content-Type' => 'application/json'],
            ['X-Extend-Access-Token' => 'refreshed-token-product-2', 'Content-Type' => 'application/json'],
        ];
        $bodiesPerCall = [
            [
                'webhook_id' => 'batch-webhook-id',
                'webhook_created_at' => 1700000000,
                'topic' => 'products/delete',
                'data' => [],
            ],
            [
                'webhook_id' => 'product-1-webhook-id',
                'webhook_created_at' => 1700000001,
                'topic' => 'products/delete',
                'magento_store_uuids' => ['store-uuid-1'],
                'data' => ['product_id' => 1],
            ],
            [
                'webhook_id' => 'product-2-webhook-id',
                'webhook_created_at' => 1700000002,
                'topic' => 'products/delete',
                'magento_store_uuids' => ['store-uuid-2'],
                'data' => ['product_id' => 2],
            ],
        ];
        $metadataCall = 0;
        $this->metadataBuilder
            ->method('execute')
            ->willReturnCallback(function () use (&$metadataCall, $headersPerCall, $bodiesPerCall) {
                $result = [$headersPerCall[$metadataCall], $bodiesPerCall[$metadataCall]];
                $metadataCall++;
                return $result;
            });

        $product = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getStoreIds'])
            ->getMock();
        $product->method('getStoreIds')->willReturn([1]);
        $this->productRepository->method('getById')->willReturn($product);

        $sentRequests = [];
        $this->integration
            ->expects($this->exactly(2))
            ->method('execute')
            ->willReturnCallback(function ($endpoint, $body, $headers) use (&$sentRequests) {
                $sentRequests[] = ['body' => $body, 'headers' => $headers];
                return '';
            });

        $this->batchProductObserverHandler->execute(
            $this->integrationEndpoint,
            $this->productIdsMock,
            []
        );

        $this->assertSame($headersPerCall[1], $sentRequests[0]['headers']);
        $this->assertSame($headersPerCall[2], $sentRequests[1]['headers']);
        $this->assertSame(
            [
                'webhook_id' => 'batch-webhook-id',
                'webhook_created_at' => 1700000000,
                'topic' => 'products/delete',
                'data' => ['product_id' => 1],
                'magento_store_uuids' => ['store-uuid-1'],
            ],
            $sentRequests[0]['body']
        );
        $this->assertSame(
            [
                'webhook_id' => 'batch-webhook-id',
                'webhook_created_at' => 1700000000,
                'topic' => 'products/delete',
                'data' => ['product_id' => 2],
                'magento_store_uuids' => ['store-uuid-2'],
            ],
            $sentRequests[1]['body']
        );
    }

    public function testLogsErrorsToLoggingService()
    {
        $this->metadataBuilder
            ->expects($this->any())
            ->method('execute')
            ->willThrowException(new Exception());
        $this->logger->expects($this->once())->method('error');
        $this->integration->expects($this->once())->method('logErrorToLoggingService');
        $this->store
            ->expects($this->once())
            ->method('getId')
            ->willReturn(1);
        $this->storeManager
            ->expects($this->once())
            ->method('getStore')
            ->willReturn($this->store);
        $this->batchProductObserverHandler->execute(
            $this->integrationEndpoint,
            $this->productIdsMock,
            []
        );
    }
}
