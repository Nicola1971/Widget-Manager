<?php
/**
 * WidgetManager plugin - functions
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}

define('WIDGETMANAGER_SETTING', 'widgetmanager_layout');

/**
 * Who can arrange the dashboard, from the properties of the plugin. All and AdminExcluded: who can change the system
 * settings. A role or a user chosen in the properties does not need that permission
 */
function widgetmanager_allowed($modx, array $properties)
{
    $get = function ($key) use ($properties) {
        return isset($properties[$key]) && is_scalar($properties[$key]) ? trim((string)$properties[$key]) : '';
    };
    $role = isset($_SESSION['mgrRole']) ? (string)$_SESSION['mgrRole'] : '';
    switch ($get('wdgVisibility')) {
        case 'AdminOnly':
            return $role === '1';
        case 'AdminExcluded':
            return $role !== '1' && $modx->hasPermission('settings');
        case 'ThisRoleOnly':
            return $role !== '' && in_array($role, array_map('trim', explode(',', $get('ThisRole'))), true);
        case 'ThisUserOnly':
            $user = (string)$modx->getLoginUserName();
            return $user !== '' && in_array($user, array_map('trim', explode(',', $get('ThisUser'))), true);
        default:
            return (bool)$modx->hasPermission('settings');
    }
}

/** Saved layout, null if it has never been saved. Read from the database: saving does not need to clear the cache */
function widgetmanager_layout($modx)
{
    $rs = $modx->db->select('setting_value', $modx->getFullTableName('system_settings'), "setting_name='" . WIDGETMANAGER_SETTING . "'");
    $layout = json_decode((string)$modx->db->getValue($rs), true);
    if (!is_array($layout)) {
        return null;
    }
    foreach (array('order', 'widgets', 'plugins') as $key) {
        $layout[$key] = isset($layout[$key]) && is_array($layout[$key]) ? $layout[$key] : array();
    }
    return $layout;
}

/** Properties of the versions before 2.0, used until the layout is saved */
function widgetmanager_old_properties(array $vars)
{
    $old = array();
    foreach (array('welcome' => 'welcome', 'onlineinfo' => 'onlineinfo', 'recentinfo' => 'recentinfo', 'news' => 'news', 'security' => 'security', 'extras' => 'security') as $key => $prefix) {
        if (isset($vars[$prefix . '_showhide'])) {
            $show = trim((string)$vars[$prefix . '_showhide']);
            $old[$key] = array(
                'show'      => $show === 'hide' ? 'none' : ($show === 'AdminOnly' ? 'admin' : ''),
                'cols'      => isset($vars[$prefix . '_sizex']) ? (int)$vars[$prefix . '_sizex'] : 0,
                'menuindex' => isset($vars[$prefix . '_menuindex']) ? (int)$vars[$prefix . '_menuindex'] : 0,
            );
        }
    }
    return $old;
}

function widgetmanager_is_hidden(array $layout, $key)
{
    $show = isset($layout['widgets'][$key]['show']) ? $layout['widgets'][$key]['show'] : '';
    return $show === 'none' || ($show === 'admin' && (!isset($_SESSION['mgrRole']) || (int)$_SESSION['mgrRole'] !== 1));
}

/** Widgets of a plugin, as returned to the manager */
function widgetmanager_read($output)
{
    $widgets = is_string($output) && $output !== '' ? @unserialize($output, array('allowed_classes' => false)) : false;
    return is_array($widgets) ? $widgets : array();
}

/**
 * Executes the other plugins of the dashboard, then gives the manager all the widgets with the saved order, width and
 * visibility. The plugins after this one are not executed again
 */
