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

class PluginOrderOrder_Item extends CommonDBRelation {

   public static $rightname              = 'plugin_order_order';

   public $dohistory                     = true;

   // From CommonDBRelation
   public static $itemtype_1             = "PluginOrderOrder";

   public static $items_id_1             = 'plugin_order_orders_id';

   public static $checkItem_1_Rights     = self::DONT_CHECK_ITEM_RIGHTS;

   public static $itemtype_2             = 'itemtype';

   public static $items_id_2             = 'items_id';

   public static $checkItem_2_Rights     = self::DONT_CHECK_ITEM_RIGHTS;

   public static $check_entity_coherency = false;

   //TODO better right and entity menber (ex Computer_Item)


   static function canCreate() {
      return true;
   }


   static function canPurge() {
      return true;
   }


   static function canDelete() {
      return true;
   }


   public function canCreateItem() {
      return true;
   }


   public function canUpdateItem() {
      return true;
   }


   public function canDeleteItem() {
      return true;
   }


   public function canPurgeItem() {
      return true;
   }


   public function canViewItem() {
      return true;
   }


   public static function getTypeName($nb = 0) {
      return __("Order item", "order");
   }

   public function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'            => 'common',
         'name'          => __('Orders management', 'order'),
      ];

      $tab[] = [
         'id'            => 1,
         'table'         => self::getTable(),
         'field'         => 'price_ati',
         'name'          => __('Price ATI', 'order'),
         'datatype'      => 'decimal',
      ];

      $tab[] = [
         'id'            => 2,
         'table'         => self::getTable(),
         'field'         => 'discount',
         'name'          => __('Discount (%)', 'order'),
         'datatype'      => 'decimal',
      ];

      $tab[] = [
         'id'            => 3,
         'table'         => self::getTable(),
         'field'         => 'price_taxfree',
         'name'          => __('Unit price tax free', 'order'),
         'datatype'      => 'decimal',
      ];

      $tab[] = [
         'id'            => 4,
         'table'         => self::getTable(),
         'field'         => 'delivery_number',
         'name'          => __('Delivery form'),
         'checktype'     => 'text',
         'displaytype'   => 'text',
         'injectable'    => true,
      ];

      $tab[] = [
         'id'            => 5,
         'table'         => self::getTable(),
         'field'         => 'delivery_date',
         'name'          => __('Delivery date'),
         'datatype'      => 'date',
         'checktype'     => 'date',
         'displaytype'   => 'date',
         'injectable'    => true,
      ];

      $tab[] = [
         'id'            => 6,
         'table'         => self::getTable(),
         'field'         => 'name',
         'name'          => __('Product name', 'order'),
         'autocomplete'  => true,
      ];

      $tab[] = [
         'id'            => 7,
         'table'         => self::getTable(),
         'field'         => 'reference_code',
         'name'          => __("Manufacturer's product reference", 'order'),
         'autocomplete'  => true,
      ];

      $tab[] = [
         'id'            => 16,
         'table'         => self::getTable(),
         'field'         => 'comment',
         'name'          => __('Description'),
         'datatype'      => 'text',
         'checktype'     => 'text',
         'displaytype'   => 'multiline_text',
         'injectable'    => true,
      ];

      $tab[] = [
         'id'            => 86,
         'table'         => 'glpi_plugin_order_deliverystates',
         'field'         => 'name',
         'name'          => __('Delivery status', 'order'),
         'injectable'    => true,
      ];

      $tab[] = [
         'id'            => 87,
         'table'         => 'glpi_plugin_order_analyticnatures',
         'field'         => 'name',
         'name'          => __("Analytic Nature", "order"),
         'datatype'      => 'dropdown',
         'checktype'     => 'text',
         'displaytype'   => 'dropdown',
         'injectable'    => true,
         'massiveaction' => false
      ];

      return $tab;
   }


   public static function updateItem($item) {

      //TO DO : Must do check same values or update infocom
      $plugin = new Plugin();
      if ($plugin->isActivated("order")) {
         if (isset ($item->fields["id"])) {

            $item->getFromDB($item->input["id"]);

            if (isset ($item->fields["itemtype"]) & isset ($item->fields["items_id"])) {
               $orderlink      = new PluginOrderLink();
               $order          = new PluginOrderOrder();
               $orderitem      = new self();
               $order_supplier = new PluginOrderOrder_Supplier();

               $detail_id      = $orderlink->isItemLinkedToOrder($item->fields["itemtype"],
                                                                 $item->fields["items_id"]);
               if ($detail_id > 0) {
                  switch ($item->fields["itemtype"]) {
                     default:
                        $field_set    = false;
                        $unset_fields = ["order_number", "delivery_number", "budgets_id",
                                         "suppliers_id", "value"];
                        $orderitem->getFromDB($detail_id);
                        $order->getFromDB($orderitem->fields["plugin_order_orders_id"]);
                        $order_supplier->getFromDBByOrder($orderitem->fields["plugin_order_orders_id"]);

                        $value["order_number"]    = $order->fields["num_order"];
                        $value["delivery_number"] = $orderitem->fields["delivery_number"];
                        $value["budgets_id"]      = $order->fields["budgets_id"];
                        $value["suppliers_id"]    = $order->fields["suppliers_id"];
                        $value["value"]           = $orderitem->fields["price_discounted"];
                        if (isset($order_supplier->fields["num_bill"])
                           && !empty($order_supplier->fields["num_bill"])) {
                           $unset_fields[]        = "bill";
                           $value["bill"]         = $order_supplier->fields["num_bill"];
                        }

                        foreach ($unset_fields as $field) {
                           if (isset ($item->input[$field])
                              && $item->input[$field] != $value[$field]) {
                              $field_set           = true;
                              $item->input[$field] = $value[$field];
                           }
                        }
                        if ($field_set && !isset($item->input['_no_warning'])) {
                           Session::addMessageAfterRedirect(__("Some fields cannont be modified because they belong to an order", "order"), true, ERROR);
                        }
                        break;
                     case 'Contract':
                        $orderitem->getFromDB($detail_id);
                        $order->getFromDB($orderitem->fields["plugin_order_orders_id"]);
                        $item->input['cost'] = $orderitem->fields["price_discounted"];
                        break;
                  }
               }
            }
         }
      }
   }


   public static function getClasses($all = false) {
      global $ORDER_TYPES;

      if ($all) {
         return $ORDER_TYPES;
      }

      $types = $ORDER_TYPES;
      foreach ($types as $key => $type) {
         if (!class_exists($type)) {
            continue;
         }
         if (!$type::canView()) {
            unset($types[$key]);
         }
      }
      return $types;
   }


   public function getPricesATI($priceHT, $taxes) {
      return (!$priceHT ? 0 : $priceHT + (($priceHT * $taxes) / 100));
   }


   public function addDetails($ref_id, $itemtype, $orders_id, $quantity, $price, $discounted_price, $taxes_id, $analytic_nature_id) {

      $order = new PluginOrderOrder();
      if ($quantity > 0 && $order->getFromDB($orders_id)) {
         $tax = new PluginOrderOrderTax();
         $tax->getFromDB($taxes_id);

         for ($i = 0; $i < $quantity; $i++) {
            $input["plugin_order_orders_id"]          = $orders_id;
            $input["plugin_order_references_id"]      = $ref_id;
            $input["plugin_order_ordertaxes_id"]      = !empty($taxes_id) ? $taxes_id : 0;
            $input["plugin_order_analyticnatures_id"] = !empty($analytic_nature_id) ? $analytic_nature_id : 0;
            $input["itemtype"]                        = $itemtype;
            $input["entities_id"]                     = $order->getEntityID();
            $input["is_recursive"]                    = $order->isRecursive();
            $input["price_taxfree"]                   = $price;
            $input["price_discounted"]                = $price - ($price * ($discounted_price / 100));
            $input["states_id"]                       = PluginOrderOrder::ORDER_DEVICE_NOT_DELIVRED;
            $input["price_ati"]                       = $this->getPricesATI(
               $input["price_discounted"],
               $tax->getRate()
            );
            $input["discount"]                        = $discounted_price;

            if (!$this->add($input)) {
               return false;
            }
         }
         return true;
      }
      return false;
   }


   /* show details of orders */
   public function showItem($ID) {
      $order = new PluginOrderOrder();
      $order->check($ID, READ);
      $editable = $order->can($ID, UPDATE) && $order->canUpdateOrder() && !$order->isDeleted();
      $lines = PluginOrderLineTable::lines($order);
      $config = PluginOrderConfig::getConfig();
      Session::initNavigateListItems(self::class, __('Order', 'order').' = '.$order->getName());
      $rows = [];
      $fields = [__('ID'), __('Reference'), __('Assets'), __('Manufacturer'), __('Type'), __('Model'),
                 __('Manufacturer reference', 'order'), __('Quantity', 'order'), __('Unit price tax free', 'order'),
                 __('VAT', 'order'), __('Discount (%)', 'order'), __('Discounted price tax free', 'order'),
                 __('Price ATI', 'order'), __('Status')];
      if ($config->isAnalyticNatureDisplayed()) {
         $fields[] = __('Analytic nature', 'order');
      }
      foreach (PluginOrderLineTable::groupLicenses($lines) as $id => $line) {
         Session::addToNavigateListItems(self::class, $id);
         $ref = $line['reference'];
         $row = ['<a href="'.self::getFormURL().'?id='.$id.'">'.$id.'</a>', PluginOrderLineTable::reference($line),
                 PluginOrderLineTable::typeName($line['itemtype']),
                 PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_manufacturers', $ref['manufacturers_id'] ?? 0))];
         $row = array_merge($row, PluginOrderLineTable::specifications($line), [
            PluginOrderLineTable::escape($ref['manufacturers_reference'] ?? ''), $line['quantity'],
            Html::formatNumber($line['price_taxfree']),
            PluginOrderLineTable::escape(Dropdown::getDropdownName(PluginOrderOrderTax::getTable(), $line['plugin_order_ordertaxes_id'])),
            Html::formatNumber($line['discount']), Html::formatNumber($line['price_discounted']),
            Html::formatNumber($line['price_ati']),
            $line['states_id'] ? __('Taken delivery', 'order') : __('Waiting for delivery', 'order'),
         ]);
         if ($config->isAnalyticNatureDisplayed()) {
            $row[] = PluginOrderLineTable::escape(Dropdown::getDropdownName(PluginOrderAnalyticNature::getTable(), $line['plugin_order_analyticnatures_id']));
         }
         $rows[$id] = $row;
      }
      if ($rows) {
         $prefix = self::class.MassiveAction::CLASS_ACTION_SEPARATOR;
         $actions = $editable ? [
            $prefix.'editLines' => _x('button', 'Update'),
            $prefix.'removeLines' => __('Delete permanently'),
         ] : [];
         echo "<h2 class='h5'>".__('Order item', 'order')." (".count($lines).")</h2>";
         PluginOrderLineTable::show($order, 'orderLines', $fields, $rows, self::class, $actions);
      }
      if ($editable) {
         $this->showAddForm($order);
      }
   }

   private static function priceInputs(array $line = []): array {
      $config = PluginOrderConfig::getConfig();
      $number = ['type' => 'number', 'min' => 0, 'step' => PLUGIN_ORDER_NUMBER_STEP];
      $inputs = [
         __('Unit price tax free', 'order') => $number + ['name' => 'price_taxfree', 'value' => $line['price_taxfree'] ?? ''],
         __('Discount (%)', 'order') => $number + ['name' => 'discount', 'max' => 100, 'value' => $line['discount'] ?? ''],
      ];
      if ($line) {
         $inputs[__('VAT', 'order')] = [
            'name' => 'plugin_order_ordertaxes_id', 'type' => 'select', 'itemtype' => PluginOrderOrderTax::class,
            'emptylabel' => __('No VAT', 'order'), 'value' => $line['plugin_order_ordertaxes_id'],
         ];
      }
      if ($config->isAnalyticNatureDisplayed()) {
         $inputs[__('Analytic nature', 'order')] = [
            'name' => 'plugin_order_analyticnatures_id', 'type' => 'select', 'itemtype' => PluginOrderAnalyticNature::class,
            'value' => $line['plugin_order_analyticnatures_id'] ?? 0,
         ];
      }
      return $inputs;
   }

   public static function catalog(PluginOrderOrder $order, string $type): array {
      global $DB;
      if (!in_array($type, self::getClasses(true), true)) {
         return [];
      }
      $supplier = (int)$order->fields['suppliers_id'];
      $query = "SELECT r.id, r.name, s.reference_code, s.price_taxfree
                FROM glpi_plugin_order_references r
                JOIN glpi_plugin_order_references_suppliers s ON s.plugin_order_references_id = r.id
                WHERE s.suppliers_id = $supplier AND r.itemtype = ".$DB->quoteValue($type)."
                AND r.is_active = 1 AND r.is_deleted = 0 "
                .getEntitiesRestrictRequest('AND', 'r', '', $order->getEntityID(), true).' ORDER BY r.name';
      $rows = [];
      foreach ($DB->request($query) as $row) {
         $rows[$row['id']] = [
            'id' => $row['id'], 'label' => implode(' – ', array_filter([$row['name'], $row['reference_code']])),
            'price' => $row['price_taxfree'],
         ];
      }
      return $rows;
   }

   private function showAddForm(PluginOrderOrder $order) {
      global $DB;
      if (!$order->fields['suppliers_id']) {
         echo "<p class='alert alert-info'>".__('Please select a supplier', 'order')."</p>";
         return;
      }
      $config = PluginOrderConfig::getConfig();
      $common = [
         ['type' => 'hidden', 'name' => 'plugin_order_orders_id', 'value' => $order->getID()],
         ['type' => 'hidden', 'name' => 'entities_id', 'value' => $order->getEntityID()],
         __('Quantity', 'order') => ['type' => 'number', 'name' => 'quantity', 'min' => 1, 'value' => 1, 'required' => true],
      ] + self::priceInputs([
         'price_taxfree' => 0, 'discount' => $order->fields['global_discount'],
         'plugin_order_ordertaxes_id' => $config->getDefaultTaxes(),
      ]);
      $common[__('Unit price tax free', 'order')]['name'] = 'price';
      if (!$config->isAnalyticNatureDisplayed()) {
         $common[] = ['type' => 'hidden', 'name' => 'plugin_order_analyticnatures_id', 'value' => 0];
      }

      $types = [];
      $supplier = (int)$order->fields['suppliers_id'];
      $result = $DB->query("SELECT DISTINCT r.itemtype FROM glpi_plugin_order_references r
         JOIN glpi_plugin_order_references_suppliers s ON s.plugin_order_references_id = r.id
         WHERE s.suppliers_id = $supplier AND r.is_active = 1 AND r.is_deleted = 0 "
         .getEntitiesRestrictRequest('AND', 'r', '', $order->getEntityID(), true));
      while ($row = $DB->fetchAssoc($result)) {
         if (in_array($row['itemtype'], self::getClasses(true))) {
            $types[$row['itemtype']] = PluginOrderLineTable::typeName($row['itemtype']);
         }
      }
      asort($types);
      $inputs = [
         __('Type') => ['id' => 'orderCatalogType', 'type' => 'select', 'name' => 'itemtype', 'values' => ['' => Dropdown::EMPTY_VALUE] + $types],
         __('Product reference', 'order') => ['content' => "<div class='w-100' id='orderCatalogReference'><select disabled class='form-select'><option>".Dropdown::EMPTY_VALUE."</option></select></div>"],
      ] + $common;
      $inputs[__('Unit price tax free', 'order')]['id'] = 'orderCatalogPrice';
      self::addForm(__('Add to the order from the catalog', 'order'), $inputs, 'add_item');
      $endpoint = json_encode(Plugin::getWebDir('order').'/ajax/dropdownReference.php');
      $orderId = (int)$order->getID();
      echo Html::scriptBlock(<<<JS
         $(function () {
            const type = $('#orderCatalogType');
            const target = $('#orderCatalogReference');
            const price = $('#orderCatalogPrice');
            const submit = type.closest('form').find('[name=add_item]').prop('disabled', true);
            let request;
            type.on('change', function () {
               if (request) request.abort();
               price.val(0);
               submit.prop('disabled', true);
               target.empty();
               request = $.post($endpoint, {orders_id: $orderId, itemtype: this.value}, function (rows) {
                  const select = $('<select class="form-select" name="plugin_order_references_id" required>');
                  select.append(new Option('-----', ''));
                  for (const row of rows) select.append(new Option(row.label, row.id));
                  target.append(select);
                  select.on('change', function () {
                     const row = rows.find(item => String(item.id) === this.value);
                     price.val(row ? row.price : 0);
                     submit.prop('disabled', !row);
                  }).select2({theme: 'bootstrap-5', width: '100%'});
               }, 'json');
            });
         });
      JS);
      if (!$config->useFreeReference()) {
         return;
      }
      $inputs = [
         __('Product name', 'order') => ['name' => 'name', 'type' => 'text', 'required' => true],
         __('Manufacturer') => ['name' => 'manufacturers_id', 'type' => 'select', 'itemtype' => Manufacturer::class],
      ] + $common;
      if (PluginOrderReference::canCreate()) {
         $inputs[__('Add the reference', 'order')] = ['type' => 'checkbox', 'name' => 'addreference', 'id' => 'orderAddReference'];
         ob_start();
         (new PluginOrderReference())->dropdownAllItems([
            'myname' => 'itemtype', 'value' => PluginOrderOther::class, 'entity' => $order->getEntityID(),
            'ajax_page' => Plugin::getWebDir('order').'/ajax/referencespecifications.php',
         ]);
         $inputs[__('Item type')] = ['content' => ob_get_clean()];
         $inputs[__('Type')] = ['content' => "<span id='show_types_id' class='order-dropdown'>"
            .Dropdown::show(PluginOrderOtherType::class, ['name' => 'types_id', 'display' => false])."</span>"];
         $inputs[__("Manufacturer's product reference", 'order')] = ['type' => 'text', 'name' => 'reference_code'];
      }
      self::addForm(__('Add to the order free items', 'order'), $inputs, 'add_itemfree');
      echo Html::scriptBlock(<<<'JS'
         $('#orderAddReference').on('change', function () {
            $(this).closest('form').find('[name=itemtype], #show_types_id, [name=reference_code]')
               .closest('.text-start').toggle(this.checked);
         }).trigger('change');
      JS);
   }

   private static function addForm($title, $inputs, $action) {
      renderTwigForm([
         'action' => PluginOrderOrder::getFormURL(),
         'attributes' => ['name' => $action],
         'content' => [$title => ['visible' => true, 'inputs' => $inputs]],
         'buttons' => [['type' => 'submit', 'class' => 'btn btn-secondary', 'name' => $action, 'value' => __('Add')]],
      ]);
   }

   static function showMassiveActionsSubForm(MassiveAction $ma) {
      if ($ma->getAction() === 'editLines') {
         PluginOrderLineTable::fields(self::priceInputs());
         return false;
      }
      if ($ma->getAction() === 'removeLines') {
         echo "<p class='alert alert-warning'>".__('Do you really want to delete these details ? Delivered items will not be linked to order !', 'order')."</p>";
         return false;
      }
      return parent::showMassiveActionsSubForm($ma);
   }

   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      if (!in_array($ma->getAction(), ['removeLines', 'editLines'])) {
         return parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
      }
      $order = PluginOrderLineTable::orderForAction($ma, UPDATE);
      foreach ($ids as $id) {
         if (!$item instanceof self || !$order || !$order->canUpdateOrder() || !$item->getFromDB($id)
             || $item->fields['plugin_order_orders_id'] != $order->getID()) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
            continue;
         }
         $ok = $ma->getAction() === 'removeLines' ? $item->removeLine($order) : $item->saveLine($ma->getInput());
         $ma->itemDone(self::class, $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
      }
   }

   public function lineIds(): array {
      if ($this->fields['itemtype'] !== SoftwareLicense::class) {
         return [$this->getID()];
      }
      return array_keys($this->find(array_intersect_key($this->fields, array_flip([
         'plugin_order_orders_id', 'plugin_order_references_id', 'itemtype', 'price_taxfree', 'discount', 'states_id',
      ]))));
   }

   private function removeLine(PluginOrderOrder $order): bool {
      $name = Dropdown::getDropdownName($this->fields['itemtype'] === PluginOrderReferenceFree::class
         ? PluginOrderReferenceFree::getTable() : PluginOrderReference::getTable(), $this->fields['plugin_order_references_id']);
      foreach ($this->lineIds() as $id) {
         $this->getFromDB($id);
         $license = new SoftwareLicense();
         if ($this->fields['itemtype'] === SoftwareLicense::class && $license->getFromDB($this->fields['items_id'])) {
            $license->update(['id' => $license->getID(), 'number' => $license->fields['number'] - 1]);
         }
         if (!$this->delete(['id' => $id])) {
            return false;
         }
      }
      $order->addHistory(PluginOrderOrder::class, '', __('Remove reference', 'order').' '.$name, $order->getID());
      return true;
   }

   public function saveLine(array $input): bool {
      $line = $this->fields;
      $price = ($input['price_taxfree'] ?? '') !== '' ? $input['price_taxfree'] : $line['price_taxfree'];
      $discount = ($input['discount'] ?? '') !== '' ? $input['discount'] : $line['discount'];
      if (!is_numeric($price) || $price < 0 || !is_numeric($discount) || $discount < 0 || $discount > 100) {
         return false;
      }
      $taxId = (int)($input['plugin_order_ordertaxes_id'] ?? $line['plugin_order_ordertaxes_id']);
      $tax = new PluginOrderOrderTax();
      $tax->getFromDB($taxId);
      $net = $price * (1 - $discount / 100);
      $values = [
         'price_taxfree' => $price, 'discount' => $discount, 'plugin_order_ordertaxes_id' => $taxId,
         'price_discounted' => $net, 'price_ati' => $this->getPricesATI($net, $tax->getRate()),
      ];
      if (!empty($input['plugin_order_analyticnatures_id']) || isset($input['quantity'])) {
         $values['plugin_order_analyticnatures_id'] = (int)($input['plugin_order_analyticnatures_id'] ?? $line['plugin_order_analyticnatures_id']);
      }
      if (isset($input['comment'])) {
         $values['comment'] = $input['comment'];
      }
      $ids = $this->lineIds();
      foreach ($ids as $id) {
         if (!$this->update(['id' => $id] + $values)) {
            return false;
         }
      }
      $additional = (int)($input['quantity'] ?? 0) - count($ids);
      if ($additional > 0) {
         return $this->addDetails($line['plugin_order_references_id'], $line['itemtype'], $line['plugin_order_orders_id'],
            $additional, $price, $discount, $taxId, $values['plugin_order_analyticnatures_id']);
      }
      return true;
   }

   public function prepareInputForAdd($input) {
      $config = PluginOrderConfig::getConfig();

      if (isset($input["id"]) && $input["id"]>0) {
         $input["_oldID"] = $input["id"];
         unset($input['id']);
         unset($input['withtemplate']);
      } else {
         if ($config->isAnalyticNatureDisplayed()
             && $config->isAnalyticNatureMandatory()
             && $input["plugin_order_analyticnatures_id"] == 0) {
            Session::addMessageAfterRedirect(__("An analytic nature is mandatory !", "order"), false, ERROR);
            return [];
         }
      }

      return $input;
   }

   public function prepareInputForUpdate($input) {
      $config = PluginOrderConfig::getConfig();
      if ($config->isAnalyticNatureDisplayed()
          && $config->isAnalyticNatureMandatory()
          && isset($input["plugin_order_analyticnatures_id"])
          && $input["plugin_order_analyticnatures_id"] == 0) {
         Session::addMessageAfterRedirect(__("An analytic nature is mandatory !", "order"), false, ERROR);
         return [];
      }

      return $input;
   }

   public function queryDetail($ID, $tableRef = 'glpi_plugin_order_references') {
      global $DB;

      $table = self::getTable();
      if ($tableRef == 'glpi_plugin_order_references') {
         $query = "SELECT item.`id` AS IDD,
                          reference.`id`,
                          reference.`itemtype`,
                          othertype.`name` as othertypename,
                          reference.`types_id`,
                          reference.`models_id`,
                          reference.`manufacturers_id`,
                          reference.`name`,
                          item.`price_taxfree`, item.`price_ati`,
                          item.`price_discounted`,
                          item.`discount`,
                          item.`plugin_order_ordertaxes_id`,
                          item.`plugin_order_analyticnatures_id`
                  FROM $table item
                  LEFT JOIN `glpi_plugin_order_references` reference
                     ON item.`plugin_order_references_id` = reference.`id`
                  LEFT JOIN `glpi_plugin_order_othertypes` othertype
                     ON reference.`itemtype` = 'PluginOrderOther' AND reference.`types_id` = `othertype`.`id`
                  WHERE item.`plugin_order_orders_id` = '$ID'
                   AND item.`itemtype` NOT LIKE 'PluginOrderReferenceFree'
                  GROUP BY reference.`id`, item.`price_taxfree`, item.`discount`
                  ORDER BY reference.`name` ";
         return $DB->query($query);
      } else {
         $query = "SELECT item.`id` AS IDD,
                       reference.`id`,
                       reference.`itemtype`,
                       reference.`manufacturers_id`,
                       reference.`name`,
                       item.`price_taxfree`, item.`price_ati`,
                       item.`price_discounted`,
                       item.`discount`,
                       item.`plugin_order_ordertaxes_id`,
                       item.`plugin_order_analyticnatures_id`
               FROM $table item, `" . $tableRef . "` reference
               WHERE item.`plugin_order_references_id` = reference.`id`
               AND item.`plugin_order_orders_id` = '$ID'
               AND item.`itemtype` LIKE 'PluginOrderReferenceFree'
               GROUP BY reference.`id`, item.`price_taxfree`, item.`discount`
               ORDER BY reference.`name` ";
         return $DB->query($query);
      }
   }


   public function queryRef($orders_id, $ref_id, $price_taxfree, $discount, $states_id = false) {
      global $DB;

      $query = "SELECT `id`, `items_id`
                FROM `glpi_plugin_order_orders_items`
                WHERE `plugin_order_orders_id` = '$orders_id'
                AND `plugin_order_references_id` = '$ref_id'
                AND `price_taxfree` = '$price_taxfree'
                AND `itemtype` = 'SoftwareLicense'
                AND `discount` = '$discount'";

      if ($states_id !== false) {
         $query .= " AND `states_id` = '".$states_id."' ";
      }

      return $DB->query($query);
   }


   public function getTotalQuantityByRefAndDiscount($orders_id, $references_id, $price_taxfree, $discount, $free = false) {
      $where = [
         'plugin_order_orders_id' => $orders_id, 'plugin_order_references_id' => $references_id,
         'price_taxfree' => $price_taxfree, 'discount' => $discount,
         'itemtype' => $free ? PluginOrderReferenceFree::class : ['<>', PluginOrderReferenceFree::class],
      ];
      return countElementsInTable(self::getTable(), $where);
   }


   public function getAllPrices($orders_id) {
      global $DB;

      $query = "SELECT SUM(`price_ati`) AS priceTTC, SUM(`price_discounted`) AS priceHT,
                     SUM(`price_ati` - `price_discounted`) as priceTVA
                FROM `".self::getTable()."`
                WHERE `plugin_order_orders_id` = '$orders_id' ";
      $result = $DB->query($query);
      return $DB->fetchArray($result);
   }


   public function getOrderInfosByItem($itemtype, $items_id) {
      global $DB;

      $table = self::getTable();
      $query = "SELECT `glpi_plugin_order_orders`.*
                FROM `glpi_plugin_order_orders`, `$table`
                WHERE `glpi_plugin_order_orders`.`id` = `$table`.`plugin_order_orders_id`
                  AND `$table`.`itemtype` = '$itemtype'
                  AND `$table`.`items_id` = '$items_id' ";
      $result = $DB->query($query);
      if ($DB->numrows($result)) {
         return $DB->fetchArray($result);
      } else {
         return false;
      }
   }


   public function showPluginFromItems($itemtype, $ID) {
      $infos = $this->getOrderInfosByItem($itemtype, $ID);
      $order = new PluginOrderOrder();
      if (!$infos || !$order->can($infos['id'], READ)) {
         return;
      }
      $lines = PluginOrderLineTable::lines($order, ['itemtype' => $itemtype, 'items_id' => $ID]);
      $rows = [];
      foreach ($lines as $id => $line) {
         $rows[$id] = [$order->getLink(), PluginOrderLineTable::reference($line), Html::convDate($line['delivery_date'])];
      }
      PluginOrderLineTable::show($order, 'orderAssetDetails', [__('Order name', 'order'), __('Reference'), __('Delivery date')], $rows);
   }


   public function defineTabs($options = []) {
      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab('Log', $ong, $options);

      return $ong;
   }


   public function showForm($ID, $options = []) {
      $this->initForm($ID, $options);
      $order = new PluginOrderOrder();
      $order->check($this->fields['plugin_order_orders_id'], READ);
      $line = PluginOrderLineTable::lines($order, ['id' => $ID])[$ID];
      $inputs = [
         __('Order', 'order') => ['content' => $order->getLink()],
         __('Reference') => ['content' => PluginOrderLineTable::reference($line)],
      ];
      $editable = $order->can($order->getID(), UPDATE) && !$order->isCanceled() && !$order->isDeleted();
      if ($editable && $order->canUpdateOrder()) {
         $quantity = count($this->lineIds());
         $inputs[__('Quantity', 'order')] = ['type' => 'number', 'name' => 'quantity', 'value' => $quantity, 'min' => $quantity];
         $inputs += self::priceInputs($line);
      } else {
         $inputs[__('Unit price tax free', 'order')] = ['content' => Html::formatNumber($line['price_taxfree'])];
         $inputs[__('Discount (%)', 'order')] = ['content' => Html::formatNumber($line['discount'])];
         $inputs[__('VAT', 'order')] = ['content' => PluginOrderLineTable::escape(Dropdown::getDropdownName(PluginOrderOrderTax::getTable(), $line['plugin_order_ordertaxes_id']))];
      }
      $inputs[__('Discounted price tax free', 'order')] = ['content' => Html::formatNumber($line['price_discounted'])];
      $inputs[__('Price ATI', 'order')] = ['content' => Html::formatNumber($line['price_ati'])];
      $inputs[__('Status')] = ['content' => $line['states_id'] ? __('Taken delivery', 'order') : __('Waiting for delivery', 'order')];
      $inputs[__('Description')] = ['type' => 'textarea', 'name' => 'comment', 'col_lg' => 12,
         'value' => PluginOrderLineTable::escape($line['comment'])] + ($editable ? [] : ['readonly' => true]);
      renderTwigForm([
         'action' => self::getFormURL(),
         'content' => [self::getTypeName() => ['visible' => true, 'inputs' => $inputs]],
         'buttons' => [$editable ? ['name' => 'update', 'class' => 'btn btn-primary', 'value' => _x('button', 'Save')] : []],
      ], '', ['id' => $ID]);
      return true;
   }

   public static function install(Migration $migration) {
      global $DB;

      $table = self::getTable();

      if (!$DB->tableExists($table) && !$DB->tableExists("glpi_plugin_order_detail")) {
         $migration->displayMessage("Installing $table");

         //install
         $query = "CREATE TABLE IF NOT EXISTS `$table` (
               `id` int(11) NOT NULL auto_increment,
               `entities_id` int(11) NOT NULL default '0',
               `is_recursive` tinyint(1) NOT NULL default '0',
               `plugin_order_orders_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_orders (id)',
               `itemtype` varchar(100) collate utf8_unicode_ci NOT NULL COMMENT 'see .class.php file',
               `items_id` int(11) NOT NULL default '0' COMMENT 'RELATION to various tables, according to itemtype (id)',
               `plugin_order_references_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_references (id)',
               `plugin_order_deliverystates_id` int (11)  NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_deliverystates (id)',
               `plugin_order_ordertaxes_id` float NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_ordertaxes (id)',
               `plugin_order_analyticnatures_id` int (11) NOT NULL default '0' COMMENT 'RELATION to plugin_order_analyticnatures (id)',
               `delivery_number` varchar(255) collate utf8_unicode_ci default NULL,
               `delivery_comment` text collate utf8_unicode_ci,
               `price_taxfree` decimal(20,6) NOT NULL DEFAULT '0.000000',
               `price_discounted` decimal(20,6) NOT NULL DEFAULT '0.000000',
               `discount` decimal(20,6) NOT NULL DEFAULT '0.000000',
               `price_ati` decimal(20,6) NOT NULL DEFAULT '0.000000',
               `states_id` int(11) NOT NULL default 1,
               `delivery_date` date default NULL,
               `plugin_order_bills_id` INT( 11 ) NOT NULL DEFAULT '0',
               `plugin_order_billstates_id` INT( 11 ) NOT NULL DEFAULT '0',
               `comment` text collate utf8_unicode_ci,
               PRIMARY KEY  (`id`),
               KEY `FK_device` (`items_id`,`itemtype`),
               KEY `entities_id` (`entities_id`),
               KEY `item` (`itemtype`,`items_id`),
               KEY `plugin_order_references_id` (`plugin_order_references_id`),
               KEY `plugin_order_deliverystates_id` (`plugin_order_deliverystates_id`),
               KEY `plugin_order_analyticnatures_id` (`plugin_order_analyticnatures_id`),
               KEY `states_id` (`states_id`)
            ) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
            $DB->query($query) or die ($DB->error());
      } else {
         //Upgrade
         $migration->displayMessage("Upgrading $table");

         //1.1.2
         if ($DB->tableExists("glpi_plugin_order_detail")) {
            $migration->addField("glpi_plugin_order_detail", "delivery_status",
                                 "int(1) NOT NULL default '0'");
            $migration->addField("glpi_plugin_order_detail", "delivery_comments", "TEXT");
            $migration->migrationOneTable("glpi_plugin_order_detail");

         }

         //1.2.0
         $migration->renameTable("glpi_plugin_order_detail", $table);

         $migration->changeField($table, "ID", "id", "int(11) NOT NULL AUTO_INCREMENT");
         $migration->changeField($table, "FK_order", "plugin_order_orders_id",
                                  "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_orders (id)'");
         $migration->changeField($table, "device_type", "itemtype",
                                 "varchar(100) collate utf8_unicode_ci NOT NULL COMMENT 'see .class.php file'");
         $migration->changeField($table, "FK_device", "items_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to various tables, according to itemtype (id)'");
         $migration->changeField($table, "FK_reference", "plugin_order_references_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_references (id)'");
         $migration->changeField($table, "delivery_status", "plugin_order_deliverystates_id",
                                 "int (11)  NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_deliverystates (id)'");
         $migration->changeField($table, "deliverynum", "delivery_number",
                                 "varchar(255) collate utf8_unicode_ci default NULL");
         $migration->changeField($table, "delivery_comments", "delivery_comment",
                                 "text collate utf8_unicode_ci");
         $migration->changeField($table, "status", "states_id", "int(11) NOT NULL default 1");
         $migration->changeField($table, "date", "delivery_date", "date default NULL");
         $migration->addKey($table, ["items_id", "itemtype"], "FK_device" );
         $migration->addKey($table, ["itemtype", "items_id"], "item");
         $migration->addKey($table, "plugin_order_references_id");
         $migration->addKey($table, "plugin_order_deliverystates_id");
         $migration->addKey($table, "states_id");
         $migration->migrationOneTable($table);

         Plugin::migrateItemType([], [], [$table]);
          //1.4.0
         $migration->addField($table, "plugin_order_ordertaxes_id",
                              "INT (11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_ordertaxes (id)'");
         $migration->migrationOneTable($table);

         /* Migrate VAT */
         foreach ($DB->request("glpi_plugin_order_orders") as $data) {
            $query  = "UPDATE `glpi_plugin_order_orders_items`
                       SET `plugin_order_ordertaxes_id` = '".$data["plugin_order_ordertaxes_id"]."'
                       WHERE `plugin_order_orders_id` = '".$data["id"]."'";
            $DB->query($query) or die($DB->error());
         }
          //1.5.0
         $migration->addField($table, "entities_id", "INT( 11 ) NOT NULL DEFAULT '0'");
         $migration->addField($table, "is_recursive", "TINYINT( 1 ) NOT NULL DEFAULT '0'");
         $migration->addField($table, "plugin_order_bills_id", "INT( 11 ) NOT NULL DEFAULT '0'");
         $migration->addField($table, "plugin_order_billstates_id", "INT( 11 ) NOT NULL DEFAULT '0'");
         $migration->addKey($table, "entities_id");
         $migration->addKey($table, "plugin_order_bills_id");
         $migration->addKey($table, "plugin_order_billstates_id");
         $migration->addField($table, "comment", "text collate utf8_unicode_ci");
         $migration->migrationOneTable($table);

         //Change format for prices : from float to decimal
         $migration->changeField($table, "price_taxfree", "price_taxfree",
                                 "decimal(20,6) NOT NULL DEFAULT '0.000000'");
         $migration->changeField($table, "price_discounted", "price_discounted",
                                 "decimal(20,6) NOT NULL DEFAULT '0.000000'");
         $migration->changeField($table, "price_ati", "price_ati",
                                 "decimal(20,6) NOT NULL DEFAULT '0.000000'");
         $migration->changeField($table, "discount", "discount",
                                 "decimal(20,6) NOT NULL DEFAULT '0.000000'");

         //Drop unused fields from previous migration
         $migration->dropField($table, "price_taxfree2");
         $migration->dropField($table, "price_discounted2");
         $migration->migrationOneTable($table);

         //Forward entities_id and is_recursive into table glpi_plugin_order_orders_items
         $query = "SELECT `go`.`entities_id` as entities_id ,
                          `go`.`is_recursive` as is_recursive, `goi`.`id` as items_id
                   FROM `glpi_plugin_order_orders` as go, `$table` as `goi`
                   WHERE `goi`.`plugin_order_orders_id`=`go`.`id`";
         foreach ($DB->request($query) as $data) {
            $update = "UPDATE `$table`
                       SET `entities_id`='".$data['entities_id']."'
                          AND `is_recursive`='".$data['is_recursive']."'
                       WHERE `id`='".$data['items_id']."'";
            $DB->query($update) or die($DB->error());
         }

         if (!$DB->fieldExists($table, 'plugin_order_analyticnatures_id')) {
            $migration->addField($table, 'plugin_order_analyticnatures_id', 'integer', ['after' => 'plugin_order_ordertaxes_id']);
            $migration->migrationOneTable($table);
         }

         $migration->executeMigration();
      }
   }


   public static function uninstall() {
      global $DB;

      //Old table name
      $DB->query("DROP TABLE IF EXISTS `glpi_plugin_order_detail`") or die ($DB->error());
      //Current table name
      $DB->query("DROP TABLE IF EXISTS  `".self::getTable()."`") or die ($DB->error());
      self::uninstallOrderItemNotification();
   }


   public static function countForOrder(PluginOrderOrder $item) {
      return countElementsInTable('glpi_plugin_order_orders_items',
                                  ['plugin_order_orders_id' => $item->getID()]);
   }


   public static function countForItem(CommonDBTM $item) {
      return countElementsInTable(
         'glpi_plugin_order_orders_items',
         [
            'itemtype' => $item->getType(),
            'items_id' => $item->getID(),
         ]
      );
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if (in_array(get_class($item), PluginOrderOrder_Item::getClasses(true))) {

         $orderlink = new PluginOrderLink();
         if (!$orderlink->isItemLinkedToOrder(get_class($item), $item->getID())) {
            return '';
         }

         if ($item->getField('id') && !$withtemplate) {
            if ($_SESSION['glpishow_count_on_tabs']) {
               return self::createTabEntry(__("Orders", "order"), self::countForItem($item));
            }
            return __("Orders", "order");
         }
      } else if (get_class($item) == 'PluginOrderOrder') {
         if ($_SESSION['glpishow_count_on_tabs']) {
            return self::createTabEntry(__("Order item", "order"), self::countForOrder($item));
         }
         return __("Order", "order");
      }
      return '';
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if (get_class($item) == 'PluginOrderOrder') {
         if (!$item->fields['is_template']) {
            $order_item = new self();
            $order_item->showItem($item->getID());
         }
      } else if (in_array($item->getType(), PluginOrderOrder_Item::getClasses(true))) {
         $order_item = new self();
         $order_item->showPluginFromItems(get_class($item), $item->getField('id'));
      }
      return true;
   }


   public static function showForInfocom(CommonDBTM $item) {
      $order_item = new self();
      $order_item->showPluginFromItems(get_class($item), $item->getField('id'));
   }


   public static function uninstallOrderItemNotification() {
      global $DB;

      $notif   = new Notification();
      $options = [
         'itemtype' => 'PluginOrderOrder_Item',
         'event'    => 'delivered',
         'FIELDS'   => 'id'
      ];
      foreach ($DB->request('glpi_notifications', $options) as $data) {
         $notif->delete($data);
      }

      $template    = new NotificationTemplate();
      $translation = new NotificationTemplateTranslation();

      //templates
      $options = [
         'itemtype' => 'PluginOrderOrder_Item',
         'FIELDS'   => 'id'
      ];
      foreach ($DB->request('glpi_notificationtemplates', $options) as $data) {
         $options_template = [
            'notificationtemplates_id' => $data['id'],
            'FIELDS'                   => 'id'
         ];
         foreach ($DB->request('glpi_notificationtemplatetranslations',
                                  $options_template) as $data_template) {
            $translation->delete($data_template);
         }
         $template->delete($data);
      }
   }
}
