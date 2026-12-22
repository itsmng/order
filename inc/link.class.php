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

class PluginOrderLink extends CommonDBChild {

   public static $rightname         = 'plugin_order_order';

   public $dohistory                = true;

   public static $itemtype          = 'PluginOrderOrder';

   public static $items_id          = 'plugin_order_orders_id';

   public static $checkParentRights = self::DONT_CHECK_ITEM_RIGHTS;


   public static function getTypeName($nb = 0) {
      return __("Generation", "order");
   }


   public static function getTable($classname = null) {
      return "glpi_plugin_order_orders_items";
   }


   public static function getTypesThanCannotBeGenerared() {
      return ['ConsumableItem', 'CartridgeItem', 'SoftwareLicense', 'Contract'];
   }


   private static function showItemGenerationForm(PluginOrderOrder $order, array $lines): void {
      $reference = new PluginOrderReference();
      $entity = $order->getEntityID();
      $chooseEntity = $order->isRecursive() && Session::isMultiEntitiesMode() && count($_SESSION['glpiactiveentities']) > 1;
      foreach (array_values($lines) as $i => $line) {
         $type = $line['itemtype'];
         $templateId = $reference->checkIfTemplateExistsInEntity($line['id'], $type, $entity);
         $template = new $type();
         $prefix = "id[$i]";
         $inputs = [];
         echo "<fieldset><legend class='h6 mb-2'>".PluginOrderLineTable::reference($line)." #".$line['id']."</legend>";
         echo Html::hidden($prefix.'[id]', ['value' => $line['id']]);
         if ($templateId && $template->getFromDB($templateId)) {
            $inputs[__('Template name')] = ['content' => PluginOrderLineTable::escape($template->fields['template_name'])];
         }
         foreach (['name' => __('Name'), 'serial' => __('Serial number'), 'otherserial' => __('Inventory number')] as $field => $title) {
            $name = $prefix."[$field]";
            if ($field !== 'serial' && !empty($template->fields[$field])) {
               echo Html::hidden($name, ['value' => '']);
               $inputs[$title] = ['content' => PluginOrderLineTable::escape($template->fields[$field])];
            } else {
               $inputs[$title] = ['type' => 'text', 'name' => $name];
            }
         }
         $entityName = $prefix.'[entities_id]';
         if ($chooseEntity) {
            $rand = mt_rand();
            $inputs[__('Entity')] = ['content' => Dropdown::show(Entity::class, [
               'name' => $entityName, 'value' => $entity, 'rand' => $rand, 'width' => '100%', 'display' => false,
               'entity' => array_intersect($_SESSION['glpiactiveentities'], getSonsOf('glpi_entities', $entity)),
            ])];
         } else {
            echo Html::hidden($entityName, ['value' => $entity]);
         }
         $fields = ['locations_id' => __('Location'), 'groups_id' => __('Group'), 'states_id' => __('Status')];
         foreach ($fields as $field => $title) {
            $select = self::generationDropdown($field, $i, $entity, $type, (int)($template->fields[$field] ?? 0));
            $inputs[$title] = ['content' => "<span class='w-100' id='order_{$field}_$i'>$select</span>"];
         }
         PluginOrderLineTable::fields($inputs);
         if ($chooseEntity) {
            foreach ($fields as $field => $title) {
               Ajax::updateItemOnSelectEvent(Html::cleanId("dropdown_$entityName$rand"), "order_{$field}_$i",
                  Plugin::getWebDir('order').'/ajax/linkactions.php', [
                     'entities' => '__VALUE__', 'field' => $field, 'itemtype' => $type, 'id' => $i,
                  ]);
            }
         }
         echo "</fieldset>";
      }
   }

   public static function generationDropdown(string $field, int $index, int $entity, string $type, int $value = 0): string {
      $types = ['locations_id' => Location::class, 'groups_id' => Group::class, 'states_id' => State::class];
      if (!isset($types[$field])) {
         return '';
      }
      $conditions = ['groups_id' => ['is_assign' => 1], 'states_id' => self::getCondition($type)];
      return Dropdown::show($types[$field], [
         'name' => "id[$index][$field]", 'entity' => $entity, 'value' => $value,
         'condition' => $conditions[$field] ?? [], 'display' => false, 'width' => '100%',
      ]);
   }

