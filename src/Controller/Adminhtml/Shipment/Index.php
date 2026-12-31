<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Controller\Adminhtml\Shipment;

/**
 * The page with the upload form of the import of the shipments.
 */
class Index extends \Infrangible\ImportCsv\Controller\Adminhtml\Index
{
    /** The ACL resource of the import. */
    public const ADMIN_RESOURCE = 'Infrangible_ImportShipmentCsv::import_shipment_csv';

    /**
     * Returns the ID of the menu item of the page.
     *
     * @return string
     */
    protected function getMenuId(): string
    {
        return 'Infrangible_ImportShipmentCsv::import_shipment_csv';
    }

    /**
     * Returns the title of the page.
     *
     * @return string
     */
    protected function getTitle(): string
    {
        return __('Import Shipments')->render();
    }
}
