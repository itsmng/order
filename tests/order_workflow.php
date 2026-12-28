<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Run from a disposable ITSM-NG installation with Order installed and activated:
// ITSM_ORDER_TEST_DB=database_name php plugins/order/tests/order_workflow.php
if (PHP_SAPI !== 'cli' || !getenv('ITSM_ORDER_TEST_DB')) {
   exit(1);
}
chdir(dirname(__DIR__, 3));
require 'inc/includes.php';

function checkOrderResult(bool $condition, string $message): void {
   if (!$condition) {
      throw new RuntimeException($message);
   }
}

function fixtureRow(string $type, array $fields): int {
   global $DB;
   checkOrderResult($DB->insert($type::getTable(), $fields), "Cannot insert $type");
   return $DB->insertId();
}

function checkTemplateNumbers(): void {
   global $CFG_GLPI;

   $template = new PluginOrderOrder();
   $id = $template->add(Toolbox::sanitize([
      'is_template' => 1, 'template_name' => 'Numbered orders', 'name' => 'Order',
      'num_order' => '<C#####>', 'entities_id' => 0,
   ]));
   checkOrderResult($id && $template->getFromDB($id), 'Cannot create order template');
   $mask = $template->fields['num_order'];
   checkOrderResult($mask === '&lt;C#####&gt;', 'Saving a template must preserve its mask');

   ob_start();
   (new PluginOrderOrder())->showForm($id, ['withtemplate' => 2]);
   $html = ob_get_clean();
   $dom = new DOMDocument();
   $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
   $post = [];
   foreach ($dom->getElementsByTagName('input') as $node) {
      if ($node->getAttribute('type') === 'hidden' || $node->getAttribute('name') === 'num_order') {
         $post[$node->getAttribute('name')] = $node->getAttribute('value');
      }
   }
   checkOrderResult(($post['num_order'] ?? '') === 'C00001', 'Expected the next order number in the form');
   $post = Toolbox::sanitize($post);
   $checkNumber = static function ($orderId, string $expected): void {
      $order = new PluginOrderOrder();
      checkOrderResult($orderId && $order->getFromDB($orderId) && !$order->isTemplate()
         && $order->fields['num_order'] === $expected, "Expected order number $expected");
   };

   // Two users opened the same template before either order was saved.
   $checkNumber((new PluginOrderOrder())->add($post), 'C00001');
   $checkNumber((new PluginOrderOrder())->add($post), 'C00002');
   $checkNumber((new PluginOrderOrder())->add(['num_order' => 'MANUAL'] + $post), 'MANUAL');
   $checkNumber($template->clone(), 'C00003');
   $checkNumber((new PluginOrderOrder())->add(['id' => $id, 'num_order' => $mask]), 'C00004');
   checkOrderResult($template->getFromDB($id) && $template->fields['num_order'] === $mask,
      'The original template mask changed');

   $byEntity = $CFG_GLPI['use_autoname_by_entity'];
   $CFG_GLPI['use_autoname_by_entity'] = 1;
   $entity = (new Entity())->add(['name' => 'Order numbering', 'entities_id' => 0]);
   checkOrderResult($entity > 0, 'Cannot create entity for order numbering');
   $checkNumber($template->clone(['entities_id' => $entity]), 'C00001');
   $CFG_GLPI['use_autoname_by_entity'] = 0;
   $checkNumber($template->clone(['entities_id' => $entity]), 'C00005');
   $CFG_GLPI['use_autoname_by_entity'] = $byEntity;

   $literal = fixtureRow(PluginOrderOrder::class, ['is_template' => 1, 'num_order' => 'LITERAL']);
   $checkNumber((new PluginOrderOrder())->add(['id' => $literal]), 'LITERAL');
   $ordinary = fixtureRow(PluginOrderOrder::class, ['num_order' => $mask]);
   $checkNumber((new PluginOrderOrder())->add(['id' => $ordinary]), $mask);
}

