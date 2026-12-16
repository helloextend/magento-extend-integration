<?php
/*
 * Copyright Extend (c) 2026. All rights reserved.
 * See Extend-COPYING.txt for license details.
 */

namespace Extend\Integration\Test\Unit\Model;

use Extend\Integration\Model\ProductProtection;
use Extend\Integration\Service\Api\Integration;
use Extend\Integration\Service\Api\ProductOfferDetails;
use Extend\Integration\Service\Api\ProductProtectionOffer;
use Extend\Integration\Test\Utils\PHPUnitUtils;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Magento\Quote\Model\Quote\ItemFactory;
use Magento\Quote\Model\Quote\Item\OptionFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Test class for ProductProtection PHP 8.4 compatibility
 */
class ProductProtectionTest extends TestCase
{
    /**
     * @var ProductProtection
     */
    private $productProtection;

    /**
     * @var CartRepositoryInterface|MockObject
     */
    private $quoteRepositoryMock;

    /**
     * @var Session|MockObject
     */
    private $checkoutSessionMock;

    /**
     * @var MaskedQuoteIdToQuoteIdInterface|MockObject
     */
    private $maskedQuoteIdToQuoteIdMock;

    /**
     * @var ProductRepositoryInterface|MockObject
     */
    private $productRepositoryMock;

    /**
     * @var ItemFactory|MockObject
     */
    private $itemFactoryMock;

    /**
     * @var OptionFactory|MockObject
     */
    private $itemOptionFactoryMock;

    /**
     * @var Integration|MockObject
     */
    private $integrationMock;

    /**
     * @var StoreManagerInterface|MockObject
     */
    private $storeManagerMock;

    /**
     * @var LoggerInterface|MockObject
     */
    private $loggerMock;

    /**
     * @var SerializerInterface|MockObject
     */
    private $serializerMock;

    /**
     * @var ProductProtectionOffer|MockObject
     */
    private $productProtectionOfferMock;

    /**
     * @var ProductOfferDetails|MockObject
     */
    private $productOfferDetailsMock;

    /**
     * @var bool
     */
    private $verificationEnabled = true;

