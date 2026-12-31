<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Controller\Adminhtml\Shipment;

use Infrangible\ImportCsv\Task\Csv;
use Infrangible\ImportShipmentCsv\Task\Shipment;
use Infrangible\ImportShipmentCsv\Traits\ShipmentTask;

/**
 * Runs the import of the shipments with the uploaded file.
 */
class Run extends \Infrangible\ImportCsv\Controller\Adminhtml\Run
{
    use ShipmentTask;

    /** The ACL resource of the import. */
    public const ADMIN_RESOURCE = 'Infrangible_ImportShipmentCsv::import_shipment_csv';

    /**
     * Sets the file, the delimiter and whether the customers get the shipment mail.
     *
     * @param Csv $task
     *
     * @return void
     */
    protected function configureTask(Csv $task): void
    {
        parent::configureTask($task);

        if (! $task instanceof Shipment) {
            return;
        }

        $sendMails = $this->getRequest()->getParam('send_mails');

        if ($sendMails !== null) {
            $task->setSendMails((bool)$sendMails);
        }
    }

    /**
     * Returns the ACL resource that allows running the import.
     *
     * @return string
     */
    protected function getTaskResourceId(): string
    {
        return self::ADMIN_RESOURCE;
    }

    /**
     * Returns the route of the page with the upload form.
     *
     * @return string
     */
    protected function getIndexRoute(): string
    {
        return 'infrangible_import_shipment_csv/shipment/index';
    }
}
