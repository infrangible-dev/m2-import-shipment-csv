<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Block\Adminhtml\Upload;

use Infrangible\ImportCsv\Block\Adminhtml\Upload\Form;

/**
 * The upload form of the shipment import, with the field for the shipment mails.
 */
class Shipment extends Form
{
    /**
     * Returns the field for the shipment mails, by default their setting.
     *
     * @return array
     * @phpstan-return array<string, array{type: string, config: array<string, mixed>}>
     */
    protected function getAdditionalFields(): array
    {
        return [
            'send_mails' => [
                'type'   => 'select',
                'config' => [
                    'name'   => 'send_mails',
                    'label'  => __('Send Shipment Mails'),
                    'title'  => __('Send Shipment Mails'),
                    'values' => $this->yesNo->toOptionArray(),
                    'value'  => $this->getTaskSetting('send_mails', '0'),
                    'note'   => __('Customers get the shipment mail of Magento with the tracking numbers.')
                ]
            ]
        ];
    }
}
