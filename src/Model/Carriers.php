<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model;

use FeWeDev\Base\Variables;
use Magento\Shipping\Model\Carrier\AbstractCarrierInterface;
use Magento\Shipping\Model\Config;

/**
 * The carriers whose tracking numbers Magento can look up.
 */
class Carriers
{
    /** Tracking numbers without a carrier of Magento. */
    public const CUSTOM = 'custom';

    /**
     * @param Config $shippingConfig
     * @param Variables $variables
     */
    public function __construct(protected Config $shippingConfig, protected Variables $variables)
    {
    }

    /**
     * Returns the titles of the carriers with tracking by their code.
     *
     * @param int|null $storeId
     *
     * @return array<array-key, string>
     */
    public function getTitles(?int $storeId = null): array
    {
        $titles = [];

        foreach ($this->shippingConfig->getAllCarriers($storeId) as $code => $carrier) {
            if ($carrier instanceof AbstractCarrierInterface && $carrier->isTrackingAvailable()) {
                $titles[ $code ] = $this->variables->stringValueOrDefault($carrier->getConfigData('title'));
            }
        }

        return $titles;
    }

    /**
     * Returns the data of a tracking number.
     *
     * Every carrier that Magento does not know becomes the title of a custom tracking number.
     *
     * @param string $number
     * @param string $carrier code or name of the carrier
     * @param string $title
     * @param int $storeId
     *
     * @return array{number: string, carrier_code: string, title: string}
     */
    public function getTrack(string $number, string $carrier, string $title, int $storeId): array
    {
        $titles = $this->getTitles($storeId);
        $isKnown = array_key_exists($carrier, $titles);

        if ($title === '') {
            $title = $isKnown ? $titles[ $carrier ] : ($carrier === self::CUSTOM ? '' : $carrier);
        }

        return ['number' => $number, 'carrier_code' => $isKnown ? $carrier : self::CUSTOM, 'title' => $title];
    }
}