    protected function setUp(): void
    {
        $this->quoteRepositoryMock = $this->createMock(CartRepositoryInterface::class);
        $this->productRepositoryMock = $this->createMock(ProductRepositoryInterface::class);
        $this->itemFactoryMock = $this->createMock(ItemFactory::class);
        $this->itemOptionFactoryMock = $this->createMock(OptionFactory::class);
        $this->checkoutSessionMock = $this->createMock(Session::class);
        $this->integrationMock = $this->createMock(Integration::class);
        $this->storeManagerMock = $this->createMock(StoreManagerInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->serializerMock = $this->createMock(SerializerInterface::class);
        $this->maskedQuoteIdToQuoteIdMock = $this->createMock(MaskedQuoteIdToQuoteIdInterface::class);
        $this->productProtectionOfferMock = $this->createMock(ProductProtectionOffer::class);
        $this->productProtectionOfferMock->method('isVerificationEnabled')->willReturnCallback(function () {
            return $this->verificationEnabled;
        });
        $this->productOfferDetailsMock = $this->createMock(ProductOfferDetails::class);

        $this->productProtection = new ProductProtection(
            $this->quoteRepositoryMock,
            $this->productRepositoryMock,
            $this->itemFactoryMock,
            $this->itemOptionFactoryMock,
            $this->checkoutSessionMock,
            $this->integrationMock,
            $this->storeManagerMock,
            $this->loggerMock,
            $this->serializerMock,
            $this->maskedQuoteIdToQuoteIdMock,
            $this->productProtectionOfferMock,
            $this->productOfferDetailsMock
        );
    }

    /**
     * Test PHP 8.4 nullable parameter compatibility
     *
     * This test verifies that the upsert method can handle nullable parameters
     * without triggering PHP 8.4 deprecation warnings
     */
    public function testUpsertWithNullableParameters(): void
    {
        // This test verifies that the upsert method signature has proper nullable types for PHP 8.4
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Verify that the method accepts nullable parameters
        $parameters = $upsertMethod->getParameters();
        $this->assertCount(11, $parameters, 'Upsert method should have 11 parameters');
        
        // Verify that quantity parameter is nullable
        $quantityParam = $parameters[0];
        $this->assertEquals('quantity', $quantityParam->getName());
        $this->assertTrue($quantityParam->allowsNull(), 'quantity parameter should allow null');
        
        // Verify that cartId parameter is nullable
        $cartIdParam = $parameters[1];
        $this->assertEquals('cartId', $cartIdParam->getName());
        $this->assertTrue($cartIdParam->allowsNull(), 'cartId parameter should allow null');
    }

    /**
     * Test PHP 8.4 nullable parameter compatibility with mixed values
     */
    public function testUpsertWithMixedNullableParameters(): void
    {
        // This test verifies that the upsert method can handle mixed null/non-null parameters
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Verify all parameters are nullable
        $parameters = $upsertMethod->getParameters();
        foreach ($parameters as $parameter) {
            $this->assertTrue(
                $parameter->allowsNull(),
                "Parameter {$parameter->getName()} should allow null for PHP 8.4 compatibility"
            );
        }
    }

    /**
     * Test that nullable parameters work correctly with PHP 8.4 type system
     */
    public function testNullableParameterTypeHandling(): void
    {
        // This test ensures that the nullable type declarations work correctly
        // and don't cause any type-related issues in PHP 8.4
        
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Verify the method signature has proper nullable types
        $parameters = $upsertMethod->getParameters();
        
        $this->assertCount(11, $parameters);
        
        // Check that all parameters are nullable
        foreach ($parameters as $parameter) {
            $this->assertTrue(
                $parameter->allowsNull(),
                "Parameter {$parameter->getName()} should allow null values for PHP 8.4 compatibility"
            );
        }
        
        // Verify the method has proper return type
        $returnType = $upsertMethod->getReturnType();
        $this->assertNotNull($returnType, 'Method should have a return type');
        $this->assertEquals('void', $returnType->getName());
    }

    /**
     * Test backward compatibility with PHP 7.4-8.3
     *
     * This test ensures that the nullable parameter changes don't break
     * compatibility with older PHP versions
     */
    public function testBackwardCompatibility(): void
    {
        // Test that the method signature supports backward compatibility
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Verify that all parameters still allow null (backward compatible)
        $parameters = $upsertMethod->getParameters();
        foreach ($parameters as $parameter) {
            $this->assertTrue(
                $parameter->allowsNull(),
                "Parameter {$parameter->getName()} should allow null for backward compatibility"
            );
        }
    }

    /**
     * Test actual invocation with all null parameters
     *
     * This test verifies that PHP 8.4 can actually invoke the upsert method
     * with all null parameters without throwing type errors
     */
    public function testUpsertInvocationWithAllNulls(): void
    {
        // Setup minimal mocks to allow method execution
        $quoteMock = $this->createMock(\Magento\Quote\Model\Quote::class);
        $quoteMock->method('getItems')->willReturn([]);
        $quoteMock->method('getId')->willReturn(1);
        
        $storeMock = $this->createMock(\Magento\Store\Model\Store::class);
        $storeMock->method('getId')->willReturn(1);
        
        $this->checkoutSessionMock->method('getQuote')->willReturn($quoteMock);
        $this->storeManagerMock->method('getStore')->willReturn($storeMock);
        
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Expect LocalizedException for missing required parameters
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/Missing required parameters/i');
        
        // This should throw a LocalizedException, not a TypeError
        $upsertMethod->invoke(
            $this->productProtection,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            null
        );
    }

    /**
     * Test actual invocation with mixed null and valid values
     *
     * This test verifies that PHP 8.4 can invoke the upsert method
     * with a mix of null and valid values
     */
    public function testUpsertInvocationWithMixedValues(): void
    {
        // Setup minimal mocks
        $quoteMock = $this->createMock(\Magento\Quote\Model\Quote::class);
        $quoteMock->method('getItems')->willReturn([]);
        $quoteMock->method('getId')->willReturn(1);
        
        $storeMock = $this->createMock(\Magento\Store\Model\Store::class);
        $storeMock->method('getId')->willReturn(1);
        
        $this->checkoutSessionMock->method('getQuote')->willReturn($quoteMock);
        $this->storeManagerMock->method('getStore')->willReturn($storeMock);
        
        $reflection = new \ReflectionClass($this->productProtection);
        $upsertMethod = $reflection->getMethod('upsert');
        
        // Expect LocalizedException for price = 0
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/price of 0/i');
        
        // This should throw a LocalizedException, not a TypeError
        $upsertMethod->invoke(
            $this->productProtection,
            1,      // quantity
            null,   // cartId
            null,   // cartItemId
            'test-product', // productId
            'test-plan',   // planId
            0,      // price (triggers exception)
            null,   // term
            null,   // coverageType
            null,   // leadToken
            null,   // listPrice
            null    // orderOfferPlanId
        );
    }

    public function testUpsertRejectsNegativePriceBeforeTouchingTheQuote(): void
    {
        $this->assertUpsertRejectedBeforeTouchingTheQuote(1, -3200, '/price of 0 or less/i');
    }

    public function testUpsertRejectsNegativeQuantityBeforeTouchingTheQuote(): void
    {
        $this->assertUpsertRejectedBeforeTouchingTheQuote(-1, 3200, '/negative quantity/i');
    }

    private function assertUpsertRejectedBeforeTouchingTheQuote(int $quantity, int $price, string $expectedMessage): void
    {
        $storeMock = $this->createMock(\Magento\Store\Model\Store::class);
        $storeMock->method('getId')->willReturn(1);
        $this->storeManagerMock->method('getStore')->willReturn($storeMock);

        $this->checkoutSessionMock->expects($this->never())->method('getQuote');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches($expectedMessage);

        PHPUnitUtils::callMethod($this->productProtection, 'upsert', [
            $quantity,
            null,
            null,
            'test-product',
            'test-plan',
            $price,
            12,
            'adh',
            null,
            '3200',
            null,
        ]);
    }

    public function testUpsertSessionRejectsAPriceThatDiffersFromTheOffer(): void
    {
        $this->stubStore();
        $this->stubSessionQuote();
        $this->productProtectionOfferMock
            ->expects($this->once())
            ->method('planPriceMatches')
            ->with('test-plan', 100, 'test-product', null, [])
            ->willReturn(false);
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/does not match the offer/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh', null, '0.01');
    }

    public function testUpsertSessionVerifiesAgainstThePricesOfTheProductsCartItem(): void
    {
        $this->stubStore();
        $productItemMock = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $productItemMock->method('getSku')->willReturn('test-product');
        $productItemMock->method('getCalculationPrice')->willReturn('32.0000');
        $productItemMock->method('getData')->with('price_incl_tax')->willReturn('34.5600');
        $otherItemMock = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $otherItemMock->method('getSku')->willReturn('other-product');
        $otherItemMock->method('getCalculationPrice')->willReturn('99.0000');
        $this->stubSessionQuote([$productItemMock, $otherItemMock]);

        $this->productProtectionOfferMock
            ->expects($this->once())
            ->method('planPriceMatches')
            ->with('test-plan', 100, 'test-product', null, [3200, 3456])
            ->willReturn(false);

        $this->expectException(LocalizedException::class);

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh');
    }

    public function testUpsertSessionReportsARejectedPriceToTheLoggingService(): void
    {
        $this->stubStore();
        $this->stubSessionQuote();
        $this->productProtectionOfferMock->method('planPriceMatches')->willReturn(false);
        $this->integrationMock
            ->expects($this->once())
            ->method('logErrorToLoggingService')
            ->with('Product protection price does not match the offer', 1, 'error');

        $this->expectException(LocalizedException::class);

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh');
    }

    public function testUpsertSessionRejectsAPriceThatCannotBeVerified(): void
    {
        $this->stubStore();
        $this->stubSessionQuote();
        $this->productProtectionOfferMock->method('planPriceMatches')->willReturn(null);
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/unable to verify/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 4200, 12, 'adh');
    }

