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

/** Shared table and field rendering for Order tabs. */
final class PluginOrderLineTable {

   public static function escape($text): string {
      return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
   }

   public static function typeName(string $type): string {
      return is_subclass_of($type, CommonGLPI::class) ? $type::getTypeName() : self::escape($type);
   }

   /** Free references have their own ID sequence and may overlap with the catalog. */
   public static function lines(PluginOrderOrder $order, array $criteria = []): array {
      global $DB;

      $lines = $references = [];
      foreach ($DB->request([
         'FROM' => PluginOrderOrder_Item::getTable(),
         'WHERE' => ['plugin_order_orders_id' => $order->getID()] + $criteria,
         'ORDERBY' => ['plugin_order_references_id', 'id'],
      ]) as $line) {
         $class = $line['itemtype'] === PluginOrderReferenceFree::class
            ? PluginOrderReferenceFree::class : PluginOrderReference::class;
         $references[$class][$line['plugin_order_references_id']] = [];
         $lines[$line['id']] = $line + ['reference_class' => $class];
      }
      foreach ($references as $class => $ids) {
         foreach ($DB->request($class::getTable(), ['id' => array_keys($ids)]) as $ref) {
            $references[$class][$ref['id']] = $ref;
         }
      }
      foreach ($lines as $id => $line) {
         $lines[$id]['reference'] = $references[$line['reference_class']][$line['plugin_order_references_id']];
      }
      return $lines;
   }

   public static function groupLicenses(array $lines): array {
      $lots = $rows = [];
      foreach ($lines as $id => $line) {
         if ($line['itemtype'] === SoftwareLicense::class) {
            $key = implode(':', [$line['plugin_order_references_id'], $line['price_taxfree'], $line['discount'], $line['states_id']]);
            if (isset($lots[$key])) {
               $rows[$lots[$key]]['quantity']++;
               continue;
            }
            $lots[$key] = $id;
         }
         $rows[$id] = $line + ['quantity' => 1];
      }
      return $rows;
   }

   public static function reference(array $line): string {
      $ref = $line['reference'];
      if (!$ref) {
         return Dropdown::EMPTY_VALUE;
      }
      $name = self::escape($ref['name']);
      if ($line['reference_class'] === PluginOrderReference::class && PluginOrderReference::canView()) {
         return '<a href="'.PluginOrderReference::getFormURL().'?id='.(int)$ref['id'].'">'.$name.'</a>';
      }
      return $name;
   }

   public static function specifications(array $line): array {
      $ref = $line['reference'];
      $itemtype = $line['itemtype'];
      $row = [];
      foreach (['Type' => 'types_id', 'Model' => 'models_id'] as $suffix => $field) {
         $row[] = !empty($ref[$field]) && class_exists($itemtype.$suffix)
            ? PluginOrderLineTable::escape(Dropdown::getDropdownName(getTableForItemType($itemtype.$suffix), $ref[$field])) : '';
      }
      return $row;
   }

   /** Keep line IDs as selection values even after sorting, paging or grouping. */
   public static function show(CommonDBTM $parent, string $table, array $fields, array $rows,
                               string $itemtype = '', array $actions = [], array $extra = []): void {
      $id = $table.'_'.$parent->getID();
      $vars = [
         'id' => $id,
         'itemtype' => $table,
         'fields' => $fields,
         'values' => array_values($rows),
         'pageSize' => (int)($_SESSION['glpilist_limit'] ?? 15),
      ];
      if ($actions && $rows) {
         Html::showMassiveActions([
            'container' => $id,
            'item' => $parent,
            'is_deleted' => 0,
            'display_arrow' => false,
            'specific_actions' => $actions,
            'extraparams' => $extra,
         ]);
         // The core loads the picker and its action fields in separate AJAX requests.
         echo Html::scriptBlock(<<<JS
            $('#massiveactioncontent$id').addClass('order-actions').on('dialogopen', function () {
               const dialog = $(this);
               dialog.dialog('option', {
                  height: 'auto',
                  width: Math.min(800, window.innerWidth - 32),
                  maxHeight: window.innerHeight - 32
               });
               const observer = new ResizeObserver(() => {
                  dialog.dialog('option', 'position', {my: 'center', at: 'center', of: window});
               });
               observer.observe(this);
               dialog.one('dialogclose', () => observer.disconnect());
            });
         JS);
         foreach ($rows as $lineId => $row) {
            $vars['massive_action'][] = "item[$itemtype][$lineId]";
         }
      }
      renderTwigTemplate('table.twig', $vars);
   }

   /** Use the core field renderer without nesting another form in the action dialog. */
   public static function fields(array $inputs): void {
      echo "<div class='row gx-3 gy-2 mb-2'>";
      foreach ($inputs as $title => $input) {
         $input += ['col_lg' => 6];
         if (($input['type'] ?? '') === 'select') {
            expandSelect($input);
         }
         renderTwigTemplate('macros/wrappedInput.twig', compact('title', 'input'));
      }
      echo "</div>";
   }

   public static function supplierForm(CommonDBChild $child, PluginOrderOrder $order, array $inputs): void {
      $supplier = $child->isNewItem() ? $order->fields['suppliers_id'] : $child->fields['suppliers_id'];
      $hidden = [
         'plugin_order_orders_id' => $order->getID(), 'entities_id' => $order->getEntityID(),
         'is_recursive' => $order->isRecursive(), 'suppliers_id' => $supplier,
      ];
      $inputs = [__('Supplier') => ['content' => self::escape(Dropdown::getDropdownName(Supplier::getTable(), $supplier))]] + $inputs;
      foreach ($hidden as $name => $value) {
         $inputs[] = ['type' => 'hidden', 'name' => $name, 'value' => $value];
      }
      $new = $child->isNewItem();
      renderTwigForm([
         'action' => $child::getFormURL(),
         'content' => [$child::getTypeName() => ['visible' => true, 'inputs' => $inputs]],
         'buttons' => [$order->can($order->getID(), UPDATE) ? [
            'name' => $new ? 'add' : 'update', 'class' => 'btn btn-secondary',
            'value' => $new ? __('Add') : _x('button', 'Save'),
         ] : []],
      ], '', ['id' => $child->getID()]);
   }

   public static function orderForAction(MassiveAction $ma, int $right = READ): ?PluginOrderOrder {
      $input = $ma->getInput();
      $order = new PluginOrderOrder();
      $id = (int)($input['item_items_id'] ?? 0);
      if (($input['item_itemtype'] ?? '') !== PluginOrderOrder::class || $id <= 0
          || !$order->can($id, $right) || $order->isDeleted() || $order->isTemplate()) {
         return null;
      }
      return $order;
   }
}
