<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Test\Unit\Model;

use Infrangible\ImportShipmentCsv\Model\Requests;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

/**
 * Tests combining the rows to shipments.
 */
class RequestsTest extends TestCase
{
    /**
     * Rows of an order are one shipment, unless they have different shipment numbers.
     *
     * @return void
     */
    public function testGroups(): void
    {
        $requests = (new Requests())->create(
            [
                ['order' => '100', 'tracking_number' => 'A', 'sku' => 'red', 'qty' => '1', 'shipment' => ''],
                ['order' => '200', 'tracking_number' => 'C', 'sku' => '', 'qty' => '', 'shipment' => 'L1'],
                ['order' => ' 100 ', 'tracking_number' => 'B', 'sku' => 'red', 'qty' => '1,5', 'shipment' => ''],
                ['order' => '200', 'tracking_number' => 'D', 'sku' => 'blue', 'qty' => '', 'shipment' => 'L2']
            ]
        );

        $this->assertCount(3, $requests);
        $this->assertSame('100', $requests[ 0 ]->orderNumber);
        $this->assertSame(['A', 'B'], array_keys($requests[ 0 ]->tracks));
        $this->assertSame(['red' => 2.5], $requests[ 0 ]->quantities);
        $this->assertSame('L1', $requests[ 1 ]->reference);
        $this->assertSame([], $requests[ 1 ]->quantities);
        $this->assertSame(['blue' => null], $requests[ 2 ]->quantities);
        $this->assertNull($requests[ 2 ]->error);
    }

    /**
     * An invalid row makes the shipment invalid.
     *
     * @param array $row
     * @param string $error
     * @phpstan-param array<string, string> $row
     *
     * @dataProvider getInvalidRows
     * @return void
     */
    #[DataProvider('getInvalidRows')]
    public function testInvalidRows(array $row, string $error): void
    {
        $valid = ['order' => $row[ 'order' ], 'tracking_number' => 'A'];

        $requests = (new Requests())->create([$valid, $row]);

        $this->assertCount(1, $requests);
        $this->assertSame($error, $requests[ 0 ]->error);
    }

    /**
     * Returns invalid rows with their errors.
     *
     * @return array<string, array{array<string, string>, string}>
     */
    public static function getInvalidRows(): array
    {
        return [
            'no tracking number' => [['order' => '100', 'tracking_number' => ' '], 'Row 3: Missing tracking_number'],
            'no order'           => [['order' => '', 'tracking_number' => 'B'], 'Row 2: Missing order'],
            'negative quantity'  => [
                ['order' => '100', 'tracking_number' => 'B', 'sku' => 'red', 'qty' => '-1'],
                'Row 3: Invalid qty: -1'
            ],
            'quantity only'      => [
                ['order' => '100', 'tracking_number' => 'B', 'qty' => '1'],
                'Row 3: qty needs a value in the column sku'
            ]
        ];
    }

    /**
     * A file without a required column is not imported.
     *
     * @return void
     */
    public function testMissingColumn(): void
    {
        $this->expectException(UnexpectedValueException::class);

        (new Requests())->create([['order' => '100', 'tracking' => 'A']]);
    }
}
