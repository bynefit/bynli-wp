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

$GLOBALS['t_options'] = [];
