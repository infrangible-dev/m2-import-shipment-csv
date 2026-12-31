<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\ImportShipmentCsv\Task;

use Exception;
use Infrangible\Core\Helper\Files;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\ImportCsv\Model\Reader;
use Infrangible\ImportCsv\Task\Csv;
use Infrangible\ImportShipmentCsv\Model\Carriers;
use Infrangible\ImportShipmentCsv\Model\Importer;
use Infrangible\ImportShipmentCsv\Model\Requests;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data;
use Infrangible\Task\Helper\Values;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Psr\Log\LoggerInterface;
use Throwable;
use UnexpectedValueException;

/**
 * Imports the shipments of the CSV files of the path (setting path), see Model\Requests for the columns.
 *
 * With a store view, only its orders are found, with the admin store those of all store views. The setting carrier is
 * used for rows without a carrier, the setting send_mails decides whether the customers get the shipment mail.
 */
class Shipment extends Csv
{
    /** @var bool|null */
    private ?bool $sendMails = null;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param Data $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Files $coreFilesHelper
     * @param Values $values
     * @param Stores $storeHelper
     * @param Reader $reader
     * @param Requests $requests
     * @param Importer $importer
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        Data $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        Files $coreFilesHelper,
        Values $values,
        protected Stores $storeHelper,
        protected Reader $reader,
        protected Requests $requests,
        protected Importer $importer
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory,
            $coreFilesHelper,
            $values
        );
    }

    /**
     * Imports the shipments of the file and returns whether all of them were valid.
     *
     * @param string $importFile
     *
     * @return bool
     * @throws Exception
     */
    protected function importFile(string $importFile): bool
    {
        try {
            $requests = $this->requests->create($this->reader->readFile($importFile, $this->getDelimiterCharacter()));
        } catch (UnexpectedValueException $exception) {
            $this->logging->error(sprintf('Could not read the file: %s: %s', $importFile, $exception->getMessage()));

            return false;
        }

        $storeId = $this->values->int($this->storeHelper->getStore($this->getStoreCode())->getId());
        $carrier = $this->values->string($this->getTaskSetting('carrier'));
        $result = true;

        foreach ($requests as $request) {
            try {
                $text = $this->importer->import(
                    $request,
                    $storeId === 0 ? null : $storeId,
                    $carrier === '' ? Carriers::CUSTOM : $carrier,
                    $this->isSendMails(),
                    $this->isTest()
                );
            } catch (Throwable $exception) {
                $result = false;

                $this->logging->error(
                    sprintf(
                        'Could not import the shipment of the order: %s: %s',
                        $request->orderNumber,
                        $exception->getMessage()
                    )
                );

                continue;
            }

            if ($text === null) {
                $this->logging->info(
                    sprintf('The shipment of the order: %s was imported before', $request->orderNumber)
                );
            } else {
                $this->logging->info(
                    sprintf('%s: %s: %s', $this->isTest() ? 'Would import' : 'Imported', $request->orderNumber, $text)
                );
            }
        }

        return $result;
    }

    /**
     * Returns whether the customers get the shipment mail: the value set, or the setting send_mails.
     *
     * @return bool
     */
    public function isSendMails(): bool
    {
        return $this->sendMails ?? (bool)$this->getTaskSetting('send_mails', false, true);
    }

    /**
     * Sets whether the customers get the shipment mail, instead of the setting send_mails.
     *
     * @param bool $sendMails
     *
     * @return void
     */
    public function setSendMails(bool $sendMails): void
    {
        $this->sendMails = $sendMails;
    }
}
