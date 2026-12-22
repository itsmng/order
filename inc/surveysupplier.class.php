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

class PluginOrderSurveySupplier extends PluginOrderSupplierRelation {

   public static $rightname = 'plugin_order_order';

   public static $itemtype  = 'PluginOrderOrder';

   public static $items_id  = 'plugin_order_orders_id';


   public static function getTypeName($nb = 0) {
      return __("Supplier quality", "order");
   }


   public function prepareInputForAdd($input) {
      // Not attached to reference -> not added
      if (!isset($input['plugin_order_orders_id']) || $input['plugin_order_orders_id'] <= 0) {
         return false;
      }
      return $input;
   }


   public function getFromDBByOrder($plugin_order_orders_id) {
      global $DB;

      $table = self::getTable();
      $query = "SELECT *
                FROM `$table`
                WHERE `plugin_order_orders_id` = '$plugin_order_orders_id'";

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


   public function getTotalNotation($plugin_order_orders_id) {
      global $DB;

      $table = self::getTable();
      $query  = "SELECT (`answer1` + `answer2` + `answer3` + `answer4` + `answer5`) AS total
                 FROM `$table`
                 WHERE `plugin_order_orders_id` = '$plugin_order_orders_id'";
      $result = $DB->query($query);
      if ($DB->numrows($result)) {
         return $DB->result($result, 0, "total") / 5;
      } else {
         return 0;
      }
   }


   private static function questions(): array {
      return [
         'answer1' => __('Administrative followup quality (contracts, bills, mail, etc.)', 'order'),
         'answer2' => __('Commercial followup quality, visits, responseness', 'order'),
         'answer3' => __('Contacts availability', 'order'),
         'answer4' => __('Quality of supplier intervention', 'order'),
         'answer5' => __('Reliability about annouced delays', 'order'),
      ];
   }

   public static function showGlobalNotation($suppliers_id) {
      if (!PluginOrderConfig::getConfig()->canUseSupplierSatisfaction()) {
         return;
      }
      $order = new PluginOrderOrder();
      $rows = [];
      $totals = array_fill_keys(array_keys(self::questions()), 0);
      foreach ((new self())->find(['suppliers_id' => $suppliers_id]) as $survey) {
         if (!$order->can($survey['plugin_order_orders_id'], READ) || $order->fields['suppliers_id'] != $suppliers_id) {
            continue;
         }
         $answers = array_intersect_key($survey, $totals);
         foreach ($answers as $key => $score) {
            $totals[$key] += $score;
         }
         $rows[] = [
            PluginOrderLineTable::escape(Dropdown::getDropdownName('glpi_entities', $order->getEntityID())),
            $order->getLink(), Html::formatNumber(array_sum($answers) / 5).' / 5',
            nl2br(PluginOrderLineTable::escape($survey['comment'])),
         ];
      }
      if ($rows) {
         echo "<h2 class='h5 mt-3'>".self::getTypeName()."</h2>";
         renderTwigTemplate('table.twig', [
            'fields' => [__('Entity'), __('Order name', 'order'), __('Note', 'order'), __('Comment on survey', 'order')],
            'values' => $rows, 'itemtype' => self::class, 'pageSize' => (int)($_SESSION['glpilist_limit'] ?? 15),
         ]);
         echo "<dl class='row'>";
         $scores = self::questions() + ['average' => __('Final supplier note', 'order')];
         $totals['average'] = array_sum($totals) / 5;
         foreach ($scores as $key => $label) {
            echo "<dt class='col-sm-8'>$label</dt><dd class='col-sm-4'>".Html::formatNumber($totals[$key] / count($rows))." / 5</dd>";
         }
         echo "</dl>";
      }
   }

   public function showForm($ID, $options = []) {
      $this->initForm($ID, $options);
      $order = new PluginOrderOrder();
      $order->check($ID > 0 ? $this->fields['plugin_order_orders_id'] : $options['plugin_order_orders_id'], READ);
      $inputs = [];
      foreach (self::questions() as $name => $label) {
         $inputs[$label] = ['name' => $name, 'type' => 'select', 'values' => range(0, 5), 'value' => $this->fields[$name]];
      }
      $inputs[__('Comments')] = [
         'type' => 'textarea', 'name' => 'comment', 'col_lg' => 12, 'value' => PluginOrderLineTable::escape($this->fields['comment']),
      ];
      if ($ID > 0) {
         $inputs[__('Average mark up to 5 (X points / 5)', 'order')] = [
            'content' => Html::formatNumber($this->getTotalNotation($order->getID())).' / 5',
         ];
      }
      PluginOrderLineTable::supplierForm($this, $order, $inputs);
      return true;
   }

   public static function showOrderSupplierSurvey(PluginOrderOrder $order) {
      Session::initNavigateListItems(self::class, __('Order', 'order').' = '.$order->getName());
      $rows = [];
      $survey = new self();
      foreach ($survey->find(['plugin_order_orders_id' => $order->getID()]) as $id => $data) {
         $rows[$id] = [$data['suppliers_id'], $survey->getTotalNotation($order->getID()).' / 5', $data['comment']];
      }
      self::showSuppliers($order,
         [__('Supplier'), __('Note', 'order'), __('Comment on survey', 'order')], $rows);
   }

   public function checkIfSupplierSurveyExists($orders_id) {
      if ($orders_id) {
         return (countElementsInTable(self::getTable(), ['plugin_order_orders_id' => $orders_id]));
      } else {
         return false;
      }
   }


   public static function install(Migration $migration) {
      global $DB;
      //Only avaiable since 1.3.0

      $table = self::getTable();
      if (!$DB->tableExists("glpi_plugin_order_surveysuppliers")) {
         $migration->displayMessage("Installing $table");

         //Installation
         $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_order_surveysuppliers` (
                  `id` int(11) NOT NULL auto_increment,
                  `entities_id` int(11) NOT NULL default '0',
                  `is_recursive` tinyint(1) NOT NULL default '0',
                  `plugin_order_orders_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_orders (id)',
                  `suppliers_id` int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_suppliers (id)',
                  `answer1` int(11) NOT NULL default 0,
                  `answer2` int(11) NOT NULL default 0,
                  `answer3` int(11) NOT NULL default 0,
                  `answer4` int(11) NOT NULL default 0,
                  `answer5` int(11) NOT NULL default 0,
                  `comment` text collate utf8_unicode_ci,
                  PRIMARY KEY  (`id`),
                  KEY `plugin_order_orders_id` (`plugin_order_orders_id`),
                  KEY `entities_id` (`entities_id`),
                  KEY `suppliers_id` (`suppliers_id`)
               ) ENGINE=InnoDB  DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
         $DB->query($query) or die($DB->error());
      } else {
         //upgrade
         $migration->displayMessage("Upgrading $table");

         //1.2.0
         $migration->changeField($table, "ID", "id", "int(11) NOT NULL auto_increment");
         $migration->changeField($table, "FK_order", "plugin_order_orders_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_plugin_order_orders (id)'");
         $migration->changeField($table, "FK_enterprise", "suppliers_id",
                                 "int(11) NOT NULL default '0' COMMENT 'RELATION to glpi_suppliers (id)'");
         $migration->changeField($table, "comment", "comment",
                                 "text collate utf8_unicode_ci");
         $migration->addField($table, "entities_id", "int(11) NOT NULL default '0'");
         $migration->addField($table, "is_recursive", "tinyint(1) NOT NULL default '0'");
         $migration->addKey($table, "plugin_order_orders_id");
         $migration->addKey($table, "suppliers_id");
         $migration->migrationOneTable($table);

         $query = "SELECT `suppliers_id`, `entities_id`,`is_recursive`,`id`
                   FROM `glpi_plugin_order_orders` ";
         foreach ($DB->request($query) as $data) {
            $query = "UPDATE `glpi_plugin_order_surveysuppliers` SET
                        `entities_id` = '{$data["entities_id"]}',
                        `is_recursive` = '{$data["is_recursive"]}'
                      WHERE `plugin_order_orders_id` = '{$data["id"]}' ";
            $DB->query($query) or die($DB->error());
         }
      }
   }


   public static function uninstall() {
      global $DB;

      //Current table name
      $DB->query("DROP TABLE IF EXISTS  `".self::getTable()."`") or die ($DB->error());
   }


   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item instanceof PluginOrderOrder) {
         $config = PluginOrderConfig::getConfig();
         if ($config->canUseSupplierSatisfaction()
             && $item->isDelivered()) {
            return [1 => __("Supplier quality", "order")];
         }
      }
   }


   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item instanceof PluginOrderOrder) {
         $survey = new self();
         self::showOrderSupplierSurvey($item);
         if (!$survey->checkIfSupplierSurveyExists($item->getID())
             && $item->can($item->getID(), UPDATE)) {
            $survey->showForm("", ['plugin_order_orders_id' => $item->getID()]);
         }
      }

      return true;
   }


}
