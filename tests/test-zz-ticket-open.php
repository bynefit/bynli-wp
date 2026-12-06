<?php
if (!function_exists('get_transient')) {
    function get_transient($k)
    {
        return $GLOBALS['t_transients'][$k] ?? false;
    }
    function set_transient($k, $v)
    {
        $GLOBALS['t_transients'][$k] = $v;
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient($k)
    {
        unset($GLOBALS['t_transients'][$k]);
        return true;
    }
}
if (!function_exists('get_current_user_id')) {
    function get_current_user_id()
    {
        return 7;
    }
}
if (!function_exists('__')) {
    function __($t, $d = '')
    {
        return $t;
    }
}
if (!function_exists('wp_json_encode')) {
    function wp_json_encode($d)
    {
        return json_encode($d);
    }
}
if (!function_exists('add_option')) {
    function add_option($k, $v = '', $d = '', $a = 'yes')
    {
        return empty($GLOBALS['t_lock_held']);
    }
}
if (!function_exists('delete_option')) {
    function delete_option($k)
    {
        unset($GLOBALS['t_opts'][$k]);
        return true;
    }
}
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-tickets.php';

$GLOBALS['t_transients'] = [];
$GLOBALS['t_lock_held'] = true;
$GLOBALS['t_opts'] = ['bynli_connect_tl_' . md5(wp_json_encode([7, 'Other', 'Another message'])) => time()];
$r = Bynli_Connect_Tickets::open_ticket(['subject' => 'Other', 'body' => 'Another message']);
t_eq([$r['ok'], $r['status']], [false, 409], 'ticket open: a second send while the first is in flight is told to wait, never shown as sent');
$GLOBALS['t_lock_held'] = false;
$GLOBALS['t_opts'] = [];
$GLOBALS['t_transients'] = [];
$GLOBALS['t_transients']['bynli_connect_tk_' . md5(wp_json_encode([7, 'a|b', 'c']))] = 'T-1';
$r = Bynli_Connect_Tickets::open_ticket(['subject' => 'a', 'body' => 'b|c']);
t_eq($r['ref'], '', 'ticket open: messages that differ only where the pipe falls are different messages');
$payload = ['subject' => 'Help', 'body' => 'Please help'];
$r = Bynli_Connect_Tickets::open_ticket($payload);
t_eq($r['ok'], false, 'ticket open: a site with no key cannot open a ticket');
t_true(stripos($r['message'], 'Settings') === false && stripos($r['message'], 'API key') === false, 'ticket open: the client is not told about keys or settings');

$key = 'bynli_connect_tk_' . md5(wp_json_encode([7, 'Help', 'Please help']));
$GLOBALS['t_transients'][$key] = 'T-100';
$r = Bynli_Connect_Tickets::open_ticket($payload);
t_eq([$r['ok'], $r['ref'], $r['status']], [true, 'T-100', 200], 'ticket open: the same message within a minute returns the first ticket without sending');
$GLOBALS['t_transients'] = [];
