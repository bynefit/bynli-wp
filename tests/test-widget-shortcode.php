<?php
$ws_stubs = [
    'esc_attr' => 'function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8"); }',
    'esc_url_raw' => 'function esc_url_raw($u) { $u = trim((string) $u); return ($u !== "" && preg_match("#^(https?://|/|\\#)#i", $u)) ? $u : ""; }',
    'esc_url' => 'function esc_url($u) { return htmlspecialchars(esc_url_raw($u), ENT_QUOTES, "UTF-8"); }',
    'add_shortcode' => 'function add_shortcode($t, $cb) {}',
    'add_action' => 'function add_action($h, $cb, $p = 10, $a = 1) { return true; }',
    'shortcode_atts' => 'function shortcode_atts($d, $a, $t = "") { return array_merge($d, array_intersect_key($a, $d)); }',
    'wp_nonce_url' => 'function wp_nonce_url($u, $a = -1) { return $u . "&_wpnonce=n"; }',
    'admin_url' => 'function admin_url($p = "") { return "https://site.example/wp-admin/" . $p; }',
    'current_user_can' => 'function current_user_can($c) { return !empty($GLOBALS["ws_admin"]); }',
];
foreach ($ws_stubs as $ws_name => $ws_src) {
    if (!function_exists($ws_name)) {
        eval($ws_src);
    }
}

require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-settings.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-browser-key.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-shortcodes.php';

$ws = new Bynli_Connect_Shortcodes();
$GLOBALS['ws_admin'] = false;
$key = 'bapi_pk_abcdef1234567890';

t_true(substr(Bynli_Connect_Shortcodes::widget_url(), -13) === '/widget.v2.js', 'widget url is v2');

$out = $ws->render_widget(['key' => $key, 'position' => 'bottom-left', 'accent' => '#1d8a4e', 'theme' => 'dark', 'locale' => 'en', 'team' => 'acme', 'label' => 'Hi']);
t_true(strpos($out, 'widget.v2.js') !== false, 'src is v2');
t_true(strpos($out, 'data-key="' . $key . '"') !== false, 'data-key emitted');
t_true(strpos($out, 'data-mode="float"') !== false, 'default mode float');
t_true(strpos($out, 'data-position="bottom-left"') !== false, 'position emitted');
t_true(strpos($out, 'data-accent="#1d8a4e"') !== false, 'accent emitted');
t_true(strpos($out, 'data-team') === false && strpos($out, 'data-label') === false, 'team and label not emitted');

foreach (['', 'wk_abcdefgh12345', 'bapi_tk_abcdefgh12345', 'bapi_pk_short', 'bapi_pk_abcdefgh"><script>'] as $bad) {
    $GLOBALS['ws_admin'] = false;
    $out = $ws->render_widget(['key' => $bad]);
    t_true(strpos($out, '<script') === false && strpos($out, '<!-- bynli-widget') === 0 && strpos($out, '<p') === false, 'bad key silent for visitors: ' . $bad);
    t_true(strpos($out, $bad) === false || $bad === '', 'bad key not echoed: ' . $bad);
    $GLOBALS['ws_admin'] = true;
    $out = $ws->render_widget(['key' => $bad]);
    t_true(strpos($out, 'Dashboard &gt; Embeds') !== false && strpos($out, '<script') === false, 'admin notice: ' . $bad);
    t_true($bad === '' || strpos($out, $bad) === false, 'admin notice does not echo key: ' . $bad);
}
$GLOBALS['ws_admin'] = false;

$out = $ws->render_widget(['key' => $key, 'accent' => 'red;x', 'theme' => 'neon', 'limit' => '9999', 'position' => '"><x']);
t_true(strpos($out, 'data-accent') === false && strpos($out, 'data-theme') === false && strpos($out, 'data-limit') === false && strpos($out, 'data-position') === false, 'invalid optionals dropped');

$out = $ws->render_widget(['key' => $key, 'mode' => 'resources', 'category' => 'food', 'limit' => '12']);
t_true(strpos($out, '<div id="bynli-widget-1"></div>') === 0, 'resources emits a target div first');
t_true(strpos($out, 'data-target="bynli-widget-1"') !== false && strpos($out, 'data-category="food"') !== false, 'resources attrs');

$out = $ws->render_widget(['key' => $key, 'mode' => 'inline', 'target' => 'my-box']);
t_true(strpos($out, '<div') === false && strpos($out, 'data-target="my-box"') !== false, 'explicit target used, no div');

$out = $ws->render_widget(['key' => $key, 'mode' => 'bogus']);
t_true(strpos($out, 'data-mode="float"') !== false, 'unknown mode falls back to float');

foreach (["my\nbox", "my-box\n\nx", "1bad", "a b", str_repeat('a', 65)] as $bad_target) {
    $out = $ws->render_widget(['key' => $key, 'mode' => 'inline', 'target' => $bad_target]);
    t_true(strpos($out, 'data-target="bynli-widget-') !== false && strpos($out, "\n") === false, 'invalid target replaced: ' . json_encode($bad_target));
}
$out = $ws->render_widget(['key' => $key, 'mode' => 'inline', 'target' => "  my-box \n"]);
t_true(strpos($out, 'data-target="my-box"') !== false && strpos($out, '<div') === false, 'target trimmed');

$out = $ws->render_widget(['key' => $key . "\n"]);
t_true(strpos($out, 'data-key="' . $key . '"') !== false, 'key trimmed');
foreach (['position' => "bottom-left\n", 'accent' => "#fff\n", 'theme' => "dark\n", 'locale' => "en\n", 'category' => "food\n", 'limit' => "12\n"] as $name => $val) {
    $out = $ws->render_widget(['key' => $key, $name => $val]);
    $v = trim($val);
    t_true(strpos($out, 'data-' . $name . '="' . $v . '"') !== false && strpos($out, "\n") === false, 'trailing newline handled for ' . $name);
}
