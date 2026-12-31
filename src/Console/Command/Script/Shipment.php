<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Console\Command\Script;

use Infrangible\ImportShipmentCsv\Traits\ShipmentTask;
use Infrangible\Task\Console\Command\Script\Task;

/**
 * Runs the import of the shipments with each store of the option --store_code.
 */
class Shipment extends Task
{
    use ShipmentTask;
}
