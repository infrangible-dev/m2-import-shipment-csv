<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Traits;

use Infrangible\ImportShipmentCsv\Task\Shipment;

/**
 * The name and the class of the task of the shipments, for the controllers and the command.
 */
trait ShipmentTask
{
    /**
     * Returns the name of the task, which is also the name of its configuration section (task_<name>).
     *
     * @return string
     */
    protected function getTaskName(): string
    {
        return 'import_shipment_csv';
    }

    /**
     * Returns the class of the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Shipment::class;
    }
}
