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

class PluginOrderReception extends CommonDBChild {

   public static $rightname          = 'plugin_order_order';

   public $dohistory                 = true;

   public static $itemtype           = 'PluginOrderOrder';

   public static $items_id           = 'plugin_order_orders_id';

   public static $checkParentRights  = self::DONT_CHECK_ITEM_RIGHTS;


   public static function getTable($classname = null) {
      return "glpi_plugin_order_orders_items";
   }


   public static function getTypeName($nb = 0) {
      return __("Delivery", "order");
   }


   public function canUpdateItem() {
      return Session::haveRight('plugin_order_order', PluginOrderOrder::RIGHT_DELIVERY);
   }


   public function canViewItem() {
      return Session::haveRight('plugin_order_order', PluginOrderOrder::RIGHT_DELIVERY)
         && Session::haveRight('plugin_order_order', READ);
   }


   public function getOrdersID() {
      return $this->fields["plugin_order_orders_id"];
   }


   public static function canReceive(PluginOrderOrder $order): bool {
      return $order->canDeliver() && !$order->isDeleted() && !$order->isTemplate()
         && ($order->isApproved() || $order->isPartiallyDelivered() || $order->isDelivered());
   }

   public function showForm($ID, $options = []) {
      $this->initForm($ID, $options);
      $order = new PluginOrderOrder();
      $order->check($this->getOrdersID(), READ);
      if (!self::canReceive($order)) {
         Html::displayRightError();
      }
      $line = PluginOrderLineTable::lines($order, ['id' => $ID])[$ID];
      $inputs = [
         __('Reference') => ['content' => PluginOrderLineTable::reference($line)],
         __('Taken delivery', 'order') => ['type' => 'checkbox', 'name' => 'states_id', 'value' => $line['states_id']],
         __('Delivery date') => ['type' => 'date', 'name' => 'delivery_date', 'value' => $line['delivery_date']],
         __('Delivery form') => ['type' => 'text', 'name' => 'delivery_number', 'value' => $line['delivery_number']],
         __('Delivery status', 'order') => [
            'type' => 'select', 'name' => 'plugin_order_deliverystates_id',
            'itemtype' => PluginOrderDeliveryState::class, 'value' => $line['plugin_order_deliverystates_id'],
         ],
      ];
      if (PluginOrderBill::canAssign($order)) {
         $inputs[__('Bill', 'order')] = PluginOrderBill::selector($order, $line['plugin_order_bills_id']);
      }
      $inputs[__('Comments')] = [
         'type' => 'textarea', 'name' => 'delivery_comment', 'col_lg' => 12,
         'value' => PluginOrderLineTable::escape($line['delivery_comment']),
      ];
      renderTwigForm([
         'action' => self::getFormURL(),
         'content' => [self::getTypeName() => ['visible' => true, 'inputs' => $inputs]],
         'buttons' => [['type' => 'submit', 'name' => 'update', 'class' => 'btn btn-primary', 'value' => _x('button', 'Save')]],
      ], '', ['id' => $ID]);
      return true;
   }

   public function showOrderReception(PluginOrderOrder $order) {
      $waiting = $delivered = [];
      $editable = self::canReceive($order);
      Session::initNavigateListItems(self::class, __("Order", "order")." = ".$order->getName());
      $lines = PluginOrderLineTable::lines($order);
      if (!$lines) {
         echo "<p class='alert alert-info'>".__('No item to take delivery of', 'order')."</p>";
         return;
      }
      $count = 0;
      foreach (PluginOrderLineTable::groupLicenses($lines) as $id => $line) {
         $row = [
            $id, PluginOrderLineTable::reference($line), PluginOrderLineTable::typeName($line['itemtype']),
            PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_manufacturers', $line['reference']['manufacturers_id'] ?? 0)),
            $line['quantity'], Html::formatNumber($line['price_taxfree']), Html::formatNumber($line['discount']),
         ];
         if (!$line['states_id']) {
            $waiting[$id] = $row;
            continue;
         }
         $count += $line['quantity'];
         Session::addToNavigateListItems(self::class, $id);
         $row[] = Html::convDate($line['delivery_date']);
         $row[] = PluginOrderLineTable::escape($line['delivery_number']);
         $row[] = PluginOrderLineTable::escape(Dropdown::getDropdownName(PluginOrderDeliveryState::getTable(), $line['plugin_order_deliverystates_id']));
         if ($editable) {
            $row[] = '<a href="'.self::getFormURL().'?id='.$id.'">'._x('button', 'Edit').'</a>';
         }
         $delivered[$id] = $row;
      }
      $fields = [__('ID'), __('Reference'), __('Assets'), __('Manufacturer'), __('Quantity', 'order'),
                 __('Unit price tax free', 'order'), __('Discount (%)', 'order')];
      if ($waiting) {
         echo "<h2 class='h5'>".__('Waiting for delivery', 'order')."</h2>";
         PluginOrderLineTable::show($order, 'orderPending', $fields, $waiting, self::class,
            $editable ? [self::class.MassiveAction::CLASS_ACTION_SEPARATOR.'reception' => __('Take item delivery', 'order')] : []);
      }
      echo "<h2 class='h5 mt-3'>".__('Delivered items', 'order')." ($count / ".count($lines).")</h2>";
      if ($delivered) {
         array_push($fields, __('Delivery date'), __('Delivery form'), __('Delivery status', 'order'));
         if ($editable) {
            $fields[] = __('Action');
         }
         PluginOrderLineTable::show($order, 'orderDelivered', $fields, $delivered);
      }
   }

