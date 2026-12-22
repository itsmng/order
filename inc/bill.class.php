<?php

/**
 * -------------------------------------------------------------------------
 * Order plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of Order.
 *
 * Order is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * Order is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Order. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2009-2022 by Order plugin team.
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/pluginsGLPI/order
 * -------------------------------------------------------------------------
 */

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

class PluginOrderBill extends CommonDropdown
{

   public static $rightname  = 'plugin_order_bill';

   public $dohistory         = true;

   public $first_level_menu  = "plugins";

   public $second_level_menu = "order";


   public static function getTypeName($nb = 0) {
      return __("Bill", "order");
   }


   public function post_getEmpty() {
      $this->fields['value'] = 0;
   }


   public function prepareInputForAdd($input) {
      if (!isset ($input["number"])
          || $input["number"] == '') {
         Session::addMessageAfterRedirect(__("A bill number is mandatory", "order"), false, ERROR);
         return [];
      }
      return $input;
   }


   public function getAdditionalFields() {
      return [
         __('Supplier') => [
            'name'  => 'suppliers_id',
            'itemtype'    => 'Supplier',
            'type'  => 'select',
            'value'       => empty($this->fields['suppliers_id']) ? 0 : $this->fields['suppliers_id'],
         ],
         __('Value') => [
            'name'  => 'value',
            'type'  => 'text',
            'value'       => empty($this->fields['value']) ? '' : $this->fields['value'],
         ],
         _x('phone', 'Number') => [
            'name'  => 'number',
            'type'  => 'text',
            'required' => true,
            'value'       => empty($this->fields['number']) ? '' : $this->fields['number'],
         ],
         __('Date') => [
            'name'  => 'billdate',
            'type'  => 'date',
            'value' => empty($this->fields['billdate']) ? date('Y-m-d') : $this->fields['billdate'],
         ],
         __('Type') => [
            'name'  => 'plugin_order_billtypes_id',
            'type'  => 'select',
            'itemtype'    => 'PluginOrderBillType',
            'value'       => empty($this->fields['plugin_order_billtypes_id']) ? 0 : $this->fields['plugin_order_billtypes_id'],
         ],
         __('Status') => [
            'name'  => 'plugin_order_billstates_id',
            'type'  => 'select',
            'itemtype'    => 'PluginOrderBillState',
            'value'       => empty($this->fields['plugin_order_billstates_id']) ? 0 : $this->fields['plugin_order_billstates_id'],
         ],
         __('Order', "order") => [
            'name'  => 'plugin_order_orders_id',
            'type'  => 'select',
            'itemtype'    => 'PluginOrderOrder',
            'value'       => empty($this->fields['plugin_order_orders_id']) ? 0 : $this->fields['plugin_order_orders_id'],
         ],
         __('Approver') => [
            'name'  => 'users_id_validation',
            'itemtype'    => 'User',
            'type'  => 'select',
            'value'       => empty($this->fields['users_id_validation']) ? 0 : $this->fields['users_id_validation'],
         ],
         __('Approval date') => [
            'name'  => 'validationdate',
            'type'  => 'date',
            'value' => empty($this->fields['validationdate']) ? date('Y-m-d') : $this->fields['validationdate'],
         ]
      ];
   }


   public function defineTabs($options = []) {
      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab(__CLASS__, $ong, $options);
      $this->addStandardTab('Document_Item', $ong, $options);
      $this->addStandardTab('Note', $ong, $options);
      $this->addStandardTab('Log', $ong, $options);

      return $ong;
   }

