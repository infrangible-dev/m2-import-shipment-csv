<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\ImportShipmentCsv\Model\Carriers;
use Magento\Shipping\Model\Carrier\AbstractCarrierInterface;
use Magento\Shipping\Model\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the data of the tracking numbers.
 */
class CarriersTest extends TestCase
{
    /**
     * Unknown carriers become the title of a custom tracking number.
     *
     * @param string $carrier
     * @param string $title
     * @param string $expectedCode
     * @param string $expectedTitle
     *
     * @dataProvider getCarriers
     * @return void
     */
    #[DataProvider('getCarriers')]
    public function testTrack(string $carrier, string $title, string $expectedCode, string $expectedTitle): void
    {
        $shippingConfig = $this->createStub(Config::class);
        $shippingConfig->method('getAllCarriers')->willReturn(
            ['ups' => $this->createCarrier(true, 'UPS'), 'flatrate' => $this->createCarrier(false, 'Flat Rate')]
        );

        $this->assertSame(
            ['number' => 'A', 'carrier_code' => $expectedCode, 'title' => $expectedTitle],
            (new Carriers($shippingConfig, new Variables()))->getTrack('A', $carrier, $title, 1)
        );
    }

    /**
     * Returns the carriers and titles of a row with the expected ones.
     *
     * @return array<string, array{string, string, string, string}>
     */
    public static function getCarriers(): array
    {
        return [
            'known'            => ['ups', '', 'ups', 'UPS'],
            'known with title' => ['ups', 'Express', 'ups', 'Express'],
            'without tracking' => ['flatrate', '', 'custom', 'flatrate'],
            'name'             => ['DHL Express', '', 'custom', 'DHL Express'],
            'custom'           => ['custom', '', 'custom', '']
        ];
    }

    /**
     * Creates a carrier.
     *
     * @param bool $hasTracking
     * @param string $title
     *
     * @return AbstractCarrierInterface
     */
    private function createCarrier(bool $hasTracking, string $title): AbstractCarrierInterface
    {
        $carrier = $this->createStub(AbstractCarrierInterface::class);
        $carrier->method('isTrackingAvailable')->willReturn($hasTracking);
        $carrier->method('getConfigData')->willReturn($title);

        return $carrier;
    }
}
