<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model\Config\Source;

use Infrangible\ImportShipmentCsv\Model\Carriers;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The carriers for the settings.
 */
class Carrier implements OptionSourceInterface
{
    /**
     * @param Carriers $carriers
     */
    public function __construct(protected Carriers $carriers)
    {
    }

    /**
     * Returns the carriers with tracking.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => Carriers::CUSTOM, 'label' => __('Custom Value')->render()]];

        foreach ($this->carriers->getTitles() as $code => $title) {
            $options[] = ['value' => (string)$code, 'label' => sprintf('%s (%s)', $title, $code)];
        }

        return $options;
    }
}
