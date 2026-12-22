# Order plugin

[![License](https://img.shields.io/github/license/itsmng/order.svg?&label=License)](https://github.com/itsmng/order/blob/develop/LICENSE)

This plugin allows you to manage order management within ITSM-ng:

- Products references management
- Order management (with approval workflow)
- Budgets management

## ITSM-NG compatibility

Use the `latest` branch with ITSM-NG 2.x. The `stable` branch retains the legacy interface for ITSM-NG 1.x.

## Testing the order workflow

Install and activate Order on a disposable ITSM-NG database with the default administrator and Super-Admin profile. From the ITSM-NG root, set the database name to match that installation and run

```sh
ITSM_ORDER_TEST_DB=order_test php plugins/order/tests/order_workflow.php
```

The test covers order lines, deliveries, invoices and supplier relations. It rolls back its fixture data.

## Contributing

* Open a ticket for each bug/feature so it can be discussed
* Refer to [GitFlow](http://git-flow.readthedocs.io/) process for branching
* Work on a new branch on your own fork
* Open a PR that will be reviewed by a developer

## Copying

* **Code**: you can redistribute it and/or modify
    it under the terms of the GNU General Public License ([GPL-3.0](https://www.gnu.org/licenses/gpl-3.0.en.html)).

