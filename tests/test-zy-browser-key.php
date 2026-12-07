<?php
ini_set('error_log', sys_get_temp_dir() . '/bynli-connect-test-error.log');

if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
$GLOBALS['t_options']   = [];
$GLOBALS['bk_scheduled'] = [];
$GLOBALS['bk_cleared']   = [];
$GLOBALS['bk_response']  = null;
$GLOBALS['bk_requests']  = 0;

foreach ([
    'update_option' => 'function update_option($k, $v, $a = null) { $GLOBALS["t_options"][$k] = $v; return true; }',
    'delete_option' => 'function delete_option($k) { unset($GLOBALS["t_options"][$k]); return true; }',
    'wp_schedule_single_event' => 'function wp_schedule_single_event($t, $h) { $GLOBALS["bk_scheduled"][] = $h; return true; }',
    'wp_clear_scheduled_hook' => 'function wp_clear_scheduled_hook($h) { $GLOBALS["bk_cleared"][] = $h; return true; }',
    'add_filter' => 'function add_filter($h, $cb, $p = 10, $a = 1) { return true; }',
    'wp_generate_uuid4' => 'function wp_generate_uuid4() { return "00000000-0000-4000-8000-" . str_pad((string) mt_rand(0, 999999999999), 12, "0", STR_PAD_LEFT); }',
    'wp_json_encode' => 'function wp_json_encode($v) { return json_encode($v); }',
    'is_wp_error' => 'function is_wp_error($v) { return false; }',
    'wp_remote_request' => 'function wp_remote_request($u, $a) { $GLOBALS["bk_requests"]++; $GLOBALS["bk_last"] = [$u, $a]; return $GLOBALS["bk_response"]; }',
    'wp_remote_retrieve_response_code' => 'function wp_remote_retrieve_response_code($r) { return $r["code"]; }',
    'wp_remote_retrieve_body' => 'function wp_remote_retrieve_body($r) { return $r["body"]; }',
] as $bk_name => $bk_src) {
    if (!function_exists($bk_name)) {
        eval($bk_src);
    }
}
$GLOBALS['dh_next'] = false;

require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-signer.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-browser-key.php';

$good = 'bapi_pk_abcdef1234567890abcdef';

t_eq(Bynli_Connect_Browser_Key::get(), '', 'no stored key at first');

Bynli_Connect_Browser_Key::request();
t_eq($GLOBALS['bk_scheduled'], [], 'no provisioning scheduled while the site has no site-host key');

$GLOBALS['t_options']['bynli_connect_api_key'] = 'bynli_sh_' . str_repeat('a', 32);
Bynli_Connect_Browser_Key::request();
t_eq($GLOBALS['bk_scheduled'], [Bynli_Connect_Browser_Key::HOOK], 'provisioning scheduled for a connected site');

$GLOBALS['dh_next'] = time() + 5;
Bynli_Connect_Browser_Key::request();
t_eq(count($GLOBALS['bk_scheduled']), 1, 'not scheduled twice while one is pending');
$GLOBALS['dh_next'] = false;

$GLOBALS['bk_response'] = ['code' => 409, 'body' => json_encode(['error' => 'busy'])];
Bynli_Connect_Browser_Key::provision();
t_eq(Bynli_Connect_Browser_Key::get(), '', 'failed call stores no key');
t_eq($GLOBALS['t_options']['bynli_connect_browser_key']['fails'], 1, 'failure counted');
Bynli_Connect_Browser_Key::request();
t_eq(count($GLOBALS['bk_scheduled']), 1, 'retry backs off after a failure');

$GLOBALS['t_options']['bynli_connect_browser_key']['checked'] = time() - 2 * HOUR_IN_SECONDS;
Bynli_Connect_Browser_Key::request();
t_eq(count($GLOBALS['bk_scheduled']), 2, 'retry allowed once the backoff has passed');

$GLOBALS['bk_response'] = ['code' => 200, 'body' => json_encode(['ok' => true, 'key' => 'wk_legacy_key_value'])];
Bynli_Connect_Browser_Key::provision();
t_eq(Bynli_Connect_Browser_Key::get(), '', 'a response that is not a bapi_pk_ key is rejected');

