<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\QuickOrderPage\PluginExecutor;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\QuickOrderItemTransfer;
use SprykerShop\Yves\QuickOrderPage\PluginExecutor\QuickOrderItemPluginExecutor;
use SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemCollectionExpanderPluginInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group QuickOrderPage
 * @group PluginExecutor
 * @group QuickOrderItemPluginExecutorTest
 * Add your own group annotations below this line
 */
class QuickOrderItemPluginExecutorTest extends Unit
{
    public function testExecuteQuickOrderItemCollectionExpanderPluginsPassesTheResultOfEachPluginToTheNext(): void
    {
        // Arrange
        $firstPluginMock = $this->createMock(QuickOrderItemCollectionExpanderPluginInterface::class);
        $firstPluginMock->expects($this->once())
            ->method('expand')
            ->willReturnCallback(static fn (array $quickOrderItemTransfers): array => [...$quickOrderItemTransfers, (new QuickOrderItemTransfer())->setSku('added')]);
        $secondPluginMock = $this->createMock(QuickOrderItemCollectionExpanderPluginInterface::class);
        $secondPluginMock->expects($this->once())
            ->method('expand')
            ->with($this->callback(static fn (array $quickOrderItemTransfers): bool => count($quickOrderItemTransfers) === 2))
            ->willReturnArgument(0);

        // Act
        $quickOrderItemTransfers = (new QuickOrderItemPluginExecutor([], [$firstPluginMock, $secondPluginMock]))
            ->executeQuickOrderItemCollectionExpanderPlugins([(new QuickOrderItemTransfer())->setSku('original')]);

        // Assert
        $this->assertSame(['original', 'added'], array_map(static fn (QuickOrderItemTransfer $transfer): ?string => $transfer->getSku(), $quickOrderItemTransfers));
    }

    public function testExecuteQuickOrderItemCollectionExpanderPluginsDoesNotCallThePluginsWithoutItems(): void
    {
        // Arrange
        $pluginMock = $this->createMock(QuickOrderItemCollectionExpanderPluginInterface::class);
        $pluginMock->expects($this->never())->method('expand');

        // Act
        $quickOrderItemTransfers = (new QuickOrderItemPluginExecutor([], [$pluginMock]))->executeQuickOrderItemCollectionExpanderPlugins([]);

        // Assert
        $this->assertSame([], $quickOrderItemTransfers);
    }
}
