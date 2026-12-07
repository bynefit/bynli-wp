<?php
if (!defined('ABSPATH')) { exit; }

class Bynli_Connect_Browser_Key {

    const PATH         = '/api/site-host/browser-key';
    const OPTION       = 'bynli_connect_browser_key';
    const HOOK         = 'bynli_connect_browser_key_provision';
    const RETRY_AFTER  = 30 * MINUTE_IN_SECONDS;
    const MAX_BACKOFF  = 12 * HOUR_IN_SECONDS;
    const KEY_PATTERN  = '/^bapi_pk_[A-Za-z0-9_]{8,128}\z/';

    public function __construct() {
        add_action(self::HOOK, [__CLASS__, 'provision']);
    }

    private static function state(): array {
        $s = get_option(self::OPTION, []);
        return is_array($s) ? $s : [];
    }

    public static function get(): string {
        $key = (string) (self::state()['key'] ?? '');
        return preg_match(self::KEY_PATTERN, $key) ? $key : '';
    }

    public static function request(): void {
        if (self::get() !== '' || Bynli_Connect_Settings::key() === '' || wp_next_scheduled(self::HOOK)) {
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
        if (self::get() !== '' || Bynli_Connect_Settings::key() === '') {
            return;
        }
        $s = self::state();
        $s['checked'] = time();
        update_option(self::OPTION, $s, false);

        $res = Bynli_Connect_Api::post(self::PATH, []);
        $key = is_array($res['data'] ?? null) ? (string) ($res['data']['key'] ?? '') : '';
        if (empty($res['ok']) || !preg_match(self::KEY_PATTERN, $key)) {
            $s['fails'] = (int) ($s['fails'] ?? 0) + 1;
            update_option(self::OPTION, $s, false);
            error_log('[Bynli Connect] browser key: ' . (string) ($res['message'] ?? ($res['error'] ?? 'failed')));
            return;
        }
        update_option(self::OPTION, ['key' => $key, 'at' => time()], false);
    }

    public static function forget(): void {
        delete_option(self::OPTION);
        wp_clear_scheduled_hook(self::HOOK);
    }
}