$GLOBALS['bk_response'] = ['code' => 200, 'body' => json_encode(['ok' => true, 'key' => $good, 'rotated' => false])];
Bynli_Connect_Browser_Key::provision();
t_eq(Bynli_Connect_Browser_Key::get(), $good, 'good response stores the key');
t_true(substr($GLOBALS['bk_last'][0], -strlen('/api/site-host/browser-key')) === '/api/site-host/browser-key', 'posts to the browser-key route');
t_true(isset($GLOBALS['bk_last'][1]['headers']['X-Bynli-Signature']), 'request is signed');
t_true(!empty($GLOBALS['bk_last'][1]['headers']['X-Bynli-Idempotency-Key']), 'request carries an idempotency key so it cannot be replayed');

$before = $GLOBALS['bk_requests'];
Bynli_Connect_Browser_Key::provision();
t_eq($GLOBALS['bk_requests'], $before, 'no second call once a key is stored (a repeat would rotate it)');
$sched = count($GLOBALS['bk_scheduled']);
Bynli_Connect_Browser_Key::request();
t_eq(count($GLOBALS['bk_scheduled']), $sched, 'nothing scheduled once a key is stored');

Bynli_Connect_Browser_Key::forget();
t_eq(Bynli_Connect_Browser_Key::get(), '', 'forget drops the key');
t_true(in_array(Bynli_Connect_Browser_Key::HOOK, $GLOBALS['bk_cleared'], true), 'forget clears the pending event');

$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => 'bapi_pk_short"><script>'];
t_eq(Bynli_Connect_Browser_Key::get(), '', 'a malformed stored key is ignored');

$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => $good];
$GLOBALS['ws_admin'] = false;
$ws2 = new Bynli_Connect_Shortcodes();
$out = $ws2->render_widget([]);
t_true(strpos($out, 'data-key="' . $good . '"') !== false, 'widget without a key attribute uses the stored key');
$out = $ws2->render_widget(['key' => 'bapi_pk_explicitkey123456']);
t_true(strpos($out, 'data-key="bapi_pk_explicitkey123456"') !== false, 'an explicit key attribute wins over the stored key');
$out = $ws2->render_donate(['team' => 'acme']);
t_true(strpos($out, 'data-key="' . $good . '"') !== false, 'donate carries the stored key so the donate page resolves the team');
$GLOBALS['t_options']['bynli_connect_browser_key'] = [];
$out = $ws2->render_donate(['team' => 'acme']);
t_true(strpos($out, 'data-key') === false, 'donate without a stored key emits no key');
$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => $good];

t_eq(Bynli_Connect_Browser_Key::origin(), 'https://site.example', 'origin is scheme and host only');

$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => $good];
$legacy = '<p>Hi</p><script src="https://bynefit.com/widget.v2.js" data-key="wk_0123456789abcdef01234567" data-mode="inline"></script>';
$out = Bynli_Connect_Browser_Key::rewrite_legacy($legacy);
t_true(strpos($out, 'data-key="' . $good . '"') !== false && strpos($out, 'wk_0123') === false, 'a pasted legacy widget snippet gets the site browser key');
t_true(strpos($out, 'data-mode="inline"') !== false && strpos($out, '<p>Hi</p>') === 0, 'the rest of the snippet and the page is untouched');
$v1 = '<script src="https://bynefit.com/widget.js" data-key=\'wk_0123456789abcdef01234567\'></script>';
t_true(strpos(Bynli_Connect_Browser_Key::rewrite_legacy($v1), $good) !== false, 'the older widget.js snippet is rewritten too');
$other = '<script src="https://evil.example/widget.js" data-key="wk_0123456789abcdef01234567"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($other), $other, 'a widget script from another host is never touched');
$analytics = '<script src="https://bynefit.com/dash/assets/js/beacon.js" data-key="wk_0123456789abcdef01234567"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($analytics), $analytics, 'other Bynefit scripts are never touched');
$modern = '<script src="https://bynefit.com/widget.v2.js" data-key="bapi_pk_alreadygood123456"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($modern), $modern, 'a snippet with a browser key already is left alone');
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy('plain text'), 'plain text', 'content without scripts is returned as is');

$GLOBALS['t_options']['bynli_connect_browser_key'] = [];
$before = count($GLOBALS['bk_scheduled']);
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($legacy), $legacy, 'with no key yet the snippet is left as it is');
t_eq(count($GLOBALS['bk_scheduled']), $before + 1, 'and provisioning is requested');

