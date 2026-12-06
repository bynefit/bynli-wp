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
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-tickets.php';

$GLOBALS['t_transients'] = [];
$payload = ['subject' => 'Help', 'body' => 'Please help'];
$r = Bynli_Connect_Tickets::open_ticket($payload);
t_eq($r['ok'], false, 'ticket open: a site with no key cannot open a ticket');
t_true(stripos($r['message'], 'Settings') === false && stripos($r['message'], 'API key') === false, 'ticket open: the client is not told about keys or settings');

$key = 'bynli_connect_tk_' . md5('7|Help|Please help');
$GLOBALS['t_transients'][$key] = 'T-100';
$r = Bynli_Connect_Tickets::open_ticket($payload);
t_eq([$r['ok'], $r['ref'], $r['status']], [true, 'T-100', 200], 'ticket open: the same message within a minute returns the first ticket without sending');
$GLOBALS['t_transients'] = [];
