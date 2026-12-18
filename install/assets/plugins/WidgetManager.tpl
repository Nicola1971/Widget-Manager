//<?php
/**
 * WidgetManager
 *
 * Evolution Dashboard Widget Manager
 *
 * @author    Nicola Lambathakis
 * @category    plugin
 * @version    v 1.4.2
 * @license    http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnManagerWelcomeHome,OnManagerWelcomeRender
 * @internal    @installset base
 * @internal    @modx_category Dashboard
 * @internal    @properties &welcome_showhide=Show Welcome Widget:;menu;show,hide,AdminOnly;show  &welcome_sizex=Welcome width:;list;12,6,4,3;6 &welcome_menuindex=Welcome sort order:;text;1  &onlineinfo_showhide=Show Online Info widget:;menu;show,hide,AdminOnly;show &onlineinfo_sizex=Online Info width:;list;12,6,4,3;6 &onlineinfo_menuindex=Online Info sort order:;text;2 &recentinfo_showhide=Show Recent resource Widget:;menu;show,hide,AdminOnly;show &recentinfo_sizex=Recent resource width:;list;12,6,4,3;12 &recentinfo_menuindex=Recent resource sort order:;text;3 &news_showhide=Show News Widget:;menu;show,hide,AdminOnly;show &news_sizex=News width:;list;12,6,4,3;6 &news_menuindex=News sort order:;text;4 &security_showhide=Show SecurityNews/Extras(3.5.x) Widget:;menu;show,hide,AdminOnly;show &security_sizex=SecurityNews/Extras(3.5.x) width:;list;12,6,4,3;6 &security_menuindex=SecurityNews/Extras(3.5.x) order:;text;5 &config_showhide=Show Configuration Button:;menu;show,hide;show
*/

// get language
global $_lang;
// get plugin id
$result = $modx->db->select('id', $modx->getFullTableName("site_plugins"), "name='{$modx->event->activePlugin}' AND disabled=0");
$pluginid = $modx->db->getValue($result);

//config button placeholder
$button_pl_config = '';
//Show Configuration Button
$config_showhide = isset($config_showhide) ? $config_showhide : 'show';
if ($modx->hasPermission('edit_plugin') && $config_showhide == 'show') {
	$button_pl_config = '
    <p class="text-muted pull-right">
    <a class="btn btn-sm btn-secondary" data-toggle="tooltip" href="javascript:;" title="' . $_lang["settings_config"] . '" class="text-muted pull-right" onclick="parent.modx.popup({url:\''. MODX_MANAGER_URL.'?a=102&id='.$pluginid.'&tab=1\',title1:\'' . $_lang["settings_config"] . '\',icon:\'fa-cog\',iframe:\'iframe\',selector2:\'#tabConfig\',position:\'center center\',width:\'80%\',height:\'80%\',hide:0,hover:0,overlay:1,overlayclose:1})" ><i class="fa fa-cog"></i> ' . $_lang["settings_config"] . '</a>
    </p>
  </div>
';
}
$modx->setPlaceholder('button_pl_config', $button_pl_config);

// widget key => properties prefix
$map = [
	'welcome'    => 'welcome',
	'onlineinfo' => 'onlineinfo',
	'recentinfo' => 'recentinfo',
	'news'       => 'news',
	'security'   => 'security', // Evo 1.4 / 3.x
	'extras'     => 'security', // Evo 3.5+: replaces Security News
];
$isAdmin = ((int)($_SESSION['mgrRole'] ?? 0) === 1);
$widgets = (isset($widgets) && is_array($widgets)) ? $widgets : [];

foreach ($map as $key => $prefix) {
	// skip widgets that don't exist in this Evo version (avoids empty widgets)
	if (!isset($widgets[$key])) {
		continue;
	}
	$showhide  = ${$prefix . '_showhide'}  ?? 'show';
	$sizex     = ${$prefix . '_sizex'}     ?? 6;
	$menuindex = ${$prefix . '_menuindex'} ?? 0;

	if ($showhide === 'hide' || ($showhide === 'AdminOnly' && !$isAdmin)) {
		$widgets[$key]['hide'] = '1';
	}
	$widgets[$key]['cols']      = 'col-sm-' . $sizex;
	$widgets[$key]['menuindex'] = $menuindex;
}

$e = &$modx->Event;
switch ($e->name) {
	case 'OnManagerWelcomeHome':
		// fix for evo 1.4x bug https://github.com/evocms-community/evolution/issues/600
		if (isset($widgets['welcome']['body'])) {
			$fmt = $modx->toDateFormat(0, 'formatOnly') . ' H:i:s';
			$widgets['welcome']['body'] = str_replace(
				':dateFormat]]',
				':dateFormat=`' . $fmt . '`]]',
				$widgets['welcome']['body']
			);
		}
		//end fix
		$e->output(serialize($widgets));
		break;
	case 'OnManagerWelcomeRender':
		$button = '<div class="container-fluid">[+button_pl_config+]</div>';
		$e->output($button);
		break;
}
