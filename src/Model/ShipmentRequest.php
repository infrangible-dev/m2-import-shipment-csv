<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model;

/**
 * A shipment of the CSV file, from one or several rows.
 */
class ShipmentRequest
{
    /**
     * @param string $orderNumber
     * @param string $reference number of the shipment in the other system, or an empty string
     * @param array $tracks
     * @param array $quantities quantities by SKU, null for everything that is not shipped yet; empty for all items
     * @param string|null $error the reason why the rows are invalid
     * @phpstan-param array<array-key, array{carrier: string, title: string}> $tracks by the tracking number
     * @phpstan-param array<array-key, float|null> $quantities
     */
    public function __construct(
        public readonly string $orderNumber,
        public readonly string $reference,
        public readonly array $tracks,
        public readonly array $quantities,
        public readonly ?string $error = null
    ) {
    }
}