    public function testUpsertSessionContinuesToTheQuoteWhenThePriceMatchesTheOffer(): void
    {
        $this->stubStore();
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getItems')->willThrowException(new LocalizedException(new Phrase('quote reached')));
        $this->productProtectionOfferMock->method('planPriceMatches')->willReturn(true);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/quote reached/');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 4200, 12, 'adh');
    }

    public function testUpsertSessionVerifiesAnExistingItemAgainstItsStoredPlanAndProduct(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000');
        $this->productProtectionOfferMock
            ->expects($this->once())
            ->method('planPriceMatches')
            ->with('stored-plan', 100, 'stored-product', null, [])
            ->willReturn(false);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/does not match the offer/i');

        $this->productProtection->upsertSession(1, '77', null, null, 100);
    }

    public function testUpsertSessionStoresTheVerifiedPriceOnTheCartItem(): void
    {
        $this->stubStore();
        $this->productProtectionOfferMock->method('planPriceMatches')->willReturn(true);

        $magicCalls = [];
        $itemMock = $this->getMockBuilder(\Magento\Quote\Model\Quote\Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call', 'setProduct', 'getProduct', 'getQty', 'setQty', 'getOptionByCode', 'setOptions', 'addOption'])
            ->getMock();
        $itemMock->method('__call')->willReturnCallback(function ($method, $args) use (&$magicCalls, $itemMock) {
            $magicCalls[] = [$method, $args];
            return strpos($method, 'set') === 0 ? $itemMock : null;
        });
        $productMock = $this->createMock(\Magento\Catalog\Model\Product::class);
        $itemMock->method('getProduct')->willReturn($productMock);
        $itemMock->method('setProduct')->willReturn($itemMock);
        $itemMock->method('setQty')->willReturn($itemMock);
        $storedOptions = [];
        $itemMock->method('setOptions')->willReturnCallback(function ($options) use (&$storedOptions, $itemMock) {
            foreach ($options as $option) {
                $storedOptions[$option->getData('code')] = $option->getData('value');
            }
            return $itemMock;
        });
        $itemMock->method('addOption')->willReturn($itemMock);
        $this->itemFactoryMock->method('create')->willReturn($itemMock);
        $this->itemOptionFactoryMock->method('create')->willReturnCallback(function () {
            $option = $this->getMockBuilder(\Magento\Quote\Model\Quote\Item\Option::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['__call', 'setProduct'])
                ->getMock();
            $option->method('__call')->willReturnCallback(function ($method, $args) use ($option) {
                if (strpos($method, 'set') === 0) {
                    $option->setData(strtolower(substr($method, 3)), $args[0]);
                }
                return $option;
            });
            return $option;
        });
        $this->productOfferDetailsMock->method('getListPrice')->with('test-product')->willReturn('45.0000');
        $this->productRepositoryMock->method('get')->willReturn($productMock);

        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getItems')->willReturn([]);
        $quoteMock->method('collectTotals')->willReturnSelf();
        $this->quoteRepositoryMock->expects($this->exactly(2))->method('save');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 1499, 12, 'adh', null, '999999');

        $this->assertSame(14.99, $itemMock->getData('custom_price'));
        $this->assertSame('45.0000', $storedOptions[ProductProtection::LIST_PRICE_CODE]);
        $this->assertContains(['setOriginalCustomPrice', [14.99]], $magicCalls);
    }

