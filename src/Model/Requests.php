<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model;

use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Combines the rows of a CSV file to shipments.
 */
class Requests
{
    /**
     * Returns the shipments of the rows. Rows with the same order and the same shipment number belong together.
     *
     * One invalid row makes the whole shipment invalid, so that no incomplete shipment is created.
     *
     * @param array $rows
     * @phpstan-param list<array<string, string>> $rows
     *
     * @return ShipmentRequest[]
     * @throws UnexpectedValueException
     */
    public function create(array $rows): array
    {
        foreach (['order', 'tracking_number'] as $column) {
            if ($rows !== [] && ! array_key_exists($column, $rows[ 0 ])) {
                throw new UnexpectedValueException(sprintf('The file has no column: %s', $column));
            }
        }

        $groups = [];

        foreach ($rows as $index => $row) {
            // the first row follows the line with the names of the columns
            $groups[ $this->getValue($row, 'order') . "\n" . $this->getValue($row, 'shipment') ][ $index + 2 ] = $row;
        }

        return array_map(fn (array $group): ShipmentRequest => $this->createRequest($group), array_values($groups));
    }

    /**
     * Returns the shipment of rows that belong together.
     *
     * @param array $rows
     * @phpstan-param array<int, array<string, string>> $rows by their number
     *
     * @return ShipmentRequest
     */
    private function createRequest(array $rows): ShipmentRequest
    {
        $orderNumber = '';
        $reference = '';
        $tracks = [];
        $quantities = [];
        $error = null;

        foreach ($rows as $number => $row) {
            $orderNumber = $this->getValue($row, 'order');
            $reference = $this->getValue($row, 'shipment');

            try {
                $trackingNumber = $this->getRequiredValue($row, 'tracking_number');
                $this->getRequiredValue($row, 'order');

                $tracks[ $trackingNumber ] ??= [
                    'carrier' => $this->getValue($row, 'carrier'),
                    'title'   => $this->getValue($row, 'title')
                ];

                $sku = $this->getValue($row, 'sku');
                $quantity = $this->getQuantity($row);

                if ($sku === '' && $quantity !== null) {
                    throw new InvalidArgumentException('qty needs a value in the column sku');
                }

                if ($sku !== '') {
                    $previous = array_key_exists($sku, $quantities) ? $quantities[ $sku ] : 0.0;
                    $quantities[ $sku ] = $quantity === null || $previous === null ? null : $previous + $quantity;
                }
            } catch (InvalidArgumentException $exception) {
                $error ??= sprintf('Row %d: %s', $number, $exception->getMessage());
            }
        }

        return new ShipmentRequest($orderNumber, $reference, $tracks, $quantities, $error);
    }

    /**
     * Returns the quantity of a row, or null if it is empty.
     *
     * @param array $row
     * @phpstan-param array<string, string> $row
     *
     * @return float|null
     * @throws InvalidArgumentException
     */
    private function getQuantity(array $row): ?float
    {
        $value = str_replace(',', '.', $this->getValue($row, 'qty'));

        if ($value === '') {
            return null;
        }

        if (! is_numeric($value) || (float)$value <= 0) {
            throw new InvalidArgumentException(sprintf('Invalid qty: %s', $value));
        }

        return (float)$value;
    }

    /**
     * Returns a value that must not be empty.
     *
     * @param array $row
     * @param string $column
     * @phpstan-param array<string, string> $row
     *
     * @return string
     * @throws InvalidArgumentException
     */
    private function getRequiredValue(array $row, string $column): string
    {
        $value = $this->getValue($row, $column);

        if ($value === '') {
            throw new InvalidArgumentException(sprintf('Missing %s', $column));
        }

        return $value;
    }

    /**
     * Returns a value without surrounding spaces, or an empty string if the file does not have the column.
     *
     * @param array $row
     * @param string $column
     * @phpstan-param array<string, string> $row
     *
     * @return string
     */
    private function getValue(array $row, string $column): string
    {
        return trim($row[ $column ] ?? '');
    }
}
