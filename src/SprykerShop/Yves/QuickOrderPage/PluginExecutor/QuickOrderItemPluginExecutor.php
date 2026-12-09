<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShop\Yves\QuickOrderPage\PluginExecutor;

use ArrayObject;
use Generated\Shared\Transfer\QuickOrderItemTransfer;
use Generated\Shared\Transfer\QuickOrderTransfer;

class QuickOrderItemPluginExecutor implements QuickOrderItemPluginExecutorInterface
{
    /**
     * @var array<\SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemFilterPluginInterface>
     */
    protected $quickOrderItemFilterPlugins;

    /**
     * @var array<\SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemCollectionExpanderPluginInterface>
     */
    protected array $quickOrderItemCollectionExpanderPlugins;

    /**
     * @param array<\SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemFilterPluginInterface> $quickOrderItemFilterPlugins
     * @param array<\SprykerShop\Yves\QuickOrderPageExtension\Dependency\Plugin\QuickOrderItemCollectionExpanderPluginInterface> $quickOrderItemCollectionExpanderPlugins
     */
    public function __construct(array $quickOrderItemFilterPlugins, array $quickOrderItemCollectionExpanderPlugins = [])
    {
        $this->quickOrderItemFilterPlugins = $quickOrderItemFilterPlugins;
        $this->quickOrderItemCollectionExpanderPlugins = $quickOrderItemCollectionExpanderPlugins;
    }

    /**
     * @param list<\Generated\Shared\Transfer\QuickOrderItemTransfer> $quickOrderItemTransfers
     *
     * @return list<\Generated\Shared\Transfer\QuickOrderItemTransfer>
     */
    public function executeQuickOrderItemCollectionExpanderPlugins(array $quickOrderItemTransfers): array
    {
        if ($quickOrderItemTransfers === []) {
            return $quickOrderItemTransfers;
        }

        foreach ($this->quickOrderItemCollectionExpanderPlugins as $quickOrderItemCollectionExpanderPlugin) {
            $quickOrderItemTransfers = $quickOrderItemCollectionExpanderPlugin->expand($quickOrderItemTransfers);
        }

        return $quickOrderItemTransfers;
    }

    public function applyQuickOrderItemFilterPluginsOnQuickOrder(QuickOrderTransfer $quickOrderTransfer): QuickOrderTransfer
    {
        $quickOrderItems = [];
        foreach ($quickOrderTransfer->getItems() as $quickOrderItemTransfer) {
            $quickOrderItems[] = $this->applyQuickOrderItemFilterPluginsOnQuickOrderItem($quickOrderItemTransfer);
        }
        $quickOrderTransfer->setItems(new ArrayObject($quickOrderItems));

        return $quickOrderTransfer;
    }

    public function applyQuickOrderItemFilterPluginsOnQuickOrderItem(
        QuickOrderItemTransfer $quickOrderItemTransfer
    ): QuickOrderItemTransfer {
        if (!$quickOrderItemTransfer->getSku()) {
            return $quickOrderItemTransfer;
        }

        foreach ($this->quickOrderItemFilterPlugins as $quickOrderItemFilterPlugin) {
            $quickOrderItemTransfer = $quickOrderItemFilterPlugin->filterItem($quickOrderItemTransfer, $quickOrderItemTransfer->getProductConcrete());
        }

        return $quickOrderItemTransfer;
    }
}
