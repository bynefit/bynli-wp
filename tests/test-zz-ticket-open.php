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
class Zz_Fake_Wpdb
{
    public $options = 'wp_options';
    public $rows_affected = 0;
    public $locks = [];

    public function prepare($sql, ...$args)
    {
        return ['sql' => $sql, 'args' => $args];
    }

    public function query($q)
    {
        $name = $q['args'][0];
        if (strpos($q['sql'], 'DELETE FROM') === 0) {
            $stale = isset($q['args'][1]);
            if (isset($this->locks[$name]) && (!$stale || $this->locks[$name] < $q['args'][1])) {
                unset($this->locks[$name]);
            }
            return 1;
        }
        if (isset($this->locks[$name])) {
            $this->rows_affected = 0;
            return 0;
        }
        $this->locks[$name] = (int) $q['args'][1];
        $this->rows_affected = 1;
        return 1;
    }
}
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-tickets.php';

$GLOBALS['t_transients'] = [];
$GLOBALS['wpdb'] = new Zz_Fake_Wpdb();
$held = 'bynli_connect_tl_' . md5(wp_json_encode([7, 'Other', 'Another message']));
$GLOBALS['wpdb']->locks[$held] = time();
$r = Bynli_Connect_Tickets::open_ticket(['subject' => 'Other', 'body' => 'Another message']);
t_eq([$r['ok'], $r['status']], [false, 409], 'ticket open: a second send while the first is in flight is told to wait, never shown as sent');
t_eq($GLOBALS['wpdb']->locks[$held] > 0, true, 'ticket open: a duplicate does not release the first send\'s lock');
$GLOBALS['wpdb']->locks[$held] = time() - Bynli_Connect_Tickets::SEND_LOCK_TTL - 5;
$r = Bynli_Connect_Tickets::open_ticket(['subject' => 'Other', 'body' => 'Another message']);
t_eq([$r['status'], $GLOBALS['wpdb']->locks], [400, []], 'ticket open: a lock older than the limit is taken over, and the lock is released when the send fails');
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
$GLOBALS['t_transients']['bynli_connect_tk_' . md5(wp_json_encode([7, 'Help', 'Please help']))] = 'sent';
$r = Bynli_Connect_Tickets::open_ticket($payload);
t_eq([$r['ok'], $r['ref']], [true, ''], 'ticket open: a send that returned no reference never hands out a made-up one');
$GLOBALS['t_transients'] = [];
unset($GLOBALS['wpdb']);