   public static function getCondition($itemtype) {
      switch ($itemtype) {
         case 'Computer' :
            return ['is_visible_computer' => 1];
         case 'Monitor' :
            return ['is_visible_monitor' => 1];
         case 'Printer' :
            return ['is_visible_printer' => 1];
         case 'Phone' :
            return ['is_visible_phone' => 1];
         case 'NetworkEquipment' :
            return ['is_visible_networkequipment' => 1];
         case 'Peripheral' :
            return ['is_visible_peripheral' => 1];
         case 'SoftwareLicense':
            return ['is_visible_softwareversion' => 1];
      }
   }


   public function showOrderLink(PluginOrderOrder $order) {
      $rows = $other = [];
      $actions = [];
      $prefix = self::class.MassiveAction::CLASS_ACTION_SEPARATOR;
      $lines = PluginOrderLineTable::lines($order, ['states_id' => PluginOrderOrder::ORDER_DEVICE_DELIVRED]);
      foreach (PluginOrderLineTable::groupLicenses($lines) as $id => $line) {
         $type = $line['itemtype'];
         $row = [$id, PluginOrderLineTable::reference($line), PluginOrderLineTable::typeName($type),
                 $line['quantity'], Html::convDate($line['delivery_date'])];
         if (!self::linkable($line)) {
            $other[] = $row;
            continue;
         }
         $asset = $line['items_id'];
         $row[] = $this->getReceptionItemName($asset, $type);
         $row[] = $asset ? PluginOrderLineTable::escape($this->getItemSerialNumber($asset, $type)) : '';
         $rows[$id] = $row;
         if ($asset) {
            $actions[$prefix.'deleteLink'] = __('Delete item link', 'order');
         } else {
            if (!in_array($type, self::getTypesThanCannotBeGenerared()) && $type::canCreate()) {
               $actions[$prefix.'generation'] = __('Generate item', 'order');
            }
            $actions[$prefix.'createLink'] = __('Link to an existing item', 'order');
         }
      }
      $fields = [__('ID'), __('Reference'), __('Assets'), __('Quantity', 'order'), __('Delivery date')];
      if ($rows) {
         PluginOrderLineTable::show($order, 'orderAssets',
            array_merge($fields, [_n('Associated item', 'Associated items', 1), __('Serial number')]),
            $rows, self::class, PluginOrderReception::canReceive($order) ? $actions : []);
      }
      if ($other) {
         echo "<h2 class='h5 mt-3'>".__('Other kind of items')."</h2>";
         PluginOrderLineTable::show($order, 'orderOtherItems', $fields, $other);
      }
   }

   private static function linkable(array $line): bool {
      return $line['states_id'] == PluginOrderOrder::ORDER_DEVICE_DELIVRED
         && !in_array($line['itemtype'], [PluginOrderOther::class, PluginOrderReferenceFree::class])
         && in_array($line['itemtype'], PluginOrderOrder_Item::getClasses(true))
         && ($line['reference']['itemtype'] ?? null) === $line['itemtype'];
   }

   protected function getItemSerialNumber($items_id, $itemtype) {
      if (in_array($itemtype, [ConsumableItem::class, CartridgeItem::class])) {
         return '';
      }
      $item = getItemForItemtype($itemtype);
      return $item && $item->can($items_id, READ) ? ($item->fields['serial'] ?? '') : '';
   }

