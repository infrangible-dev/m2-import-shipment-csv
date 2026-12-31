<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\ImportShipmentCsv\Model\Quantities;
use InvalidArgumentException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\TestCase;

/**
 * Tests finding the order items of a shipment.
 */
class QuantitiesTest extends TestCase
{
    /**
     * Without SKUs, all open items are shipped, except the products that follow their parent.
     *
     * @return void
     */
    public function testAllItems(): void
    {
        $this->assertSame([1 => 2.0, 2 => 3.0, 5 => 1.0], $this->getQuantities([]));
    }

    /**
     * The quantity of a SKU is distributed to its items.
     *
     * @return void
     */
    public function testSku(): void
    {
        $this->assertSame([1 => 2.0, 2 => 0.5], $this->getQuantities(['red' => 2.5]));
        $this->assertSame([1 => 2.0, 2 => 3.0, 5 => 1.0], $this->getQuantities(['red' => null, '4711' => 1.0]));
    }

    /**
     * More than the open quantity is not shipped.
     *
     * @return void
     */
    public function testQuantityTooHigh(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->getQuantities(['red' => 6.0]);
    }

    /**
     * Unknown and already shipped products are not shipped.
     *
     * @return void
     */
    public function testShippedItem(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->getQuantities(['shipped' => null]);
    }

    /**
     * Returns the quantities of an order.
     *
     * @param array $requested
     * @phpstan-param array<array-key, float|null> $requested
     *
     * @return array<int, float>
     */
    private function getQuantities(array $requested): array
    {
        $order = $this->createStub(Order::class);
        $order->method('getAllItems')->willReturn(
            [
                $this->createItem(1, 'red', 2.0, false),
                $this->createItem(2, 'red', 3.0, false),
                $this->createItem(3, 'red', 3.0, true),
                $this->createItem(4, 'shipped', 0.0, false),
                $this->createItem(5, '4711', 1.0, false)
            ]
        );

        return (new Quantities(new Variables()))->get($order, $requested);
    }

    /**
     * Creates an order item.
     *
     * @param int $id
     * @param string $sku
     * @param float $quantity
     * @param bool $isDummy whether it is shipped with its parent
     *
     * @return Item
     */
    private function createItem(int $id, string $sku, float $quantity, bool $isDummy): Item
    {
        $item = $this->createStub(Item::class);
        $item->method('getId')->willReturn((string)$id);
        $item->method('getSku')->willReturn($sku);
        $item->method('getQtyToShip')->willReturn($quantity);
        $item->method('isDummy')->willReturn($isDummy);

        return $item;
    }
}
