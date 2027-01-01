<?php
/**
 * WidgetManager plugin
 * Arrange the widgets of the dashboard: order, width and visibility
 * version    2.0.0
 * Events: OnManagerWelcomePrerender, OnManagerWelcomeHome, OnManagerWelcomeRender, OnManagerPageInit
 * Compatible with Evolution CMS 1.4.x, 3.x, 3.5.x - PHP 7.4 / 8.x
 *
 * The layout is saved in the system settings (widgetmanager_layout, json), the same for all the users:
 *   order    keys of the widgets
 *   widgets  key => cols (12, 9, 8, 6, 4, 3), show (admin, none). What is missing is as the widget was made
 *   plugins  plugin => keys of its widgets: a plugin with all its widgets hidden is not executed
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true || !isset($modx)) {
    die();
}

require_once __DIR__ . '/functions.php';

$wmAllowed = widgetmanager_allowed($modx, get_defined_vars());
$wmEdit = isset($_GET['wm']) && $_GET['wm'] === 'edit' && $wmAllowed;

switch ($modx->event->name) {
    case 'OnManagerPageInit':
        if (isset($_POST['wm_action'])) {
            widgetmanager_save($modx, $wmAllowed);
        }
        break;

    case 'OnManagerWelcomePrerender':
        // first of the list, whatever the order of the plugins: the other ones are executed by widgetmanager_render()
        if (isset($modx->pluginEvent['OnManagerWelcomeHome']) && is_array($modx->pluginEvent['OnManagerWelcomeHome'])) {
            $own = $modx->event->activePlugin;
            $modx->pluginEvent['OnManagerWelcomeHome'] = array_merge(array($own), array_values(array_diff($modx->pluginEvent['OnManagerWelcomeHome'], array($own))));
        }
        // the event at the end of the page: when other plugins use it this one is there too, see below
        $own = $modx->event->activePlugin;
        if (!empty($modx->pluginEvent['OnManagerWelcomeRender']) && !in_array($own, $modx->pluginEvent['OnManagerWelcomeRender'], true)) {
            $modx->pluginEvent['OnManagerWelcomeRender'][] = $own;
        }
        // never empty: Evo 1.4 stops with an error when the plugins of this event return nothing
        $modx->event->output($wmAllowed ? widgetmanager_toolbar($modx, $wmEdit) : '<!-- WidgetManager -->');
        break;

    case 'OnManagerWelcomeRender':
        // never empty: with PHP 8 Evo 1.4 stops with an error when the plugins of this event return nothing
        $modx->event->output('<!-- WidgetManager -->');
        break;

    case 'OnManagerWelcomeHome':
        widgetmanager_render($modx, isset($widgets) && is_array($widgets) ? $widgets : array(), widgetmanager_old_properties(get_defined_vars()), $wmEdit);
        break;
}
