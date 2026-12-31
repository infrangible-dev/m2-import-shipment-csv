<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Console\Command;

use Infrangible\ImportShipmentCsv\Traits\ShipmentTask;
use Infrangible\Task\Console\Command\Task;

/**
 * Imports the shipments of the CSV files in the path of the task: bin/magento task:import_shipment_csv.
 */
class Shipment extends Task
{
    use ShipmentTask;

    /**
     * Returns the class of the script of the command.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\Shipment::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Imports the shipments of the CSV files in the path of the task';
    }
}