// Exercise the core's selection, specialization and processing stages. Only forward
// the hidden fields supplied by the dialog, just as a form submission would.
function orderAction(int $parentId, string $handler, string $action, array $ids, array $values,
                     string $parent = PluginOrderOrder::class): array {
   $type = $handler === PluginOrderBill::class ? PluginOrderOrder_Item::class : $handler;
   $name = $handler.MassiveAction::CLASS_ACTION_SEPARATOR.$action;
   $selection = new MassiveAction([
      'specific_actions' => [$name => $action],
      'item_itemtype' => $parent,
      'item_items_id' => $parentId,
      'item' => [$type => array_fill_keys($ids, 1)],
   ], [], 'initial');
   $dialog = new MassiveAction(['action' => $name] + $selection->getInput(), [], 'specialize');
   ob_start();
   $dialog->showSubForm();
   $html = ob_get_clean();
   $dom = new DOMDocument();
   $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
   $fields = [];
   foreach ($dom->getElementsByTagName('input') as $node) {
      if ($node->getAttribute('type') === 'hidden') {
         $fields[] = urlencode($node->getAttribute('name')).'='.urlencode($node->getAttribute('value'));
      }
   }
   parse_str(implode('&', $fields), $post);
   return (new MassiveAction($values + $post, [], 'process'))->process();
}

checkOrderResult($DB->dbdefault === getenv('ITSM_ORDER_TEST_DB'), 'Wrong test database');
$auth = new Auth();
checkOrderResult($auth->user->getFromDB(2), 'Missing default test administrator');
$auth->auth_succeded = true;
Session::init($auth);
Session::changeProfile(4);
Session::changeActiveEntities(0, true);
$_SESSION['_glpi_csrf_token'] = Session::getNewCSRFToken();
$CFG_GLPI['use_notifications'] = false;