   public function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'            => 'common',
         'name'          => __('Bill', 'order'),
      ];

      $tab[] = [
         'id'            => 1,
         'table'         => self::getTable(),
         'field'         => 'number',
         'name'          => _x('phone', 'Number'),
         'datatype'      => 'itemlink',
      ];

      $tab[] = [
         'id'            => 2,
         'table'         => self::getTable(),
         'field'         => 'billdate',
         'name'          => __('Date'),
         'datatype'      => 'datetime',
      ];

      $tab[] = [
         'id'            => 3,
         'table'         => self::getTable(),
         'field'         => 'validationdate',
         'name'          => __('Approval date'),
         'datatype'      => 'datetime',
      ];

      $tab[] = [
         'id'            => 4,
         'table'         => User::getTable(),
         'field'         => 'name',
         'linkfield'     => 'users_id_validation',
         'name'          => __('Approver'),
      ];

      $tab[] = [
         'id'            => 5,
         'table'         => PluginOrderBillType::getTable(),
         'field'         => 'name',
         'name'          => __('Type'),
      ];

      $tab[] = [
         'id'            => 6,
         'table'         => PluginOrderBillState::getTable(),
         'field'         => 'name',
         'name'          => __('Status'),
      ];

      $tab[] = [
         'id'            => 7,
         'table'         => Supplier::getTable(),
         'field'         => 'name',
         'name'          => __('Supplier'),
         'datatype'      => 'itemlink',
         'itemlink_type' => 'Supplier',
      ];

      $tab[] = [
         'id'            => 8,
         'table'         => PluginOrderOrder::getTable(),
         'field'         => 'name',
         'name'          => __('Order', 'order'),
         'datatype'      => 'itemlink',
         'itemlink_type' => 'PluginOrderOrder',
      ];

      $tab[] = [
         'id'            => 9,
         'table'         => self::getTable(),
         'field'         => 'name',
         'name'          => __('Name'),
         'datatype'      => 'itemlink',
      ];

      $tab[] = [
         'id'            => 16,
         'table'         => self::getTable(),
         'field'         => 'comment',
         'name'          => __('Description'),
         'datatype'      => 'text',
      ];

      $tab[] = [
         'id'            => 30,
         'table'         => self::getTable(),
         'field'         => 'id',
         'name'          => __('ID'),
      ];

      $tab[] = [
         'id'            => 80,
         'table'         => 'glpi_entities',
         'field'         => 'completename',
         'name'          => __('Entity'),
      ];

      $tab[] = [
         'id'            => 86,
         'table'         => self::getTable(),
         'field'         => 'is_recursive',
         'name'          => __('Child entities'),
         'datatype'      => 'bool',
         'massiveaction' => false,
      ];

      return $tab;
   }


   public static function canAssign(PluginOrderOrder $order): bool {
      return self::canView() && $order->can($order->getID(), UPDATE)
         && !$order->isDeleted() && !$order->isTemplate() && !$order->isPaid() && !$order->isCanceled();
   }

   public static function selector(PluginOrderOrder $order, $selected = 0): array {
      $values = [0 => Dropdown::EMPTY_VALUE];
      foreach (self::forOrder($order) as $id => $bill) {
         $values[$id] = self::label($bill);
      }
      return ['type' => 'select', 'name' => 'plugin_order_bills_id', 'values' => $values, 'value' => $selected];
   }

   private static function label(array $bill): string {
      return PluginOrderLineTable::escape(implode(' – ', array_unique(array_filter([$bill['number'], $bill['name']]))));
   }

   private static function forOrder(PluginOrderOrder $order): array {
      $bill = new self();
      $bills = [];
      foreach ($bill->find(['plugin_order_orders_id' => $order->getID()], 'number') as $id => $data) {
         $bill->fields = $data;
         if ($bill->canViewItem()) {
            $bills[$id] = $data;
         }
      }
      return $bills;
   }

   public static function showItems(PluginOrderBill $bill) {
      $order = new PluginOrderOrder();
      $id = $bill->fields['plugin_order_orders_id'];
      if (!$id || !$order->can($id, READ)) {
         return;
      }
      $rows = [];
      foreach (PluginOrderLineTable::lines($order, ['plugin_order_bills_id' => $bill->getID()]) as $line) {
         $rows[] = [
            $line['id'], PluginOrderLineTable::typeName($line['itemtype']),
            PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_entities', $line['entities_id'])),
            PluginOrderLineTable::reference($line),
            PluginOrderLineTable::escape(Dropdown::getDropdownName(PluginOrderDeliveryState::getTable(), $line['plugin_order_deliverystates_id'])),
         ];
      }
      PluginOrderLineTable::show($order, 'orderInvoiceItems',
         [__('ID'), __('Type'), __('Entity'), __('Reference'), __('Delivery status', 'order')], $rows);
   }

   public static function showOrdersItems(PluginOrderBill $bill) {
      $order = new PluginOrderOrder();
      $id = $bill->fields['plugin_order_orders_id'];
      if ($id && $order->can($id, READ)) {
         self::showLines($order, $bill->getID());
      }
   }

   public static function showLines(PluginOrderOrder $order, $selected = 0) {
      if (!self::canView()) {
         return;
      }
      $bills = self::forOrder($order);
      $states = [0 => __('Not paid', 'order')];
      foreach ((new PluginOrderBillState())->find() as $id => $state) {
         $states[$id] = PluginOrderLineTable::escape($state['name']);
      }
      echo "<h2 class='h5'>".__('Payment status', 'order')." &middot; "
         .PluginOrderBillState::getState($order->fields['plugin_order_billstates_id'])."</h2>";
      $rows = $paid = [];
      foreach (PluginOrderLineTable::lines($order) as $id => $line) {
         $ref = $line['reference'];
         $itemtype = $line['itemtype'];
         $billId = $line['plugin_order_bills_id'];
         $state = $line['plugin_order_billstates_id'];
         $billLink = '';
         if (isset($bills[$billId])) {
            $billLink = '<a href="'.self::getFormURL().'?id='.$billId.'">'.self::label($bills[$billId]).'</a>';
            if ($state == PluginOrderBillState::PAID) {
               $paid[$billId] = ($paid[$billId] ?? 0) + $line['price_ati'];
            }
         }
         $row = [$id, PluginOrderLineTable::reference($line), PluginOrderLineTable::typeName($itemtype),
                 PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_manufacturers', $ref['manufacturers_id'] ?? 0))];
         $row = array_merge($row, PluginOrderLineTable::specifications($line));
         $rows[$id] = array_merge($row, [Html::formatNumber($line['price_ati']), $billLink, $states[$state] ?? '']);
      }
      if ($bills) {
         $summary = [];
         foreach ($bills as $id => $bill) {
            $summary[] = [
               '<a href="'.self::getFormURL().'?id='.$id.'">'.self::label($bill).'</a>',
               $states[$bill['plugin_order_billstates_id']] ?? '',
               Html::formatNumber($bill['value']), Html::formatNumber($paid[$id] ?? 0),
            ];
         }
         PluginOrderLineTable::show($order, 'orderInvoices',
            [__('Bill', 'order'), __('Status'), __('Value'), __('Paid value', 'order')], $summary);
      }
      echo "<h2 class='h5 mt-3'>"._n('Item', 'Items', 2)."</h2>";
      $actions = self::canAssign($order)
         ? [self::class.MassiveAction::CLASS_ACTION_SEPARATOR.'assignBill' => __('Bill', 'order')] : [];
      PluginOrderLineTable::show($order, 'orderInvoiceLines', [
         __('ID'), __('Reference'), __('Assets'), __('Manufacturer'), __('Type'), __('Model'),
         __('Price ATI', 'order'), __('Bill', 'order'), __('Bill status', 'order'),
      ], $rows, PluginOrderOrder_Item::class, $actions, ['selected_bill' => (int)$selected]);
   }

   static function showMassiveActionsSubForm(MassiveAction $ma) {
      if ($ma->getAction() !== 'assignBill') {
         return parent::showMassiveActionsSubForm($ma);
      }
      $order = PluginOrderLineTable::orderForAction($ma);
      if (!$order || !self::canAssign($order)) {
         return true;
      }
      PluginOrderLineTable::fields([
         __('Bill', 'order') => self::selector($order, $ma->getInput()['selected_bill'] ?? 0),
         __('Bill status', 'order') => [
            'type' => 'select', 'name' => 'plugin_order_billstates_id',
            'itemtype' => PluginOrderBillState::class, 'actions' => [],
         ],
      ]);
      return false;
   }

   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      if ($ma->getAction() !== 'assignBill') {
         return parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
      }
      $order = PluginOrderLineTable::orderForAction($ma);
      $input = $ma->getInput();
      $allowed = $item instanceof PluginOrderOrder_Item && $order && self::canAssign($order);
      $changed = false;
      foreach ($ids as $id) {
         if (!$allowed || !$item->getFromDB($id) || $item->fields['plugin_order_orders_id'] != $order->getID()) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
            continue;
         }
         $ok = self::assign($order, $item, (int)($input['plugin_order_bills_id'] ?? -1),
                            (int)($input['plugin_order_billstates_id'] ?? -1));
         $changed = $changed || $ok;
         $ma->itemDone($item->getType(), $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
      }
      if ($changed) {
         PluginOrderOrder::updateBillState($order->getID());
      }
   }

   public static function assign(PluginOrderOrder $order, PluginOrderOrder_Item $line, int $billId, int $state): bool {
      $bill = new self();
      if ($line->fields['plugin_order_orders_id'] != $order->getID()
          || $billId < 0 || $state < 0 || ($state && !(new PluginOrderBillState())->getFromDB($state))
          || ($billId && (!$bill->can($billId, READ) || $bill->fields['plugin_order_orders_id'] != $order->getID()))) {
         return false;
      }
      if (!$line->update([
         'id' => $line->getID(),
         'plugin_order_bills_id' => $billId,
         'plugin_order_billstates_id' => $state,
      ])) {
         return false;
      }
      $ic = new Infocom();
      if ($billId && $line->fields['items_id'] && PluginOrderConfig::getConfig()->canAddBillDetails()
          && $ic->getFromDBforDevice($line->fields['itemtype'], $line->fields['items_id'])) {
         $ic->update([
            'id' => $ic->getID(), 'bill' => $bill->fields['number'], 'warranty_date' => $bill->fields['billdate'],
         ]);
      }
      return true;
   }

   public static function install(Migration $migration) {
      global $DB;

      $table = self::getTable();

      if (!$DB->tableExists($table)) {
         $migration->displayMessage("Installing $table");
         $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_order_bills` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `name` varchar(255) COLLATE utf8_unicode_ci DEFAULT '',
                    `number` varchar(255) COLLATE utf8_unicode_ci DEFAULT '',
                    `billdate` timestamp NULL DEFAULT NULL,
                    `validationdate` timestamp NULL DEFAULT NULL,
                    `comment` text COLLATE utf8_unicode_ci,
                    `plugin_order_billstates_id` int(11) NOT NULL DEFAULT '0',
                    `value` decimal(20,6) NOT NULL DEFAULT '0.000000',
                    `plugin_order_billtypes_id` int(11) NOT NULL DEFAULT '0',
                    `suppliers_id` int(11) NOT NULL DEFAULT '0',
                    `plugin_order_orders_id` int(11) NOT NULL DEFAULT '0',
                    `users_id_validation` int(11) NOT NULL DEFAULT '0',
                    `entities_id` int(11) NOT NULL DEFAULT '0',
                    `is_recursive` int(11) NOT NULL DEFAULT '0',
                    `notepad` text COLLATE utf8_unicode_ci,
                    PRIMARY KEY (`id`)
                  ) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci ;";
         $DB->query($query) or die ($DB->error());
      } else {
         if ($DB->fieldExists("glpi_plugin_order_orders_suppliers", "num_bill")) {
            //Migrate bills
            $bill  = new PluginOrderBill();
            $query = "SELECT * FROM `glpi_plugin_order_orders_suppliers`";
            foreach (getAllDataFromTable('glpi_plugin_order_orders_suppliers') as $data) {
               if (!is_null($data['num_bill'])
                  && $data['num_bill'] != ''
                     && !countElementsInTable('glpi_plugin_order_bills',
                                              ['number' => $data['num_bill']])) {
                  //create new bill and link it to the order
                  $tmp['name']                   = $tmp['number'] = $data['num_bill'];

                  //Get supplier from the order
                  $tmp['suppliers_id']           = $data['suppliers_id'];

                  //Bill has the same entities_id and is_recrusive
                  $tmp['entities_id']            = $data['entities_id'];
                  $tmp['is_recursive']           = $data['is_recursive'];
                  //Link bill to order
                  $tmp['plugin_order_orders_id'] = $data['plugin_order_orders_id'];
                  //Create bill
                  $bills_id                      = $bill->add($tmp);

                  //All order items are now linked to this bill
                  $query = "UPDATE `glpi_plugin_order_orders_items`
                            SET `plugin_order_bills_id` = '$bills_id'
                            WHERE `plugin_order_orders_id` = '".$data['plugin_order_orders_id']."'";
                  $DB->query($query);
               }
            }
         }
         $migration->changeField($table, "value", "value", "decimal(20,6) NOT NULL DEFAULT '0.000000'");
         $migration->migrationOneTable($table);
      }
      $migration->dropField("glpi_plugin_order_orders_suppliers", "num_bill");
      $migration->migrationOneTable("glpi_plugin_order_orders_suppliers");
   }


   public static function uninstall() {
      global $DB;

      $table = self::getTable();
      foreach (["displaypreferences", "documents_items", "savedsearches", "logs"] as $t) {
         $query = "DELETE FROM `glpi_$t` WHERE `itemtype` = '".__CLASS__."'";
         $DB->query($query);
      }
      $DB->query("DROP TABLE IF EXISTS`".$table."`") or die ($DB->error());
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if (!$withtemplate) {
         switch ($item->getType()) {
            case 'PluginOrderOrder':
               return self::canView() ? self::getTypeName() : '';
            case __CLASS__:
               $ong[1] = __("Orders", "order");
               $ong[2] = _n("Associated item", "Associated items", 2);
               return $ong;
         }
      }
      return '';
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {

      if ($item->getType() == 'PluginOrderOrder') {
         self::showLines($item);

      } else if ($item->getType() == __CLASS__) {
         switch ($tabnum) {
            case 1 :
               self::showOrdersItems($item);
               break;
            case 2 :
               self::showItems($item);
               break;
         }
      }
      return true;
   }


}