function widgetmanager_render($modx, array $base, array $old, $edit)
{
    $event = $modx->event;
    $own = $event->activePlugin;
    $name = $event->name;
    $layout = widgetmanager_layout($modx);
    $plugins = isset($modx->pluginEvent[$name]) && is_array($modx->pluginEvent[$name]) ? $modx->pluginEvent[$name] : array();

    if ($layout === null) {
        $layout = array('order' => array(), 'widgets' => array(), 'plugins' => array());
        foreach ($old as $key => $values) {
            if (isset($base[$key])) {
                $base[$key]['menuindex'] = $values['menuindex'];
                $layout['widgets'][$key] = array('show' => $values['show'], 'cols' => $values['cols']);
            }
        }
    }

    // https://github.com/evocms-community/evolution/issues/600
    if (isset($base['welcome']['body'])) {
        $base['welcome']['body'] = str_replace(':dateFormat]]', ':dateFormat=`' . $modx->toDateFormat(0, 'formatOnly') . ' H:i:s`]]', $base['welcome']['body']);
    }

    $found = array();
    $owners = array();
    // Evo 3: widgets of the packages
    if (method_exists($modx, 'storeEvent')) {
        try {
            foreach ((array)$modx['events']->dispatch('evolution.' . $name, array(array('widgets' => $base))) as $output) {
                $found = array_merge($found, widgetmanager_read($output));
            }
        } catch (\Throwable $error) {
            $modx->logEvent(0, 2, htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'), 'WidgetManager');
        }
    }
    foreach ($plugins as $plugin) {
        if ($plugin === $own) {
            continue;
        }
        // all its widgets are hidden: there is no reason to execute it
        if (!$edit && !empty($layout['plugins'][$plugin])) {
            $visible = false;
            foreach ((array)$layout['plugins'][$plugin] as $key) {
                $visible = $visible || !widgetmanager_is_hidden($layout, $key);
            }
            if (!$visible) {
                continue;
            }
        }
        $event->_resetEventObject();
        $event->name = $name;
        $event->activePlugin = $plugin;
        $code = $modx->getPluginCode($plugin);
        $properties = $modx->parseProperties($code['props']);
        $modx->evalPlugin($code['code'], array_merge(is_array($properties) ? $properties : array(), array('widgets' => $base)));
        $output = widgetmanager_read($event->getOutput());
        $stop = $event->_propagate != true;
        $found = array_merge($found, $output);
        $owners[$plugin] = array_map('strval', array_keys(array_diff_key($output, $base)));
        if ($stop) {
            break;
        }
    }
    $event->_resetEventObject();
    $event->name = $name;
    $event->activePlugin = $own;
    $widgets = $found ? $found : $base;

    // order of the manager, then the saved one. The widgets installed later are at the end
    uasort($widgets, function ($a, $b) {
        return (int)(isset($a['menuindex']) ? $a['menuindex'] : 0) - (int)(isset($b['menuindex']) ? $b['menuindex'] : 0);
    });
    $sorted = array();
    foreach ($layout['order'] as $key) {
        if (isset($widgets[$key])) {
            $sorted[$key] = $widgets[$key];
        }
    }
    $sorted += $widgets;

    $index = 0;
    $list = array();
    foreach ($sorted as $key => $widget) {
        $saved = isset($layout['widgets'][$key]) ? $layout['widgets'][$key] : array();
        $cols = isset($saved['cols']) ? (int)$saved['cols'] : 0;
        if (in_array($cols, widgetmanager_sizes(), true)) {
            $widget['cols'] = widgetmanager_class($cols);
        } else {
            $cols = 0;
        }
        // hidden by its own plugin: it is not in the page, not even while arranging
        $off = !empty($widget['hide']);
        if (!$edit && widgetmanager_is_hidden($layout, $key)) {
            $widget['hide'] = '1';
        }
        $widget['menuindex'] = (string)(++$index);
        $sorted[$key] = $widget;
        if (!$off) {
            $list['w' . $index] = array('key' => (string)$key, 'cols' => $cols, 'width' => $cols ? $cols : widgetmanager_width(isset($widget['cols']) ? $widget['cols'] : ''), 'show' => isset($saved['show']) ? (string)$saved['show'] : '');
        }
    }
    if ($edit) {
        // read by widgetmanager.js. In an attribute: it is not parsed by the manager
        $last = key(array_slice($sorted, -1, 1, true));
        $data = rtrim(strtr(base64_encode(json_encode(array('widgets' => $list, 'plugins' => (object)$owners), JSON_INVALID_UTF8_SUBSTITUTE)), '+/', '-_'), '=');
        foreach ($sorted as $key => $widget) {
            if (empty($widget['hide'])) {
                $last = $key;
            }
        }
        if ($last !== null) {
            $sorted[$last]['body'] = (isset($sorted[$last]['body']) ? $sorted[$last]['body'] : '') . '<span id="wmData" data-layout="' . $data . '" hidden></span>';
        }
    }
    $event->output(serialize($sorted));
    $event->stopPropagation();
}

function widgetmanager_sizes()
{
    return array(3, 4, 6, 8, 9, 12);
}

function widgetmanager_class($cols)
{
    return $cols === 12 ? 'col-12' : 'col-12 ' . ($cols === 3 ? 'col-sm-6 col-lg-3' : 'col-md-' . $cols);
}

/** Number of columns of a widget on a desktop: col-sm-12 col-lg-6 => 6 */
function widgetmanager_width($class)
{
    return preg_match_all('/col-(?:[a-z]{2}-)?(\d+)/', (string)$class, $found) ? (int)end($found[1]) : 12;
}

function widgetmanager_texts($modx)
{
    $_wm = array();
    include __DIR__ . '/lang/en.php';
    $lang = strtolower((string)$modx->getConfig('manager_language'));
    $codes = array('italian' => 'it', 'german' => 'de', 'spanish' => 'es', 'francais' => 'fr', 'french' => 'fr', 'nederlands' => 'nl', 'russian' => 'ru', 'ukrainian' => 'uk');
    $lang = preg_replace('/-utf8$/', '', $lang);
    $lang = isset($codes[$lang]) ? $codes[$lang] : substr($lang, 0, 2);
    if (preg_match('/^[a-z]{2}$/', $lang) && is_file(__DIR__ . '/lang/' . $lang . '.php')) {
        include __DIR__ . '/lang/' . $lang . '.php';
    }
    return $_wm;
}

/** Button of the dashboard, or the bar with the commands while arranging */
function widgetmanager_toolbar($modx, $edit)
{
    $text = widgetmanager_texts($modx);
    $esc = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    };
    $url = '../assets/plugins/widgetmanager/';
    $css = '<link rel="stylesheet" type="text/css" href="' . $url . 'widgetmanager.css?v=' . (int)@filemtime(__DIR__ . '/widgetmanager.css') . '">';
    if (!$edit) {
        return $css . '<a href="index.php?a=2&amp;wm=edit" id="wmOpen" title="' . $esc($text['open_help']) . '"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M1 1h6v8H1zM9 1h6v4H9zM9 7h6v8H9zM1 11h6v4H1z"/></svg> ' . $esc($text['open']) . '</a>';
    }
    if (empty($_SESSION['wm_token'])) {
        $_SESSION['wm_token'] = bin2hex(random_bytes(16));
    }
    $labels = array();
    foreach (array('before', 'after', 'width', 'visibility', 'show_all', 'show_admin', 'show_none', 'w3', 'w4', 'w6', 'w8', 'w9', 'w12', 'reset_ask', 'error') as $key) {
        $labels[$key] = $text[$key];
    }
    // Evo 3.5 asks for its token
    $csrf = function_exists('csrf_token') ? (string)csrf_token() : '';
    return $css . '<div id="wmBar" data-token="' . $_SESSION['wm_token'] . '" data-csrf="' . $esc($csrf) . '" data-text="' . $esc(json_encode($labels, JSON_HEX_TAG | JSON_HEX_AMP)) . '"><strong>' . $esc($text['title']) . '</strong><span>' . $esc($text['help']) . '</span>
<button type="button" class="btn btn-success" id="wmSave">' . $esc($text['save']) . '</button><a class="btn btn-secondary" href="index.php?a=2">' . $esc($text['cancel']) . '</a><button type="button" class="btn btn-secondary" id="wmReset">' . $esc($text['reset']) . '</button></div>
<script src="' . $url . 'widgetmanager.js?v=' . (int)@filemtime(__DIR__ . '/widgetmanager.js') . '"></script>';
}

