<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Controller\Adminhtml\Shipment;

use Infrangible\ImportShipmentCsv\Traits\ShipmentTask;

/**
 * Takes the uploaded file of the import of the shipments and runs the import with it.
 */
class Upload extends \Infrangible\ImportCsv\Controller\Adminhtml\Upload
{
    use ShipmentTask;

    /** The ACL resource of the import. */
    public const ADMIN_RESOURCE = 'Infrangible_ImportShipmentCsv::import_shipment_csv';

    /**
     * Passes on whether the customers get the shipment mail.
     *
     * @return array
     * @phpstan-return array<string, string>
     */
    protected function getRunParameters(): array
    {
        return ['send_mails' => $this->getRequest()->getParam('send_mails') ? '1' : '0'];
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

    /**
     * Returns the route of the controller that runs the import.
     *
     * @return string
     */
    protected function getRunRoute(): string
    {
        return 'infrangible_import_shipment_csv/shipment/run';
    }
}