$DB->beginTransaction();
try {
   checkTemplateNumbers();
   $config = PluginOrderConfig::getConfig();
   $config->fields['generate_assets'] = PluginOrderConfig::CONFIG_ASK;
   $order = new PluginOrderOrder();
   $id = fixtureRow(PluginOrderOrder::class, [
      'name' => 'Test delivery', 'plugin_order_orderstates_id' => $config->getDraftState(),
   ]);
   $other = fixtureRow(PluginOrderOrder::class, [
      'name' => 'Other order', 'plugin_order_orderstates_id' => $config->getApprovedState(),
   ]);
   $reference = fixtureRow(PluginOrderReference::class, ['name' => 'PC', 'itemtype' => Computer::class]);
   $software = fixtureRow(PluginOrderReference::class, ['name' => 'License', 'itemtype' => SoftwareLicense::class]);
   $supplier = fixtureRow(Supplier::class, ['name' => 'Supplier']);
   foreach ([PluginOrderOrder_Supplier::class, PluginOrderSurveySupplier::class, PluginOrderReference_Supplier::class] as $relation) {
      [$current, $outside] = $relation::$itemtype === PluginOrderReference::class ? [$reference, $software] : [$id, $other];
      $selected = fixtureRow($relation, [$relation::$items_id => $current, 'suppliers_id' => $supplier]);
      $unrelated = fixtureRow($relation, [$relation::$items_id => $outside, 'suppliers_id' => $supplier]);
      $savedRights = $_SESSION['glpiactiveprofile'][$relation::$rightname];
      $_SESSION['glpiactiveprofile'][$relation::$rightname] = READ;
      $denied = orderAction($current, $relation, 'removeSupplierRelation', [$selected], [], $relation::$itemtype);
      checkOrderResult($denied['noright'] === 1, "Read-only supplier deletion for $relation");
      $_SESSION['glpiactiveprofile'][$relation::$rightname] = $savedRights;
      $remove = orderAction($current, $relation, 'removeSupplierRelation', [$selected, $unrelated], [], $relation::$itemtype);
      $child = new $relation();
      checkOrderResult($remove['ok'] === 1 && $remove['noright'] === 1
         && !$child->getFromDB($selected) && $child->getFromDB($unrelated), "Incorrect supplier deletion for $relation");
   }
   $free = fixtureRow(PluginOrderReferenceFree::class, [
      'name' => 'Service', 'plugin_order_orders_id' => $id, 'itemtype' => PluginOrderReferenceFree::class,
   ]);
   $line = static function ($orderId, $ref, $type) {
      return fixtureRow(PluginOrderOrder_Item::class, [
         'plugin_order_orders_id' => $orderId, 'plugin_order_references_id' => $ref,
         'itemtype' => $type, 'states_id' => 0, 'price_taxfree' => 30,
      ]);
   };
   $pc = $line($id, $reference, Computer::class);
   $service = $line($id, $free, PluginOrderReferenceFree::class);
   $first = $line($id, $software, SoftwareLicense::class);
   $second = $line($id, $software, SoftwareLicense::class);
   $foreign = $line($other, $reference, Computer::class);
   $order->getFromDB($id);
   checkOrderResult(!PluginOrderReception::canReceive($order), 'Draft orders cannot receive items');
   $duplicate = $line($id, $reference, Computer::class);
   $edit = orderAction($id, PluginOrderOrder_Item::class, 'editLines', [$first, $foreign], [
      'price_taxfree' => '122.50', 'discount' => '10',
   ]);
   $lines = PluginOrderLineTable::lines($order);
   checkOrderResult($edit['ok'] === 1 && $edit['noright'] === 1
      && $lines[$first]['price_discounted'] == 110.25 && $lines[$second]['price_discounted'] == 110.25,
      'Bulk edit must update the selected software lot');
   $remove = orderAction($id, PluginOrderOrder_Item::class, 'removeLines', [$duplicate, $foreign], []);
   checkOrderResult($remove['ok'] === 1 && $remove['noright'] === 1
      && count(PluginOrderLineTable::lines($order)) === 4, 'Wrong order lines removed');

   checkOrderResult($order->updateOrderStatus($id, $config->getApprovedState()), 'Approval failed');
   $order->getFromDB($id);
   $rights = &$_SESSION['glpiactiveprofile']['plugin_order_order'];
   $saved = $rights;
   $rights &= ~PluginOrderOrder::RIGHT_DELIVERY;
   checkOrderResult(!PluginOrderReception::canReceive($order), 'Delivery right required');
   $rights = $saved;

   $receive = static function ($ids) use ($id) {
      return orderAction($id, PluginOrderReception::class, 'reception', $ids, [
         'delivery_date' => '2026-01-15', 'delivery_number' => 'Receipt 800',
      ]);
   };
   $result = $receive([$pc, $service, $foreign]);
   checkOrderResult($result['ok'] === 2 && $result['noright'] === 1, 'Wrong delivery selection');
   $order->getFromDB($id);
   $lines = PluginOrderLineTable::lines($order);
   checkOrderResult($order->isPartiallyDelivered() && !$lines[$first]['states_id']
      && $lines[$service]['reference']['name'] === 'Service' && $lines[$pc]['delivery_number'] === 'Receipt 800',
      'Partial delivery lost its reference, selection or receipt');
   checkOrderResult($receive([$pc])['ko'] === 1, 'Duplicate delivery accepted');
   $receive([$first]);
   $order->getFromDB($id);
   checkOrderResult($order->isDelivered() && PluginOrderLineTable::lines($order)[$second]['states_id'],
      'Incomplete software lot');
   $detail = new PluginOrderOrder_Item();
   foreach ([$pc, $first, $service] as $lineId) {
      $detail->getFromDB($lineId);
      checkOrderResult(PluginOrderReception::saveDelivery($detail, [], false), 'Cannot reverse delivery');
      PluginOrderReception::updateDelivryStatus($id);
   }
   $order->getFromDB($id);
   checkOrderResult($order->isApproved() && !$order->fields['deliverydate'], 'Last reversal must restore approval');

   $bill = fixtureRow(PluginOrderBill::class, ['number' => 'Test A', 'plugin_order_orders_id' => $id]);
   $otherBill = fixtureRow(PluginOrderBill::class, ['number' => 'Test B', 'plugin_order_orders_id' => $other]);
   $choices = PluginOrderBill::selector($order)['values'];
   checkOrderResult(isset($choices[$bill]) && !isset($choices[$otherBill]), 'Invoice choices must belong to this order');
   $assign = static function ($ids, $billId, $state) use ($id) {
      return orderAction($id, PluginOrderBill::class, 'assignBill', $ids, [
         'plugin_order_bills_id' => $billId, 'plugin_order_billstates_id' => $state,
      ]);
   };
   checkOrderResult($assign([$pc], $otherBill, PluginOrderBillState::PAID)['ko'] === 1, 'Foreign invoice accepted');
   $result = $assign([$pc, $service, $first, $second, $foreign], $bill, PluginOrderBillState::PAID);
   $order->getFromDB($id);
   checkOrderResult($result['ok'] === 4 && $result['noright'] === 1
      && $order->fields['plugin_order_billstates_id'] == PluginOrderBillState::PAID, 'Payment did not propagate');
   $pending = fixtureRow(PluginOrderBillState::class, ['name' => 'Awaiting payment']);
   $assign([$service], $bill, $pending);
   $order->getFromDB($id);
   checkOrderResult($order->fields['plugin_order_billstates_id'] == PluginOrderBillState::NOTPAID,
      'A nonzero unpaid status cannot count as paid');
   checkOrderResult($detail->getFromDB($foreign), 'Foreign order line removed');
   checkOrderResult(!$detail->fields['states_id'] && !$detail->fields['plugin_order_bills_id'], 'Another order changed');
   echo "Order workflow passed\n";
} finally {
   $DB->rollBack();
}
