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
$links = [];
foreach ([
   PluginOrderOrder::class => ['fa-shopping-cart', __('Orders', 'order')],
   PluginOrderReference::class => ['fa-boxes', __('Products references', 'order')],
   PluginOrderBill::class => ['fa-file-invoice', __('Bills', 'order')],
] as $type => $entry) {
   if ($type::canView()) {
      $links[$type::getSearchURL()] = $entry;
   }
}
if (!$links) {
   Html::displayRightError();
}
if (count($links) === 1) {
   Html::redirect(array_key_first($links));
}
Html::header(__('Orders management', 'order'), $_SERVER['PHP_SELF'], 'management', 'PluginOrderMenu');
echo "<h2 class='h5'>".__('Orders management', 'order')."</h2><div class='list-group'>";
foreach ($links as $url => [$icon, $label]) {
   echo "<a class='list-group-item list-group-item-action' href='$url'><i class='fas $icon me-2' aria-hidden='true'></i>$label</a>";
}
echo "</div>";
Html::footer();
