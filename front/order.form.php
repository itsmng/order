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

if (!isset ($_GET["id"])) {
   $_GET["id"] = "";
}
if (!isset ($_GET["withtemplate"])) {
   $_GET["withtemplate"] = "";
}

$pluginOrderOrder          = new PluginOrderOrder();
$config                    = new PluginOrderConfig();
$pluginOrderOrder_Item     = new PluginOrderOrder_Item();

if (isset($_POST['add_item']) || isset($_POST['add_itemfree'])) {
   $pluginOrderOrder->check($_POST['plugin_order_orders_id'], UPDATE);
   if (!$pluginOrderOrder->canUpdateOrder() || $pluginOrderOrder->isDeleted()
       || (isset($_POST['add_itemfree']) && !$config->useFreeReference())) {
      Html::displayRightError();
   }
   if (!filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
       || (isset($_POST['add_itemfree']) && trim($_POST['name'] ?? '') === '')
       || !is_numeric($_POST['price'] ?? '') || $_POST['price'] < 0
       || !is_numeric($_POST['discount'] ?? '')) {
      Session::addMessageAfterRedirect(__('Invalid value', 'order'), false, ERROR);
      Html::back();
   }
   if ($_POST['discount'] < 0 || $_POST['discount'] > 100) {
      Session::addMessageAfterRedirect(__("The discount pourcentage must be between 0 and 100", "order"), false, ERROR);
      Html::back();
   }
   if ($config->isAnalyticNatureDisplayed() && $config->isAnalyticNatureMandatory()
       && empty($_POST['plugin_order_analyticnatures_id'])) {
      Session::addMessageAfterRedirect(__("An analytic nature is mandatory !", "order"), false, ERROR);
      Html::back();
   }

   $orderId = $pluginOrderOrder->getID();
   $entity = $pluginOrderOrder->getEntityID();
   $type = $_POST['itemtype'] ?? '';
   if (isset($_POST['add_item'])) {
      $catalog = PluginOrderOrder_Item::catalog($pluginOrderOrder, $type);
      $referenceId = (int)($_POST['plugin_order_references_id'] ?? 0);
      if (!isset($catalog[$referenceId])) {
         Session::addMessageAfterRedirect(__('No item selected', 'order'), false, ERROR);
         Html::back();
      }
   } else {
      $saveReference = !empty($_POST['addreference']) && PluginOrderReference::canCreate();
      if (!$saveReference) {
         $type = PluginOrderReferenceFree::class;
      }
      $reference = $saveReference ? new PluginOrderReference() : new PluginOrderReferenceFree();
      $referenceId = $reference->add([
         'entities_id' => $entity, 'manufacturers_id' => $_POST['manufacturers_id'] ?? 0,
         'name' => $_POST['name'], 'itemtype' => $type,
      ] + ($saveReference ? ['types_id' => $_POST['types_id'] ?? 0] : ['plugin_order_orders_id' => $orderId]));
      if (!$referenceId) {
         Html::back();
      }
      if ($saveReference) {
         (new PluginOrderReference_Supplier())->add([
            'entities_id' => $entity, 'plugin_order_references_id' => $referenceId,
            'suppliers_id' => $pluginOrderOrder->fields['suppliers_id'],
            'price_taxfree' => $_POST['price'], 'reference_code' => $_POST['reference_code'] ?? '',
         ]);
      }
   }

   $table = $type === PluginOrderReferenceFree::class ? PluginOrderReferenceFree::getTable() : PluginOrderReference::getTable();
   if ($pluginOrderOrder_Item->addDetails($referenceId, $type, $orderId, $_POST['quantity'],
         $_POST['price'], $_POST['discount'], $_POST['plugin_order_ordertaxes_id'] ?? 0,
         $_POST['plugin_order_analyticnatures_id'] ?? 0)) {
      $description = __('Add reference', 'order').' '.Dropdown::getDropdownName($table, $referenceId)
         .' ('.__('Quantity', 'order').' : '.$_POST['quantity'].' '.__('Discount (%)', 'order').' : '.$_POST['discount'].')';
      $pluginOrderOrder->addHistory(PluginOrderOrder::class, '', $description, $orderId);
   }
   Html::back();
}

