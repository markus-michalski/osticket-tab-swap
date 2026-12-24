<?php

/**
 * Tab Swap Plugin for osTicket
 *
 * Swaps the order of Reply and Internal Note tabs in ticket view,
 * making Internal Note the default active tab.
 *
 * @author Markus Michalski
 * @license GPL-2.0-or-later
 */

return array(
    'id' =>             'net.markus-michalski:tab-swap',
    'version' =>        '3.0.0',
    'name' =>           'Tab Swap',
    'author' =>         'Markus Michalski',
    'description' =>    'Swaps Reply and Internal Note tabs in ticket view, making Internal Note the default active tab',
    'url' =>            'https://github.com/markus-michalski/osticket-tab-swap',
    'plugin' =>         'class.TabSwapPlugin.php:TabSwapPlugin'
);
