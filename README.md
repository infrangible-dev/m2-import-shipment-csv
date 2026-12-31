# Infrangible Import Shipment CSV

Imports shipments with tracking numbers from CSV files, for example of an ERP system or a logistics company. The orders
get the status "Complete" as usual, if they are paid, and the customers get the shipment mail on request.

## CSV file

The first line names the columns. Only `order` and `tracking_number` are required:

| Column            | Value                                                                                      |
|-------------------|--------------------------------------------------------------------------------------------|
| `order`           | Number of the order, for example `000000123`                                               |
| `tracking_number` | Tracking number of a package                                                               |
| `carrier`         | Code of a carrier of Magento (for example `ups`) or any name. Empty: the carrier of the settings |
| `title`           | Title of the tracking number. Empty: the title or name of the carrier                      |
| `sku`             | SKU of a shipped product. Without SKUs, all open items of the order are shipped            |
| `qty`             | Shipped quantity of the SKU. Empty: the whole open quantity                                |
| `shipment`        | Number of the shipment in the other system, saved as comment of the shipment               |

```csv
order,tracking_number,carrier,sku,qty
000000123,00340434161094000001,DHL,,
000000124,00340434161094000002,DHL,red-shirt,2
000000124,00340434161094000003,DHL,blue-shirt,1
```

- Rows with the same order are one shipment, also with several packages. Different values in the column `shipment` make
  several shipments.
- A file can be imported again: tracking numbers that already belong to the order are skipped. New tracking numbers of
  a known shipment are added to it.
- If an order is already shipped completely, for example by an automatic process, the tracking numbers are added to its
  latest shipment. No mail is sent then. This needs rows without SKUs.
- A shipment is only created if all of its rows are valid. Errors are logged, and the other shipments are imported.
- With a store view, only its orders are found.

## Import

- **Upload:** Infrangible Solutions > CSV Imports > Shipments. In test mode, the file is checked without saving
  anything.
- **Folder:** `bin/magento task:import_shipment_csv --console` imports the files of the folder in the settings, also
  with `--test`. The command can be called by the cron of the server. Imported files are moved to the archive folder,
  files with errors to the error folder.

## Configuration

Stores > Configuration > Tasks > Shipment CSV Import.

| Setting             | Default                           |
|---------------------|-----------------------------------|
| Path                | `var/import/shipment_csv`         |
| Archive Path        | `var/import/shipment_csv/archive` |
| Error Path          | `var/import/shipment_csv/error`   |
| File Pattern        | all files ending in `.csv`        |
| Delimiter           | Comma                             |
| Carrier             | Custom Value                      |
| Send Shipment Mails | No                                |

With the carrier "Custom Value", customers see the title of a tracking number as the name of the carrier. For rows
without a carrier, fill the column `title` or select a carrier in the settings, otherwise they only see the number.

## Limits

- The stock is taken from the default source. Shops with several stock sources (Multi-Source Inventory) are not
  supported.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-import-shipment-csv
bin/magento module:enable Infrangible_ImportShipmentCsv
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Import Shipment CSV is licensed under the MIT License - see the LICENSE file for details.
