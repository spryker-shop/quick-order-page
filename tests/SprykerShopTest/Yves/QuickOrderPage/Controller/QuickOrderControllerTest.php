<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\QuickOrderPage\Controller;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\QuickOrderItemTransfer;
use Generated\Shared\Transfer\QuickOrderTransfer;
use PHPUnit\Framework\MockObject\Rule\InvocationOrder;
use SprykerShop\Yves\QuickOrderPage\Controller\QuickOrderController;
use SprykerShop\Yves\QuickOrderPage\File\Parser\FileParserInterface;
use SprykerShop\Yves\QuickOrderPage\Form\DataProvider\QuickOrderFormDataProviderInterface;
use SprykerShop\Yves\QuickOrderPage\Form\TextOrderForm;
use SprykerShop\Yves\QuickOrderPage\Form\UploadOrderForm;
use SprykerShop\Yves\QuickOrderPage\PluginExecutor\QuickOrderItemPluginExecutor;
use SprykerShop\Yves\QuickOrderPage\QuickOrderPageFactory;
use SprykerShop\Yves\QuickOrderPage\TextOrder\TextOrderParserInterface;
use SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemCollectionExpanderPluginInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group QuickOrderPage
 * @group Controller
 * @group QuickOrderControllerTest
 * Add your own group annotations below this line
 */
class QuickOrderControllerTest extends Unit
{
    protected const string SKU_PARSED = 'parsed';

    protected const string SKU_EXPANDED = 'expanded';

    public function testHandleTextOrderFormRunsTheItemCollectionExpanderPluginsOnTheParsedRows(): void
    {
        // Arrange
        $controller = $this->createController($this->once());
        $request = new Request([TextOrderForm::SUBMIT_BUTTON_TEXT_ORDER => '']);

        // Act
        $quickOrderItemTransfers = $controller->handleTextOrderFormPublic($request, $this->createSubmittedForm([TextOrderForm::FIELD_TEXT_ORDER => 'parsed,1']));

        // Assert
        $this->assertSame([static::SKU_PARSED, static::SKU_EXPANDED], $this->getSkus($quickOrderItemTransfers));
    }

    public function testHandleUploadOrderFormRunsTheItemCollectionExpanderPluginsOnTheParsedRows(): void
    {
        // Arrange
        $controller = $this->createController($this->once());
        $request = new Request([UploadOrderForm::SUBMIT_BUTTON_UPLOAD_ORDER => '']);
        $uploadedFileMock = $this->createMock(UploadedFile::class);

        // Act
        $quickOrderItemTransfers = $controller->handleUploadOrderFormPublic($request, $this->createSubmittedForm([UploadOrderForm::FIELD_FILE_UPLOAD_ORDER => $uploadedFileMock]));

        // Assert
        $this->assertSame([static::SKU_PARSED, static::SKU_EXPANDED], $this->getSkus($quickOrderItemTransfers));
    }

    public function testHandleQuickOrderFormDoesNotRunTheItemCollectionExpanderPlugins(): void
    {
        // Arrange
        $controller = $this->createController($this->never());
        $request = new Request([QuickOrderController::PARAM_QUICK_ORDER_FORM => ['items' => [['sku' => static::SKU_PARSED, 'quantity' => 1]]]]);

        // Act
        $quickOrderItemTransfers = $controller->handleQuickOrderFormPublic($request);

        // Assert
        $this->assertSame([static::SKU_PARSED], $this->getSkus($quickOrderItemTransfers));
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createSubmittedForm(array $data): FormInterface
    {
        $formMock = $this->createMock(FormInterface::class);
        $formMock->method('isSubmitted')->willReturn(true);
        $formMock->method('isValid')->willReturn(true);
        $formMock->method('getData')->willReturn($data);

        return $formMock;
    }

    /**
     * @param array<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<string|null>
     */
    protected function getSkus(array $quickOrderItemTransfers): array
    {
        return array_values(array_map(static fn (QuickOrderItemTransfer $transfer): ?string => $transfer->getSku(), $quickOrderItemTransfers));
    }

    protected function createController(InvocationOrder $expanderInvocationRule): QuickOrderController
    {
        $parsedItems = [3 => (new QuickOrderItemTransfer())->setSku(static::SKU_PARSED)->setQuantity(1)];

        $pluginMock = $this->createMock(QuickOrderItemCollectionExpanderPluginInterface::class);
        $pluginMock->expects($expanderInvocationRule)
            ->method('expand')
            ->willReturnCallback(function (array $quickOrderItemTransfers): array {
                $this->assertSame([0], array_keys($quickOrderItemTransfers));

                return [...$quickOrderItemTransfers, (new QuickOrderItemTransfer())->setSku(static::SKU_EXPANDED)];
            });

        $textOrderParserMock = $this->createMock(TextOrderParserInterface::class);
        $textOrderParserMock->method('parse')->willReturn($parsedItems);
        $fileParserMock = $this->createMock(FileParserInterface::class);
        $fileParserMock->method('parse')->willReturn($parsedItems);
        $quickOrderFormDataProviderMock = $this->createMock(QuickOrderFormDataProviderInterface::class);
        $quickOrderFormDataProviderMock->method('mapFormDataToQuickOrderItems')
            ->willReturn((new QuickOrderTransfer())->setItems(new ArrayObject(array_values($parsedItems))));

        $factoryMock = $this->createMock(QuickOrderPageFactory::class);
        $factoryMock->method('createTextOrderParser')->willReturn($textOrderParserMock);
        $factoryMock->method('createUploadedFileParser')->willReturn($fileParserMock);
        $factoryMock->method('createQuickOrderFormDataProvider')->willReturn($quickOrderFormDataProviderMock);
        $factoryMock->method('createQuickOrderItemPluginExecutor')->willReturn(new QuickOrderItemPluginExecutor([], [$pluginMock]));

        return new class ($factoryMock) extends QuickOrderController
        {
            public function __construct(protected QuickOrderPageFactory $factoryMock)
            {
            }

            protected function getFactory(): QuickOrderPageFactory
            {
                return $this->factoryMock;
            }

            /**
             * @return array<\Generated\Shared\Transfer\QuickOrderItemTransfer>
             */
            public function handleTextOrderFormPublic(Request $request, FormInterface $textOrderForm): array
            {
                return $this->handleTextOrderForm($request, $textOrderForm);
            }

            /**
             * @return array<\Generated\Shared\Transfer\QuickOrderItemTransfer>
             */
            public function handleUploadOrderFormPublic(Request $request, FormInterface $uploadOrderForm): array
            {
                return $this->handleUploadOrderForm($request, $uploadOrderForm);
            }

            /**
             * @return array<\Generated\Shared\Transfer\QuickOrderItemTransfer>
             */
            public function handleQuickOrderFormPublic(Request $request): array
            {
                return $this->handleQuickOrderForm($request);
            }
        };
    }
}
