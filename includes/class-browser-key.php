<?php
if (!defined('ABSPATH')) { exit; }

class Bynli_Connect_Browser_Key {

    const PATH         = '/api/site-host/browser-key';
    const OPTION       = 'bynli_connect_browser_key';
    const HOOK         = 'bynli_connect_browser_key_provision';
    const RESET_ACTION = 'bynli_connect_browser_key_reset';
    const RETRY_AFTER  = 30 * MINUTE_IN_SECONDS;
    const MAX_BACKOFF  = 12 * HOUR_IN_SECONDS;
    const KEY_PATTERN  = '/^bapi_pk_[A-Za-z0-9_]{8,128}\z/';

    public function __construct() {
        add_action(self::HOOK, [__CLASS__, 'provision']);
        add_action('admin_post_' . self::RESET_ACTION, [__CLASS__, 'handle_reset']);
        foreach (['the_content', 'widget_text', 'widget_custom_html_content', 'widget_block_content', 'elementor/frontend/the_content'] as $filter) {
            add_filter($filter, [__CLASS__, 'rewrite_legacy'], 20);
        }
    }

    private static function state(): array {
        $s = get_option(self::OPTION, []);
        return is_array($s) ? $s : [];
    }

    public static function get(): string {
        $key = (string) (self::state()['key'] ?? '');
        return preg_match(self::KEY_PATTERN, $key) ? $key : '';
    }

    private static function current(): bool {
        return self::get() !== '' && array_key_exists('origin_ok', self::state());
    }

    public static function request(): void {
        if (self::current() || Bynli_Connect_Settings::key() === '' || wp_next_scheduled(self::HOOK)) {
            return;
        }
        $s    = self::state();
        $wait = min(self::MAX_BACKOFF, self::RETRY_AFTER * (2 ** max(0, (int) ($s['fails'] ?? 0) - 1)));
        if (!empty($s['checked']) && time() - (int) $s['checked'] < $wait) {
            return;
        }
        wp_schedule_single_event(time() + 5, self::HOOK);
    }

    public static function provision(): void {
        if (self::current() || Bynli_Connect_Settings::key() === '') {
            return;
        }
        $s = self::state();
        $s['checked'] = time();
        update_option(self::OPTION, $s, false);

        $res = Bynli_Connect_Api::post_v2(self::PATH, ['origin' => self::origin()], wp_generate_uuid4());
        $key = is_array($res['data'] ?? null) ? (string) ($res['data']['key'] ?? '') : '';
        if (empty($res['ok']) || !preg_match(self::KEY_PATTERN, $key)) {
            $s['fails'] = (int) ($s['fails'] ?? 0) + 1;
            update_option(self::OPTION, $s, false);
            error_log('[Bynli Connect] browser key: ' . (string) ($res['message'] ?? ($res['error'] ?? 'failed')));
            return;
        }
        update_option(self::OPTION, [
            'key'       => $key,
            'at'        => time(),
            'origin_ok' => !empty($res['data']['origin_registered']),
            'origin_error' => isset($res['data']['origin_error']) ? substr(preg_replace('/[^a-z_]/', '', (string) $res['data']['origin_error']), 0, 32) : '',
        ], false);
        self::purge_caches();
    }

