<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model;

use FeWeDev\Base\Variables;
use InvalidArgumentException;
use Magento\Sales\Model\Order;

/**
 * Finds the order items of a shipment.
 */
class Quantities
{
    /** Differences below are caused by the calculation with decimals. */
    private const TOLERANCE = 0.0001;

    /**
     * @param Variables $variables
     */
    public function __construct(protected Variables $variables)
    {
    }

    /**
     * Returns the quantities to ship by the ID of the order item.
     *
     * The products of configurable products and of bundles that are shipped together follow their parent.
     *
     * @param Order $order
     * @param array $requested quantities by SKU, null for everything that is not shipped yet; empty for all items
     * @phpstan-param array<array-key, float|null> $requested
     *
     * @return array<int, float>
     * @throws InvalidArgumentException
     */
    public function get(Order $order, array $requested): array
    {
        $open = [];

        foreach ($order->getAllItems() as $item) {
            $quantity = (float)$item->getQtyToShip();

            if ($quantity > 0 && ! $item->isDummy(true)) {
                $open[ $this->variables->stringValueOrDefault($item->getSku()) ][
                    $this->variables->intValue($item->getId())
                ] = $quantity;
            }
        }

        if ($requested === []) {
            return array_replace([], ...array_values($open));
        }

        $quantities = [];

        foreach ($requested as $sku => $quantity) {
            $quantities += $this->distribute((string)$sku, $open[ $sku ] ?? [], $quantity);
        }

        return $quantities;
    }

    /**
     * Distributes the quantity of a SKU to its order items.
     *
     * @param string $sku
     * @param array $open
     * @param float|null $quantity
     * @phpstan-param array<int, float> $open
     *
     * @return array<int, float>
     * @throws InvalidArgumentException
     */
    private function distribute(string $sku, array $open, ?float $quantity): array
    {
        if ($open === []) {
            throw new InvalidArgumentException(sprintf('The order has no open item with the SKU: %s', $sku));
        }

        if ($quantity === null) {
            return $open;
        }

        $quantities = [];

        foreach ($open as $itemId => $openQuantity) {
            if ($quantity > self::TOLERANCE) {
                $quantities[ $itemId ] = min($quantity, $openQuantity);
                $quantity -= $quantities[ $itemId ];
            }
        }

        if ($quantity > self::TOLERANCE) {
            throw new InvalidArgumentException(
                sprintf('The quantity of the SKU: %s is higher than the open one: %s', $sku, array_sum($open))
            );
        }

        return $quantities;
    }
}
