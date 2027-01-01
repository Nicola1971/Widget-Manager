//<?php
/**
 * WidgetManager
 *
 * Arrange the widgets of the dashboard: order, width and visibility
 *
 * @category    plugin
 * @version     2.0.0
 * @author      Nicola Lambathakis http://www.tattoocms.it/
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @properties &wdgVisibility=Show Arrange button for:;list;All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly;All &ThisRole=Show only to this role:;string;;;(role id) &ThisUser=Show only to this user:;string;;;(username)
 * @internal    @events OnManagerWelcomePrerender,OnManagerWelcomeHome,OnManagerWelcomeRender,OnManagerPageInit
 * @internal    @modx_category Dashboard
 * @internal    @installset base
 * @lastupdate  01/01/2027
 * @documentation Requirements: Evolution CMS 1.4.x, 3.x or 3.5.x and PHP 7.4+
 * @documentation https://github.com/Nicola1971/Widget-Manager/
 * @reportissues https://github.com/Nicola1971/Widget-Manager/issues
 */
// Run the main code
include(MODX_BASE_PATH . 'assets/plugins/widgetmanager/widgetmanager.php');