    private static function purge_caches(): void {
        do_action('bynli_connect_browser_key_ready');
        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
        }
        do_action('litespeed_purge_all');
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
        }
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache();
        }
    }

    public static function pending(): bool {
        return self::get() === '' && Bynli_Connect_Settings::key() !== '';
    }

    public static function reset_url(): string {
        return wp_nonce_url(admin_url('admin-post.php?action=' . self::RESET_ACTION), self::RESET_ACTION);
    }

    public static function handle_reset(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Forbidden.', 403);
        }
        check_admin_referer(self::RESET_ACTION);
        self::forget();
        self::request();
        wp_safe_redirect(wp_get_referer() ?: admin_url());
        exit;
    }

    public static function origin(): string {
        $p = wp_parse_url(home_url());
        if (!is_array($p) || empty($p['host'])) {
            return '';
        }
        return ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    }

    private const LEGACY_HOSTS = ['bynli.com', 'www.bynli.com'];
    private const SCRIPT_PATH  = '#/(widget(\.v2)?\.js|embed/v1/[A-Za-z0-9._-]+\.js|sites/bynli\.js)\z#i';

    public static function rewrite_legacy($html) {
        if (!is_string($html) || stripos($html, '<script') === false
            || (strpos($html, 'wk_') === false && stripos($html, 'bynli.com') === false)) {
            return $html;
        }
        $base  = wp_parse_url(Bynli_Connect_Settings::api_base());
        $host  = strtolower((string) ($base['host'] ?? ''));
        $hosts = array_unique(array_filter([$host, 'bynefit.com', 'www.bynefit.com', 'bynli.com', 'www.bynli.com']));
        $key   = null;
        return preg_replace_callback('#<script\b[^>]*>#i', static function ($m) use ($hosts, $base, $host, &$key) {
            $tag = $m[0];
            if (!preg_match('#(?<![\w-])src=(["\'])([^"\']*)\1#i', $tag, $src, PREG_OFFSET_CAPTURE)) {
                return $tag;
            }
            $u = wp_parse_url($src[2][0]);
            $h = is_array($u) ? strtolower((string) ($u['host'] ?? '')) : '';
            if ($h === '' || !in_array($h, $hosts, true) || !preg_match(self::SCRIPT_PATH, (string) ($u['path'] ?? ''))) {
                return $tag;
            }
            if (in_array($h, self::LEGACY_HOSTS, true) && $host !== '') {
                $new = ($base['scheme'] ?? 'https') . '://' . $host . (isset($base['port']) ? ':' . $base['port'] : '');
                $rest = ($u['path'] ?? '') . (isset($u['query']) ? '?' . $u['query'] : '');
                $tag = substr_replace($tag, 'src=' . $src[1][0] . $new . $rest . $src[1][0], $src[0][1], strlen($src[0][0]));
            }
            if (!preg_match('#(?<![\w-])data-key=(["\'])wk_[A-Za-z0-9]+\1#i', $tag)
                || !preg_match('#/widget(\.v2)?\.js\z#i', (string) ($u['path'] ?? ''))) {
                return $tag;
            }
            if ($key === null) {
                $key = self::get();
                if ($key === '') {
                    self::request();
                }
            }
            if ($key === '') {
                return $tag;
            }
            return preg_replace('#(?<![\w-])data-key=(["\'])wk_[A-Za-z0-9]+\1#i', 'data-key="' . $key . '"', $tag, 1);
        }, $html);
    }

    public static function render_card(): void {
        $key = self::get();
        ?>
        <section class="bcn-card" id="bcn-browser-key">
            <div class="bcn-card-head">
                <h2>Widget browser key</h2>
                <span class="bcn-card-sub">Used by every Bynefit widget on this site</span>
            </div>
            <div class="bcn-card-body">
                <?php if ($key !== '') : ?>
                    <p>Bynefit made this key for this site and the plugin uses it for <code>[bynli-widget]</code> and for any widget snippet on your pages. You do not need to paste it anywhere. It is a public browser key, safe to appear in page source.</p>
                    <?php if (empty(self::state()['origin_ok'])) : ?>
                        <p class="bcn-note">This site's address could not be added to your Bynefit allowed sites<?php echo !empty(self::state()['origin_error']) ? ' (' . esc_html(self::state()['origin_error']) . ')' : ''; ?>, so the widget may not load here yet. Add it in Bynefit under Dashboard &gt; Embeds.</p>
                    <?php endif; ?>
                    <p><code class="bcn-key"><?php echo esc_html($key); ?></code>
                        <button type="button" class="bcn-btn ghost sm bcn-copy" data-text="<?php echo esc_attr($key); ?>">Copy</button></p>
                <?php elseif (Bynli_Connect_Settings::key() === '') : ?>
                    <p>Connect this site to Bynefit above and a widget key is created for it automatically.</p>
                <?php else : ?>
                    <p>No key yet. It is created the first time a widget loads on this site, or you can create it now.</p>
                <?php endif; ?>
                <p><a class="bcn-btn ghost sm" href="<?php echo esc_url(self::reset_url()); ?>"><?php echo $key !== '' ? 'Create a new key' : 'Create key now'; ?></a></p>
            </div>
        </section>
        <?php
    }

    public static function forget(): void {
        delete_option(self::OPTION);
        wp_clear_scheduled_hook(self::HOOK);
    }
}
