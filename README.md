# Infrangible Access Log

Records which admin user viewed, changed, deleted or exported which customer or order, and every login to the admin.

After a break-in or a complaint, the first questions are who was logged in, and whose data they saw. Magento Open Source
cannot answer them, because it keeps no record of what admin users do.

## What it records

Every entry has the time, the admin user, the IP address, the record and the page of the admin.

| Action                    | Recorded for                                                                           |
|---------------------------|----------------------------------------------------------------------------------------|
| Viewed                    | customers, orders, invoices, shipments, credit memos, transactions                     |
| Seen in a List            | the same records in the lists, on the dashboard and in the results of the admin search |
| Created, Changed, Deleted | customers, orders, invoices, shipments, credit memos                                   |
| Printed                   | invoices, shipments, credit memos and shipping labels, also with mass actions          |
| Exported                  | the lists and the customers under System > Export                                      |
| Logged in as Customer     | customers                                                                              |
| Logged in, Login Failed   | admin users; a failed login contains the entered name                                  |

- Changes are recorded when they are in the database, no matter which page or extension of the admin made them. A failed
  attempt is not a change. Changing an address, a comment or a tracking number is a change of its customer, order or
  shipment.
- A list adds an entry for each record, at most once per hour, user and record.
- An export is one entry with the number of records and the filters, not one entry per record.

## Using the log

The log is under System > Permissions > Access Log, with filters for all columns. Entries can be exported, but not
changed or deleted. The page has its own permission.

To find out who saw a customer, filter by the type "Customer" and the ID of the customer.

## Configuration

Stores > Configuration > Infrangible Solutions > Access Log:

| Setting                               | Default | Meaning                                                     |
|---------------------------------------|---------|-------------------------------------------------------------|
| Record Access to Customers and Orders | Yes     | everything except logins                                    |
| Record Lists                          | Yes     | the records in lists; without them, the log grows slower    |
| Record Logins                         | Yes     | successful and failed logins                                |
| Delete Entries After Days             | 90      | the cron job deletes older entries every night; 0 for never |

The log contains personal data of the admin users. Set the number of days as your privacy rules require, and inform the
users if necessary.

## Limits

- Only the admin is recorded, not the REST, SOAP and GraphQL APIs, the command line and cron jobs.
- Whoever can write to the database can also change the log.
- Behind a proxy or load balancer, Magento has to know the header with the address of the visitor. Otherwise the entries
  contain the address of the proxy.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-access-log
bin/magento module:enable Infrangible_AccessLog
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Access Log is licensed under the MIT License - see the LICENSE file for details.
