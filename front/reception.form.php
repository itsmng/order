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

include ("../../../inc/includes.php");

Session::checkCentralAccess();
$reception = new PluginOrderReception();
if (isset($_POST['update']) || isset($_POST['delete'])) {
   $line = new PluginOrderOrder_Item();
   $order = new PluginOrderOrder();
   if (!$line->getFromDB((int)($_POST['id'] ?? 0))
       || !$order->can($line->fields['plugin_order_orders_id'], READ)
       || !PluginOrderReception::canReceive($order) || !$line->fields['states_id']) {
      Html::displayRightError();
   }
   if (isset($_POST['update'], $_POST['plugin_order_bills_id']) && PluginOrderBill::canAssign($order)
       && (int)$_POST['plugin_order_bills_id'] !== (int)$line->fields['plugin_order_bills_id']
       && !PluginOrderBill::assign($order, $line, (int)$_POST['plugin_order_bills_id'], (int)$line->fields['plugin_order_billstates_id'])) {
      Html::displayRightError();
   }
   if (PluginOrderReception::saveDelivery($line, isset($_POST['delete']) ? [] : $_POST, false)) {
      PluginOrderReception::updateDelivryStatus($order->getID());
   }
   Html::redirect($order->getLinkURL());
}

Html::header(__("Orders management", "order"), '', "management", "PluginOrderMenu", "reception");
$reception->showForm((int)($_GET['id'] ?? 0));
Html::footer();