/** Saves the layout, or goes back to the original one. The answer is json */
function widgetmanager_save($modx, $allowed)
{
    $post = function ($key) {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    };
    $answer = function ($ok) {
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => $ok));
        exit;
    };
    if (!$allowed || empty($_SESSION['wm_token']) || !hash_equals($_SESSION['wm_token'], $post('token'))) {
        $answer(false);
    }
    $layout = array('version' => 2, 'order' => array(), 'widgets' => array(), 'plugins' => array());
    if ($post('wm_action') === 'save') {
        $data = json_decode($post('layout'), true);
        if (!is_array($data) || empty($data['widgets']) || !is_array($data['widgets'])) {
            $answer(false);
        }
        $clean = function ($value) {
            return is_scalar($value) ? mb_substr(trim((string)$value), 0, 100, 'UTF-8') : '';
        };
        foreach (array_slice($data['widgets'], 0, 200) as $widget) {
            $key = is_array($widget) && isset($widget['key']) ? $clean($widget['key']) : '';
            if ($key === '') {
                continue;
            }
            $layout['order'][] = $key;
            $values = array();
            if (isset($widget['cols']) && in_array((int)$widget['cols'], widgetmanager_sizes(), true)) {
                $values['cols'] = (int)$widget['cols'];
            }
            if (isset($widget['show']) && in_array($widget['show'], array('admin', 'none'), true)) {
                $values['show'] = $widget['show'];
            }
            if ($values) {
                $layout['widgets'][$key] = $values;
            }
        }
        foreach (isset($data['plugins']) && is_array($data['plugins']) ? $data['plugins'] : array() as $plugin => $keys) {
            $keys = array_values(array_filter(array_map($clean, (array)$keys), 'strlen'));
            if ($keys) {
                $layout['plugins'][(string)$plugin] = $keys;
            }
        }
        // widgets that this user does not see (or of a disabled plugin) keep their place and their settings
        $old = widgetmanager_layout($modx);
        if ($old !== null) {
            $before = null;
            foreach ($old['order'] as $key) {
                if (!in_array($key, $layout['order'], true)) {
                    $at = $before === null ? 0 : array_search($before, $layout['order'], true) + 1;
                    array_splice($layout['order'], $at, 0, array($key));
                    if (isset($old['widgets'][$key])) {
                        $layout['widgets'][$key] = $old['widgets'][$key];
                    }
                }
                $before = $key;
            }
            $layout['plugins'] += $old['plugins'];
        }
    }
    $table = $modx->getFullTableName('system_settings');
    $value = $modx->db->escape(json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    $modx->db->query("REPLACE INTO " . $table . " (setting_name, setting_value) VALUES ('" . WIDGETMANAGER_SETTING . "', '" . $value . "')");
    $answer(widgetmanager_layout($modx) !== null);
}