$GLOBALS['t_options']['bynli_connect_api_key'] = 'bynli_sh_' . str_repeat('a', 32);
$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => $good, 'at' => time() - 100];
$n = $GLOBALS['bk_requests'];
$GLOBALS['bk_response'] = ['code' => 200, 'body' => json_encode(['ok' => true, 'key' => 'bapi_pk_rotatedkey1234567', 'rotated' => true, 'origin_registered' => true, 'origin_error' => null])];
Bynli_Connect_Browser_Key::provision();
t_eq($GLOBALS['bk_requests'], $n + 1, 'a key stored by 0.32.0 without an origin result is provisioned once more');
t_eq(Bynli_Connect_Browser_Key::get(), 'bapi_pk_rotatedkey1234567', 'and replaced by the new key');
t_eq($GLOBALS['t_options']['bynli_connect_browser_key']['origin_ok'], true, 'origin result stored');
Bynli_Connect_Browser_Key::provision();
t_eq($GLOBALS['bk_requests'], $n + 1, 'and not asked again');

$GLOBALS['t_options']['bynli_connect_browser_key'] = [];
$GLOBALS['bk_response'] = ['code' => 200, 'body' => json_encode(['ok' => true, 'key' => $good, 'origin_registered' => false, 'origin_error' => 'limit'])];
Bynli_Connect_Browser_Key::provision();
t_eq([$GLOBALS['t_options']['bynli_connect_browser_key']['origin_ok'], $GLOBALS['t_options']['bynli_connect_browser_key']['origin_error']], [false, 'limit'], 'a refused origin is recorded with its reason, not retried in a loop');
$n = $GLOBALS['bk_requests'];
Bynli_Connect_Browser_Key::provision();
t_eq($GLOBALS['bk_requests'], $n, 'no repeat call while the origin is refused');

$GLOBALS['t_options']['bynli_connect_browser_key'] = ['key' => $good, 'origin_ok' => true];
$old = '<script src="https://bynli.com/widget.v2.js" data-key="bapi_pk_alreadygood123456" data-mode="inline"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($old), '<script src="https://bynefit.com/widget.v2.js" data-key="bapi_pk_alreadygood123456" data-mode="inline"></script>', 'a widget snippet that points at bynli.com now points at bynefit.com');
$www = "<script src='https://www.bynli.com/embed/v1/bynli.js'></script>";
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($www), "<script src='https://bynefit.com/embed/v1/bynli.js'></script>", 'the runtime loader on the old host moves too, whatever the quotes');
$both = '<script src="https://bynli.com/widget.js" data-key="wk_0123456789abcdef01234567"></script>';
$o = Bynli_Connect_Browser_Key::rewrite_legacy($both);
t_true(strpos($o, 'https://bynefit.com/widget.js') !== false && strpos($o, 'data-key="' . $good . '"') !== false, 'an old host and a retired key are both fixed in one tag');
$mine = '<script src="https://bynli.com/other-lib.js"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($mine), $mine, 'a script on the old host that is not a Bynefit widget file is left alone');
$third = '<script src="https://cdn.example/bynli.com/widget.v2.js"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($third), $third, 'another host is never touched');
$link = '<a href="https://bynli.com/widget.v2.js">text</a>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($link), $link, 'links in page text are left alone');

t_eq(Bynli_Connect_Browser_Key::rewrite_legacy('<script src="//bynli.com/widget.v2.js"></script>'), '<script src="https://bynefit.com/widget.v2.js"></script>', 'a protocol-relative old-host URL becomes an absolute one on the new host');
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy('<script src="https://bynli.com:8443/widget.js"></script>'), '<script src="https://bynefit.com/widget.js"></script>', 'an old-host port is not carried over to the new host');
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy('<script src="https://bynli.com/widget.v2.js?v=3#x"></script>'), '<script src="https://bynefit.com/widget.v2.js?v=3"></script>', 'the query string is kept and the fragment dropped');
$ds = '<script data-src="https://bynli.com/widget.js" src="https://bynli.com/widget.js"></script>';
t_eq(Bynli_Connect_Browser_Key::rewrite_legacy($ds), '<script data-src="https://bynli.com/widget.js" src="https://bynefit.com/widget.js"></script>', 'only the real src attribute is rewritten, not data-src');

$GLOBALS['t_options'] = [];