/* add order */
if (isset ($_POST["add"])) {
   $pluginOrderOrder->check(-1, CREATE, $_POST);

   /* FORCE Status */
   $_POST['plugin_order_orderstates_id'] = $config->getDraftState();

   $newID = $pluginOrderOrder->add($_POST);
   if (!$newID) {
      Html::back();
   }

   $url = Toolbox::getItemTypeFormURL('PluginOrderOrder')."?id=$newID";
   if (isset($_REQUEST['is_template'])) {
      $url .= "&withtemplate=1";
   }
   Html::redirect($url);

} else if (isset($_POST["delete"])) {
   /* delete order */
   $pluginOrderOrder->check($_POST['id'], DELETE);
   $pluginOrderOrder->delete($_POST);
   $pluginOrderOrder->redirectToList();

} else if (isset($_POST["restore"])) {
   /* restore order */
   $pluginOrderOrder->check($_POST['id'], DELETE);
   $pluginOrderOrder->restore($_POST);
   $pluginOrderOrder->redirectToList();

} else if (isset($_REQUEST["purge"])) {
   /* purge order */
   if (isset($_POST['id'])) {
      $id = $_POST['id'];
   } else {
      $id = $_GET['id'];
   }
   $pluginOrderOrder->check($id, PURGE);
   $pluginOrderOrder->delete(['id' => $id], 1);
   $pluginOrderOrder->redirectToList();

} else if (isset($_POST["update"])) {
   /* update order */
   $pluginOrderOrder->check($_POST['id'], UPDATE);
   if (!$pluginOrderOrder->canUpdateOrder() || $pluginOrderOrder->isDeleted()) {
      Html::displayRightError();
   }
   unset($_POST['plugin_order_orderstates_id']);
   $pluginOrderOrder->update($_POST);
   Html::back();

} else if (isset($_POST['validate']) || isset($_POST['waiting_for_approval'])
           || isset($_POST['cancel_waiting_for_approval']) || isset($_POST['cancel_order'])
           || isset($_POST['undovalidation'])) {
   $id = (int)($_POST['id'] ?? 0);
   $pluginOrderOrder->check($id, READ);
   if ($pluginOrderOrder->isDeleted() || $pluginOrderOrder->isTemplate()
       || !$pluginOrderOrder->checkIfDetailExists($id)) {
      Html::displayRightError();
   }
   if (isset($_POST['validate']) && $pluginOrderOrder->canValidateOrder()) {
      $status = $config->getApprovedState();
      $message = __("Order is validated", "order");
   } else if (isset($_POST['waiting_for_approval']) && $pluginOrderOrder->canDoValidationRequest()) {
      $status = $config->getWaitingForApprovalState();
      $message = __("Order validation successfully requested", "order");
   } else if (isset($_POST['cancel_waiting_for_approval']) && $pluginOrderOrder->canCancelValidationRequest()) {
      $status = $config->getDraftState();
      $message = __("Validation query is now canceled", "order");
   } else if (isset($_POST['cancel_order']) && $pluginOrderOrder->canCancelOrder()) {
      $status = $config->getCanceledState();
      $message = __("Order canceled", "order");
   } else if (isset($_POST['undovalidation']) && $pluginOrderOrder->canUndoValidation()) {
      $status = $config->getDraftState();
      $message = __("Order currently edited", "order");
   } else {
      Html::displayRightError();
   }
   if ($pluginOrderOrder->updateOrderStatus($id, $status, $_POST['comment'] ?? '')) {
      if ($status == $config->getApprovedState()) {
         PluginOrderReception::updateDelivryStatus($id);
      } else if ($status == $config->getCanceledState()) {
         $pluginOrderOrder->deleteAllLinkWithItem($id);
      }
      Session::addMessageAfterRedirect($message);
   }
   Html::back();

} else if (isset($_POST['unlink_order'])) {
   $pluginOrderOrder->check($_POST['id'], UPDATE);
   $pluginOrderOrder->unlinkBudget($_POST['id']);
   Html::back();

} else {
   $pluginOrderOrder->checkGlobal(READ);

   Html::header(
      __("Orders", "order"),
      $_SERVER['PHP_SELF'],
      "management",
      "PluginOrderMenu",
      "order"
   );

   if ($_GET['id'] == "") {
      $pluginOrderOrder->showForm(-1, ['withtemplate' => $_GET["withtemplate"]]);
   } else {
      $pluginOrderOrder->display($_GET);
   }
   Html::footer();
}