   static function showMassiveActionsSubForm(MassiveAction $ma) {
      if ($ma->getAction() !== 'reception') {
         return parent::showMassiveActionsSubForm($ma);
      }
      $order = PluginOrderLineTable::orderForAction($ma);
      if (!$order || !self::canReceive($order)) {
         return true;
      }
      $inputs = [
         __('Delivery date') => ['type' => 'date', 'name' => 'delivery_date', 'value' => date('Y-m-d')],
         __('Delivery form') => ['type' => 'text', 'name' => 'delivery_number'],
         __('Delivery status', 'order') => [
            'type' => 'select', 'name' => 'plugin_order_deliverystates_id', 'itemtype' => PluginOrderDeliveryState::class,
         ],
      ];
      $config = PluginOrderConfig::getConfig();
      if ($config->canGenerateAsset() == PluginOrderConfig::CONFIG_ASK) {
         $inputs[__('Enable automatic generation', 'order')] = ['type' => 'checkbox', 'name' => 'manual_generate'];
         foreach (['generated_name' => __('Default name', 'order'), 'generated_serial' => __('Default serial number', 'order'),
                   'generated_otherserial' => __('Default inventory number', 'order')] as $name => $title) {
            $inputs[$title] = ['type' => 'text', 'name' => $name, 'value' => $config->fields[$name]];
         }
      }
      PluginOrderLineTable::fields($inputs);
      return false;
   }

   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      if ($ma->getAction() !== 'reception') {
         return parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
      }
      $order = PluginOrderLineTable::orderForAction($ma);
      $allowed = $item instanceof self && $order && self::canReceive($order);
      $changed = false;
      foreach ($ids as $id) {
         $detail = new PluginOrderOrder_Item();
         if (!$allowed || !$detail->getFromDB($id) || $detail->fields['plugin_order_orders_id'] != $order->getID()) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
            continue;
         }
         $ok = !$detail->fields['states_id'] && self::saveDelivery($detail, $ma->getInput(), true);
         $changed = $changed || $ok;
         $ma->itemDone(self::class, $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
      }
      if ($changed) {
         self::updateDelivryStatus($order->getID());
      }
   }

   /** Licenses are received and edited as a single lot with the same price and discount. */
   public static function saveDelivery(PluginOrderOrder_Item $detail, array $input, bool $receive): bool {
      $line = $detail->fields;
      $delivered = $receive || !empty($input['states_id']);
      $values = [
         'states_id' => (int)$delivered,
         'delivery_date' => $delivered && !empty($input['delivery_date']) ? $input['delivery_date'] : 'NULL',
         'delivery_number' => $delivered ? ($input['delivery_number'] ?? '') : '',
         'plugin_order_deliverystates_id' => $delivered ? (int)($input['plugin_order_deliverystates_id'] ?? 0) : 0,
      ];
      if (!$receive) {
         $values['delivery_comment'] = $delivered ? ($input['delivery_comment'] ?? '') : '';
      }
      foreach ($detail->lineIds() as $id) {
         if (!$detail->update(['id' => $id] + $values)) {
            return false;
         }
      }
      if ($receive && $line['itemtype'] !== SoftwareLicense::class && !$line['items_id']) {
         self::generateAsset([
            'itemtype' => $line['itemtype'], 'items_id' => $line['id'], 'entities_id' => $line['entities_id'],
            'plugin_order_orders_id' => $line['plugin_order_orders_id'],
            'plugin_order_references_id' => $line['plugin_order_references_id'],
            'manual_generate' => $input['manual_generate'] ?? 0,
            'name' => $input['generated_name'] ?? '', 'serial' => $input['generated_serial'] ?? '',
            'otherserial' => $input['generated_otherserial'] ?? '',
         ]);
      }
      return true;
   }

   public static function updateDelivryStatus($orders_id) {
      $order = new PluginOrderOrder();
      if (!$order->getFromDB($orders_id) || $order->isCanceled() || $order->isPaid() || $order->canUpdateOrder()) {
         return;
      }
      $config = PluginOrderConfig::getConfig();
      $criteria = ['plugin_order_orders_id' => $orders_id];
      $delivered = countElementsInTable(self::getTable(), $criteria + ['states_id' => PluginOrderOrder::ORDER_DEVICE_DELIVRED]);
      $status = $config->getApprovedState();
      if ($delivered) {
         $status = $delivered == countElementsInTable(self::getTable(), $criteria)
            ? $config->getDeliveredState() : $config->getPartiallyDeliveredState();
      }
      if ($order->getState() != $status) {
         $order->updateOrderStatus($orders_id, $status);
      }
   }

   public function getReceptionStatus($ID) {
      $detail = new PluginOrderOrder_Item();
      $detail->getFromDB($ID);

      switch ($detail->fields["states_id"]) {
         case PluginOrderOrder::ORDER_DEVICE_NOT_DELIVRED :
            return __("Waiting for delivery", "order");

         case PluginOrderOrder::ORDER_DEVICE_DELIVRED :
            return __("Taken delivery", "order");

         default :
            return "";
      }
   }


   public static function generateAsset($options = []) {
      // No asset should be generated for PluginOrderOther and PluginOrderReferenceFree items.
      if (array_key_exists('itemtype', $options)
          && (in_array($options['itemtype'], [PluginOrderOther::class, PluginOrderReferenceFree::class]))) {
         return;
      }

      // Retrieve configuration for generate assets feature
      $config = PluginOrderConfig::getConfig();
      if ($config->canGenerateAsset() == PluginOrderConfig::CONFIG_YES
          || ($config->canGenerateAsset() == PluginOrderConfig::CONFIG_ASK
              && $options['manual_generate'] == 1)) {
         // Automatic generate assets on delivery
         $rand = mt_rand();
         $item = [
            "name"                   => $config->getGeneratedAssetName().$rand,
            "serial"                 => $config->getGeneratedAssetSerial().$rand,
            "otherserial"            => $config->getGeneratedAssetOtherserial().$rand,
            "entities_id"            => $options['entities_id'],
            "locations_id"           => '0',
            "groups_id"              => '0',
            "states_id"              => '0',
            "itemtype"               => $options["itemtype"],
            "id"                     => $options["items_id"],
            "plugin_order_orders_id" => $options["plugin_order_orders_id"],
         ];

         if ($config->canGenerateAsset() == PluginOrderConfig::CONFIG_ASK
             && ($options['manual_generate'] == 1)) {
            $item['name']        = $options['name'].$rand;
            $item['serial']      = $options['serial'].$rand;
            $item['otherserial'] = $options['otherserial'].$rand;
         }

         $options_gen = [
            "plugin_order_orders_id"     => $options["plugin_order_orders_id"],
            "plugin_order_references_id" => $options["plugin_order_references_id"],
            "id"                         => [$item],
            'itemtype'                   => $options['itemtype'],
         ];

         if ($config->canGenerateTicket()) {
            $options_gen["generate_ticket"] = [
               "entities_id"        => $options['entities_id'],
               "tickettemplates_id" => $config->fields['tickettemplates_id_delivery'],
            ];
         }

         $link = new PluginOrderLink();
         $link->generateNewItem($options_gen);
      }
   }


   public static function countForOrder(PluginOrderOrder $item) {
      return countElementsInTable('glpi_plugin_order_orders_items',
                                  ['plugin_order_orders_id' => $item->getID()]);
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'PluginOrderOrder'
          && PluginOrderOrder::canView() && !$item->canUpdateOrder()) {
         return self::createTabEntry(__("Item delivered", "order"), self::countForOrder($item));
      }
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'PluginOrderOrder') {
         $reception = new self();
         $reception->showOrderReception($item);
      }

      return true;
   }


   function rawSearchOptions() {
      $tab = [];

      $tab[] = [
         'id'            => '2',
         'table'         => $this->getTable(),
         'field'         => 'delivery_number',
         'name'          => __('Delivery form'),
         'autocomplete'  => true,
      ];

      return $tab;
   }
}