   static function showMassiveActionsSubForm(MassiveAction $ma) {
      $order = PluginOrderLineTable::orderForAction($ma);
      $ids = $ma->getItems()[self::class] ?? [];
      if (!$order || !PluginOrderReception::canReceive($order) || !$ids) {
         return true;
      }
      $lines = array_filter(PluginOrderLineTable::lines($order, ['id' => array_values($ids)]), [self::class, 'linkable']);
      switch ($ma->getAction()) {
         case 'generation':
            $eligible = array_filter($lines, static function ($line) {
               return !$line['items_id'] && !in_array($line['itemtype'], self::getTypesThanCannotBeGenerared())
                  && $line['itemtype']::canCreate();
            });
            if (!$eligible) {
               echo __('No item to generate', 'order');
               return true;
            }
            self::showItemGenerationForm($order, $eligible);
            return false;

         case 'createLink':
            if (count($ids) !== 1 || !$lines || reset($lines)['items_id']) {
               echo __('Cannot link several items to one detail line', 'order');
               return true;
            }
            $ref = reset($lines)['reference'];
            (new PluginOrderReference())->dropdownAllItemsByType('items_id', $ref['itemtype'],
               $_SESSION['glpiactiveentities'], $ref['types_id'], $ref['models_id']);
            return false;

         case 'deleteLink':
            return false;
      }
      return parent::showMassiveActionsSubForm($ma);
   }

   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      $order = PluginOrderLineTable::orderForAction($ma);
      $input = $ma->getInput();
      $action = $ma->getAction();
      $lines = $item instanceof self && $order && PluginOrderReception::canReceive($order)
         ? PluginOrderLineTable::lines($order, ['id' => array_values($ids)]) : [];
      $generation = [];
      if ($action === 'generation') {
         foreach ($input['id'] ?? [] as $values) {
            $generation[(int)$values['id']] = $values;
         }
      }
      $link = new self();
      foreach ($ids as $id) {
         $line = $lines[$id] ?? null;
         if (!$line || !self::linkable($line)) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
            continue;
         }
         $type = $line['itemtype'];
         $ok = false;
         if ($action === 'generation' && !$line['items_id'] && isset($generation[$id]) && $type::canCreate()) {
            $values = $generation[$id];
            $entity = (int)$values['entities_id'];
            if (Session::haveAccessToEntity($entity) && ($entity == $order->getEntityID()
                || ($order->isRecursive() && in_array($entity, getSonsOf('glpi_entities', $order->getEntityID()))))) {
               $values['id'] = $id;
               $values['itemtype'] = $type;
               $values['plugin_order_references_id'] = $line['plugin_order_references_id'];
               $generated = $link->generateNewItem(['plugin_order_orders_id' => $order->getID(), 'id' => [$values]]);
               $ok = !empty($generated[$id]);
            }
         } else if ($action === 'createLink' && count($ids) === 1 && !$line['items_id']) {
            $asset = getItemForItemtype($type);
            $target = (int)($input['items_id'] ?? 0);
            if ($target > 0 && $asset->can($target, READ) && !$asset->isDeleted() && !$asset->isTemplate()) {
               $link->createLinkWithItem($id, $target, $type, $order->getID(), $asset->getEntityID());
               $ok = $item->getFromDB($id) && $item->fields['items_id'];
            }
         } else if ($action === 'deleteLink' && $line['items_id']) {
            $link->deleteLinkWithItem($id, $type, $order->getID());
            $ok = $item->getFromDB($id) && !$item->fields['items_id'];
         }
         $ma->itemDone(self::class, $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
      }
   }


   public function getReceptionItemName($items_id, $itemtype) {
      if ($items_id == 0) {
         return (__("No associated item", "order"));
      } else {
         switch ($itemtype) {
            case 'ConsumableItem' :
            case 'CartridgeItem' :
               $table = $itemtype::getTable();
               if ($itemtype == 'ConsumableItem') {
                  $item = new Consumable();
               } else {
                  $item = new Cartridge();
               }
               $item->getFromDB($items_id);
               $item_type = new $itemtype();
               $item_type->getFromDB($item->fields[getForeignKeyFieldForTable($table)]);
               return $item_type->getLink(['comments' => 1]);
            default :
               $item = new $itemtype();
               $item->getFromDB($items_id);
               return $item->getLink(['comments' => 1]);
         }
      }
   }

   public function itemAlreadyLinkedToAnOrder($itemtype, $items_id, $plugin_order_orders_id,
                                              $detailID = 0) {
      global $DB;
      if (!in_array($itemtype, self::getTypesThanCannotBeGenerared())) {
         $query = "SELECT COUNT(*) AS cpt
                   FROM `glpi_plugin_order_orders_items`
                   WHERE `plugin_order_orders_id` = '$plugin_order_orders_id'
                   AND `items_id` = '$items_id'
                   AND `itemtype` = '$itemtype'";

         $result = $DB->query($query);

         if ($DB->result($result, 0, "cpt") > 0) {
            return true;
         } else {
            return false;
         }

      } else {
         $detail = new PluginOrderOrder_Item();
         $detail->getFromDB($detailID);

         if (!$detail->fields['items_id']) {
            return false;
         } else {
            return true;
         }
      }
   }


   public function isItemLinkedToOrder($itemtype, $items_id) {
      global $DB;

      $query = "SELECT `id`
                FROM `glpi_plugin_order_orders_items`
                WHERE `itemtype` = '$itemtype'
                AND `items_id` = '$items_id'";
      $result = $DB->query($query);

      if ($DB->numrows($result)) {
         return ($DB->result($result, 0, 'id'));
      } else {
         return 0;
      }
   }


   public function generateInfoComRelatedToOrder($entity, $detailID, $itemtype, $items_id, $templateID = 0) {
      global $CFG_GLPI;

      //Do not try to generate infocoms if itemtype doesn't support it (ie contracts...)
      if (in_array($itemtype, $CFG_GLPI["infocom_types"])) {

         // Retrieve configuration for generate assets feature
         $config = PluginOrderConfig::getConfig();

         $fields = [];

         //Create empty infocom, in order to forward entities_id and is_recursive
         $ic = new Infocom();
         $infocomID = !$ic->getFromDBforDevice($itemtype, $items_id) ? false : $ic->fields["id"];

         $detail = new PluginOrderOrder_Item();
         $detail->getFromDB($detailID);

         $order  = new PluginOrderOrder();
         $order->getFromDB($detail->fields["plugin_order_orders_id"]);

         $order_supplier = new PluginOrderOrder_Supplier();
         $order_supplier->getFromDBByOrder($detail->fields["plugin_order_orders_id"]);

         if ($templateID) {
            if ($ic->getFromDBforDevice($itemtype, $templateID)) {
               $fields = $ic->fields;
               unset ($fields["id"]);
               if (isset ($fields["immo_number"])) {
                  $fields["immo_number"] = autoName($fields["immo_number"], "immo_number", 1,
                                                    'Infocom', $entity);
               }

               if (empty ($fields['buy_date'])) {
                  unset ($fields['buy_date']);
               }
            }
         }

         $fields["entities_id"]     = $entity;
         $fields["itemtype"]        = $itemtype;
         $fields["items_id"]        = $items_id;
         $fields["order_number"]    = $order->fields["num_order"];
         $fields["delivery_number"] = $detail->fields["delivery_number"];
         $fields["budgets_id"]      = $order->fields["budgets_id"];
         $fields["suppliers_id"]    = $order->fields["suppliers_id"];
         $fields["value"]           = $detail->fields["price_discounted"];
         $fields["order_date"]      = $order->fields["order_date"];
         $fields["buy_date"]        = $order->fields["order_date"];

         if (!is_null($detail->fields["delivery_date"])) {
            $fields["delivery_date"] = $detail->fields["delivery_date"];
         }

         // Get bill data
         if ($config->canAddBillDetails()) {
            $bill = new PluginOrderBill();
            if ($bill->getFromDB($detail->fields["plugin_order_bills_id"])) {
               $fields['bill']          = $bill->fields['number'];
               $fields['warranty_date'] = $bill->fields['billdate'];
            }
         }

         foreach (['warranty_date', 'buy_date', 'inventory_date'] as $date) {
            if (!isset($fields[$date])) {
               $fields[$date] = 'NULL';
            }
         }

         $fields['_no_warning'] = true;

         if ($infocomID) {
            $fields['id'] = $infocomID;
            $ic->update($fields);
         } else {
            $ic->add($fields);
         }
      }
   }


   public function removeInfoComRelatedToOrder($itemtype, $items_id) {
      $infocom = new InfoCom();
      if (!$infocom->getFromDBforDevice($itemtype, $items_id)) {
         return;
      }
      $infocom->update([
         "id"              => $infocom->fields["id"],
         "order_number"    => "",
         "delivery_number" => "",
         "budgets_id"      => 0,
         "suppliers_id"    => 0,
         "bill"            => "",
         "value"           => 0,
         "order_date"      => null,
         "delivery_date"   => null,
      ]);
   }


   public function createLinkWithItem($detailID = 0, $items_id = 0, $itemtype = 0,
                                      $plugin_order_orders_id = 0, $entity = 0, $templateID = 0,
                                      $history = true, $check_link = true) {
      global $DB;

      if (!$check_link
         || !$this->itemAlreadyLinkedToAnOrder($itemtype, $items_id, $plugin_order_orders_id,
                                               $detailID)) {
         $detail     = new PluginOrderOrder_Item();
         $restricted = ['ConsumableItem', 'CartridgeItem'];

         if ($itemtype == 'SoftwareLicense') {
            $detail->getFromDB($detailID);
            $query = "SELECT `id`
                      FROM `glpi_plugin_order_orders_items`
                      WHERE `plugin_order_orders_id` = '$plugin_order_orders_id'
                        AND `plugin_order_references_id` = '{$detail->fields["plugin_order_references_id"]}'
                        AND `price_taxfree` LIKE '{$detail->fields["price_taxfree"]}'
                        AND `discount` LIKE '{$detail->fields["discount"]}'
                        AND `itemtype` = 'SoftwareLicense'
                        AND `items_id` = 0
                        AND `states_id` = 1 ";
            $result = $DB->query($query);
            $nb     = $DB->numrows($result);

            if ($nb) {
               for ($i = 0; $i < $nb; $i++) {
                  $ID                = $DB->result($result, $i, 'id');
                  $input["id"]       = $ID;
                  $input["items_id"] = $items_id;
                  $detail->update($input);

                  $this->generateInfoComRelatedToOrder($entity, $ID, $itemtype, $items_id, 0);

                  $lic              = new SoftwareLicense();
                  $lic->getFromDB($items_id);
                  $values["id"]     = $lic->fields["id"];
                  $values["number"] = $lic->fields["number"] + 1;
                  $lic->update($values);

               }

               if ($history) {
                  $order     = new PluginOrderOrder();
                  $new_value = __("Item linked to order", "order").' : '.$lic->getField("name");
                  $order->addHistory('PluginOrderOrder', '', $new_value, $plugin_order_orders_id);
               }
            }

         } else if (in_array($itemtype, $restricted)) {
            if ($itemtype == 'ConsumableItem') {
               $item = new Consumable();
               $type = 'Consumable';
               $pkey = 'consumableitems_id';
            } else if ($itemtype == 'CartridgeItem') {
               $item = new Cartridge();
               $type = 'Cartridge';
               $pkey = 'cartridgeitems_id';
            }
            $detail->getFromDB($detailID);
            $input[$pkey]     = $items_id;
            $input["date_in"] = $detail->fields["delivery_date"];
            $newID            = $item->add($input);

            $input["id"]       = $detailID;
            $input["items_id"] = $newID;
            $input["itemtype"] = $itemtype;
            if ($detail->update($input)) {
               $this->generateInfoComRelatedToOrder($entity, $detailID, $type, $newID, 0);
            }

         } else if ($itemtype == 'Contract') {
            $input = [
               "id"       => $detailID,
               "items_id" => $items_id,
               "itemtype" => $itemtype,
            ];
            if ($detail->update($input)) {
               $detail->getFromDB($detailID);
               $item = new Contract();

               if ($item->update(['id'   => $items_id,
                                  'cost' => $detail->fields["price_discounted"]])) {
                  $order = new PluginOrderOrder();
                  $order->getFromDB($plugin_order_orders_id);
                  if (!countElementsInTable(
                     'glpi_contracts_suppliers',
                     ['contracts_id' => $items_id, 'suppliers_id' => $order->fields['suppliers_id']])) {

                     $contract_supplier = new Contract_Supplier();
                     $contract_supplier->add([
                        'contracts_id' => $items_id,
                        'suppliers_id'  => $order->fields['suppliers_id']
                     ]);
                  }
               }
            }
         } else {
            $input = [
               "id"       => $detailID,
               "items_id" => $items_id,
               "itemtype" => $itemtype,
            ];
            if ($detail->update($input)) {
               $this->generateInfoComRelatedToOrder($entity, $detailID, $itemtype, $items_id,
                     $templateID);

               if ($history) {
                  $order = new PluginOrderOrder();
                  $order->getFromDB($detail->fields["plugin_order_orders_id"]);

                  $item  = new $itemtype();
                  $item->getFromDB($items_id);

                  $new_value = __("Item linked to order", "order").' : '.$item->getField("name");
                  $order->addHistory('PluginOrderOrder', '', $new_value, $order->fields["id"]);
               }
            }
         }
         if ($history) {
            $order = new PluginOrderOrder();
            $order->getFromDB($detail->fields["plugin_order_orders_id"]);
            $new_value = __("Item linked to order", "order").' : '.$order->fields["name"];
            $order->addHistory($itemtype, '', $new_value, $items_id);
         }

         Session::addMessageAfterRedirect(__("Item linked to order", "order"), true);
      } else {
         Session::addMessageAfterRedirect(__("Item already linked to another one", "order"), true, ERROR);
      }

   }


   public function deleteLinkWithItem($detailID, $itemtype, $plugin_order_orders_id) {
      global $DB;

      if ($itemtype == 'SoftwareLicense') {
         $detail  = new PluginOrderOrder_Item();
         $detail->getFromDB($detailID);
         $license = $detail->fields["items_id"];

         $this->removeInfoComRelatedToOrder($itemtype, $license);
         $result = $detail->queryRef($detail->fields["plugin_order_orders_id"],
                                                    $detail->fields["plugin_order_references_id"],
                                                    $detail->fields["price_taxfree"],
                                                    $detail->fields["discount"],
                                                    PluginOrderOrder::ORDER_DEVICE_DELIVRED);
         if ($nb = $DB->numrows($result)) {
            for ($i = 0; $i < $nb; $i++) {
               $ID = $DB->result($result, $i, 'id');
               $detail->update([
                  "id"       => $ID,
                  "items_id" => 0,
               ]);

               $lic = new SoftwareLicense();
               $lic->getFromDB($license);
               $values["id"]     = $lic->fields["id"];
               $values["number"] = $lic->fields["number"] - 1;
               $lic->update($values);
            }

            $order = new PluginOrderOrder();
            $order->getFromDB($detail->fields["plugin_order_orders_id"]);
            $new_value = __("Item unlink form order", "order").' : '.$order->fields["name"];
            $order->addHistory($itemtype, '', $new_value, $license);

            $item = new $itemtype();
            $item->getFromDB($license);
            $new_value = __("Item unlink form order", "order").' : '.$item->getField("name");
            $order->addHistory('PluginOrderOrder', '', $new_value, $order->fields["id"]);
         }
      } else {
         $order = new PluginOrderOrder();
         $order->getFromDB($plugin_order_orders_id);

         $detail = new PluginOrderOrder_Item();
         $detail->getFromDB($detailID);
         $items_id = $detail->fields["items_id"];

         $this->removeInfoComRelatedToOrder($itemtype, $items_id);

         if ($items_id != 0) {
            $input = $detail->fields;
            $input["items_id"] = 0;
            $detail->update($input);
         } else {
            Session::addMessageAfterRedirect(__("One or several selected rows haven't linked items", "order"), true, ERROR);
         }

         $new_value = __("Item unlink form order", "order").' : '.$order->fields["name"];
         $order->addHistory($itemtype, '', $new_value, $items_id);

         $item = new $itemtype();
         $item->getFromDB($items_id);
         $new_value = __("Item unlink form order", "order").' : '.$item->getField("name");
         $order->addHistory('PluginOrderOrder', '', $new_value, $order->fields["id"]);
      }
   }


   public function generateNewItem($params) {
      $newIDs = [];

      // Retrieve plugin configuration
      $config    = new PluginOrderConfig();
      $reference = new PluginOrderReference();

      foreach ($params["id"] as $key => $values) {
         $input = [];
         $add_item = $values;
         if (array_key_exists('add_items', $params)
             && array_key_exists($values['id'], $params['add_items'])) {
            $add_item = array_merge($params['add_items'][$values['id']], $add_item);
         }

         //retrieve plugin_order_references_id from param if needed
         if (!isset($add_item["plugin_order_references_id"])) {
            $add_item["plugin_order_references_id"] = $params['plugin_order_references_id'];
         }

         //If itemtype cannot be generated, go to the new occurence
         if (in_array($add_item['itemtype'], self::getTypesThanCannotBeGenerared())) {
            continue;
         }

         $entity = $values["entities_id"];
         //------------- Template management -----------------------//
         //Look for a template in the entity
         $templateID = $reference->checkIfTemplateExistsInEntity($values["id"], $add_item["itemtype"],
                                                                 $entity);

         $item  = new $add_item["itemtype"]();
         if ($add_item['itemtype']) {
            $order = new PluginOrderOrder();
         }
         $order->getFromDB($params["plugin_order_orders_id"]);
         $reference->getFromDB($add_item["plugin_order_references_id"]);

         if ($templateID) {
            $item->getFromDB($templateID);
            unset($item->fields["is_template"]);
            unset($item->fields["date_mod"]);

            $input  = [];
            $fields = [];
            foreach ($item->fields as $key => $value) {
               if ($value != ''
                   && (!isset($fields[$key])
                       || $fields[$key] == ''
                       || $fields[$key] == 0)) {
                  $input[$key] = $value;
               }
            }

            if (isset($values["states_id"]) && $values["states_id"] != 0) {
               $input['states_id'] = $values['states_id'];
            } else {
               if ($config->getGeneratedAssetState()) {
                  $input["states_id"] = $config->getGeneratedAssetState();
               }
            }
            $input['groups_id'] = $values['groups_id'];
            if (isset($values["locations_id"]) && $values["locations_id"] != 0) {
               $input['locations_id'] = $values['locations_id'];
            } else {
               // Get bill data
               if ($config->canAddLocation()) {
                  $input['locations_id'] = $order->fields['locations_id'];
               }
            }

            $input["entities_id"] = $entity;
            $input["serial"]      = $values["serial"];

            if (isset($item->fields['name']) && $item->fields['name']) {
               $input["name"] = autoName($item->fields["name"], "name", $templateID,
                                $add_item["itemtype"], $entity);
            } else {
               $input["name"] = $values["name"];
            }

            if (isset($item->fields['otherserial']) && $item->fields['otherserial']) {
               $input["otherserial"] = autoName($item->fields["otherserial"], "otherserial",
                                       $templateID, $add_item["itemtype"], $entity);
            } else {
               $input["otherserial"] = $values["otherserial"];
            }

         } else if ($add_item["itemtype"] == 'Contract') {
            $input["name"]             = $values["name"];
            $input["entities_id"]      = $entity;
            $input['contracttypes_id'] = $reference->fields['types_id'];

         } else {
            if (isset($values["states_id"]) && $values["states_id"] != 0) {
               $input['states_id']     = $values['states_id'];
            } else {
               if ($config->getGeneratedAssetState()) {
                  $input["states_id"]  = $config->getGeneratedAssetState();
               } else {
                  $input["states_id"]  = 0;
               }
            }
            $input['groups_id']        = $values['groups_id'];
            if (isset($values["locations_id"]) && $values["locations_id"] != 0) {
               $input['locations_id'] = $values['locations_id'];
            } else {
               // Get bill data
               if ($config->canAddLocation()) {
                  $input['locations_id'] = $order->fields['locations_id'];
               }
            }

            $input["entities_id"]      = $entity;
            $input["serial"]           = $values["serial"];
            $input["otherserial"]      = $values["otherserial"];
            $input["name"]             = $values["name"];
         }

         if (!array_key_exists('manufacturers_id', $input) || $input["manufacturers_id"] == 0) {
            $input["manufacturers_id"] = $reference->fields["manufacturers_id"];
         }
         $typefield = getForeignKeyFieldForTable(getTableForItemType($add_item["itemtype"]."Type"));
         if (!array_key_exists($typefield, $input) || $input[$typefield] == 0) {
            $input[$typefield] = $reference->fields["types_id"];
         }
         $modelfield = getForeignKeyFieldForTable(getTableForItemType($add_item["itemtype"]."Model"));
         if (!array_key_exists($modelfield, $input) || $input[$modelfield] == 0) {
            $input[$modelfield] = $reference->fields["models_id"];
         }

         $input = Toolbox::addslashes_deep($input);
         $newID = $item->add($input);
         if (!$newID) {
            continue;
         }
         $newIDs[$values["id"]] = $newID;

         // Attach new ticket if option is on
         if (isset($params['generate_ticket'])) {
            $tkt = new TicketTemplate();
            if ($tkt->getFromDB($params['generate_ticket']['tickettemplates_id'])) {
               $input = [];
               $input = Ticket::getDefaultValues($entity);
               $ttp        = new TicketTemplatePredefinedField();
               $predefined = $ttp->getPredefinedFields($params['generate_ticket']['tickettemplates_id'], true);
               if (count($predefined)) {
                  foreach ($predefined as $predeffield => $predefvalue) {
                     $input[$predeffield] = $predefvalue;
                  }
               }

               $input['entities_id']         = $entity;
               $input['_users_id_requester'] = empty($order->fields['users_id']) ? Session::getLoginUserID() : $order->fields['users_id'];
               $input['items_id']            = $newID;
               $input['itemtype']            = $add_item["itemtype"];

               $ticket = new Ticket();
               $ticket->add($input);
            }
         }

         //-------------- End template management ---------------------------------//
         $this->createLinkWithItem($values["id"], $newID, $add_item["itemtype"],
                                             $params["plugin_order_orders_id"], $entity, $templateID,
                                             false, false);

         //Add item's history
         $new_value = __("Item generated by using order", "order").' : '.$order->fields["name"];
         $order->addHistory($add_item["itemtype"], '', $new_value, $newID);

         //Add order's history
         $new_value  = __("Item generated by using order", "order").' : ';
         $new_value .= $item->getTypeName()." -> ".$item->getField("name");
         $order->addHistory('PluginOrderOrder', '', $new_value, $params["plugin_order_orders_id"]);

         //Copy order documents if needed
         self::copyDocuments($add_item['itemtype'], $newID, $params["plugin_order_orders_id"], $entity);

         Session::addMessageAfterRedirect(__("Item successfully selected", "order"), true);
      }

      return $newIDs;
   }


   public static function countForOrder(PluginOrderOrder $item) {
      return countElementsInTable(
         'glpi_plugin_order_orders_items',
         [
            'plugin_order_orders_id' => $item->getID(),
            'states_id' => PluginOrderOrder::ORDER_DEVICE_DELIVRED,
         ]
      );
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'PluginOrderOrder'
         && $item->checkIfDetailExists($item->getID(), true)
         && Session::haveRight('plugin_order_order', READ)) {
         return self::createTabEntry(_n("Associated item", "Associated items", 2),
                                     self::countForOrder($item));
      }
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'PluginOrderOrder') {
         $link = new self();
         $link->showOrderLink($item);
      }
      return true;
   }


   /**
    * Copy order documents into the newly generated item
    * @since 1.5.3
    * @param $itemtype
    * @param $items_id
    * @param $orders_id
    * @param $entity
    */
   public static function copyDocuments($itemtype, $items_id, $orders_id, $entity) {
      global $CFG_GLPI;

      $config = PluginOrderConfig::getConfig();

      if ($config->canCopyDocuments() && in_array($itemtype, $CFG_GLPI["document_types"])) {
         $document = new Document();
         $docitem  = new Document_Item();

         $item = new $itemtype();
         $item->getFromDB($items_id);
         $is_recursive = 0;

         foreach (getAllDataFromTable('glpi_documents_items',
                                       ['itemtype' => 'PluginOrderOrder',
                                        'items_id' => $orders_id]) as $doc) {

            //Create a new document
            $document->getFromDB($doc['documents_id']);
            if (($document->getEntityID() != $entity && !$document->fields['is_recursive'])
               || !in_array($entity, getSonsOf('glpi_entities', $document->getEntityID()))) {
               $found_docs = getAllDataFromTable(
                  'glpi_documents',
                  [
                     'entities_id' => $entity,
                     'sha1sum' => $document->fields['sha1sum'],
                  ]
               );
               if (empty($found_docs)) {
                  $source_document       = clone $document;
                  $tmpdoc                = $document->fields;
                  $tmpdoc['entities_id'] = $entity;
                  unset($tmpdoc['id']);
                  // Early 2.x cores accept the existing file metadata directly.
                  if (method_exists($document, 'setFileCopySource')) {
                     $document->setFileCopySource($source_document);
                  }
                  $documents_id = $document->add($tmpdoc);
                  $is_recursive = $document->fields['is_recursive'];
               } else {
                  $found_doc = array_pop($found_docs);
                  $documents_id = $found_doc['id'];
                  $is_recursive = $found_doc['is_recursive'];
               }
            } else {
               $documents_id = $document->getID();
               $is_recursive = $document->fields['is_recursive'];

            }
            //Link the document to the newly generated item
            $docitem->add([
               'documents_id' => $documents_id,
               'entities_id'  => $entity,
               'items_id'     => $items_id,
               'itemtype'     => $itemtype,
               'is_recursive' => $is_recursive,
            ]);
         }
      }
   }


}
