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

class PluginOrderReference_Supplier extends PluginOrderSupplierRelation {

   public static $rightname = 'plugin_order_reference';

   public static $itemtype  = 'PluginOrderReference';

   public static $items_id  = 'plugin_order_references_id';

   public $dohistory        = true;


   public static function getTypeName($nb = 0) {
      return __("Supplier for the reference", "order");
   }

   protected function computeFriendlyName() {
      $ref = new PluginOrderReference();
      $ref->getFromDB($this->fields['plugin_order_references_id']);
      return sprintf(__('Supplier for the reference "%1$s"', 'order'), $ref->getName());
   }


   public function getFromDBByReference($plugin_order_references_id) {
      global $DB;

      $table = self::getTable();
      $query = "SELECT *
                FROM `$table`
                WHERE `plugin_order_references_id` = '$plugin_order_references_id'";
      if ($result = $DB->query($query)) {
         if ($DB->numrows($result) != 1) {
            return false;
         }
         $this->fields = $DB->fetchAssoc($result);
         if (is_array($this->fields) && count($this->fields)) {
            return true;
         } else {
            return false;
         }
      }
      return false;
   }

   public function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'            => 'common',
         'name'          => __('Supplier for the reference', 'order'),
      ];

      $tab[] = [
         'id'            => 1,
         'table'         => self::getTable(),
         'field'         => 'reference_code',
         'name'          => __('Manufacturer\'s product reference', 'order'),
         'datatype'      => 'text',
         'autocomplete'  => true,
      ];

      $tab[] = [
         'id'            => 2,
         'table'         => self::getTable(),
         'field'         => 'price_taxfree',
         'name'          => __('Unit price tax free', 'order'),
         'datatype'      => 'decimal',
      ];

      $tab[] = [
         'id'            => 3,
         'table'         => 'glpi_suppliers',
         'field'         => 'name',
         'name'          => __('Supplier'),
         'datatype'      => 'itemlink',
         'itemlink_type' => 'Supplier',
         'forcegroupby'  => true,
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

      return $tab;
   }


   public function prepareInputForAdd($input) {
      // Not attached to reference -> not added
      if (!isset($input['plugin_order_references_id'])
         || $input['plugin_order_references_id'] <= 0) {
         return false;
      }
      return $input;
   }


   public function defineTabs($options = []) {
      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab('Document_Item', $ong, $options);
      $this->addStandardTab('Log', $ong, $options);
      return $ong;
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if (get_class($item) == __CLASS__) {
         return [1 => __("Main")];
      } else if ($item instanceof PluginOrderReference) {
         return [1 => __("Supplier Detail", "order")];
      }
      return '';
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      $reference_supplier = new self();
      if ($item->getType() == 'PluginOrderReference') {
         $reference_supplier->showReferenceManufacturers($item);
         if ($item->can($item->getID(), UPDATE)) {
            $reference_supplier->showForm(0, ['plugin_order_references_id' => $item->getID()]);
         }
      }

      return true;
   }


   public function showForm($ID, $options = []) {
      $this->initForm($ID, $options);
      $ref = new PluginOrderReference();
      $ref->check($ID > 0 ? $this->fields['plugin_order_references_id'] : $options['plugin_order_references_id'], READ);
      $used = array_column($this->find(['plugin_order_references_id' => $ref->getID()]), 'suppliers_id');
      $supplier = $ID > 0
         ? PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_suppliers', $this->fields['suppliers_id']))
         : Dropdown::show(Supplier::class, [
            'name' => 'suppliers_id', 'entity' => $ref->getEntityID(), 'used' => $used, 'display' => false, 'width' => '100%',
         ]);
      renderTwigForm([
         'action' => self::getFormURL(),
         'buttons' => [$ref->can($ref->getID(), UPDATE) ? [
            'name' => $ID > 0 ? 'update' : 'add', 'value' => $ID > 0 ? _x('button', 'Save') : __('Add'),
            'class' => 'btn btn-secondary',
         ] : []],
         'content' => [self::getTypeName() => [
            'visible' => true,
            'inputs' => [
               ['name' => 'plugin_order_references_id', 'type' => 'hidden', 'value' => $ref->getID()],
               ['name' => 'entities_id', 'type' => 'hidden', 'value' => $ref->getEntityID()],
               ['name' => 'is_recursive', 'type' => 'hidden', 'value' => $ref->isRecursive()],
               __('Supplier') => ['content' => "<span class='order-dropdown'>$supplier</span>"],
               __("Manufacturer's product reference", 'order') => [
                  'type' => 'text', 'name' => 'reference_code', 'value' => $this->fields['reference_code'],
               ],
               __('Unit price tax free', 'order') => [
                  'type' => 'number', 'name' => 'price_taxfree', 'step' => PLUGIN_ORDER_NUMBER_STEP, 'min' => 0,
                  'value' => $this->fields['price_taxfree'],
               ],
            ],
         ]],
      ], '', ['id' => $ID]);
      return true;
   }

   public function showReferenceManufacturers(PluginOrderReference $ref) {
      Session::initNavigateListItems(self::class, __('Product reference', 'order').' = '.$ref->getName());
      $rows = [];
      $criteria = ['plugin_order_references_id' => $ref->getID()]
         + getEntitiesRestrictCriteria(self::getTable(), 'entities_id', $ref->getEntityID(), $ref->isRecursive());
      foreach ($this->find($criteria) as $id => $data) {
         $rows[$id] = [$data['suppliers_id'], $data['reference_code'], Html::formatNumber($data['price_taxfree'])];
      }
      self::showSuppliers($ref,
         [__('Supplier'), __('Product reference', 'order'), __('Unit price tax free', 'order')], $rows);
   }

   public function getReferenceCodeByReferenceAndSupplier($plugin_order_references_id, $suppliers_id) {
      global $DB;

      $table = self::getTable();
      $query = "SELECT `reference_code`
                FROM `$table`
                WHERE `plugin_order_references_id` = '$plugin_order_references_id'
                AND `suppliers_id` = '$suppliers_id' ";
      $result = $DB->query($query);

      if ($DB->numrows($result) > 0) {
         return $DB->result($result, 0, "reference_code");
      } else {
         return 0;
      }
   }


   public static function install(Migration $migration) {
      global $DB;

      $table = self::getTable();
      if (!$DB->tableExists($table) && !$DB->tableExists("glpi_plugin_order_references_manufacturers")) {
         $migration->displayMessage("Installing $table");

         $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_order_references_suppliers` (
                     `id` int(11) NOT NULL auto_increment,
                     `entities_id` int(11) NOT NULL default '0',
                     `is_recursive` tinyint(1) NOT NULL default '0',
                     `plugin_order_references_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_references (id)',
                     `suppliers_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_suppliers (id)',
                     `price_taxfree` decimal(20,6) NOT NULL DEFAULT '0.000000',
                     `reference_code` varchar(255) collate utf8_unicode_ci default NULL,
                     PRIMARY KEY  (`id`),
                     KEY `entities_id` (`entities_id`),
                     KEY `plugin_order_references_id` (`plugin_order_references_id`),
                     KEY `suppliers_id` (`suppliers_id`)
                  ) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
         $DB->query($query) or die($DB->error());
      } else {
         $migration->displayMessage("Upgrading $table");

         //1.1.0
         if ($DB->tableExists("glpi_plugin_order_references_manufacturers")) {
            $migration->addField("glpi_plugin_order_references_manufacturers", "reference_code",
                              "varchar(255) NOT NULL collate utf8_unicode_ci default ''");
            $migration->migrationOneTable("glpi_plugin_order_references_manufacturers");
         }

         //1.2.0
         $migration->renameTable("glpi_plugin_order_references_manufacturers", $table);
         $migration->addField($table, "is_recursive", "int(11) NOT NULL default '0'");
         $migration->addKey($table, "suppliers_id");
         $migration->addKey($table, "plugin_order_references_id");
         $migration->changeField($table, "ID", "id",
                                 "int(11) NOT NULL auto_increment");
         $migration->changeField($table, "FK_entities", "entities_id",
                                 "int(11) NOT NULL default '0'");
         $migration->changeField($table, "FK_reference", "plugin_order_references_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_references (id)'");
         $migration->changeField($table, "FK_enterprise", "suppliers_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_suppliers (id)'");
         $migration->changeField($table, "reference_code", "reference_code",
                                 "varchar(255) collate utf8_unicode_ci default NULL");
         $migration->changeField($table, "price_taxfree", "price_taxfree",
                                 "decimal(20,6) NOT NULL DEFAULT '0.000000'");
         $migration->migrationOneTable($table);

         Plugin::migrateItemType([3152 => 'PluginOrderReference_Supplier'],
                                 ["glpi_savedsearches", "glpi_savedsearches_users",
                                  "glpi_displaypreferences", "glpi_documents_items",
                                  "glpi_infocoms", "glpi_logs"],
                                 []);
         if ($DB->fieldExists('glpi_tickets', 'itemtype')) {
            Plugin::migrateItemType([3152 => 'PluginOrderReference_Supplier'],
                                    ["glpi_tickets"],
                                    []);
         }

         //1.5.0
         $query = "SELECT `entities_id`,`is_recursive`,`id` FROM `glpi_plugin_order_references` ";
         foreach ($DB->request($query) as $data) {
            $query = "UPDATE `glpi_plugin_order_references_suppliers`
                      SET `entities_id` = '".$data["entities_id"]."',`is_recursive` = '".$data["is_recursive"]."'
                      WHERE `plugin_order_references_id` = '".$data["id"]."' ";
            $DB->query($query) or die($DB->error());
         }
      }
   }


   public static function uninstall() {
      global $DB;

      //Old table name
      $DB->query("DROP TABLE IF EXISTS `glpi_plugin_order_references_manufacturers`");

      //Current table name
      $DB->query("DROP TABLE IF EXISTS  `".self::getTable()."`");
   }


   public static function showReferencesFromSupplier($ID) {
      global $DB;

      $query = "SELECT  `gr`.`id`,
                        `gr`.`manufacturers_id`,
                        `gr`.`entities_id`,
                        `gr`.`itemtype`,
                        `gr`.`name`,
                        `grm`.`price_taxfree`,
                        `grm`.`reference_code`
               FROM `glpi_plugin_order_references_suppliers` AS grm,
                    `glpi_plugin_order_references` AS gr
               WHERE `grm`.`suppliers_id` = '$ID'
               AND `grm`.`plugin_order_references_id` = `gr`.`id`"
              .getEntitiesRestrictRequest(" AND ", "gr", '', '', true);
      $rows = [];
      $reference = new PluginOrderReference();
      foreach ($DB->request($query.' ORDER BY gr.name') as $data) {
         $rows[] = [
            PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_entities', $data['entities_id'])),
            PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_manufacturers', $data['manufacturers_id'])),
            $reference->getReceptionReferenceLink($data), $data['itemtype']::getTypeName(),
            PluginOrderLineTable::escape($data['reference_code']), Html::formatNumber($data['price_taxfree']),
         ];
      }
      echo "<h2 class='h5'>".__('List references', 'order')."</h2>";
      renderTwigTemplate('table.twig', [
         'fields' => [__('Entity'), __('Manufacturer'), __('Reference'), __('Assets'),
                      __('Product reference', 'order'), __('Unit price tax free', 'order')],
         'values' => $rows, 'itemtype' => self::class, 'pageSize' => (int)($_SESSION['glpilist_limit'] ?? 15),
      ]);
   }
}
