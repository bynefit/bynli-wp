<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Shortcode handlers for Bynefit Connect.
 *
 * Each shortcode emits the same `data-bynli` HTML that a Bynefit-hosted
 * team site uses. The bynli.js loader is enqueued exactly once per
 * page, only if at least one shortcode was rendered, so pages without
 * Bynefit content stay un-tagged.
 *
 *   [bynli-form id="frm_xxx"]            One-line embed of a Bynefit form
 *   [bynli-form id="frm_xxx" style="default" success="Thanks!"]
 *
 *   [bynli-modal label="..." title="..." body="..." href="..."]
 *                                         Click-to-open modal trigger
 *
 *   [bynli-confirm label="..." message="..." href="..."]
 *                                         Confirm-before-navigation prompt
 *
 *   [bynli-toast message="..." kind="success"]
 *                                         Fires a toast on page load
 *
 *   [bynli-widget key="bapi_pk_..." mode="float" position="bottom-right"]
 *                                         Bynefit widget (key is optional; this site's stored key is used)
 *
 *   [bynli-events team="acme" limit="5" style="cards"]
 *                                         Read-only upcoming events for a team
 *
 *   [bynli-donate team="acme" amounts="10,25,50,100" default_amount="25" cause="general"]
 *                                         Donate card (preset + custom amount)
 *
 * For each shortcode, attribute names map directly onto the
 * data-* attributes the team-site builders read — keeps the contract
 * single-source-of-truth across all hosts.
 */
class Bynli_Connect_Shortcodes {

    /**
     * The runtime loader, derived rather than hardcoded.
     *
     * Both script URLs used to be literals, which meant a site pointed at staging
     * through the settings UI still pulled PRODUCTION runtime assets — while every
     * other outbound URL in the plugin (class-api ×3, class-reporter, class-updater)
     * already went through api_base(). Deriving them makes the override actually work
     * and stops the host being a thing each future rename has to find again.
     *
     * The filename stays bynli.js: it is the published asset path, not product copy,
     * and renaming it would 404 every site that has not upgraded.
     */
    public static function loader_url(): string
    {
        return rtrim(Bynli_Connect_Settings::api_base(), '/') . '/sites/bynli.js';
    }

    public static function widget_url(): string
    {
        return rtrim(Bynli_Connect_Settings::api_base(), '/') . '/widget.v2.js';
    }

    private static $loader_needed = false;

    public function __construct() {
        add_shortcode('bynli-form',    [$this, 'render_form']);
        add_shortcode('bynli-modal',   [$this, 'render_modal']);
        add_shortcode('bynli-confirm', [$this, 'render_confirm']);
        add_shortcode('bynli-toast',   [$this, 'render_toast']);
        add_shortcode('bynli-widget',  [$this, 'render_widget']);
        add_shortcode('bynli-events',  [$this, 'render_events']);
        add_shortcode('bynli-donate',  [$this, 'render_donate']);

        // Enqueue the loader on wp_footer ONLY if a shortcode marked it
        // needed during page render.
        add_action('wp_footer', [$this, 'maybe_emit_loader'], 5);
    }

    public function maybe_emit_loader(): void {
        if (!self::$loader_needed) return;
        printf(
            '<script src="%s" async></script>' . "\n",
            esc_url(self::loader_url())
        );
    }

    private function need_loader(): void {
        self::$loader_needed = true;
    }

    /** Public entry so the Bynefit Sites blocks can request the hydration loader. */
    public static function require_loader(): void {
        self::$loader_needed = true;
    }

    // ── Form ────────────────────────────────────────────────────────
    public function render_form($atts = []): string {
        $a = shortcode_atts([
            'id'           => '',
            'style'        => 'default',   // default | bootstrap | bare
            'success'      => '',           // success message
            'success_mode' => '',           // toast | replace | hide
        ], (array) $atts, 'bynli-form');

        if (!preg_match('/^frm_[A-Za-z0-9_\-]{6,40}$/', (string) $a['id'])) {
            return '<!-- bynli-form: bad or missing id -->';
        }
        $this->need_loader();

        $attrs  = sprintf(' data-bynli="form" data-form-id="%s"', esc_attr($a['id']));
        $attrs .= ' data-form-style="' . esc_attr($a['style']) . '"';
        if ($a['success']      !== '') $attrs .= ' data-form-success="'      . esc_attr($a['success']) . '"';
        if ($a['success_mode'] !== '') $attrs .= ' data-form-success-mode="' . esc_attr($a['success_mode']) . '"';

        return '<div' . $attrs . '></div>';
    }

    // ── Modal ───────────────────────────────────────────────────────
    public function render_modal($atts = []): string {
        $a = shortcode_atts([
            'label'   => 'Open',
            'title'   => '',
            'body'    => '',
            'confirm' => '',
            'cancel'  => '',
            'href'    => '',
        ], (array) $atts, 'bynli-modal');
        $this->need_loader();

        $attrs  = ' data-bynli="modal"';
        if ($a['title']   !== '') $attrs .= ' data-modal-title="'   . esc_attr($a['title'])   . '"';
        if ($a['body']    !== '') $attrs .= ' data-modal-body="'    . esc_attr($a['body'])    . '"';
        if ($a['confirm'] !== '') $attrs .= ' data-modal-confirm="' . esc_attr($a['confirm']) . '"';
        if ($a['cancel']  !== '') $attrs .= ' data-modal-cancel="'  . esc_attr($a['cancel'])  . '"';
        if ($a['href']    !== '') $attrs .= ' data-modal-href="'    . esc_url($a['href'])     . '"';

        return '<button type="button"' . $attrs . '>' . esc_html($a['label']) . '</button>';
    }

    // ── Confirm ─────────────────────────────────────────────────────
    public function render_confirm($atts = []): string {
        $a = shortcode_atts([
            'label'   => 'Continue',
            'message' => 'Are you sure?',
            'yes'     => '',
            'no'      => '',
            'href'    => '',
            'danger'  => '',
        ], (array) $atts, 'bynli-confirm');
        $this->need_loader();

        $attrs  = ' data-bynli="confirm"';
        $attrs .= ' data-confirm-message="' . esc_attr($a['message']) . '"';
        if ($a['yes']    !== '') $attrs .= ' data-confirm-yes="'    . esc_attr($a['yes'])  . '"';
        if ($a['no']     !== '') $attrs .= ' data-confirm-no="'     . esc_attr($a['no'])   . '"';
        if ($a['href']   !== '') $attrs .= ' data-confirm-href="'   . esc_url($a['href'])  . '"';
        if ($a['danger'] !== '') $attrs .= ' data-confirm-danger="1"';

        return '<button type="button"' . $attrs . '>' . esc_html($a['label']) . '</button>';
    }

    // ── Toast ───────────────────────────────────────────────────────
    public function render_toast($atts = []): string {
        $a = shortcode_atts([
            'message' => '',
            'kind'    => 'info',   // info | success | error | warning
            'on'      => 'load',   // load | click (load fires automatically)
            'label'   => '',       // only relevant when on=click
        ], (array) $atts, 'bynli-toast');

        if ($a['message'] === '') return '<!-- bynli-toast: empty message -->';
        $this->need_loader();

        $attrs  = ' data-bynli="toast"';
        $attrs .= ' data-toast="'      . esc_attr($a['message']) . '"';
        $attrs .= ' data-toast-kind="' . esc_attr($a['kind'])    . '"';
        $attrs .= ' data-toast-on="'   . esc_attr($a['on'])      . '"';

        // on="load": invisible span auto-fires on page load.
        // on="click": labeled button user has to press.
        if ($a['on'] === 'click') {
            $label = $a['label'] !== '' ? $a['label'] : 'Show';
            return '<button type="button"' . $attrs . '>' . esc_html($label) . '</button>';
        }
        return '<span aria-hidden="true" hidden' . $attrs . '></span>';
    }

    // ── Widget ──────────────────────────────────────────────────────
    private static $widget_seq = 0;

    public function render_widget($atts = []): string {
        $a = shortcode_atts([
            'key'      => '',
            'team'     => '',
            'mode'     => 'float',
            'position' => '',
            'target'   => '',
            'accent'   => '',
            'theme'    => '',
            'locale'   => '',
            'category' => '',
            'limit'    => '',
            'label'    => '',
        ], (array) $atts, 'bynli-widget');

        $key = trim((string) $a['key']);
        if (!preg_match('/^bapi_pk_[A-Za-z0-9_]{8,128}\z/', $key)) {
            $key = Bynli_Connect_Browser_Key::get();
            if ($key === '') {
                Bynli_Connect_Browser_Key::request();
            }
        }
        if ($key === '') {
            $note = '<!-- bynli-widget: a browser key (bapi_pk_) is required -->';
            if (current_user_can('manage_options')) {
                if (Bynli_Connect_Browser_Key::pending()) {
                    $note .= '<p class="bcn-widget-notice">Bynefit widget: a browser key is being created for this site and the widget will appear once it is ready. Reload in a minute. Only administrators see this message.</p>';
                } else {
                    $note .= '<p class="bcn-widget-notice">Bynefit widget: add key="bapi_pk_..." to the shortcode (create a browser key in Bynefit under Dashboard &gt; Embeds), or connect this site under Settings &gt; Bynefit Connect. <a href="' . esc_url(Bynli_Connect_Browser_Key::reset_url()) . '">Create a new browser key</a>. Only administrators see this message.</p>';
                }
            }
            return $note;
        }

        $mode = strtolower((string) $a['mode']);
        if (!in_array($mode, ['float', 'inline', 'resources'], true)) {
            $mode = 'float';
        }

        $html   = '';
        $target = trim((string) $a['target']);
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}\z/', $target)) {
            $target = '';
        }
        if ($mode !== 'float' && $target === '') {
            self::$widget_seq++;
            $target = 'bynli-widget-' . self::$widget_seq;
            $html  .= '<div id="' . esc_attr($target) . '"></div>';
        }

        $attrs  = ' src="' . esc_url(self::widget_url()) . '"';
        $attrs .= ' data-key="' . esc_attr($key) . '"';
        $attrs .= ' data-mode="' . esc_attr($mode) . '"';
        if ($mode !== 'float') {
            $attrs .= ' data-target="' . esc_attr($target) . '"';
        }
        $optional = [
            'position' => '/^[a-z]+(-[a-z]+)?\z/',
            'accent'   => '/^#[0-9A-Fa-f]{3,8}\z/',
            'theme'    => '/^(light|dark)\z/',
            'locale'   => '/^[A-Za-z]{2,3}([-_][A-Za-z0-9]{2,8})?\z/',
            'category' => '/^[A-Za-z0-9 _-]{1,40}\z/',
            'limit'    => '/^[0-9]{1,2}\z/',
        ];
        foreach ($optional as $name => $re) {
            $v = trim((string) $a[$name]);
            if ($v !== '' && preg_match($re, $v)) {
                $attrs .= ' data-' . $name . '="' . esc_attr($v) . '"';
            }
        }
        $attrs .= ' async';

        return $html . '<script' . $attrs . '></script>';
    }

    // ── Events ─────────────────────────────────────────────────────
    public function render_events($atts = []): string {
        $a = shortcode_atts([
            'team'  => '',
            'limit' => '5',
            'style' => 'cards',      // cards | list | bare
            'scope' => 'upcoming',   // upcoming | past
        ], (array) $atts, 'bynli-events');

        $team = strtolower((string) $a['team']);
        if (!preg_match('/^[a-z0-9\-]{3,100}$/', $team)) {
            return '<!-- bynli-events: bad or missing team slug -->';
        }
        $this->need_loader();

        $limit = max(1, min(50, (int) $a['limit']));
        $style = in_array($a['style'], ['cards', 'list', 'bare'], true) ? $a['style'] : 'cards';
        $scope = in_array($a['scope'], ['upcoming', 'past'],          true) ? $a['scope'] : 'upcoming';

        $attrs  = ' data-bynli="events"';
        $attrs .= ' data-team="'  . esc_attr($team)        . '"';
        $attrs .= ' data-limit="' . esc_attr((string)$limit) . '"';
        $attrs .= ' data-style="' . esc_attr($style)       . '"';
        $attrs .= ' data-scope="' . esc_attr($scope)       . '"';

        return '<div' . $attrs . '></div>';
    }

    // ── Donate ─────────────────────────────────────────────────────
    public function render_donate($atts = []): string {
        $a = shortcode_atts([
            'team'           => '',
            'amounts'        => '',
            'default_amount' => '',
            'cause'          => '',
            'cause_label'    => '',
            'style'          => 'card',    // card | button
            'modal'          => '',         // "1" to host in iframe modal
            'label'          => '',
        ], (array) $atts, 'bynli-donate');

        $team = strtolower((string) $a['team']);
        if (!preg_match('/^[a-z0-9\-]{3,100}$/', $team)) {
            return '<!-- bynli-donate: bad or missing team slug -->';
        }
        $this->need_loader();

        $style = in_array($a['style'], ['card', 'button'], true) ? $a['style'] : 'card';

        $attrs  = ' data-bynli="donate"';
        $attrs .= ' data-team="'  . esc_attr($team)  . '"';
        $attrs .= ' data-style="' . esc_attr($style) . '"';
        if ($a['amounts']        !== '') $attrs .= ' data-amounts="'        . esc_attr($a['amounts'])        . '"';
        if ($a['default_amount'] !== '') $attrs .= ' data-default-amount="' . esc_attr($a['default_amount']) . '"';
        if ($a['cause']          !== '') $attrs .= ' data-cause="'          . esc_attr($a['cause'])          . '"';
        if ($a['cause_label']    !== '') $attrs .= ' data-cause-label="'    . esc_attr($a['cause_label'])    . '"';
        if ($a['label']          !== '') $attrs .= ' data-label="'          . esc_attr($a['label'])          . '"';
        if ((string)$a['modal']  === '1') $attrs .= ' data-modal="1"';
        $browser_key = Bynli_Connect_Browser_Key::get();
        if ($browser_key !== '') $attrs .= ' data-key="' . esc_attr($browser_key) . '"';

        return '<div' . $attrs . '></div>';
    }
}