    public function testUpsertSessionVerifiesALeadOfferWithTheRequestedLeadToken(): void
    {
        $this->stubStore();
        $this->stubSessionQuote();
        $this->productProtectionOfferMock
            ->expects($this->once())
            ->method('planPriceMatches')
            ->with('test-plan', 100, 'test-product', 'requested-lead', [])
            ->willReturn(false);

        $this->expectException(LocalizedException::class);

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh', 'requested-lead');
    }

    public function testUpsertSessionVerifiesAnExistingItemWithItsStoredLeadToken(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000', false, 'stored-lead');
        $this->productProtectionOfferMock
            ->expects($this->once())
            ->method('planPriceMatches')
            ->with('stored-plan', 100, 'stored-product', 'stored-lead', [])
            ->willReturn(false);

        $this->expectException(LocalizedException::class);

        $this->productProtection->upsertSession(1, '77', null, null, 100);
    }

    public function testUpsertSessionRejectsAPricedAddWhenTheCartIsInAnotherCurrency(): void
    {
        $this->stubStore('USD', 'USD');
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getData')->with('quote_currency_code')->willReturn('JPY');
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/not available in the selected currency/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 1499, 12, 'adh');
    }

    public function testUpsertSessionRejectsAPricedAddWhenAnotherCurrencyIsSelectedBeforeTheCartExists(): void
    {
        $this->stubStore('USD', 'JPY');
        $this->stubSessionQuote();
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/not available in the selected currency/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 1499, 12, 'adh');
    }

    public function testUpsertSessionChecksTheOfferWhenTheCartIsInTheBaseCurrency(): void
    {
        $this->stubStore('USD', 'USD');
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getData')->with('quote_currency_code')->willReturn('USD');
        $this->productProtectionOfferMock->expects($this->once())->method('planPriceMatches')->willReturn(false);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/does not match the offer/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh');
    }

    public function testUpsertSessionSkipsTheOfferCheckWhenTheStoreHasTurnedItOff(): void
    {
        $this->verificationEnabled = false;
        $this->stubStore();
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getItems')->willThrowException(new LocalizedException(new Phrase('quote reached')));
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/quote reached/');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 100, 12, 'adh');
    }

    public function testUpsertSessionStillRejectsANonPositivePriceWhenTheOfferCheckIsOff(): void
    {
        $this->verificationEnabled = false;
        $this->stubStore();
        $this->stubSessionQuote();

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/price of 0 or less/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', -3200, 12, 'adh');
    }

    public function testUpsertSessionStillRejectsAnotherCurrencyWhenTheOfferCheckIsOff(): void
    {
        $this->verificationEnabled = false;
        $this->stubStore('USD', 'JPY');
        $this->stubSessionQuote();
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/not available in the selected currency/i');

        $this->productProtection->upsertSession(1, null, 'test-product', 'test-plan', 1499, 12, 'adh');
    }

    public function testUpsertSessionRejectsAPriceWhenNoPlanCanBeResolved(): void
    {
        $this->stubStore();
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getItemById')->willReturn(false);
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/unable to verify/i');

        $this->productProtection->upsertSession(1, '77', null, null, 100);
    }

    public function testUpsertSessionRejectsAProductChangeThatSendsNoPrice(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, '77', 'pricier-product');
    }

    public function testUpsertSessionDoesNotLookUpAnOfferWhenNoPriceIsSent(): void
    {
        $this->stubStore();
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');
        $this->checkoutSessionMock
            ->method('getQuote')
            ->willThrowException(new LocalizedException(new Phrase('quote reached')));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/quote reached/');

        $this->productProtection->upsertSession(2, '77');
    }

    public function testUpsertSessionRejectsAPlanChangeThatSendsNoPrice(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000');
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, '77', null, 'higher-priced-plan');
    }

    public function testUpsertSessionRejectsAListPriceChangeThatSendsNoPrice(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000');
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, '77', null, null, null, null, null, null, '900.00');
    }

    public function testUpsertSessionAllowsAPricelessUpdateThatRepeatsTheStoredPlan(): void
    {
        $this->stubStore();
        $quoteMock = $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000');
        $quoteMock->method('getItems')->willThrowException(new LocalizedException(new Phrase('quote reached')));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/quote reached/');

        $this->productProtection->upsertSession(2, '77', 'stored-product', 'stored-plan', null, null, null, null, '32.00');
    }

    public function testUpsertSessionRejectsALeadTokenChangeMergedIntoAnExistingPlanWithoutAPrice(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000', true);
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, null, 'stored-product', 'stored-plan', null, 12, 'adh', 'other-lead');
    }

    public function testUpsertSessionRejectsAListPriceChangeMergedIntoAnExistingPlanWithoutAPrice(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', 'stored-product', '32.000000', true);
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, null, 'stored-product', 'stored-plan', null, 12, 'adh', null, '1.00');
    }

    public function testUpsertSessionChecksTheSamePlanItemThatUpsertWouldMergeInto(): void
    {
        $this->stubStore();
        $this->stubSessionQuoteItem('77', 'stored-plan', '01', '32.000000', true);
        $this->quoteRepositoryMock->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cannot change the product protection plan without a price/i');

        $this->productProtection->upsertSession(1, null, '1', 'stored-plan', null, 12, 'adh', null, '1.00');
    }

    public function testUpsertSessionLeavesANewPlanWithoutAPriceToTheRequiredParametersCheck(): void
    {
        $this->stubStore();
        $quoteMock = $this->stubSessionQuote();
        $quoteMock->method('getItems')->willReturn([]);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/missing required parameters/i');

        $this->productProtection->upsertSession(1, null, 'new-product', 'new-plan', null, 12, 'adh', null, '1.00');
    }

    public function testUpsertCartIdDoesNotLookUpAnOffer(): void
    {
        $this->stubStore();
        $this->productProtectionOfferMock->expects($this->never())->method('planPriceMatches');
        $this->maskedQuoteIdToQuoteIdMock
            ->method('execute')
            ->willThrowException(new NoSuchEntityException(new Phrase('no such cart')));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessageMatches('/cart not found/i');

        $this->productProtection->upsertCartId(1, 'masked-cart', null, 'test-product', 'test-plan', 4200, 12, 'adh');
    }

    private function stubSessionQuote(array $visibleItems = [])
    {
        $quoteMock = $this->createMock(\Magento\Quote\Model\Quote::class);
        $quoteMock->method('getAllVisibleItems')->willReturn($visibleItems);
        $this->checkoutSessionMock->method('getQuote')->willReturn($quoteMock);

        return $quoteMock;
    }

    private function stubSessionQuoteItem(
        string $cartItemId,
        string $planId,
        string $productId,
        string $listPrice,
        bool $listedInQuote = false,
        ?string $leadToken = null
    ) {
        $itemMock = $this->createMock(\Magento\Quote\Model\Quote\Item::class);
        $itemMock->method('getSku')->willReturn(\Extend\Integration\Service\Extend::WARRANTY_PRODUCT_SKU);
        $itemMock->method('getOptionByCode')->willReturnMap([
            [ProductProtection::PLAN_ID_CODE, $this->createOptionStub($planId)],
            [ProductProtection::ASSOCIATED_PRODUCT_SKU_CODE, $this->createOptionStub($productId)],
            [ProductProtection::LIST_PRICE_CODE, $this->createOptionStub($listPrice)],
            [ProductProtection::LEAD_TOKEN_CODE, $leadToken === null ? null : $this->createOptionStub($leadToken)],
        ]);
        $quoteMock = $this->createMock(\Magento\Quote\Model\Quote::class);
        $quoteMock->method('getItemById')->with($cartItemId)->willReturn($itemMock);
        $quoteMock->method('getAllVisibleItems')->willReturn([]);
        if ($listedInQuote) {
            $quoteMock->method('getItems')->willReturn([$itemMock]);
        }
        $this->checkoutSessionMock->method('getQuote')->willReturn($quoteMock);

        return $quoteMock;
    }

    private function stubStore(?string $baseCurrency = null, ?string $selectedCurrency = null): void
    {
        $storeMock = $this->createMock(\Magento\Store\Model\Store::class);
        $storeMock->method('getId')->willReturn(1);
        $storeMock->method('getBaseCurrencyCode')->willReturn($baseCurrency);
        $storeMock->method('getCurrentCurrencyCode')->willReturn($selectedCurrency);
        $this->storeManagerMock->method('getStore')->willReturn($storeMock);
    }

    private function createOptionStub(string $value)
    {
        $optionStub = $this->createStub(\Magento\Quote\Model\Quote\Item\Option::class);
        $optionStub->method('getValue')->willReturn($value);
        return $optionStub;
    }
}
