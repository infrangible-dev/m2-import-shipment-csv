<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Model;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Order as OrderHelper;
use Infrangible\Core\Helper\Shipment as ShipmentHelper;
use InvalidArgumentException;
use Magento\Framework\DB\TransactionFactory;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\OrderRegistrarInterface;
use Magento\Sales\Model\Order\Shipment\Sender\EmailSender;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Creates the shipments of the CSV file.
 */
class Importer
{
    /**
     * @param OrderHelper $orderHelper
     * @param ShipmentHelper $shipmentHelper
     * @param Quantities $quantities
     * @param Carriers $carriers
     * @param OrderRegistrarInterface $orderRegistrar
     * @param TransactionFactory $transactionFactory
     * @param EmailSender $emailSender
     * @param Variables $variables
     */
    public function __construct(
        protected OrderHelper $orderHelper,
        protected ShipmentHelper $shipmentHelper,
        protected Quantities $quantities,
        protected Carriers $carriers,
        protected OrderRegistrarInterface $orderRegistrar,
        protected TransactionFactory $transactionFactory,
        protected EmailSender $emailSender,
        protected Variables $variables
    ) {
    }

    /**
     * Imports a shipment and returns what was done, or null if it was imported before.
     *
     * Tracking numbers are added to an existing shipment, if one of them belongs to it or if the order is already
     * shipped completely.
     *
     * @param ShipmentRequest $request
     * @param int|null $storeId store view of the order, or null for all
     * @param string $defaultCarrier
     * @param bool $sendMail
     * @param bool $test
     *
     * @return string|null
     * @throws Exception
     */
    public function import(
        ShipmentRequest $request,
        ?int $storeId,
        string $defaultCarrier,
        bool $sendMail,
        bool $test
    ): ?string {
        if ($request->error !== null) {
            throw new InvalidArgumentException($request->error);
        }

        $order = $this->getOrder($request->orderNumber, $storeId);
        $shipmentIds = $this->getShipmentIds($order);
        $known = array_intersect_key($shipmentIds, $request->tracks);
        $tracks = $this->getTracks($order, array_diff_key($request->tracks, $shipmentIds), $defaultCarrier);

        if ($tracks === []) {
            return null;
        }

        if ($known !== []) {
            return $this->addTracks((int)reset($known), $tracks, $test);
        }

        if (! $order->canShip()) {
            $shipmentId = $request->quantities === [] ? $this->getLatestShipmentId($order) : null;

            if ($shipmentId === null) {
                throw new InvalidArgumentException(
                    sprintf('The order cannot be shipped, its status is: %s', $order->getStatus())
                );
            }

            return $this->addTracks($shipmentId, $tracks, $test);
        }

        $quantities = $this->quantities->get($order, $request->quantities);

        if (! $test) {
            $shipment = $this->createShipment($order, $quantities, $tracks, $request->reference);

            if ($sendMail) {
                $this->emailSender->send($order, $shipment);
            }
        }

        return sprintf('new shipment with %d item(s) and %d tracking number(s)', count($quantities), count($tracks));
    }

    /**
     * Returns the order with a number.
     *
     * @param string $orderNumber
     * @param int|null $storeId
     *
     * @return Order
     * @throws InvalidArgumentException
     */
    private function getOrder(string $orderNumber, ?int $storeId): Order
    {
        $collection = $this->orderHelper->getOrderCollection();

        $collection->addFieldToFilter('increment_id', $orderNumber);

        if ($storeId !== null) {
            $collection->addFieldToFilter('store_id', ['eq' => $storeId]);
        }

        $orders = array_values($collection->getItems());

        // the numbers are only unique within a store view
        if (count($orders) > 1) {
            throw new InvalidArgumentException('Several store views have an order with this number');
        }

        $order = $orders[ 0 ] ?? null;

        if (! $order instanceof Order) {
            throw new InvalidArgumentException('The order does not exist');
        }

        return $order;
    }

    /**
     * Returns the shipments of the order by their tracking numbers.
     *
     * @param Order $order
     *
     * @return array<array-key, int>
     */
    private function getShipmentIds(Order $order): array
    {
        $shipmentIds = [];

        foreach ($order->getTracksCollection() as $track) {
            if ($track instanceof Track) {
                $shipmentIds[ $this->variables->stringValueOrDefault($track->getData('track_number')) ] =
                    $this->variables->intValue($track->getData('parent_id'));
            }
        }

        return $shipmentIds;
    }

    /**
     * Returns the latest shipment of an order that is shipped completely, but not canceled or on hold.
     *
     * @param Order $order
     *
     * @return int|null
     */
    private function getLatestShipmentId(Order $order): ?int
    {
        if (in_array($order->getState(), [Order::STATE_CANCELED, Order::STATE_HOLDED], true)) {
            return null;
        }

        $collection = $order->getShipmentsCollection();
        $shipmentIds = $collection === false ? [] : $collection->getAllIds();

        return $shipmentIds === [] ? null :
            max(array_map(fn (mixed $shipmentId): int => $this->variables->intValue($shipmentId), $shipmentIds));
    }

    /**
     * Returns the data of the tracking numbers.
     *
     * @param Order $order
     * @param array $tracks
     * @param string $defaultCarrier
     * @phpstan-param array<array-key, array{carrier: string, title: string}> $tracks
     *
     * @return array
     * @phpstan-return list<array{number: string, carrier_code: string, title: string}>
     */
    private function getTracks(Order $order, array $tracks, string $defaultCarrier): array
    {
        $result = [];

        foreach ($tracks as $number => $track) {
            $result[] = $this->carriers->getTrack(
                (string)$number,
                $track[ 'carrier' ] === '' ? $defaultCarrier : $track[ 'carrier' ],
                $track[ 'title' ],
                $this->variables->intValue($order->getStoreId())
            );
        }

        return $result;
    }

    /**
     * Creates a shipment.
     *
     * @param Order $order
     * @param array $quantities
     * @param array $tracks
     * @param string $reference
     * @phpstan-param array<int, float> $quantities
     * @phpstan-param list<array{number: string, carrier_code: string, title: string}> $tracks
     *
     * @return Shipment
     * @throws Exception
     */
    private function createShipment(Order $order, array $quantities, array $tracks, string $reference): Shipment
    {
        $shipment = $this->shipmentHelper->prepareShipment($order, $quantities, $tracks);

        if ($reference !== '') {
            $shipment->addComment(__('Shipment number: %1', $reference)->render());
        }

        // unlike Shipment::register(), this includes the items of a bundle, without which the order is not completed
        $this->orderRegistrar->register($order, $shipment);
        $order->setData('is_in_process', true);

        $this->transactionFactory->create()->addObject($shipment)->addObject($order)->save();

        return $shipment;
    }

    /**
     * Adds tracking numbers to a shipment.
     *
     * @param int $shipmentId
     * @param array $tracks
     * @param bool $test
     * @phpstan-param list<array{number: string, carrier_code: string, title: string}> $tracks
     *
     * @return string
     * @throws Exception
     */
    private function addTracks(int $shipmentId, array $tracks, bool $test): string
    {
        if (! $test) {
            $shipment = $this->shipmentHelper->loadShipment($shipmentId);

            foreach ($tracks as $data) {
                $track = $this->shipmentHelper->newShipmentTrack();

                $track->addData($data);
                $shipment->addTrack($track);
            }

            $this->shipmentHelper->saveShipment($shipment);
        }

        return sprintf('%d tracking number(s) for the existing shipment with ID: %d', count($tracks), $shipmentId);
    }
}
