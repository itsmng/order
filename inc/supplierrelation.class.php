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

/** Supplier details, reference prices and surveys are edited from their parent tabs. */
abstract class PluginOrderSupplierRelation extends CommonDBChild {

   protected const REMOVE_RIGHT = DELETE;

   public function checkSupplierForm(array $input): void {
      $parent = new static::$itemtype();
      $id = (int)($input[static::$items_id] ?? 0);
      if (!$id || !$parent->can($id, UPDATE) || $parent->isDeleted()
          || (isset($input['update']) && (!$this->getFromDB($input['id'] ?? 0)
              || $this->fields[static::$items_id] != $id))) {
         Html::displayRightError();
      }
   }

   protected static function showSuppliers(CommonDBTM $parent, array $fields, array $rows): void {
      if (!$rows) {
         return;
      }
      $url = static::getFormURL();
      $values = [];
      foreach ($rows as $id => $row) {
         Session::addToNavigateListItems(static::class, $id);
         $name = PluginOrderLineTable::escape(Dropdown::getDropdownName(Supplier::getTable(), array_shift($row)));
         $href = $url.'?id='.$id.'&amp;'.static::$items_id.'='.$parent->getID();
         $values[$id] = array_merge(["<a href='$href'>$name</a>"], array_map([PluginOrderLineTable::class, 'escape'], $row));
      }
      $actions = static::canRemoveFrom($parent)
         ? [static::class.MassiveAction::CLASS_ACTION_SEPARATOR.'removeSupplierRelation' => __('Delete permanently')] : [];
      PluginOrderLineTable::show($parent, static::class.'Details', $fields, $values, static::class, $actions);
   }

   private static function canRemoveFrom(CommonDBTM $parent): bool {
      return static::canCreate() && $parent->can($parent->getID(), static::REMOVE_RIGHT)
         && !$parent->isDeleted() && !$parent->isTemplate();
   }

   public static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      if ($ma->getAction() !== 'removeSupplierRelation') {
         return parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
      }
      $input = $ma->getInput();
      $parent = new static::$itemtype();
      $allowed = $item->getType() === static::class && ($input['item_itemtype'] ?? '') === static::$itemtype
         && $parent->getFromDB((int)($input['item_items_id'] ?? 0)) && static::canRemoveFrom($parent);
      foreach ($ids as $id) {
         if (!$allowed || !$item->getFromDB($id) || $item->fields[static::$items_id] != $parent->getID()) {
            $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
            continue;
         }
         $ok = $item->removeFromParent($parent);
         $ma->itemDone(static::class, $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
      }
   }

   protected function removeFromParent(CommonDBTM $parent): bool {
      return $this->delete(['id' => $this->getID()]);
   }
}
