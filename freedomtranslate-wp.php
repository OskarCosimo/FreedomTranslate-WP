<?php // freedomtranslate-wp.php
/*
Plugin Name: FreedomTranslate WP
Description: Translate with AI or remote URL with API + custom database cache, role-based credits system, and static strings manager.
Version: 2.5.7
Author: thefreedom
Text Domain: freedomtranslate-wp
Requires at least: 5.8
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
*/

defined('ABSPATH') or die('No script kiddies please!');

// Plugin constants
define('FREEDOMTRANSLATE_VERSION',                      '2.5.7');
define('FREEDOMTRANSLATE_CACHE_GROUP',                  'freedomtranslate_cache');
define('FREEDOMTRANSLATE_API_URL_OPTION',               'freedomtranslate_api_url');
define('FREEDOMTRANSLATE_API_URL_DEFAULT',              'http://localhost:5000/translate');
define('FREEDOMTRANSLATE_API_KEY_OPTION',               'freedomtranslate_api_key');
define('FREEDOMTRANSLATE_GOOGLE_API_KEY_OPTION',        'freedomtranslate_google_api_key');
define('FREEDOMTRANSLATE_LANGUAGES_OPTION',             'freedomtranslate_languages');
define('FREEDOMTRANSLATE_ALLOWED_AUTHOR_LANGS_OPTION',  'freedomtranslate_allowed_author_langs');
define('FREEDOMTRANSLATE_WORDS_EXCLUDE_OPTION',         'freedomtranslate_words_exclude');
define('FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION',   'freedomtranslate_service');
define('FREEDOMTRANSLATE_LANG_DETECTION_MODE_OPTION',   'freedomtranslate_lang_detection_mode');
define('FREEDOMTRANSLATE_DEFAULT_LANG_OPTION',          'freedomtranslate_default_lang');
define('FREEDOMTRANSLATE_CACHE_TTL_OPTION',             'freedomtranslate_cache_ttl_global');
define('FREEDOMTRANSLATE_AUTO_INJECT_OPTION',           'freedomtranslate_auto_inject');
define('FREEDOMTRANSLATE_STATIC_STRINGS_OPTION',        'freedomtranslate_static_strings');
define('FREEDOMTRANSLATE_MAX_CONCURRENT_OPTION',        'freedomtranslate_max_concurrent_jobs');
define('FREEDOMTRANSLATE_PREWARM_OPTION',               'freedomtranslate_prewarm_on_save');
define('FREEDOMTRANSLATE_CHUNK_SIZE_OPTION',            'freedomtranslate_chunk_size');
define('FREEDOMTRANSLATE_NUM_CTX_OPTION',               'freedomtranslate_num_ctx');
define('FREEDOMTRANSLATE_OPENAI_MODEL_OPTION',          'freedomtranslate_openai_model');
define('FREEDOMTRANSLATE_OPENAI_MAX_TOKENS_OPTION',     'freedomtranslate_openai_max_tokens');
define('FREEDOMTRANSLATE_OPENAI_DISABLE_THINK_OPTION',  'freedomtranslate_openai_disable_think');
define('FREEDOMTRANSLATE_OPENAI_REP_PENALTY_OPTION',    'freedomtranslate_openai_repetition_penalty');
define('FREEDOMTRANSLATE_OPENAI_REP_CTX_OPTION',        'freedomtranslate_openai_repetition_context_size');
define('FREEDOMTRANSLATE_OPENAI_FREQ_PENALTY_OPTION',   'freedomtranslate_openai_frequency_penalty');
define('FREEDOMTRANSLATE_OPENAI_STOP_OPTION',           'freedomtranslate_openai_stop_sequences');
define('FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION',        'freedomtranslate_seo_permalinks');
define('FREEDOMTRANSLATE_AI_LABEL_ENABLE_OPTION',       'freedomtranslate_ai_label_enable');
define('FREEDOMTRANSLATE_AI_LABEL_TEXT_OPTION',         'freedomtranslate_ai_label_text');

// Credits & RBAC constants
define('FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION',       'freedomtranslate_credits_enabled');
define('FREEDOMTRANSLATE_CREDITS_GLOBAL_LIMIT_OPTION',  'freedomtranslate_credits_global_limit');
define('FREEDOMTRANSLATE_CREDITS_PERIOD_OPTION',        'freedomtranslate_credits_period');
define('FREEDOMTRANSLATE_ALLOWED_ROLES_OPTION',         'freedomtranslate_allowed_roles');
define('FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION',  'freedomtranslate_allow_editor_strings');
define('FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION',   'freedomtranslate_credits_string_cost');

/**
 * Return list of backend/worker-only or large options that should NOT be autoloaded on every frontend request.
 *
 * @return string[]
 */
function freedomtranslate_get_non_autoload_options() {
    return [
        'freedomtranslate_db_version',
        'freedomtranslate_rewrite_rules_ver',
        'freedomtranslate_last_panic_time',
        'freedomtranslate_ollama_model',
        'freedomtranslate_keep_alive',
        'freedomtranslate_ollama_disable_think',
        'freedomtranslate_api_timeout',
        FREEDOMTRANSLATE_STATIC_STRINGS_OPTION,
        FREEDOMTRANSLATE_API_URL_OPTION,
        FREEDOMTRANSLATE_API_KEY_OPTION,
        FREEDOMTRANSLATE_GOOGLE_API_KEY_OPTION,
        FREEDOMTRANSLATE_WORDS_EXCLUDE_OPTION,
        FREEDOMTRANSLATE_MAX_CONCURRENT_OPTION,
        FREEDOMTRANSLATE_PREWARM_OPTION,
        FREEDOMTRANSLATE_CHUNK_SIZE_OPTION,
        FREEDOMTRANSLATE_NUM_CTX_OPTION,
        FREEDOMTRANSLATE_OPENAI_MODEL_OPTION,
        FREEDOMTRANSLATE_OPENAI_MAX_TOKENS_OPTION,
        FREEDOMTRANSLATE_OPENAI_DISABLE_THINK_OPTION,
        FREEDOMTRANSLATE_OPENAI_REP_PENALTY_OPTION,
        FREEDOMTRANSLATE_OPENAI_REP_CTX_OPTION,
        FREEDOMTRANSLATE_OPENAI_FREQ_PENALTY_OPTION,
        FREEDOMTRANSLATE_OPENAI_STOP_OPTION,
        FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION,
        FREEDOMTRANSLATE_CREDITS_GLOBAL_LIMIT_OPTION,
        FREEDOMTRANSLATE_CREDITS_PERIOD_OPTION,
        FREEDOMTRANSLATE_ALLOWED_ROLES_OPTION,
        FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION,
        FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION,
        FREEDOMTRANSLATE_ALLOWED_AUTHOR_LANGS_OPTION,
    ];
}

/**
 * Validate and sanitize a custom API endpoint URL (strictly http/https with a valid host).
 *
 * @param string $raw_url Raw URL string.
 * @return string Sanitized URL or empty string if invalid.
 */
function freedomtranslate_sanitize_api_url($raw_url) {
    $raw_url = trim((string) $raw_url);
    if ($raw_url === '') {
        return '';
    }
    $clean = esc_url_raw($raw_url, ['http', 'https']);
    if ($clean === '') {
        return '';
    }
    $parsed = wp_parse_url($clean);
    if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
        return '';
    }
    $scheme = strtolower($parsed['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }
    return $clean;
}

/**
 * Acquire an atomic database-backed lock using the UNIQUE constraint on wp_options.option_name.
 *
 * @param string $lock_name    Unique lock identifier.
 * @param int    $ttl          Lock time-to-live in seconds.
 * @param int    $max_attempts Maximum spin attempts before giving up.
 * @param int    $sleep_us     Microseconds to sleep between attempts.
 * @return bool True if the lock was acquired, false otherwise.
 */
function freedomtranslate_acquire_lock($lock_name, $ttl = 10, $max_attempts = 20, $sleep_us = 25000) {
    global $wpdb;
    $option_key = '_ft_lock_' . sanitize_key($lock_name);
    $ttl        = max(1, (int) $ttl);

    for ($attempt = 0; $attempt < $max_attempts; $attempt++) {
        $now        = time();
        $expires_at = $now + $ttl;

        $inserted = $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                $option_key,
                (string) $expires_at
            )
        );

        if ($inserted) {
            return true;
        }

        // Evict expired lock atomically if stale
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
                $option_key,
                $now
            )
        );

        if ($attempt < ($max_attempts - 1) && $sleep_us > 0) {
            usleep($sleep_us);
        }
    }

    return false;
}

/**
 * Release an atomic database-backed lock.
 *
 * @param string $lock_name Unique lock identifier.
 */
function freedomtranslate_release_lock($lock_name) {
    global $wpdb;
    $option_key = '_ft_lock_' . sanitize_key($lock_name);
    $wpdb->delete($wpdb->options, ['option_name' => $option_key], ['%s']);
}

/**
 * Determine the true site source language reliably without being affected by user locale or switch_to_locale().
 *
 * @return string Two-letter language code.
 */
function freedomtranslate_get_site_source_lang() {
    if (defined('FREEDOMTRANSLATE_SITE_LANG')) {
        return FREEDOMTRANSLATE_SITE_LANG;
    }
    $wplang = get_option('WPLANG', '');
    if (!empty($wplang)) {
        return strtolower(substr((string) $wplang, 0, 2));
    }
    return 'en';
}

/**
 * Capture the true site language early on plugins_loaded before switch_to_locale() executes.
 */
add_action('plugins_loaded', function() {
    if (!defined('FREEDOMTRANSLATE_SITE_LANG')) {
        $wplang = get_option('WPLANG', '');
        $lang   = !empty($wplang) ? strtolower(substr((string) $wplang, 0, 2)) : 'en';
        define('FREEDOMTRANSLATE_SITE_LANG', $lang);
    }
}, 0);

/**
 * Enqueue admin scripts (jQuery UI Sortable & inline controllers) cleanly via the WordPress Enqueue API.
 */
add_action('admin_enqueue_scripts', function($hook) {
    if (isset($_GET['page']) && $_GET['page'] === 'freedomtranslate') {
        wp_enqueue_script('jquery-ui-sortable');
        wp_register_script('freedomtranslate-admin', '', ['jquery'], FREEDOMTRANSLATE_VERSION, true);
        wp_enqueue_script('freedomtranslate-admin');
    }
    if (in_array($hook, ['post.php', 'post-new.php'], true) && freedomtranslate_user_can_access()) {
        wp_register_script('freedomtranslate-metabox', '', [], FREEDOMTRANSLATE_VERSION, true);
        wp_enqueue_script('freedomtranslate-metabox');
    }
});

/**
 * Send a fire-and-forget cancellation request to the remote LibreTranslate-compatible server.
 *
 * @param string|array $hashkeys Job ID or list of job IDs.
 */
function freedomtranslate_cancel_remote_job($hashkeys) {
    $service = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    if ($service !== 'libretranslate') {
        return;
    }

    $api_url = freedomtranslate_sanitize_api_url(get_option(FREEDOMTRANSLATE_API_URL_OPTION, FREEDOMTRANSLATE_API_URL_DEFAULT));
    if ($api_url === '') {
        return;
    }

    $cancel_url = rtrim((string) preg_replace('#/translate$#i', '', $api_url), '/') . '/cancel';

    $body = is_array($hashkeys)
        ? wp_json_encode(['job_ids' => array_values($hashkeys)])
        : wp_json_encode(['job_id'  => $hashkeys]);

    wp_remote_post($cancel_url, [
        'body'     => $body,
        'headers'  => ['Content-Type' => 'application/json'],
        'timeout'  => 3,
        'blocking' => false,
    ]);
}

// ========================================================================
// 1. DATABASE SETUP & CUSTOM CACHE ENGINE
// ========================================================================

function freedomtranslate_install_db() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'freedomtranslate_cache';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
    hash_key varchar(64) NOT NULL,
    post_id bigint(20) NOT NULL DEFAULT 0,
    target_lang varchar(10) NOT NULL,
    translation longtext NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'completed',
    progress int(11) NOT NULL DEFAULT 0,
    total_chunks int(11) NOT NULL DEFAULT 0,
    expires_at datetime DEFAULT NULL,
    PRIMARY KEY  (hash_key),
    KEY post_id (post_id),
    KEY post_lang (post_id, target_lang),
    KEY status (status)
) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    // Ensure non-frontend/large options are marked autoload = 'no' to prevent wp_options autoload bloat
    $non_autoload = freedomtranslate_get_non_autoload_options();
    if (!empty($non_autoload)) {
        $placeholders = implode(', ', array_fill(0, count($non_autoload), '%s'));
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options} SET autoload = 'no' WHERE option_name IN ($placeholders)",
                $non_autoload
            )
        );
    }

    update_option('freedomtranslate_db_version', '1.5', false);
}
register_activation_hook(__FILE__, 'freedomtranslate_install_db');

add_action('admin_init', function() {
    if (get_option('freedomtranslate_db_version') !== '1.5') {
        freedomtranslate_install_db();
    }
});

/**
 * Invalidate in-memory and object-cache entries for a specific post (and optionally language).
 *
 * @param int    $post_id Post ID.
 * @param string $lang    Optional target language code. If empty, flushes all enabled languages for the post.
 */
function freedomtranslate_invalidate_post_object_cache($post_id, $lang = '') {
    $post_id = (int) $post_id;
    if ($post_id <= 0) {
        return;
    }

    if ($lang !== '') {
        wp_cache_delete("post_{$post_id}_{$lang}", FREEDOMTRANSLATE_CACHE_GROUP);
    } else {
        $all_langs = array_keys(freedomtranslate_get_all_languages());
        foreach ($all_langs as $code) {
            wp_cache_delete("post_{$post_id}_{$code}", FREEDOMTRANSLATE_CACHE_GROUP);
        }
    }

    if (isset($GLOBALS['freedomtranslate_runtime_post_cache'][$post_id])) {
        if ($lang !== '') {
            unset($GLOBALS['freedomtranslate_runtime_post_cache'][$post_id][$lang]);
        } else {
            unset($GLOBALS['freedomtranslate_runtime_post_cache'][$post_id]);
        }
    }
}

function freedomtranslate_update_progress($hash_key, $post_id, $lang, $progress, $status = 'processing', $total_chunks = 0) {
    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';
    $wpdb->replace($table, [
        'hash_key'     => $hash_key,
        'post_id'      => (int) $post_id,
        'target_lang'  => $lang,
        'translation'  => '',
        'status'       => $status,
        'progress'     => (int) $progress,
        'total_chunks' => (int) $total_chunks,
        'expires_at'   => null,
    ], ['%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s']);

    freedomtranslate_invalidate_post_object_cache($post_id, $lang);
}

function freedomtranslate_get_status_db($hash_key) {
    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';
    return $wpdb->get_row($wpdb->prepare("SELECT status, progress, total_chunks FROM {$table} WHERE hash_key = %s", $hash_key));
}

function freedomtranslate_get_cache($hash_key) {
    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';
    $row   = $wpdb->get_row($wpdb->prepare("SELECT translation, expires_at FROM {$table} WHERE hash_key = %s", $hash_key));

    if ($row) {
        if ($row->expires_at && strtotime($row->expires_at . ' UTC') < time()) {
            return false; // Expired
        }
        return $row->translation;
    }
    return false;
}

function freedomtranslate_set_cache($hash_key, $translation, $post_id, $target_lang, $ttl_seconds, $status = 'completed') {
    if ($status === 'completed' && trim((string) $translation) === '') {
        return false;
    }

    global $wpdb;
    $table   = $wpdb->prefix . 'freedomtranslate_cache';
    $expires = null;
    if ($ttl_seconds > 0) {
        $expires = gmdate('Y-m-d H:i:s', time() + (int) $ttl_seconds);
    }

    $result = $wpdb->replace($table, [
        'hash_key'     => $hash_key,
        'post_id'      => (int) $post_id,
        'target_lang'  => $target_lang,
        'translation'  => $translation,
        'status'       => $status,
        'progress'     => 100,
        'total_chunks' => 0,
        'expires_at'   => $expires,
    ], ['%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s']);

    if ($result === false) {
        return false;
    }

    if ($status === 'completed') {
        freedomtranslate_invalidate_post_object_cache($post_id, $target_lang);
    }

    return true;
}

/**
 * Repair malformed HTML tag prefixes emitted by LLMs (e.g. '<strong>C</</strong>onti')
 * that otherwise cause strip_tags() and wp_kses_post() to drop the rest of the document.
 *
 * @param string $html Raw HTML string returned by the translation engine.
 * @return string Repaired HTML string.
 */
function freedomtranslate_repair_broken_llm_tags($html) {
    $html = (string) $html;
    // Remove stray closing/opening tag prefixes immediately before another HTML tag
    $html = preg_replace('/<\/[a-zA-Z0-9]*\s*(?=<\/?[a-zA-Z!])/', '', $html) ?? $html;
    $html = preg_replace('/<\s*(?=<\/?[a-zA-Z!])/', '', $html) ?? $html;
    // Close opening tags with complete quoted attributes missing '>' before the next tag
    $html = preg_replace('/(<[a-zA-Z][a-zA-Z0-9]*(?:\s+[a-zA-Z0-9_:-]+=(?:"[^"]*"|\'[^\']*\'))+)\s*(?=<\/?[a-zA-Z!])/i', '$1>', $html) ?? $html;
    // Strip unclosed HTML comment openers so wp_kses_post() cannot eat trailing content
    if (strpos($html, '<!--') !== false) {
        $html = preg_replace('/<!--(?![\s\S]*?-->)/', '', $html) ?? $html;
    }
    // Strip dangling '<' or '</' left at the very end of the chunk
    $html = preg_replace('/<\s*\/?\s*$/', '', $html) ?? $html;
    return $html;
}

/**
 * Format a duration in seconds into a concise human-readable string (e.g. '45s', '12m 30s', '1h 15m').
 *
 * @param int $seconds Duration in seconds.
 * @return string Formatted duration.
 */
function freedomtranslate_format_duration($seconds) {
    $seconds = max(0, (int) $seconds);
    if ($seconds < 60) {
        return $seconds . 's';
    }
    $minutes = intdiv($seconds, 60);
    $rem_sec = $seconds % 60;
    if ($minutes < 60) {
        return $minutes . 'm ' . $rem_sec . 's';
    }
    $hours   = intdiv($minutes, 60);
    $rem_min = $minutes % 60;
    return $hours . 'h ' . $rem_min . 'm';
}

/**
 * Record the elapsed translation time of a chunk using an exponential moving average (EMA)
 * so slow cold-start first chunks do not distort the whole ETA.
 *
 * @param string $hash_key        Job hash key.
 * @param float  $elapsed_seconds Elapsed time in seconds for the chunk.
 */
function freedomtranslate_record_chunk_timing($hash_key, $elapsed_seconds, $meta = []) {
    $elapsed_seconds = (float) $elapsed_seconds;
    if ($hash_key === '' || $elapsed_seconds <= 0.05) {
        return;
    }

    $key     = 'ft_eta_' . $hash_key;
    $current = get_transient($key);

    if (!is_array($current) || empty($current['samples'])) {
        $avg     = $elapsed_seconds;
        $samples = 1;
    } elseif ((int) $current['samples'] === 1) {
        // Weight the second chunk more heavily to recover quickly from model cold-start latency
        $avg     = ((float) $current['avg'] * 0.25) + ($elapsed_seconds * 0.75);
        $samples = 2;
    } else {
        $avg     = ((float) $current['avg'] * 0.7) + ($elapsed_seconds * 0.3);
        $samples = (int) $current['samples'] + 1;
    }

    $meta = is_array($meta) ? $meta : [];

    set_transient($key, [
        'avg'      => $avg,
        'last'     => $elapsed_seconds,
        'samples'  => $samples,
        'updated'  => time(),
        'tokens'   => isset($meta['tokens']) ? (int) $meta['tokens'] : 0,
        'tok_s'    => isset($meta['tok_s']) ? (float) $meta['tok_s'] : 0.0,
        'thinking' => !empty($meta['thinking']),
        'fallback' => !empty($meta['fallback']),
        'retries'  => isset($meta['retries']) ? (int) $meta['retries'] : 0,
    ], DAY_IN_SECONDS);
}

/**
 * Build ETA and total estimated duration information for a queued/processing job.
 *
 * @param string $hash_key     Job hash key.
 * @param int    $done_chunks  Completed chunks count.
 * @param int    $total_chunks Total chunks count.
 * @param string $status       Current job status.
 * @return array{avg: float, eta_sec: int, total_sec: int, label: string}
 */
function freedomtranslate_get_eta_info($hash_key, $done_chunks, $total_chunks, $status) {
    $empty = [
        'avg'       => 0.0,
        'eta_sec'   => 0,
        'total_sec' => 0,
        'label'     => '',
    ];

    $total_chunks = (int) $total_chunks;
    $done_chunks  = (int) $done_chunks;
    if ($hash_key === '' || $total_chunks <= 0) {
        return $empty;
    }

    $data = get_transient('ft_eta_' . $hash_key);
    if (!is_array($data) || empty($data['avg'])) {
        return $empty;
    }

    $avg              = (float) $data['avg'];
    $remaining_chunks = max(0, $total_chunks - $done_chunks);
    $eta_sec          = (int) round($avg * $remaining_chunks);
    $total_sec        = (int) round($avg * $total_chunks);

    $avg_label = sprintf(
        /* translators: %s: average seconds per chunk */
        __('%ss/chunk', 'freedomtranslate-wp'),
        number_format($avg, 1, '.', '')
    );
    if ($status === 'processing' || $status === 'pending' || $status === 'paused' || $status === 'timeout') {
        $parts = [
            '~' . $avg_label,
            sprintf(
                /* translators: 1: estimated remaining duration, 2: estimated total duration */
                __('~%1$s left (of ~%2$s)', 'freedomtranslate-wp'),
                freedomtranslate_format_duration($eta_sec),
                freedomtranslate_format_duration($total_sec)
            ),
        ];
        if (!empty($data['tokens'])) {
            $tok_part = sprintf(
                /* translators: %d: generated token count */
                __('%d tok', 'freedomtranslate-wp'),
                (int) $data['tokens']
            );
            if (!empty($data['tok_s'])) {
                $tok_part .= ' (' . number_format((float) $data['tok_s'], 1, '.', '') . ' t/s)';
            }
            $parts[] = $tok_part;
        }
        if (!empty($data['retries'])) {
            $parts[] = sprintf(
                /* translators: %d: retry count */
                __('retries: %d', 'freedomtranslate-wp'),
                (int) $data['retries']
            );
        }
        if (!empty($data['thinking'])) {
            $parts[] = __('THINKING!', 'freedomtranslate-wp');
        }
        if (!empty($data['fallback'])) {
            $parts[] = __('FALLBACK', 'freedomtranslate-wp');
        }
        $label = implode(' • ', $parts);
    } else {
        $label = '';
    }

    return [
        'avg'       => $avg,
        'eta_sec'   => $eta_sec,
        'total_sec' => $total_sec,
        'label'     => $label,
    ];
}

/**
 * Sanitize translated HTML/title fragments before storing in the cache table to prevent Stored XSS.
 *
 * @param string $html     Translated string or HTML fragment.
 * @param bool   $is_title Whether the fragment belongs to a post/menu title.
 * @return string Sanitized output.
 */
function freedomtranslate_sanitize_translated_output($html, $is_title = false) {
    $html = (string) $html;
    if ($is_title) {
        $allowed_title_tags = [
            'em'     => [],
            'strong' => [],
            'i'      => [],
            'b'      => [],
            'span'   => ['class' => true, 'lang' => true, 'dir' => true],
            'code'   => [],
            'mark'   => [],
            'small'  => [],
            'sub'    => [],
            'sup'    => [],
            'br'     => [],
        ];
        return wp_kses($html, $allowed_title_tags);
    }
    return wp_kses_post($html);
}

// ========================================================================
// 1B. ROLE-BASED ACCESS CONTROL & CREDITS ENGINE (ADMIN-ONLY MUTATIONS)
// ========================================================================

/**
 * Get the list of WordPress role slugs allowed to access the translation workspace.
 */
function freedomtranslate_get_allowed_roles() {
    $roles = get_option(FREEDOMTRANSLATE_ALLOWED_ROLES_OPTION, false);
    if ($roles === false || !is_array($roles)) {
        return ['administrator', 'editor'];
    }
    if (!in_array('administrator', $roles, true)) {
        $roles[] = 'administrator';
    }
    return $roles;
}

/**
 * Check if a user has access to the FreedomTranslate translation workspace.
 */
function freedomtranslate_user_can_access($user_id = 0) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return false;
    }
    if (user_can($user_id, 'manage_options')) {
        return true;
    }
    $user = get_userdata($user_id);
    if (!$user || !is_array($user->roles)) {
        return false;
    }
    $allowed_roles = freedomtranslate_get_allowed_roles();
    foreach ($user->roles as $role) {
        if (in_array($role, $allowed_roles, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Check if a user can manage Static Strings (Admins, plus Editors/Moderators with edit_others_posts when enabled).
 */
function freedomtranslate_user_can_manage_strings($user_id = 0) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return false;
    }
    if (user_can($user_id, 'manage_options')) {
        return true;
    }
    if (!freedomtranslate_user_can_access($user_id)) {
        return false;
    }
    if (get_option(FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION, '1') === '1' && user_can($user_id, 'edit_others_posts')) {
        return true;
    }
    return false;
}

/**
 * Dynamically grant the virtual capability 'freedomtranslate_access' for admin menu gating.
 */
add_filter('user_has_cap', function($allcaps, $caps, $args, $user) {
    if (in_array('freedomtranslate_access', $caps, true) && $user && isset($user->ID)) {
        if (freedomtranslate_user_can_access($user->ID)) {
            $allcaps['freedomtranslate_access'] = true;
        }
    }
    return $allcaps;
}, 10, 4);

/**
 * Get the current credit period key and next reset label accurately using the WordPress site timezone.
 */
function freedomtranslate_get_current_credit_period_data() {
    $period = get_option(FREEDOMTRANSLATE_CREDITS_PERIOD_OPTION, 'monthly');
    if (!in_array($period, ['daily', 'monthly'], true)) {
        $period = 'monthly';
    }

    $tz = wp_timezone();

    if ($period === 'daily') {
        $key        = wp_date('Y-m-d');
        $next_dt    = new DateTimeImmutable('tomorrow midnight', $tz);
        $next_reset = wp_date(get_option('date_format') . ' ' . get_option('time_format'), $next_dt->getTimestamp(), $tz);
    } else {
        $key        = wp_date('Y-m');
        $next_dt    = new DateTimeImmutable('first day of next month midnight', $tz);
        $next_reset = wp_date(get_option('date_format'), $next_dt->getTimestamp(), $tz);
    }

    return [
        'period'     => $period,
        'period_key' => $key,
        'next_reset' => $next_reset,
    ];
}

/**
 * Format credit numbers cleanly (e.g. 50.00 -> 50, 49.40 -> 49.4).
 */
function freedomtranslate_format_credits($value) {
    $formatted = number_format(round((float) $value, 2), 2, '.', '');
    return rtrim(rtrim($formatted, '0'), '.');
}

/**
 * Retrieve credit balance and limit information for a specific user, performing lazy automatic period resets.
 *
 * @param int $user_id WordPress User ID.
 * @return array Credit details.
 */
function freedomtranslate_get_user_credits_info($user_id) {
    $user_id = intval($user_id);
    $enabled = (get_option(FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION, '1') === '1');

    $period_data  = freedomtranslate_get_current_credit_period_data();
    $global_limit = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_GLOBAL_LIMIT_OPTION, 50)), 2);

    $custom_raw = get_user_meta($user_id, '_freedomtranslate_credits_custom_limit', true);
    $is_custom  = ($custom_raw !== '' && $custom_raw !== false);
    $limit      = $is_custom ? round((float) $custom_raw, 2) : $global_limit;

    $stored_key = (string) get_user_meta($user_id, '_freedomtranslate_credits_period_key', true);
    $used       = round(max(0.0, (float) get_user_meta($user_id, '_freedomtranslate_credits_used', true)), 2);

    // Lazy automatic reset when entering a new period
    if ($stored_key !== $period_data['period_key']) {
        $used = 0.0;
        if ($user_id > 0) {
            update_user_meta($user_id, '_freedomtranslate_credits_used', 0);
            update_user_meta($user_id, '_freedomtranslate_credits_period_key', $period_data['period_key']);
        }
    }

    if (!$enabled || $limit <= -1.0) {
        $limit     = ($limit <= -1.0) ? -1.0 : $limit;
        $remaining = -1.0; // Unlimited
    } else {
        $remaining = round(max(0.0, $limit - $used), 2);
    }

    return [
        'enabled'    => $enabled,
        'period'     => $period_data['period'],
        'period_key' => $period_data['period_key'],
        'next_reset' => $period_data['next_reset'],
        'limit'      => $limit,
        'used'       => $used,
        'remaining'  => $remaining,
        'is_custom'  => $is_custom,
    ];
}

/**
 * Atomically check and consume translation credits for a user.
 * Supports fractional amounts (e.g., 1 for posts, 0.2 for static strings).
 *
 * @param int   $user_id WordPress User ID.
 * @param float $amount  Number of credits to consume.
 * @return bool True on success, false if insufficient credits.
 */
function freedomtranslate_consume_user_credits($user_id, $amount = 1.0) {
    $user_id = intval($user_id);
    $amount  = round((float) $amount, 2);

    if (get_option(FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION, '1') !== '1' || $amount <= 0.0) {
        return true;
    }
    if ($user_id <= 0) {
        return false;
    }

    $lock_name = 'credits_' . $user_id;
    if (!freedomtranslate_acquire_lock($lock_name, 5, 25, 25000)) {
        return false;
    }

    try {
        wp_cache_delete($user_id, 'user_meta');
        $info = freedomtranslate_get_user_credits_info($user_id);

        if ($info['limit'] <= -1.0) {
            return true;
        }

        if (round($info['remaining'], 2) < $amount) {
            return false;
        }

        $new_used = round($info['used'] + $amount, 2);
        update_user_meta($user_id, '_freedomtranslate_credits_used', $new_used);
        update_user_meta($user_id, '_freedomtranslate_credits_period_key', $info['period_key']);
        return true;
    } finally {
        freedomtranslate_release_lock($lock_name);
    }
}

/**
 * Return target languages that authors/editors are allowed to select when translating posts.
 */
function freedomtranslate_get_allowed_author_languages() {
    $enabled_site = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, array_keys(freedomtranslate_get_all_languages()));
    if (!is_array($enabled_site)) {
        $enabled_site = [];
    }

    $allowed_author = get_option(FREEDOMTRANSLATE_ALLOWED_AUTHOR_LANGS_OPTION, false);
    if ($allowed_author === false || !is_array($allowed_author)) {
        $site_lang = freedomtranslate_get_site_source_lang();
        return array_values(array_filter($enabled_site, function($code) use ($site_lang) {
            return $code !== $site_lang;
        }));
    }

    $site_lang = freedomtranslate_get_site_source_lang();
    return array_values(array_filter($enabled_site, function($code) use ($allowed_author, $site_lang) {
        return $code !== $site_lang && in_array($code, $allowed_author, true);
    }));
}

// ========================================================================
// 2. CORE & ROUTING LOGIC
// ========================================================================

/**
 * Helper function to cleanly inject the language code as a prefix into the URL path.
 */
function freedomtranslate_inject_lang_prefix($url, $lang) {
    $parsed = wp_parse_url($url);
    if (!is_array($parsed)) {
        return $url;
    }

    $home_host = wp_parse_url(home_url(), PHP_URL_HOST);
    if (!empty($parsed['host']) && !empty($home_host) && strcasecmp($parsed['host'], $home_host) !== 0) {
        return $url;
    }

    $scheme   = isset($parsed['scheme']) ? $parsed['scheme'] . '://' : '';
    $host     = isset($parsed['host']) ? $parsed['host'] : '';
    $port     = isset($parsed['port']) ? ':' . $parsed['port'] : '';
    $path     = isset($parsed['path']) ? $parsed['path'] : '';
    $query    = isset($parsed['query']) ? '?' . $parsed['query'] : '';
    $fragment = isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

    $site_path = wp_parse_url(home_url(), PHP_URL_PATH);
    $site_path = $site_path ? rtrim($site_path, '/') : '';

    $relative_path = $path;
    if ($site_path && strpos($path, $site_path) === 0) {
        $relative_path = substr($path, strlen($site_path));
    }

    // Prevent double language prefix injection
    if (preg_match('#^/([a-z]{2})(?:/|$)#i', '/' . ltrim($relative_path, '/'), $matches)) {
        $existing_lang = strtolower($matches[1]);
        if ($existing_lang === strtolower($lang) || freedomtranslate_is_language_enabled($existing_lang)) {
            return $url;
        }
    }

    if ($site_path && strpos($path, $site_path) === 0) {
        $new_path = $site_path . '/' . $lang . '/' . ltrim($relative_path, '/');
    } else {
        $new_path = '/' . $lang . '/' . ltrim($path, '/');
    }

    $new_path = (string) preg_replace('#/{2,}#', '/', $new_path);

    return $scheme . $host . $port . $new_path . $query . $fragment;
}

/**
 * 1. UNIVERSAL LINK FILTERING
 */
function freedomtranslate_register_link_filters() {
    if (is_admin()) {
        return;
    }

    $freedomtranslate_link_filters = [
        'the_permalink', 'post_link', 'page_link', 'post_type_link', 'attachment_link',
        'post_type_archive_link', 'category_link', 'tag_link', 'term_link',
        'author_link', 'day_link', 'month_link', 'year_link', 'search_link', 'get_pagenum_link',
    ];

    foreach ($freedomtranslate_link_filters as $filter) {
        add_filter($filter, function($url) {
            if (is_admin()) {
                return $url;
            }

            $lang      = freedomtranslate_get_user_lang();
            $site_lang = freedomtranslate_get_site_source_lang();

            if ($lang !== $site_lang) {
                if (get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0') === '1') {
                    return freedomtranslate_inject_lang_prefix($url, $lang);
                }
                return add_query_arg('freedomtranslate_lang', $lang, $url);
            }
            return $url;
        }, 999);
    }
}
add_action('template_redirect', 'freedomtranslate_register_link_filters', 20);

// 2. NATIVE WORDPRESS REWRITE RULES FOR LANGUAGE PREFIXES
add_filter('query_vars', function($vars) {
    $vars[] = 'ft_lang';
    return $vars;
});

add_filter('rewrite_rules_array', 'freedomtranslate_add_language_rewrite_rules', 999);

function freedomtranslate_add_language_rewrite_rules($rules) {
    if (get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0') !== '1') {
        return $rules;
    }

    $enabled_langs = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, []);
    if (!is_array($enabled_langs) || empty($enabled_langs)) {
        return $rules;
    }

    $valid_langs = [];
    foreach ($enabled_langs as $code) {
        $code = strtolower(trim((string) $code));
        if (preg_match('/^[a-z]{2}$/', $code)) {
            $valid_langs[] = preg_quote($code, '/');
        }
    }

    if (empty($valid_langs)) {
        return $rules;
    }

    $lang_pattern = '(' . implode('|', $valid_langs) . ')';
    $lang_rules   = [];

    // Language homepage rule (e.g. /it/ -> index.php?ft_lang=it)
    $lang_rules[$lang_pattern . '/?$'] = 'index.php?ft_lang=$matches[1]';

    foreach ($rules as $regex => $query) {
        if (!is_string($query) || strpos($query, 'index.php') !== 0) {
            continue;
        }

        $clean_regex = ltrim($regex, '^');
        if ($clean_regex === '' || $clean_regex === '$') {
            continue;
        }

        // Skip system/API endpoints that should never have a language prefix
        if (preg_match('/^(?:robots\\\\?\.txt|favicon\\\\?\.ico|wp-json|wp-sitemap|sitemap|\\\\?\.well-known)/i', $clean_regex)) {
            continue;
        }

        // Shift capture group indices by +1 because $matches[1] is now the language code
        $shifted_query = (string) preg_replace_callback('/\$matches\[(\d+)\]/', function($m) {
            return '$matches[' . ((int) $m[1] + 1) . ']';
        }, $query);

        $separator = (strpos($shifted_query, '?') !== false) ? '&' : '?';
        // Wrap $clean_regex in a non-capturing group to preserve regex precedence when rules contain '|'
        $lang_rules[$lang_pattern . '/(?:' . $clean_regex . ')'] = $shifted_query . $separator . 'ft_lang=$matches[1]';
    }

    return $lang_rules + $rules;
}

add_filter('request', 'freedomtranslate_parse_pretty_lang_request', 1);

function freedomtranslate_parse_pretty_lang_request($query_vars) {
    if (is_admin() || get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0') !== '1') {
        return $query_vars;
    }

    if (!empty($query_vars['ft_lang'])) {
        $lang_code = strtolower(sanitize_text_field((string) $query_vars['ft_lang']));
        if (freedomtranslate_is_language_enabled($lang_code)) {
            if (!defined('FREEDOMTRANSLATE_IS_PRETTY_URL')) {
                define('FREEDOMTRANSLATE_IS_PRETTY_URL', $lang_code);
            }
            if (!defined('FT_IS_PRETTY_URL')) {
                // Backward-compatibility alias
                define('FT_IS_PRETTY_URL', $lang_code);
            }
            $GLOBALS['freedomtranslate_pretty_lang'] = $lang_code;
        }
        // Remove ft_lang so static front page (page_on_front) and WP_Query work cleanly
        unset($query_vars['ft_lang']);
    }

    return $query_vars;
}

/**
 * Resolve SEO language-prefixed URLs before WP::parse_request() runs so pages, custom post types,
 * and plugin endpoints always match natively without rewrite rule ordering conflicts.
 */
add_filter('do_parse_request', function($do_parse, $wp, $extra_query_vars) {
    if (!$do_parse || is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return $do_parse;
    }
    if (get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0') !== '1') {
        return $do_parse;
    }
    if (empty($_SERVER['REQUEST_URI'])) {
        return $do_parse;
    }

    $raw_uri   = (string) preg_replace('/[\x00-\x1F\x7F]/', '', wp_unslash((string) $_SERVER['REQUEST_URI']));
    $q_pos     = strpos($raw_uri, '?');
    $uri_path  = ($q_pos !== false) ? substr($raw_uri, 0, $q_pos) : $raw_uri;
    $uri_query = ($q_pos !== false) ? substr($raw_uri, $q_pos) : '';

    $site_path = wp_parse_url(home_url(), PHP_URL_PATH);
    $site_path = $site_path ? rtrim($site_path, '/') : '';

    $rel_path = $uri_path;
    if ($site_path !== '' && strpos($uri_path, $site_path) === 0) {
        $rel_path = substr($uri_path, strlen($site_path));
    }

    if (preg_match('#^/([a-z]{2})(/.*)?$#i', '/' . ltrim($rel_path, '/'), $matches)) {
        $lang_code = strtolower($matches[1]);
        $rest_path = (isset($matches[2]) && $matches[2] !== '') ? $matches[2] : '/';

        // Do not intercept system or API endpoints
        if (preg_match('#^/(?:wp-json|wp-sitemap|sitemap|robots\.txt|favicon\.ico|\.well-known|wp-admin|wp-content|wp-includes)(?:/|$)#i', $rest_path)) {
            return $do_parse;
        }

        if (freedomtranslate_is_language_enabled($lang_code)) {
            if (!defined('FREEDOMTRANSLATE_IS_PRETTY_URL')) {
                define('FREEDOMTRANSLATE_IS_PRETTY_URL', $lang_code);
            }
            if (!defined('FT_IS_PRETTY_URL')) {
                // Backward-compatibility alias
                define('FT_IS_PRETTY_URL', $lang_code);
            }
            $GLOBALS['freedomtranslate_pretty_lang']     = $lang_code;
            $GLOBALS['freedomtranslate_orig_request_uri'] = $_SERVER['REQUEST_URI'];

            $new_uri_path           = ($site_path !== '' ? $site_path : '') . $rest_path;
            $_SERVER['REQUEST_URI'] = $new_uri_path . $uri_query;

            if (!empty($_SERVER['PATH_INFO'])) {
                $GLOBALS['freedomtranslate_orig_path_info'] = $_SERVER['PATH_INFO'];
                $raw_path_info                              = wp_unslash((string) $_SERVER['PATH_INFO']);
                $stripped_pi                                = preg_replace('#^/' . preg_quote($lang_code, '#') . '(?:/|$)#i', '/', $raw_path_info);
                $_SERVER['PATH_INFO']                       = ($stripped_pi !== null && $stripped_pi !== '') ? $stripped_pi : '/';
            }
        }
    }

    return $do_parse;
}, 1, 3);

/**
 * Restore the original REQUEST_URI and PATH_INFO immediately after WP::parse_request() finishes
 * so canonical redirects, SEO redirector, and downstream hooks see the prefixed URL.
 */
function freedomtranslate_restore_original_request_vars() {
    if (isset($GLOBALS['freedomtranslate_orig_request_uri'])) {
        $_SERVER['REQUEST_URI'] = $GLOBALS['freedomtranslate_orig_request_uri'];
        unset($GLOBALS['freedomtranslate_orig_request_uri']);
    }
    if (isset($GLOBALS['freedomtranslate_orig_path_info'])) {
        $_SERVER['PATH_INFO'] = $GLOBALS['freedomtranslate_orig_path_info'];
        unset($GLOBALS['freedomtranslate_orig_path_info']);
    }
}
add_action('parse_request', 'freedomtranslate_restore_original_request_vars', 0);
add_action('wp', 'freedomtranslate_restore_original_request_vars', 0);

// One-time automatic flush of rewrite rules after updating to native rules
add_action('admin_init', function() {
    if (get_option('freedomtranslate_rewrite_rules_ver') !== '2') {
        flush_rewrite_rules(false);
        update_option('freedomtranslate_rewrite_rules_ver', '2', false);
    }
});

// 3. HANDLE CANONICAL REDIRECTS & SEO PLUGIN CANONICAL TAGS SAFELY ON TRANSLATED URLS
add_filter('redirect_canonical', function($redirect_url, $requested_url) {
    $pretty_lang = defined('FREEDOMTRANSLATE_IS_PRETTY_URL')
        ? FREEDOMTRANSLATE_IS_PRETTY_URL
        : (defined('FT_IS_PRETTY_URL') ? FT_IS_PRETTY_URL : '');

    if ($pretty_lang === '') {
        return $redirect_url;
    }

    if (empty($redirect_url)) {
        return false;
    }

    $prefixed_redirect = freedomtranslate_inject_lang_prefix($redirect_url, $pretty_lang);
    $parsed_target     = wp_parse_url($prefixed_redirect);
    $target_uri        = (isset($parsed_target['path']) ? $parsed_target['path'] : '/')
        . (isset($parsed_target['query']) ? '?' . $parsed_target['query'] : '');

    $current_uri = isset($_SERVER['REQUEST_URI']) ? (string) preg_replace('/[\x00-\x1F\x7F]/', '', wp_unslash($_SERVER['REQUEST_URI'])) : '';
    if ($current_uri !== '' && $target_uri === $current_uri) {
        return false;
    }

    return $prefixed_redirect;
}, 10, 2);

add_filter('wpseo_canonical', function($canonical) {
    $pretty_lang = defined('FREEDOMTRANSLATE_IS_PRETTY_URL')
        ? FREEDOMTRANSLATE_IS_PRETTY_URL
        : (defined('FT_IS_PRETTY_URL') ? FT_IS_PRETTY_URL : '');

    if ($pretty_lang !== '' && is_string($canonical) && $canonical !== '') {
        return freedomtranslate_inject_lang_prefix($canonical, $pretty_lang);
    }
    return $canonical;
}, 10, 1);

add_filter('rank_math/frontend/canonical', function($canonical) {
    $pretty_lang = defined('FREEDOMTRANSLATE_IS_PRETTY_URL')
        ? FREEDOMTRANSLATE_IS_PRETTY_URL
        : (defined('FT_IS_PRETTY_URL') ? FT_IS_PRETTY_URL : '');

    if ($pretty_lang !== '' && is_string($canonical) && $canonical !== '') {
        return freedomtranslate_inject_lang_prefix($canonical, $pretty_lang);
    }
    return $canonical;
}, 10, 1);

add_action('template_redirect', function() {
    if ((defined('FREEDOMTRANSLATE_IS_PRETTY_URL') || defined('FT_IS_PRETTY_URL')) && is_404()) {
        nocache_headers();
    }
}, 999);

// 4. SMART SEO REDIRECTOR (CACHE-FRIENDLY)
add_action('template_redirect', 'freedomtranslate_seo_language_redirect', 1);

function freedomtranslate_seo_language_redirect() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $req_uri_raw = isset($_SERVER['REQUEST_URI']) ? (string) preg_replace('/[\x00-\x1F\x7F]/', '', wp_unslash($_SERVER['REQUEST_URI'])) : '';
    if (is_feed() || strpos($req_uri_raw, '/feed') !== false) {
        return;
    }

    if (get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0') !== '1') {
        return;
    }

    $site_source_lang = freedomtranslate_get_site_source_lang();

    $home_parsed = wp_parse_url(home_url());
    $scheme      = isset($home_parsed['scheme']) ? $home_parsed['scheme'] . '://' : (is_ssl() ? 'https://' : 'http://');
    $host        = isset($home_parsed['host']) ? $home_parsed['host'] : '';
    if (isset($home_parsed['port'])) {
        $host .= ':' . $home_parsed['port'];
    }
    if (empty($host)) {
        return;
    }
    $site_path  = isset($home_parsed['path']) ? rtrim($home_parsed['path'], '/') : '';
    $actual_uri = $req_uri_raw;

    $pretty_lang = defined('FREEDOMTRANSLATE_IS_PRETTY_URL')
        ? FREEDOMTRANSLATE_IS_PRETTY_URL
        : (defined('FT_IS_PRETTY_URL') ? FT_IS_PRETTY_URL : '');

    $has_explicit_query = false;
    $explicit_lang      = '';
    if (isset($_SERVER['QUERY_STRING'])) {
        parse_str(wp_unslash($_SERVER['QUERY_STRING']), $query_params);
        if (isset($query_params['freedomtranslate_lang']) && is_scalar($query_params['freedomtranslate_lang'])) {
            $candidate = sanitize_text_field((string) $query_params['freedomtranslate_lang']);
            if (freedomtranslate_is_language_enabled($candidate)) {
                $has_explicit_query = true;
                $explicit_lang      = $candidate;
            }
        }
    }

    if ($has_explicit_query) {
        // Prevent page cache plugins and proxies from caching explicit language switch redirects
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }

        $clean_uri = remove_query_arg('freedomtranslate_lang', $actual_uri);

        if ($pretty_lang !== '') {
            $prefix_pattern = '#^' . preg_quote($site_path . '/' . $pretty_lang, '#') . '(?:/|$)#i';
            $clean_uri      = (string) preg_replace($prefix_pattern, $site_path . '/', $clean_uri);
        }

        $clean_base_url = $scheme . $host . $clean_uri;

        if ($explicit_lang === $site_source_lang) {
            $redirect_url = $clean_base_url;
        } else {
            $redirect_url = freedomtranslate_inject_lang_prefix($clean_base_url, $explicit_lang);
        }

        nocache_headers();
        wp_safe_redirect(esc_url_raw($redirect_url), 302);
        exit;
    }

    if ($pretty_lang !== '') {
        return;
    }

    // Do not poison full-page or CDN caches on 200 OK default-language responses.
    // Only mark DONOTCACHEPAGE and emit nocache_headers() when an actual 302 redirect is dispatched.
    $target_lang = freedomtranslate_get_user_lang();
    if ($target_lang === $site_source_lang) {
        return;
    }

    $current_url  = $scheme . $host . $actual_uri;
    $redirect_url = freedomtranslate_inject_lang_prefix($current_url, $target_lang);

    if ($redirect_url !== $current_url) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        wp_safe_redirect(esc_url_raw($redirect_url), 302);
        exit;
    }
}

// 5. HELPER FUNCTIONS
function freedomtranslate_get_user_lang() {
    if (!empty($GLOBALS['freedomtranslate_pretty_lang']) && freedomtranslate_is_language_enabled($GLOBALS['freedomtranslate_pretty_lang'])) {
        return $GLOBALS['freedomtranslate_pretty_lang'];
    }
    if (isset($_GET['freedomtranslate_lang']) && is_scalar($_GET['freedomtranslate_lang'])) {
        $lang = sanitize_text_field(wp_unslash((string) $_GET['freedomtranslate_lang']));
        if (freedomtranslate_is_language_enabled($lang)) {
            return $lang;
        }
    }
    if (isset($_COOKIE['freedomtranslate_lang']) && is_scalar($_COOKIE['freedomtranslate_lang'])) {
        $lang = sanitize_text_field(wp_unslash((string) $_COOKIE['freedomtranslate_lang']));
        if (freedomtranslate_is_language_enabled($lang)) {
            return $lang;
        }
    }
    $site_lang      = freedomtranslate_get_site_source_lang();
    $detection_mode = get_option(FREEDOMTRANSLATE_LANG_DETECTION_MODE_OPTION, 'auto');
    if ($detection_mode === 'auto') {
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browser = strtolower(substr(sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_ACCEPT_LANGUAGE'])), 0, 2));
            return freedomtranslate_is_language_enabled($browser) ? $browser : $site_lang;
        }
    } else {
        $default_lang = get_option(FREEDOMTRANSLATE_DEFAULT_LANG_OPTION, $site_lang);
        return freedomtranslate_is_language_enabled($default_lang) ? $default_lang : $site_lang;
    }
    return $site_lang;
}

function freedomtranslate_is_language_enabled($lang) {
    $enabled = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, array_keys(freedomtranslate_get_all_languages()));
    return is_array($enabled) && in_array($lang, $enabled, true);
}

/**
 * Return a map of language_code => priority_index (0, 1, 2, ...) based on the admin drag-and-drop order.
 *
 * @return array<string, int>
 */
function freedomtranslate_get_language_priority_map() {
    $enabled = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, false);
    if (!is_array($enabled)) {
        $enabled = array_keys(freedomtranslate_get_all_languages());
    }
    $map = [];
    $idx = 0;
    foreach ($enabled as $code) {
        $code = strtolower(trim((string) $code));
        if ($code !== '' && !isset($map[$code])) {
            $map[$code] = $idx++;
        }
    }
    return $map;
}

/**
 * Fetch the highest-priority pending job according to the configured language order and content type.
 *
 * @return object|null Database row with hash_key, target_lang, post_id, or null if none pending.
 */
function freedomtranslate_get_next_pending_job() {
    global $wpdb;
    $table        = $wpdb->prefix . 'freedomtranslate_cache';
    $priority_map = freedomtranslate_get_language_priority_map();

    if (!empty($priority_map)) {
        $lang_codes   = array_keys($priority_map);
        $placeholders = implode(', ', array_fill(0, count($lang_codes), '%s'));
        $params       = array_merge(
            $lang_codes,
            $lang_codes,
            ['%\_the\_title', '%\_the\_content', '%\_the\_excerpt']
        );

        $sql = $wpdb->prepare(
            "SELECT hash_key, target_lang, post_id
             FROM {$table}
             WHERE status = 'pending'
             ORDER BY
                 CASE WHEN FIELD(LOWER(target_lang), $placeholders) = 0 THEN 999999 ELSE FIELD(LOWER(target_lang), $placeholders) END ASC,
                 post_id ASC,
                 CASE
                     WHEN hash_key LIKE %s THEN 1
                     WHEN hash_key LIKE %s THEN 2
                     WHEN hash_key LIKE %s THEN 3
                     ELSE 4
                 END ASC
             LIMIT 1",
            $params
        );
        return $wpdb->get_row($sql);
    }

    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT hash_key, target_lang, post_id
             FROM {$table}
             WHERE status = 'pending'
             ORDER BY
                 post_id ASC,
                 CASE
                     WHEN hash_key LIKE %s THEN 1
                     WHEN hash_key LIKE %s THEN 2
                     WHEN hash_key LIKE %s THEN 3
                     ELSE 4
                 END ASC
             LIMIT 1",
            '%\_the\_title',
            '%\_the\_content',
            '%\_the\_excerpt'
        )
    );
}

function freedomtranslate_get_all_languages() {
    return [
        'ar' => 'Arabic',     'az' => 'Azerbaijani', 'zh' => 'Chinese',    'cs' => 'Czech',
        'da' => 'Danish',     'nl' => 'Dutch',       'en' => 'English',    'fi' => 'Finnish',
        'fr' => 'Français',   'de' => 'Deutsch',     'el' => 'Greek',      'he' => 'Hebrew',
        'hi' => 'Hindi',      'hu' => 'Hungarian',   'id' => 'Indonesian', 'ga' => 'Irish',
        'it' => 'Italiano',   'ja' => 'Japanese',    'ko' => 'Korean',     'no' => 'Norwegian',
        'pl' => 'Polish',     'pt' => 'Português',   'ro' => 'Romanian',   'ru' => 'Русский',
        'sk' => 'Slovak',     'es' => 'Español',     'sv' => 'Swedish',    'tr' => 'Turkish',
        'uk' => 'Ukrainian',  'vi' => 'Vietnamese',
    ];
}

// Switch WordPress locale AFTER request parsing
add_action('wp', 'freedomtranslate_force_active_locale', 1);

function freedomtranslate_force_active_locale() {
    if (is_admin()) {
        return;
    }

    $user_lang = '';
    if (!empty($GLOBALS['freedomtranslate_pretty_lang'])) {
        $user_lang = $GLOBALS['freedomtranslate_pretty_lang'];
    } elseif (isset($_GET['freedomtranslate_lang']) && is_scalar($_GET['freedomtranslate_lang'])) {
        $user_lang = sanitize_text_field(wp_unslash((string) $_GET['freedomtranslate_lang']));
    } elseif (isset($_COOKIE['freedomtranslate_lang']) && is_scalar($_COOKIE['freedomtranslate_lang'])) {
        $user_lang = sanitize_text_field(wp_unslash((string) $_COOKIE['freedomtranslate_lang']));
    }

    if (empty($user_lang) || !freedomtranslate_is_language_enabled($user_lang)) {
        return;
    }

    $locales_map = [
        'ar' => 'ar',    'az' => 'az',    'zh' => 'zh_CN', 'cs' => 'cs_CZ',
        'da' => 'da_DK', 'nl' => 'nl_NL', 'en' => 'en_US', 'fi' => 'fi',
        'fr' => 'fr_FR', 'de' => 'de_DE', 'el' => 'el',    'he' => 'he_IL',
        'hi' => 'hi_IN', 'hu' => 'hu_HU', 'id' => 'id_ID', 'ga' => 'ga',
        'it' => 'it_IT', 'ja' => 'ja',    'ko' => 'ko_KR', 'no' => 'nb_NO',
        'pl' => 'pl_PL', 'pt' => 'pt_PT', 'ro' => 'ro_RO', 'ru' => 'ru_RU',
        'sk' => 'sk_SK', 'es' => 'es_ES', 'sv' => 'sv_SE', 'tr' => 'tr_TR',
        'uk' => 'uk',    'vi' => 'vi',
    ];

    if (isset($locales_map[$user_lang])) {
        $target_locale = $locales_map[$user_lang];
        if (get_locale() !== $target_locale) {
            switch_to_locale($target_locale);
        }
    }
}

// ========================================================================
// 3. SHORTCODES & FRONTEND ASSETS
// ========================================================================

add_action('wp_enqueue_scripts', function() {
    wp_register_style('freedomtranslate-frontend', false, [], FREEDOMTRANSLATE_VERSION);
    $css = '
    .freedomtranslate-selector-wrapper{display:inline-flex;align-items:center;gap:8px;}
    .freedomtranslate-selector-wrapper form{margin:0;display:inline;}
    .freedomtranslate-selector-wrapper select{padding:5px 10px;border-radius:4px;}
    .freedomtranslate-mode-indicator{font-size:18px;cursor:help;}
    #freedomtranslate-loader{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:999999;display:flex;align-items:center;justify-content:center;}
    .freedomtranslate-loader-content{background:#fff;padding:30px 50px;border-radius:10px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.3);}
    .freedomtranslate-spinner{border:4px solid #f3f3f3;border-top:4px solid #3498db;border-radius:50%;width:50px;height:50px;animation:freedomtranslate-spin 1s linear infinite;margin:0 auto 15px;}
    @keyframes freedomtranslate-spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
    .freedomtranslate-loader-content p{margin:0;font-size:16px;color:#333;font-weight:500;}
    ';
    wp_add_inline_style('freedomtranslate-frontend', $css);

    wp_register_script('freedomtranslate-frontend', '', [], FREEDOMTRANSLATE_VERSION, true);
    wp_add_inline_script('freedomtranslate-frontend', 'function freedomtranslateShowLoader(){var l=document.getElementById("freedomtranslate-loader");if(l)l.style.display="flex";}');

    // Sync pretty-URL language cookie via registered inline script without emitting Set-Cookie HTTP headers
    $pretty_lang = defined('FREEDOMTRANSLATE_IS_PRETTY_URL')
        ? FREEDOMTRANSLATE_IS_PRETTY_URL
        : (defined('FT_IS_PRETTY_URL') ? FT_IS_PRETTY_URL : '');

    if ($pretty_lang !== '' && preg_match('/^[a-z]{2}$/', $pretty_lang)) {
        wp_enqueue_script('freedomtranslate-frontend');
        $domain_js = (defined('COOKIE_DOMAIN') && COOKIE_DOMAIN !== '') ? '; domain=' . esc_js(COOKIE_DOMAIN) : '';
        $secure_js = is_ssl() ? '; Secure' : '';
        $cookie_js = 'document.cookie="freedomtranslate_lang=' . esc_js($pretty_lang) . '; path=/; max-age=' . (int) (DAY_IN_SECONDS * 30) . $domain_js . $secure_js . '; SameSite=Lax";';
        wp_add_inline_script('freedomtranslate-frontend', $cookie_js);
    }

    if (get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, '') === 'googlehash') {
        $post_id = get_the_ID();
        if (!($post_id && get_post_meta($post_id, '_freedomtranslate_exclude', true) === '1')) {
            $user_lang     = freedomtranslate_get_user_lang();
            $site_lang     = freedomtranslate_get_site_source_lang();
            $enabled_langs = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, array_keys(freedomtranslate_get_all_languages()));
            $valid_langs   = [];
            if (is_array($enabled_langs)) {
                foreach ($enabled_langs as $lc) {
                    $lc = strtolower(trim((string) $lc));
                    if (preg_match('/^[a-z]{2}$/', $lc)) {
                        $valid_langs[] = $lc;
                    }
                }
            }

            wp_register_script('freedomtranslate-google-init', '', [], FREEDOMTRANSLATE_VERSION, false);
            wp_enqueue_script('freedomtranslate-google-init');
            wp_add_inline_script(
                'freedomtranslate-google-init',
                'function freedomtranslateGoogleInit(){new google.translate.TranslateElement({pageLanguage:"' . esc_js($site_lang) . '"},"google_translate_element");}'
            );

            wp_enqueue_script(
                'freedomtranslate-google-translate',
                'https://translate.google.com/translate_a/element.js?cb=freedomtranslateGoogleInit',
                ['freedomtranslate-google-init'],
                null,
                true
            );

            $inline_redirect = '
            document.addEventListener("DOMContentLoaded",function(){
                var allowedLangs=' . wp_json_encode($valid_langs) . ';
                var m=document.cookie.match(new RegExp("(^| )freedomtranslate_lang=([a-zA-Z]{2})(?:;|$)"));
                var cookieLang=m?m[2].toLowerCase():"";
                var userLang=(cookieLang&&allowedLangs.indexOf(cookieLang)!==-1)?cookieLang:"' . esc_js($user_lang) . '";
                var siteLang="' . esc_js($site_lang) . '";
                if(allowedLangs.indexOf(userLang)!==-1&&userLang!==siteLang&&window.location.hash.indexOf("googtrans")===-1){
                    if(!sessionStorage.getItem("ft_google_redirected")){
                        sessionStorage.setItem("ft_google_redirected","1");
                        window.location.hash="googtrans("+siteLang+"|"+userLang+")";
                        window.location.reload();
                    }
                }
            });';
            wp_add_inline_script('freedomtranslate-google-translate', $inline_redirect);
        }
    }
});

add_action('wp_footer', function() {
    if (!empty($GLOBALS['freedomtranslate_has_selector'])) {
        echo '<div id="freedomtranslate-loader" style="display:none;"><div class="freedomtranslate-loader-content"><div class="freedomtranslate-spinner"></div><p>' . esc_html__('Translation loading...', 'freedomtranslate-wp') . '</p></div></div>';
    }
    if (get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, '') === 'googlehash') {
        $post_id = get_the_ID();
        if (!($post_id && get_post_meta($post_id, '_freedomtranslate_exclude', true) === '1')) {
            echo '<div id="google_translate_element" style="display:none;"></div>';
        }
    }
});

function freedomtranslate_language_selector_shortcode($atts) {
    $atts = shortcode_atts(['post_id' => get_the_ID()], $atts, 'freedomtranslate_selector');

    $all            = freedomtranslate_get_all_languages();
    $enabled        = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, array_keys($all));
    $current        = freedomtranslate_get_user_lang();
    $detection_mode = get_option(FREEDOMTRANSLATE_LANG_DETECTION_MODE_OPTION, 'auto');

    wp_enqueue_style('freedomtranslate-frontend');
    wp_enqueue_script('freedomtranslate-frontend');
    $GLOBALS['freedomtranslate_has_selector'] = true;

    $html  = '<div class="freedomtranslate-selector-wrapper">';
    $html .= '<form method="get" class="freedomtranslate-form">';
    $html .= '<select name="freedomtranslate_lang" onchange="freedomtranslateShowLoader(); this.form.submit();">';
    if (is_array($enabled)) {
        foreach ($enabled as $code) {
            if (isset($all[$code])) {
                $selected = ($code === $current) ? 'selected' : '';
                $html    .= sprintf('<option value="%s" %s>%s</option>', esc_attr($code), $selected, esc_html($all[$code]));
            }
        }
    }
    $html .= '</select>';

    foreach ($_GET as $key => $value) {
        if ($key !== 'freedomtranslate_lang' && is_scalar($value)) {
            $raw_key = wp_unslash((string) $key);
            if (preg_match('/^[a-zA-Z0-9_\-\.]+$/', $raw_key)) {
                $html .= sprintf(
                    '<input type="hidden" name="%s" value="%s">',
                    esc_attr($raw_key),
                    esc_attr(sanitize_text_field(wp_unslash((string) $value)))
                );
            }
        }
    }
    $html .= '</form>';
    $html .= ($detection_mode === 'manual')
        ? '<span class="freedomtranslate-mode-indicator" title="' . esc_attr__('Manual: initial language defined', 'freedomtranslate-wp') . '">&#128205;</span>'
        : '<span class="freedomtranslate-mode-indicator" title="' . esc_attr__('Automatic: browser-detected default', 'freedomtranslate-wp') . '">&#127758;</span>';
    $html .= '</div>';

    return $html;
}
add_shortcode('freedomtranslate_selector', 'freedomtranslate_language_selector_shortcode');

add_shortcode('ft_string', function($atts) {
    $atts = shortcode_atts(['id' => ''], $atts, 'ft_string');
    if (empty($atts['id'])) {
        return '';
    }

    static $strings_cache = null;
    if ($strings_cache === null) {
        $loaded        = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
        $strings_cache = is_array($loaded) ? $loaded : [];
    }

    if (!isset($strings_cache[$atts['id']])) {
        return '';
    }

    $user_lang        = freedomtranslate_get_user_lang();
    $site_source_lang = freedomtranslate_get_site_source_lang();

    if ($user_lang === $site_source_lang) {
        return esc_html($strings_cache[$atts['id']]['original']);
    }

    if (!empty($strings_cache[$atts['id']]['translations'][$user_lang])) {
        return esc_html($strings_cache[$atts['id']]['translations'][$user_lang]);
    }

    return esc_html($strings_cache[$atts['id']]['original']);
});

// ========================================================================
// 4. TRANSLATION APIS & HTML PROTECTION
// ========================================================================

function freedomtranslate_wrap_placeholder($token, $use_notranslate_span = true) {
    if ($use_notranslate_span) {
        return ' <span translate="no" class="notranslate">' . $token . '</span> ';
    }
    return ' ' . $token . ' ';
}

/**
 * Protect raw HTML/code/media blocks (<script>, <style>, <pre>, <code>, <svg>, <iframe>)
 * with placeholders before sending content to the translation engine.
 *
 * @param string $html                 HTML chunk.
 * @param bool   $use_notranslate_span Whether to wrap placeholder in a notranslate span.
 * @return array{0: string, 1: array<string, string>}
 */
function freedomtranslate_protect_raw_blocks($html, $use_notranslate_span = true) {
    $placeholders = [];

    if (preg_match_all('/<(script|style|pre|code|svg|iframe)\b[^>]*>[\s\S]*?<\/\1\s*>/i', (string) $html, $matches)) {
        $count = 0;
        foreach ($matches[0] as $match) {
            $ph         = '[[FTRAW_' . $count . ']]';
            $wrapped_ph = freedomtranslate_wrap_placeholder($ph, $use_notranslate_span);

            $placeholders[$ph] = $match;
            $pos = strpos($html, $match);
            if ($pos !== false) {
                $html = substr_replace($html, $wrapped_ph, $pos, strlen($match));
            }
            $count++;
        }
    }

    return [$html, $placeholders];
}

/**
 * Restore protected raw HTML/code/media blocks back into the translated chunk.
 *
 * @param string                $html         Translated HTML chunk.
 * @param array<string, string> $placeholders Map of placeholder => original block.
 * @return string Restored HTML chunk.
 */
function freedomtranslate_restore_raw_blocks($html, $placeholders) {
    $html = (string) $html;
    foreach ($placeholders as $ph => $original) {
        $token_regex  = freedomtranslate_build_placeholder_regex($ph);
        $span_pattern = '/\s*<span[^>]*translate="no"[^>]*>\s*' . $token_regex . '\s*<\/span>\s*/i';

        if (preg_match($span_pattern, $html)) {
            $html = preg_replace_callback($span_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        } else {
            $plain_pattern = '/ ?' . $token_regex . ' ?/i';
            $html = preg_replace_callback($plain_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        }
    }
    return $html;
}

function freedomtranslate_protect_shortcodes($html, $use_notranslate_span = true) {
    $placeholders = [];

    // Skip internal placeholders (e.g. [[FTWP_0]], [[FTRAW_0]], [PH_...]) to prevent nested double-wrapping
    if (preg_match_all('/(?<!\[)\[\/?(?!FTWP_|FTSC_|FTSPB|FTSPA|FTRAW_|PH_)(?:[a-zA-Z0-9_-]+)(?:\s+[^\]]+)?\](?!\])/s', $html, $matches)) {
        $count = 0;
        foreach ($matches[0] as $match) {
            $ph         = '[[FTSC_' . $count . ']]';
            $wrapped_ph = freedomtranslate_wrap_placeholder($ph, $use_notranslate_span);

            $placeholders[$ph] = $match;
            $pos = strpos($html, $match);
            if ($pos !== false) {
                $html = substr_replace($html, $wrapped_ph, $pos, strlen($match));
            }
            $count++;
        }
    }
    return [$html, $placeholders];
}

function freedomtranslate_protect_formatting_spaces($html, $use_notranslate_span = true) {
    $placeholders = [];
    $count        = 0;

    $pattern = '/(\s+)?(<\/?(?:a|b|i|u|em|strong|code|mark|small|del|ins|sub|sup)(?:\s+[^>]*)?>)(\s+)?/i';

    $replaced = preg_replace_callback($pattern, function($m) use (&$placeholders, &$count, $use_notranslate_span) {
        $ph_before = isset($m[1]) ? $m[1] : '';
        $tag       = isset($m[2]) ? $m[2] : '';
        $ph_after  = isset($m[3]) ? $m[3] : '';

        if ($ph_before !== '') {
            $token = '[[FTSPB' . $count . ']]';
            $placeholders[$token] = $ph_before;
            $ph_before = $use_notranslate_span ? '<span translate="no" class="notranslate">' . $token . '</span>' : $token;
        }

        if ($ph_after !== '') {
            $token = '[[FTSPA' . $count . ']]';
            $placeholders[$token] = $ph_after;
            $ph_after = $use_notranslate_span ? '<span translate="no" class="notranslate">' . $token . '</span>' : $token;
        }

        if ($ph_before !== '' || $ph_after !== '') {
            $count++;
        }

        return $ph_before . $tag . $ph_after;
    }, $html);

    return [$replaced ?? $html, $placeholders];
}

function freedomtranslate_translate_google_official($text, $source, $target, $format = 'text') {
    $api_key = trim((string) get_option(FREEDOMTRANSLATE_GOOGLE_API_KEY_OPTION, ''));
    if ($api_key === '') {
        return $text;
    }

    $timeout = (int) get_option('freedomtranslate_api_timeout', 120);

    $response = wp_remote_post('https://translation.googleapis.com/language/translate/v2', [
        'body'    => wp_json_encode(['q' => $text, 'source' => $source, 'target' => $target, 'format' => $format, 'key' => $api_key]),
        'headers' => ['Content-Type' => 'application/json'],
        'timeout' => $timeout,
    ]);

    if (is_wp_error($response)) {
        return $response;
    }

    $json = json_decode(wp_remote_retrieve_body($response), true);
    if (isset($json['data']['translations'][0]['translatedText'])) {
        return $json['data']['translations'][0]['translatedText'];
    }

    return new WP_Error('api_error', 'Missing translatedText');
}

function freedomtranslate_translate_libre($text, $source, $target, $format = 'text', $job_id = '') {
    $api_url = freedomtranslate_sanitize_api_url(get_option(FREEDOMTRANSLATE_API_URL_OPTION, FREEDOMTRANSLATE_API_URL_DEFAULT));
    if ($api_url === '') {
        return new WP_Error('invalid_api_url', 'Invalid LibreTranslate API URL');
    }

    $api_key = get_option(FREEDOMTRANSLATE_API_KEY_OPTION, '');
    $timeout = (int) get_option('freedomtranslate_api_timeout', 120);

    $body = [
        'q'      => $text,
        'source' => $source,
        'target' => $target,
        'format' => $format,
    ];

    if (!empty($job_id)) {
        $body['job_id'] = $job_id;
    }

    if (!empty($api_key)) {
        $body['api_key'] = $api_key;
    }

    $num_ctx         = (int) get_option(FREEDOMTRANSLATE_NUM_CTX_OPTION, 4096);
    $chars_per_chunk = (int) get_option(FREEDOMTRANSLATE_CHUNK_SIZE_OPTION, 500);
    $actual_len      = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);

    $dynamic_kill_switch = max($chars_per_chunk, $actual_len) + 1000;

    $body['options'] = [
        'num_ctx'     => $num_ctx > 0 ? $num_ctx : 4096,
        'num_predict' => $dynamic_kill_switch,
    ];

    $response = wp_remote_post($api_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode($body),
        'timeout' => $timeout,
    ]);

    if (is_wp_error($response)) {
        return $response;
    }

    $json = json_decode(wp_remote_retrieve_body($response), true);
    return isset($json['translatedText']) ? $json['translatedText'] : new WP_Error('apierror', 'Missing translatedText');
}

function freedomtranslate_clean_ollama_translation($text) {
    $text = (string) $text;
    
    $text = preg_replace('/<(?:think|thinking|thought|reasoning)>.*?<\/(?:think|thinking|thought|reasoning)>/is', '', $text) ?? $text;
    $text = preg_replace('/<(?:think|thinking|thought|reasoning)>[\s\S]*$/i', '', $text) ?? $text;

    $text = preg_replace('/\[THINK\][\s\S]*?\[\/THINK\]/i', '', $text) ?? $text;
    $text = preg_replace('/\[THINK\][\s\S]*$/i', '', $text) ?? $text;

    $text = preg_replace('/<\|channel>[\s\S]*?<channel\|>/i', '', $text) ?? $text;

    $text = preg_replace('/<\|channel>[^<]*/i', '', $text) ?? $text;
    $text = preg_replace('/<\|channel>/i', '', $text) ?? $text;
    $text = preg_replace('/<channel\|>/i', '', $text) ?? $text;
    
    $text = trim($text);

    $text = preg_replace('/^(Text:\s*|Testo:\s*|HTML:\s*)/i', '', $text) ?? $text;
    $text = preg_replace('/^```[a-zA-Z]*\s*/i', '', $text) ?? $text;
    $text = preg_replace('/\s*```$/', '', $text) ?? $text;

    return trim($text);
}

function freedomtranslate_translate_ollama($text, $source, $target, $format = 'text', $job_id = '', $temperature = 0.1) {
    $api_url = freedomtranslate_sanitize_api_url(get_option(FREEDOMTRANSLATE_API_URL_OPTION, 'http://localhost:11434/api/generate'));
    if ($api_url === '') {
        return new WP_Error('invalid_api_url', 'Invalid Ollama API URL');
    }

    if (strpos(strtolower($api_url), '/api/') === false) {
        $api_url = rtrim($api_url, '/') . '/api/generate';
    }

    $model_name = trim((string) get_option('freedomtranslate_ollama_model', ''));
    if ($model_name === '') {
        return new WP_Error('missing_model', 'No Ollama model configured in plugin settings');
    }

    $keep_alive    = get_option('freedomtranslate_keep_alive', '1m');
    $timeout       = (int) get_option('freedomtranslate_api_timeout', 120);
    $disable_think = (get_option('freedomtranslate_ollama_disable_think', '1') === '1');

    $lang_map = [
        'ar' => 'Arabic',     'az' => 'Azerbaijani', 'bg' => 'Bulgarian',  'zh' => 'Chinese',
        'cs' => 'Czech',      'da' => 'Danish',      'nl' => 'Dutch',      'en' => 'English',
        'fi' => 'Finnish',    'fr' => 'French',      'de' => 'German',     'el' => 'Greek',
        'he' => 'Hebrew',     'hi' => 'Hindi',       'hu' => 'Hungarian',  'id' => 'Indonesian',
        'ga' => 'Irish',      'it' => 'Italian',     'ja' => 'Japanese',   'ko' => 'Korean',
        'no' => 'Norwegian',  'pl' => 'Polish',      'pt' => 'Portuguese', 'ro' => 'Romanian',
        'ru' => 'Russian',    'sk' => 'Slovak',      'es' => 'Spanish',    'sv' => 'Swedish',
        'th' => 'Thai',       'tr' => 'Turkish',     'uk' => 'Ukrainian',  'vi' => 'Vietnamese',
    ];

    $full_source = isset($lang_map[strtolower($source)]) ? $lang_map[strtolower($source)] : $source;
    $full_target = isset($lang_map[strtolower($target)]) ? $lang_map[strtolower($target)] : $target;

    if ($disable_think) {
        $think_instruction = "/no_think\nYou are a direct translation engine. DO NOT THINK. DO NOT USE THINK TAGS.\n";
    } else {
        $think_instruction = "You are a professional translation engine.\n";
    }

    if ($format === 'html') {
        $prompt = $think_instruction .
                  "Translate ALL visible text (including quoted text and text inside <em>, <strong>, <a>) in the following HTML from {$full_source} to {$full_target}.\n" .
                  "CRITICAL RULES:\n" .
                  "- Translate 100% of the {$full_source} prose into {$full_target}. NEVER return untranslated {$full_source} sentences.\n" .
                  "- Preserve all HTML tags, attributes (href, src, class, id), spaces around inline tags, and placeholder tokens like [[FTWP_0]], [[FTSC_0]], [[FTSPB0]], [PH_...] untouched.\n" .
                  "- NEVER add spaces inside placeholder brackets (keep [[FTWP_0]] exact, never write [ [FTWP_0] ]).\n" .
                  "- Return ONLY the translated HTML.\n\n" .
                  "HTML to translate:\n{$text}";
    } else {
        $prompt = $think_instruction .
                  "Translate from {$full_source} to {$full_target}.\n" .
                  "CRITICAL RULE: Provide ONLY the translated {$full_target} text. NO explanations. NO introductions.\n\n" .
                  "Text to translate:\n{$text}";
    }

    $num_ctx     = (int) get_option(FREEDOMTRANSLATE_NUM_CTX_OPTION, 4096);
    $actual_len  = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    $num_predict = max(512, (int) ceil($actual_len * 1.5) + 256);

    $payload = [
        'model'      => $model_name,
        'prompt'     => $prompt,
        'stream'     => false,
        'raw'        => false,
        'keep_alive' => $keep_alive,
        'options'    => [
            'temperature' => $temperature,
            'top_p'       => 0.9,
            'num_predict' => $num_predict,
            'num_ctx'     => $num_ctx > 0 ? $num_ctx : 4096,
        ],
    ];

    if ($disable_think) {
        $payload['think'] = false;
    }

    $response = wp_remote_post($api_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode($payload),
        'timeout' => $timeout,
    ]);

    if (is_wp_error($response)) {
        return $response;
    }

    $json = json_decode(wp_remote_retrieve_body($response), true);

    if (isset($json['response'])) {
        $raw_response  = (string) $json['response'];
        $eval_count    = isset($json['eval_count']) ? (int) $json['eval_count'] : 0;
        $eval_duration = isset($json['eval_duration']) ? (float) $json['eval_duration'] : 0.0;
        $tok_s         = ($eval_count > 0 && $eval_duration > 0) ? round($eval_count / ($eval_duration / 1e9), 1) : 0.0;
        $has_reasoning = (
            (isset($json['thinking']) && trim((string) $json['thinking']) !== '') ||
            stripos($raw_response, '<think') !== false ||
            stripos($raw_response, '<reasoning') !== false ||
            stripos($raw_response, '[THINK') !== false ||
            stripos($raw_response, '<|channel') !== false
        );

        $GLOBALS['freedomtranslate_last_api_meta'] = [
            'tokens'   => $eval_count,
            'tok_s'    => $tok_s,
            'thinking' => $has_reasoning,
            'fallback' => false,
        ];

        return freedomtranslate_clean_ollama_translation($raw_response);
    }

    return new WP_Error('apierror', 'Missing response from Ollama API');
}

/**
 * Native OpenAI-compatible Chat Completions integration (OpenAI, MLX-LM, MLX-VLM, LM Studio, vLLM).
 */
function freedomtranslate_translate_openai($text, $source, $target, $format = 'text', $job_id = '', $temperature = 0.1) {
    $api_url = freedomtranslate_sanitize_api_url(get_option(FREEDOMTRANSLATE_API_URL_OPTION, 'https://api.openai.com/v1/chat/completions'));
    if ($api_url === '') {
        return new WP_Error('invalid_api_url', 'Invalid OpenAI-compatible API URL');
    }

    // Auto-complete standard OpenAI Chat Completions endpoint if only base host or /v1 is provided
    $lower_url = strtolower($api_url);
    if (strpos($lower_url, '/chat/completions') === false) {
        $trimmed = rtrim($api_url, '/');
        if (substr(strtolower($trimmed), -3) === '/v1') {
            $api_url = $trimmed . '/chat/completions';
        } else {
            $api_url = $trimmed . '/v1/chat/completions';
        }
    }

    $api_key    = trim((string) get_option(FREEDOMTRANSLATE_API_KEY_OPTION, ''));
    $model_name = trim((string) get_option(FREEDOMTRANSLATE_OPENAI_MODEL_OPTION, ''));
    if ($model_name === '') {
        return new WP_Error('missing_model', 'No OpenAI-compatible model configured in plugin settings');
    }

    $timeout            = (int) get_option('freedomtranslate_api_timeout', 120);
    $parsed_host        = wp_parse_url($api_url, PHP_URL_HOST);
    $is_official_openai = ($parsed_host && strcasecmp($parsed_host, 'api.openai.com') === 0);
    $disable_think      = (get_option(FREEDOMTRANSLATE_OPENAI_DISABLE_THINK_OPTION, '1') === '1');

    $lang_map = [
        'ar' => 'Arabic',     'az' => 'Azerbaijani', 'bg' => 'Bulgarian',  'zh' => 'Chinese',
        'cs' => 'Czech',      'da' => 'Danish',      'nl' => 'Dutch',      'en' => 'English',
        'fi' => 'Finnish',    'fr' => 'French',      'de' => 'German',     'el' => 'Greek',
        'he' => 'Hebrew',     'hi' => 'Hindi',       'hu' => 'Hungarian',  'id' => 'Indonesian',
        'ga' => 'Irish',      'it' => 'Italian',     'ja' => 'Japanese',   'ko' => 'Korean',
        'no' => 'Norwegian',  'pl' => 'Polish',      'pt' => 'Portuguese', 'ro' => 'Romanian',
        'ru' => 'Russian',    'sk' => 'Slovak',      'es' => 'Spanish',    'sv' => 'Swedish',
        'th' => 'Thai',       'tr' => 'Turkish',     'uk' => 'Ukrainian',  'vi' => 'Vietnamese',
    ];

    $full_source = isset($lang_map[strtolower($source)]) ? $lang_map[strtolower($source)] : $source;
    $full_target = isset($lang_map[strtolower($target)]) ? $lang_map[strtolower($target)] : $target;

    if (!$is_official_openai && $disable_think) {
        $think_instruction = "/no_think\nYou are a direct translation engine. DO NOT THINK. DO NOT USE THINK TAGS.\n";
    } else {
        $think_instruction = "You are a professional translation engine.\n";
    }

    if ($format === 'html') {
        $prompt = $think_instruction .
                  "Translate ALL visible text (including quoted text and text inside <em>, <strong>, <a>) in the following HTML from {$full_source} to {$full_target}.\n" .
                  "CRITICAL RULES:\n" .
                  "- Translate 100% of the {$full_source} prose into {$full_target}. NEVER return untranslated {$full_source} sentences.\n" .
                  "- Preserve all HTML tags, attributes (href, src, class, id), spaces around inline tags, and placeholder tokens like [[FTWP_0]], [[FTSC_0]], [[FTSPB0]], [PH_...] untouched.\n" .
                  "- NEVER add spaces inside placeholder brackets (keep [[FTWP_0]] exact, never write [ [FTWP_0] ]).\n" .
                  "- Return ONLY the translated HTML.\n\n" .
                  "HTML to translate:\n{$text}";
    } else {
        $prompt = $think_instruction .
                  "Translate from {$full_source} to {$full_target}.\n" .
                  "CRITICAL RULE: Provide ONLY the translated {$full_target} text. NO explanations. NO introductions.\n\n" .
                  "Text to translate:\n{$text}";
    }

    $configured_max      = max(64, (int) get_option(FREEDOMTRANSLATE_OPENAI_MAX_TOKENS_OPTION, 4096));
    $actual_len          = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    $max_tokens          = min($configured_max, max(512, (int) ceil($actual_len * 0.85) + 256));
    $is_openai_reasoning = ($is_official_openai && preg_match('/^(?:o[134]|gpt-5)/i', $model_name) === 1);

    $base_payload = [
        'model'    => $model_name,
        'messages' => [
            ['role' => 'user', 'content' => $prompt],
        ],
        'stream'   => false,
    ];

    if ($is_openai_reasoning) {
        // Official OpenAI reasoning models require max_completion_tokens and reject temperature/top_p
        $base_payload['max_completion_tokens'] = $max_tokens;
    } else {
        $base_payload['temperature'] = $temperature;
        $base_payload['top_p']       = 0.9;
        $base_payload['max_tokens']  = $max_tokens;
    }

    $payload = $base_payload;

    $freq_penalty = get_option(FREEDOMTRANSLATE_OPENAI_FREQ_PENALTY_OPTION, '');
    if (!$is_openai_reasoning && $freq_penalty !== '' && is_numeric($freq_penalty)) {
        $payload['frequency_penalty'] = (float) $freq_penalty;
    }

    $stop_raw = (string) get_option(FREEDOMTRANSLATE_OPENAI_STOP_OPTION, '');
    if (trim($stop_raw) !== '') {
        $stop_lines = preg_split('/\R/', $stop_raw);
        $stop_list  = is_array($stop_lines)
            ? array_values(array_filter(array_map('trim', $stop_lines), function($v) { return $v !== ''; }))
            : [];
        if (!empty($stop_list)) {
            $payload['stop'] = $stop_list;
        }
    }

    $thinking_only_payload = $base_payload;
    if (!$is_official_openai && $disable_think) {
        // Send both top-level enable_thinking (mlx_vlm.server) and chat_template_kwargs (mlx_lm/vLLM)
        $thinking_only_payload['enable_thinking']      = false;
        $thinking_only_payload['chat_template_kwargs'] = ['enable_thinking' => false];
        $payload['enable_thinking']                    = false;
        $payload['chat_template_kwargs']               = ['enable_thinking' => false];
    }

    if (!$is_official_openai) {
        $rep_penalty = get_option(FREEDOMTRANSLATE_OPENAI_REP_PENALTY_OPTION, '');
        if ($rep_penalty !== '' && is_numeric($rep_penalty) && (float) $rep_penalty > 0) {
            $payload['repetition_penalty'] = (float) $rep_penalty;
        }

        $rep_ctx = get_option(FREEDOMTRANSLATE_OPENAI_REP_CTX_OPTION, '');
        if ($rep_ctx !== '' && is_numeric($rep_ctx) && (int) $rep_ctx > 0) {
            $payload['repetition_context_size'] = (int) $rep_ctx;
        }
    }

    $headers = ['Content-Type' => 'application/json'];
    if ($api_key !== '') {
        $headers['Authorization'] = 'Bearer ' . $api_key;
    }

    $fallback_used = false;
    $response      = wp_remote_post($api_url, [
        'headers' => $headers,
        'body'    => wp_json_encode($payload),
        'timeout' => $timeout,
    ]);

    if (is_wp_error($response)) {
        return $response;
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $json        = json_decode(wp_remote_retrieve_body($response), true);

    // First fallback: drop optional penalties/stop while preserving thinking-disable flags
    if (in_array($status_code, [400, 422], true) && $payload !== $thinking_only_payload) {
        $fallback_used = true;
        $response      = wp_remote_post($api_url, [
            'headers' => $headers,
            'body'    => wp_json_encode($thinking_only_payload),
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $json        = json_decode(wp_remote_retrieve_body($response), true);
    }

    // Second fallback: bare OpenAI-compatible payload only if thinking flags themselves are rejected
    if (in_array($status_code, [400, 422], true) && $thinking_only_payload !== $base_payload) {
        $fallback_used = true;
        $response      = wp_remote_post($api_url, [
            'headers' => $headers,
            'body'    => wp_json_encode($base_payload),
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $json        = json_decode(wp_remote_retrieve_body($response), true);
    }

    if ($status_code >= 400 || isset($json['error'])) {
        $err_msg = isset($json['error']['message']) ? $json['error']['message'] : ('HTTP ' . $status_code);
        return new WP_Error('apierror', 'OpenAI Engine error: ' . $err_msg);
    }

    if (isset($json['choices'][0]['message']['content'])) {
        $message       = $json['choices'][0]['message'];
        $raw_content   = (string) $message['content'];
        $has_reasoning = (
            (isset($message['reasoning_content']) && trim((string) $message['reasoning_content']) !== '') ||
            (isset($message['reasoning']) && trim((string) $message['reasoning']) !== '') ||
            stripos($raw_content, '<think') !== false ||
            stripos($raw_content, '<reasoning') !== false ||
            stripos($raw_content, '[THINK') !== false ||
            stripos($raw_content, '<|channel') !== false
        );

        $reasoning_text = '';
        if (isset($message['reasoning_content'])) {
            $reasoning_text = (string) $message['reasoning_content'];
        } elseif (isset($message['reasoning'])) {
            $reasoning_text = (string) $message['reasoning'];
        }

        $GLOBALS['freedomtranslate_last_api_meta'] = [
            'tokens'        => isset($json['usage']['completion_tokens']) ? (int) $json['usage']['completion_tokens'] : 0,
            'tok_s'         => isset($json['timings']['predicted_per_second']) ? round((float) $json['timings']['predicted_per_second'], 1) : 0.0,
            'thinking'      => $has_reasoning,
            'fallback'      => $fallback_used,
            'finish_reason' => isset($json['choices'][0]['finish_reason']) ? (string) $json['choices'][0]['finish_reason'] : '',
            'reasoning_len' => strlen($reasoning_text),
            'raw_preview'   => substr($raw_content, 0, 1200),
        ];

        return freedomtranslate_clean_ollama_translation($raw_content);
    }

    return new WP_Error('apierror', 'Missing content from OpenAI-compatible API');
}

function freedomtranslate_do_api_translation($text, $source, $target, $format = 'text', $job_id = '', $temperature = 0.1) {
    $service = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    if ($service === 'google_official') {
        return freedomtranslate_translate_google_official($text, $source, $target, $format);
    } elseif ($service === 'ollama') {
        return freedomtranslate_translate_ollama($text, $source, $target, $format, $job_id, $temperature);
    } elseif ($service === 'openai') {
        return freedomtranslate_translate_openai($text, $source, $target, $format, $job_id, $temperature);
    }
    return freedomtranslate_translate_libre($text, $source, $target, $format, $job_id);
}

// (Section 4 - Resilient Placeholder Restoration)

/**
 * Build a regex pattern that matches a placeholder token even if an LLM inserts spaces inside brackets
 * (e.g., "[[FTWP_0]]", "[ [FTWP_0] ]", "[[ FTWP_0 ]]").
 *
 * @param string $placeholder Original placeholder token.
 * @return string Regex fragment without delimiters.
 */
function freedomtranslate_build_placeholder_regex($placeholder) {
    if (strpos($placeholder, '[[') === 0 && substr($placeholder, -2) === ']]') {
        $inner = substr($placeholder, 2, -2);
        return '\[\s*\[\s*' . preg_quote(trim($inner), '/') . '\s*\]\s*\]';
    }
    if (strpos($placeholder, '[') === 0 && substr($placeholder, -1) === ']') {
        $inner = substr($placeholder, 1, -1);
        return '\[\s*' . preg_quote(trim($inner), '/') . '\s*\]';
    }
    return preg_quote($placeholder, '/');
}

function freedomtranslate_restore_shortcodes($html, $placeholders) {
    $html = (string) $html;
    foreach ($placeholders as $ph => $original) {
        $token_regex  = freedomtranslate_build_placeholder_regex($ph);
        $span_pattern = '/\s*<span[^>]*translate="no"[^>]*>\s*' . $token_regex . '\s*<\/span>\s*/i';

        if (preg_match($span_pattern, $html)) {
            $html = preg_replace_callback($span_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        } else {
            $plain_pattern = '/ ?' . $token_regex . ' ?/i';
            $html = preg_replace_callback($plain_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        }
    }
    return $html;
}

function freedomtranslate_restore_gutenberg_blocks($html, $placeholders) {
    $html = (string) $html;
    foreach ($placeholders as $ph => $original) {
        $token_regex  = freedomtranslate_build_placeholder_regex($ph);
        $span_pattern = '/\s*<span[^>]*translate="no"[^>]*>\s*' . $token_regex . '\s*<\/span>\s*/i';

        if (preg_match($span_pattern, $html)) {
            $html = preg_replace_callback($span_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        } else {
            $plain_pattern = '/ ?' . $token_regex . ' ?/i';
            $html = preg_replace_callback($plain_pattern, function() use ($original) {
                return $original;
            }, $html) ?? $html;
        }
    }

    // Strip any unmapped Gutenberg placeholders even if brackets contain spaces
    $html = preg_replace('/ ?\[\s*\[\s*FTWP_\d+\s*\]\s*\] ?/i', '', $html) ?? $html;

    return $html;
}

function freedomtranslate_restore_formatting_spaces($html, $placeholders) {
    $html = (string) $html;
    foreach ($placeholders as $ph => $original_space) {
        $token_regex  = freedomtranslate_build_placeholder_regex($ph);
        $span_pattern = '/<span[^>]*translate="no"[^>]*>\s*' . $token_regex . '\s*<\/span>/i';

        if (preg_match($span_pattern, $html)) {
            $html = preg_replace_callback($span_pattern, function() use ($original_space) {
                return $original_space;
            }, $html) ?? $html;
        } else {
            $html = preg_replace_callback('/' . $token_regex . '/i', function() use ($original_space) {
                return $original_space;
            }, $html) ?? $html;
        }
    }
    return $html;
}

function freedomtranslate_protect_gutenberg_blocks($html, $use_notranslate_span = true) {
    $placeholders = [];

    if (preg_match_all('/<!--\s*\/?wp:[\s\S]*?-->/', $html, $matches)) {
        $count = 0;
        foreach ($matches[0] as $match) {
            $ph         = '[[FTWP_' . $count . ']]';
            $wrapped_ph = freedomtranslate_wrap_placeholder($ph, $use_notranslate_span);

            $placeholders[$ph] = $match;
            $pos = strpos($html, $match);
            if ($pos !== false) {
                $html = substr_replace($html, $wrapped_ph, $pos, strlen($match));
            }
            $count++;
        }
    }
    return [$html, $placeholders];
}

function freedomtranslate_restore_excluded_words_in_html($text, $placeholders) {
    $text = (string) $text;
    foreach ($placeholders as $placeholder => $original_word) {
        $token_regex = freedomtranslate_build_placeholder_regex($placeholder);
        $text = preg_replace_callback('/' . $token_regex . '/i', function() use ($original_word) {
            return $original_word;
        }, $text) ?? $text;
    }
    return $text;
}

function freedomtranslate_protect_excluded_words_in_html($html, $excluded_words) {
    if (empty($excluded_words) || !is_array($excluded_words) || trim((string) $html) === '') {
        return [$html, []];
    }

    $lower_fn = function_exists('mb_strtolower')
        ? function($s) { return mb_strtolower($s, 'UTF-8'); }
        : 'strtolower';
    $len_fn   = function_exists('mb_strlen')
        ? function($s) { return mb_strlen($s, 'UTF-8'); }
        : 'strlen';

    $word_map = [];
    foreach ($excluded_words as $word) {
        $word = trim((string) $word);
        if ($word === '') {
            continue;
        }
        $key = $lower_fn($word);
        if (!isset($word_map[$key])) {
            $word_map[$key] = [
                'word'        => $word,
                'len'         => $len_fn($word),
                'placeholder' => '[PH_' . strtoupper(substr(md5($key), 0, 8)) . ']',
            ];
        }
    }

    if (empty($word_map)) {
        return [$html, []];
    }

    // Sort longest phrases first so multi-word brand names match before shorter substrings
    uasort($word_map, function($a, $b) {
        return $b['len'] <=> $a['len'];
    });

    $quoted_terms = [];
    foreach ($word_map as $entry) {
        $quoted_terms[] = preg_quote($entry['word'], '/');
    }
    $combined_pattern = '/(?<!\w)(?:' . implode('|', $quoted_terms) . ')(?!\w)/ui';

    // Tokenize by HTML tags instead of using DOMDocument so partial chunks, stray </div>,
    // raw UTF-8 characters, and unescaped '&' entities are never truncated or entity-bloated
    $parts = preg_split('/(<[^>]*>)/s', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return [$html, []];
    }

    $placeholders = [];
    $in_raw_tag   = '';
    $result       = '';

    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }

        if ($part[0] === '<') {
            if ($in_raw_tag === '') {
                if (preg_match('/^<(script|style)\b(?![^>]*\/\s*>)/i', $part, $open_m)) {
                    $in_raw_tag = strtolower($open_m[1]);
                }
            } elseif (preg_match('/^<\/' . preg_quote($in_raw_tag, '/') . '\s*>/i', $part)) {
                $in_raw_tag = '';
            }
            $result .= $part;
            continue;
        }

        if ($in_raw_tag !== '' || !preg_match($combined_pattern, $part)) {
            $result .= $part;
            continue;
        }

        // Preserve existing placeholder tokens verbatim inside text segments
        $subparts = preg_split('/(\[\[\s*FT[A-Z0-9_]+\s*\]\]|\[\s*PH_[A-Z0-9]+\s*\])/i', $part, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($subparts)) {
            $subparts = [$part];
        }

        foreach ($subparts as $subpart) {
            if ($subpart === '' || preg_match('/^(?:\[\[\s*FT[A-Z0-9_]+\s*\]\]|\[\s*PH_[A-Z0-9]+\s*\])$/i', $subpart)) {
                $result .= $subpart;
                continue;
            }

            $replaced = preg_replace_callback($combined_pattern, function($m) use ($word_map, $lower_fn, &$placeholders) {
                $matched = $m[0];
                $lookup  = $lower_fn($matched);
                if (isset($word_map[$lookup])) {
                    $ph                = $word_map[$lookup]['placeholder'];
                    $placeholders[$ph] = $matched;
                    return $ph;
                }
                return $matched;
            }, $subpart);

            $result .= ($replaced !== null) ? $replaced : $subpart;
        }
    }

    return [$result, $placeholders];
}

function freedomtranslate_get_ttl_days($post_id = 0) {
    if ($post_id > 0) {
        $post_ttl = get_post_meta($post_id, '_freedomtranslate_cache_ttl', true);
        if ($post_ttl !== '' && (int) $post_ttl > 0) {
            return (int) $post_ttl;
        }
    }
    $global = get_option(FREEDOMTRANSLATE_CACHE_TTL_OPTION, 30);
    return (int) $global > 0 ? (int) $global : 30;
}

// ========================================================================
// 5. ASYNC WORKERS, CRON HELPERS & READ-ONLY BATCHED CACHE FILTERS
// ========================================================================

/**
 * Read scheduled cron events belonging to FreedomTranslate using the public 'cron' option
 * without calling private underscore-prefixed WordPress core functions.
 *
 * @return array<int, array<string, array<string, array>>>
 */
function freedomtranslate_get_plugin_cron_events() {
    $crons = get_option('cron', []);
    if (!is_array($crons)) {
        return [];
    }

    $plugin_hooks = [
        'freedomtranslate_async_translate'        => true,
        'freedomtranslate_async_string_translate' => true,
        'freedomtranslate_trigger_prewarm'        => true,
        'freedomtranslate_queue_watchdog'         => true,
    ];

    $result = [];
    foreach ($crons as $timestamp => $cron_hooks) {
        if (!is_numeric($timestamp) || !is_array($cron_hooks)) {
            continue;
        }
        $ts = (int) $timestamp;
        foreach ($cron_hooks as $hook => $events) {
            if (isset($plugin_hooks[$hook]) && is_array($events)) {
                $result[$ts][$hook] = $events;
            }
        }
    }
    return $result;
}

/**
 * Resolve the post_id associated with a scheduled freedomtranslate_async_translate cron event by hash_key.
 *
 * @param string $hash_key Job hash key.
 * @return int Post ID if found, 0 otherwise.
 */
function freedomtranslate_find_scheduled_job_post_id($hash_key) {
    $plugin_crons = freedomtranslate_get_plugin_cron_events();
    foreach ($plugin_crons as $cron_hooks) {
        if (!empty($cron_hooks['freedomtranslate_async_translate'])) {
            foreach ($cron_hooks['freedomtranslate_async_translate'] as $event) {
                if (isset($event['args'][0]) && $event['args'][0] === $hash_key) {
                    return isset($event['args'][3]) ? (int) $event['args'][3] : 0;
                }
            }
        }
    }
    return 0;
}

/**
 * Remove scheduled freedomtranslate_async_translate events matching one or more hash keys
 * using the public wp_unschedule_event() API.
 *
 * @param string|string[] $hash_keys Hash key or list of hash keys.
 * @return bool True if at least one event was unscheduled.
 */
function freedomtranslate_remove_crons_by_hash($hash_keys) {
    if (empty($hash_keys)) {
        return false;
    }
    if (!is_array($hash_keys)) {
        $hash_keys = [$hash_keys];
    }

    $plugin_crons = freedomtranslate_get_plugin_cron_events();
    $changed      = false;

    foreach ($plugin_crons as $timestamp => $cron_hooks) {
        if (!empty($cron_hooks['freedomtranslate_async_translate'])) {
            foreach ($cron_hooks['freedomtranslate_async_translate'] as $event) {
                if (isset($event['args'][0]) && in_array($event['args'][0], $hash_keys, true)) {
                    wp_unschedule_event((int) $timestamp, 'freedomtranslate_async_translate', $event['args']);
                    $changed = true;
                }
            }
        }
    }

    return $changed;
}

/**
 * Queue background translation tasks (title, content, excerpt) for a post and target language.
 *
 * @param int    $post_id   Post ID.
 * @param string $lang      Target language code.
 * @param int    $delay     Cron schedule offset in seconds.
 * @param bool   $overwrite Whether to wipe existing cache/chunks for this post+language.
 * @return int Number of scheduled jobs.
 */
function freedomtranslate_queue_post_language_jobs($post_id, $lang, &$delay = 5, $overwrite = true) {
    global $wpdb;
    $table     = $wpdb->prefix . 'freedomtranslate_cache';
    $post      = get_post($post_id);
    $site_lang = freedomtranslate_get_site_source_lang();

    if (!$post || $lang === $site_lang) {
        return 0;
    }

    $queued = 0;

    // Title job
    if (!empty($post->post_title)) {
        $t_hash = md5("post_{$post_id}_the_title_{$lang}") . '_the_title';
        if ($overwrite) {
            delete_transient('ft_debug_err_' . $t_hash);
            delete_transient('ft_eta_' . $t_hash);
            $wpdb->delete($table, ['hash_key' => $t_hash]);
            $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($t_hash . '_chunk_') . '%'));
        }
        if ($overwrite || !freedomtranslate_get_status_db($t_hash)) {
            freedomtranslate_update_progress($t_hash, $post_id, $lang, 0, 'pending');
            wp_schedule_single_event(time() + $delay, 'freedomtranslate_async_translate', [$t_hash, $site_lang, $lang, $post_id, uniqid('', true)]);
            $delay += 5;
            $queued++;
        }
    }

    // Content job
    if (!empty($post->post_content)) {
        $c_hash = md5("post_{$post_id}_the_content_{$lang}") . '_the_content';
        if ($overwrite) {
            delete_transient('ft_debug_err_' . $c_hash);
            delete_transient('ft_eta_' . $c_hash);
            $wpdb->delete($table, ['hash_key' => $c_hash]);
            $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($c_hash . '_chunk_') . '%'));
        }
        if ($overwrite || !freedomtranslate_get_status_db($c_hash)) {
            freedomtranslate_update_progress($c_hash, $post_id, $lang, 0, 'pending');
            wp_schedule_single_event(time() + $delay, 'freedomtranslate_async_translate', [$c_hash, $site_lang, $lang, $post_id, uniqid('', true)]);
            $delay += 45;
            $queued++;
        }
    }

    // Excerpt job
    if (!empty($post->post_excerpt)) {
        $e_hash = md5("post_{$post_id}_the_excerpt_{$lang}") . '_the_excerpt';
        if ($overwrite) {
            delete_transient('ft_debug_err_' . $e_hash);
            delete_transient('ft_eta_' . $e_hash);
            $wpdb->delete($table, ['hash_key' => $e_hash]);
            $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($e_hash . '_chunk_') . '%'));
        }
        if ($overwrite || !freedomtranslate_get_status_db($e_hash)) {
            freedomtranslate_update_progress($e_hash, $post_id, $lang, 0, 'pending');
            wp_schedule_single_event(time() + $delay, 'freedomtranslate_async_translate', [$e_hash, $site_lang, $lang, $post_id, uniqid('', true)]);
            $delay += 15;
            $queued++;
        }
    }

    freedomtranslate_invalidate_post_object_cache($post_id, $lang);

    return $queued;
}

add_action('freedomtranslate_async_string_translate', 'freedomtranslate_string_worker', 10, 5);

function freedomtranslate_string_worker($string_id, $text, $site_lang, $target_lang, $rand = '') {
    $worker_start_time = time();

    if ((int) get_option('freedomtranslate_last_panic_time', 0) > $worker_start_time) {
        return;
    }
    if (empty($string_id) || empty($target_lang)) {
        return;
    }

    $translated = freedomtranslate_do_api_translation($text, $site_lang, $target_lang, 'text');

    if (is_wp_error($translated)) {
        return;
    }

    $translated = sanitize_textarea_field((string) $translated);

    if ($translated !== $text && trim($translated) !== '') {
        $lock_name = 'static_strings';
        $locked    = freedomtranslate_acquire_lock($lock_name, 10, 30, 25000);

        try {
            wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
            $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
            if (!is_array($strings)) {
                $strings = [];
            }

            if (!isset($strings[$string_id])) {
                $strings[$string_id] = [
                    'original'     => $text,
                    'translations' => [],
                ];
            }

            $strings[$string_id]['translations'][$target_lang] = $translated;
            update_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, $strings, false);
        } finally {
            if ($locked) {
                freedomtranslate_release_lock($lock_name);
            }
        }
    }
}

function freedomtranslate_async_worker($hash_key, $site_lang, $user_lang, $post_id, $rand_id = '') {
    $worker_start_time = time();

    if (function_exists('set_time_limit')) {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (!in_array('set_time_limit', $disabled, true)) {
            set_time_limit(0);
        }
    }
    ignore_user_abort(true);

    $post = get_post($post_id);
    if (!$post) {
        return;
    }

    // Prevent concurrent workers from racing on the same job and corrupting chunks
    $api_timeout_lock = max(60, (int) get_option('freedomtranslate_api_timeout', 120));
    $job_lock_name    = 'job_' . md5($hash_key);
    $job_lock_held    = freedomtranslate_acquire_lock($job_lock_name, $api_timeout_lock + 60, 1, 0);
    if (!$job_lock_held) {
        return;
    }

    try {
    $max_concurrent = max(1, (int) get_option(FREEDOMTRANSLATE_MAX_CONCURRENT_OPTION, 2));
    $current_status = freedomtranslate_get_status_db($hash_key);
    if ($current_status && $current_status->status === 'completed') {
        return;
    }
    $is_processing = ($current_status && $current_status->status === 'processing');

    if (!$is_processing) {
        $lock_name = 'worker_startup';
        $locked    = freedomtranslate_acquire_lock($lock_name, 5, 25, 25000);

        try {
            global $wpdb;
            $table = $wpdb->prefix . 'freedomtranslate_cache';

            $active_count = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE status = 'processing' AND hash_key != %s",
                $hash_key
            ));

            if ($active_count >= $max_concurrent) {
                wp_schedule_single_event(time() + 10, 'freedomtranslate_async_translate', [$hash_key, $site_lang, $user_lang, (int) $post_id, uniqid('', true)]);
                return;
            }

            // Prevent a lower-priority cron event from jumping ahead of a higher-priority pending job
            $priority_job = freedomtranslate_get_next_pending_job();
            if ($priority_job && $priority_job->hash_key !== $hash_key) {
                freedomtranslate_remove_crons_by_hash([$hash_key, $priority_job->hash_key]);
                wp_schedule_single_event(time(), 'freedomtranslate_async_translate', [$priority_job->hash_key, $site_lang, $priority_job->target_lang, (int) $priority_job->post_id, uniqid('', true)]);
                wp_schedule_single_event(time() + 15, 'freedomtranslate_async_translate', [$hash_key, $site_lang, $user_lang, (int) $post_id, uniqid('', true)]);
                spawn_cron();
                return;
            }

            freedomtranslate_update_progress($hash_key, $post_id, $user_lang, 0, 'processing', 0);
        } finally {
            if ($locked) {
                freedomtranslate_release_lock($lock_name);
            }
        }
    }

    $is_title_job = ($post->post_type === 'nav_menu_item' || strpos($hash_key, 'title') !== false);

    if ($post->post_type === 'nav_menu_item') {
        $source_text = $post->post_title;
        if (trim((string) $source_text) === '') {
            $menu_item_type = get_post_meta($post_id, '_menu_item_type', true);
            $object_id      = get_post_meta($post_id, '_menu_item_object_id', true);
            if ($menu_item_type === 'post_type' && $object_id) {
                $source_text = get_the_title($object_id);
            } elseif ($menu_item_type === 'taxonomy' && $object_id) {
                $term = get_term($object_id);
                if ($term && !is_wp_error($term)) {
                    $source_text = $term->name;
                }
            }
        }
    } elseif (strpos($hash_key, 'title') !== false) {
        $source_text = $post->post_title;
    } elseif (strpos($hash_key, 'excerpt') !== false) {
        $source_text = $post->post_excerpt;
        if (trim((string) $source_text) === '') {
            $source_text = wp_trim_excerpt('', $post);
        }
    } else {
        $source_text = $post->post_content;
    }

    $service              = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    $use_notranslate_span = !in_array($service, ['ollama', 'openai'], true);
    $chunk_size           = (int) get_option(FREEDOMTRANSLATE_CHUNK_SIZE_OPTION, 500);

    $raw_chunks   = freedomtranslate_split_html_into_chunks((string) $source_text, $chunk_size);
    $total_chunks = count($raw_chunks);

    $current_status = freedomtranslate_get_status_db($hash_key);
    $done_chunks    = ($current_status && $current_status->status === 'processing') ? (int) $current_status->progress : 0;

    $excluded_words     = get_option(FREEDOMTRANSLATE_WORDS_EXCLUDE_OPTION, []);
    $start_time         = time();
    $api_timeout        = (int) get_option('freedomtranslate_api_timeout', 120);
    $max_execution_time = $api_timeout + 10;

    while ($done_chunks < $total_chunks) {
        if ((int) get_option('freedomtranslate_last_panic_time', 0) > $worker_start_time || get_transient('freedomtranslate_pause_' . $hash_key)) {
            if (get_transient('freedomtranslate_pause_' . $hash_key)) {
                delete_transient('freedomtranslate_pause_' . $hash_key);
                freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'paused', $total_chunks);
            }
            return;
        }

        $chunk_source = $raw_chunks[$done_chunks];

        list($protected_chunk, $wp_placeholders)  = freedomtranslate_protect_gutenberg_blocks($chunk_source, $use_notranslate_span);
        list($protected_chunk, $raw_placeholders) = freedomtranslate_protect_raw_blocks($protected_chunk, $use_notranslate_span);
        list($protected_chunk, $sc_placeholders)  = freedomtranslate_protect_shortcodes($protected_chunk, $use_notranslate_span);

        $space_placeholders = [];
        if ($use_notranslate_span) {
            list($protected_chunk, $space_placeholders) = freedomtranslate_protect_formatting_spaces($protected_chunk, true);
        }

        $ex_placeholders = [];
        if (!empty($excluded_words)) {
            list($protected_chunk, $ex_placeholders) = freedomtranslate_protect_excluded_words_in_html($protected_chunk, $excluded_words);
        }

        $translated_chunk = false;
        $max_retries      = 3;
        $retry_count      = 0;

        $plain_check = preg_replace('/\[\[FT[^\]]+\]\]|\[PH_[^\]]+\]/', '', $protected_chunk) ?? $protected_chunk;
        if (trim(wp_strip_all_tags($plain_check)) === '') {
            $chunk_hash = $hash_key . '_chunk_' . $done_chunks;
            if (!freedomtranslate_set_cache($chunk_hash, $chunk_source, $post_id, $user_lang, DAY_IN_SECONDS * 7, 'chunk_temp')) {
                global $wpdb;
                set_transient('ft_debug_err_' . $hash_key, [
                    'chunk'   => $done_chunks,
                    'reasons' => 'DB_WRITE_FAILED: ' . ($wpdb->last_error ?: 'Unknown DB error'),
                    'src'     => $chunk_source,
                    'ai_raw'  => 'N/A',
                    'time'    => current_time('mysql'),
                ], DAY_IN_SECONDS);
                freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'timeout', $total_chunks);
                return;
            }
            $done_chunks++;
            freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'processing', $total_chunks);
            continue;
        }

        $chunk_timer_start = microtime(true);
        while ($retry_count < $max_retries) {
            $temp                                      = ($retry_count === 0) ? 0.1 : (($retry_count === 1) ? 0.4 : 0.7);
            $GLOBALS['freedomtranslate_last_api_meta'] = [];
            $translated_chunk                          = freedomtranslate_do_api_translation($protected_chunk, $site_lang, $user_lang, 'html', $hash_key, $temp);

            if (!is_wp_error($translated_chunk)) {
                $raw_out          = freedomtranslate_repair_broken_llm_tags((string) $translated_chunk);
                $translated_chunk = $raw_out;
                $clean_src        = preg_replace('/\[\[FT[^\]]+\]\]|\[PH_[^\]]+\]/', '', $protected_chunk) ?? $protected_chunk;
                $clean_out        = preg_replace('/\[\[FT[^\]]+\]\]|\[PH_[^\]]+\]/', '', $raw_out) ?? $raw_out;
                $plain_src        = trim(wp_strip_all_tags($clean_src));
                $plain_out        = trim(wp_strip_all_tags($clean_out));
                $plain_len        = function_exists('mb_strlen') ? mb_strlen($plain_src, 'UTF-8') : strlen($plain_src);
                $out_len          = function_exists('mb_strlen') ? mb_strlen($plain_out, 'UTF-8') : strlen($plain_out);

                $has_think_leak  = (stripos($raw_out, '<|channel') !== false || stripos($raw_out, '<think') !== false);
                $is_empty_output = ($plain_out === '');
                $has_rep_loop    = (strlen($plain_out) <= 8000 && preg_match('/(.{10,80}?)\1{6,}/su', $plain_out) === 1);
                $is_untranslated = ($site_lang !== $user_lang && $plain_len > 40 && $plain_src === $plain_out);
                // Threshold of 0.25 catches severe LLM truncation while remaining safe for compact scripts (e.g. CJK)
                $is_truncated    = ($plain_len > 150 && $out_len < (int) floor($plain_len * 0.25));

                if ($has_think_leak || $is_empty_output || $has_rep_loop || $is_untranslated || $is_truncated) {
                    if ($has_think_leak && !$is_empty_output && !$is_truncated) {
                        $cleaned_raw = freedomtranslate_repair_broken_llm_tags(freedomtranslate_clean_ollama_translation($raw_out));
                        $c_out       = preg_replace('/\[\[FT[^\]]+\]\]|\[PH_[^\]]+\]/', '', $cleaned_raw) ?? $cleaned_raw;
                        if (trim(wp_strip_all_tags($c_out)) !== '') {
                            $translated_chunk = $cleaned_raw;
                            break;
                        }
                    }

                    $reason = [];
                    if ($has_think_leak)  $reason[] = 'THINKING_LEAK';
                    if ($is_empty_output) $reason[] = 'EMPTY_OUTPUT';
                    if ($has_rep_loop)    $reason[] = 'REPETITION_LOOP';
                    if ($is_untranslated) $reason[] = 'UNTRANSLATED_MATCH';
                    if ($is_truncated)    $reason[] = 'TRUNCATED_OUTPUT (' . $out_len . '/' . $plain_len . ' chars)';

                    if ($retry_count < ($max_retries - 1)) {
                        $retry_count++;
                        sleep(2);
                        continue;
                    }

                    $api_meta    = (isset($GLOBALS['freedomtranslate_last_api_meta']) && is_array($GLOBALS['freedomtranslate_last_api_meta'])) ? $GLOBALS['freedomtranslate_last_api_meta'] : [];
                    $reason_info = implode(', ', $reason);
                    if (!empty($api_meta['finish_reason']) || !empty($api_meta['tokens']) || !empty($api_meta['reasoning_len'])) {
                        $reason_info .= sprintf(
                            ' [finish=%s, tokens=%d, reasoning_chars=%d]',
                            !empty($api_meta['finish_reason']) ? $api_meta['finish_reason'] : 'n/a',
                            isset($api_meta['tokens']) ? (int) $api_meta['tokens'] : 0,
                            isset($api_meta['reasoning_len']) ? (int) $api_meta['reasoning_len'] : 0
                        );
                    }
                    $ai_diag_body = ($raw_out !== '') ? $raw_out : (isset($api_meta['raw_preview']) ? (string) $api_meta['raw_preview'] : '');

                    set_transient('ft_debug_err_' . $hash_key, [
                        'chunk'   => $done_chunks,
                        'reasons' => $reason_info,
                        'src'     => $protected_chunk,
                        'ai_raw'  => $ai_diag_body,
                        'time'    => current_time('mysql'),
                    ], DAY_IN_SECONDS);

                    $translated_chunk = new WP_Error('invalid_ai_output', 'Rejected: ' . implode(', ', $reason));
                }
                break;
            }

            $retry_count++;
            if ($retry_count < $max_retries) {
                sleep(4);
            }
        }

        if (is_wp_error($translated_chunk)) {
            if (!get_transient('ft_debug_err_' . $hash_key)) {
                set_transient('ft_debug_err_' . $hash_key, [
                    'chunk'   => $done_chunks,
                    'reasons' => $translated_chunk->get_error_message(),
                    'src'     => $protected_chunk,
                    'ai_raw'  => 'N/A (WP_Error)',
                    'time'    => current_time('mysql'),
                ], DAY_IN_SECONDS);
            }

            freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'timeout', $total_chunks);
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'freedomtranslate_cache';

        $current_job_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE hash_key = %s", $hash_key));
        if ($current_job_status !== 'processing') {
            return;
        }

        // Ensure malformed LLM tag prefixes and unclosed comments are repaired before KSES runs
        $translated_chunk = freedomtranslate_repair_broken_llm_tags((string) $translated_chunk);

        // Sanitize LLM/API output before restoring trusted original fragments
        $translated_chunk = freedomtranslate_sanitize_translated_output($translated_chunk, $is_title_job);

        if (!empty($ex_placeholders)) {
            $translated_chunk = freedomtranslate_restore_excluded_words_in_html($translated_chunk, $ex_placeholders);
        }
        if (!empty($space_placeholders)) {
            $translated_chunk = freedomtranslate_restore_formatting_spaces($translated_chunk, $space_placeholders);
        }
        if (!empty($sc_placeholders)) {
            $translated_chunk = freedomtranslate_restore_shortcodes($translated_chunk, $sc_placeholders);
        }
        if (!empty($raw_placeholders)) {
            $translated_chunk = freedomtranslate_restore_raw_blocks($translated_chunk, $raw_placeholders);
        }

        // Re-apply KSES sanitization after restoring excluded words, spaces, shortcodes, and raw blocks
        $translated_chunk = freedomtranslate_sanitize_translated_output($translated_chunk, $is_title_job);

        // Restore trusted original Gutenberg block comments after KSES so they are preserved intact
        if (!empty($wp_placeholders)) {
            $translated_chunk = freedomtranslate_restore_gutenberg_blocks($translated_chunk, $wp_placeholders);
        }

        $chunk_hash = $hash_key . '_chunk_' . $done_chunks;
        if (!freedomtranslate_set_cache($chunk_hash, $translated_chunk, $post_id, $user_lang, DAY_IN_SECONDS * 7, 'chunk_temp')) {
            set_transient('ft_debug_err_' . $hash_key, [
                'chunk'   => $done_chunks,
                'reasons' => 'DB_WRITE_FAILED: ' . ($wpdb->last_error ?: 'Unknown DB error'),
                'src'     => $protected_chunk,
                'ai_raw'  => $translated_chunk,
                'time'    => current_time('mysql'),
            ], DAY_IN_SECONDS);
            freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'timeout', $total_chunks);
            return;
        }

        $chunk_meta            = (isset($GLOBALS['freedomtranslate_last_api_meta']) && is_array($GLOBALS['freedomtranslate_last_api_meta'])) ? $GLOBALS['freedomtranslate_last_api_meta'] : [];
        $chunk_meta['retries'] = $retry_count;
        freedomtranslate_record_chunk_timing($hash_key, microtime(true) - $chunk_timer_start, $chunk_meta);
        $done_chunks++;
        freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $done_chunks, 'processing', $total_chunks);

        if ($done_chunks < $total_chunks && (time() - $start_time) >= $max_execution_time) {
            $args = [$hash_key, $site_lang, $user_lang, (int) $post_id, uniqid('', true)];
            wp_schedule_single_event(time(), 'freedomtranslate_async_translate', $args);
            freedomtranslate_release_lock($job_lock_name);
            $job_lock_held = false;
            spawn_cron();
            return;
        }
    }

    // Verify every single chunk exists before marking the post as completed
    $final_content  = '';
    $missing_chunks = [];
    for ($i = 0; $i < $total_chunks; $i++) {
        $chunk_part = freedomtranslate_get_cache($hash_key . '_chunk_' . $i);
        if ($chunk_part === false) {
            $missing_chunks[] = $i;
        } else {
            $final_content .= $chunk_part;
        }
    }

    if (!empty($missing_chunks)) {
        set_transient('ft_debug_err_' . $hash_key, [
            'chunk'   => (int) $missing_chunks[0],
            'reasons' => 'MISSING_CHUNKS: ' . implode(', ', $missing_chunks),
            'src'     => 'Total expected chunks: ' . $total_chunks,
            'ai_raw'  => 'Assembly aborted to prevent saving a truncated post.',
            'time'    => current_time('mysql'),
        ], DAY_IN_SECONDS);
        freedomtranslate_update_progress($hash_key, $post_id, $user_lang, (int) $missing_chunks[0], 'timeout', $total_chunks);
        return;
    }

    // Balance any unclosed or mismatched HTML tags only once on the full reassembled document
    if (!$is_title_job) {
        $final_content = force_balance_tags($final_content);
    }

    global $wpdb;
    $table       = $wpdb->prefix . 'freedomtranslate_cache';
    $ttl_days    = freedomtranslate_get_ttl_days($post_id);
    $ttl_seconds = $ttl_days > 0 ? (DAY_IN_SECONDS * $ttl_days) : 0;
    $expires_at  = $ttl_seconds > 0 ? gmdate('Y-m-d H:i:s', time() + $ttl_seconds) : null;

    $saved = $wpdb->replace($table, [
        'hash_key'     => $hash_key,
        'post_id'      => (int) $post_id,
        'target_lang'  => $user_lang,
        'translation'  => $final_content,
        'status'       => 'completed',
        'progress'     => 100,
        'total_chunks' => $total_chunks,
        'expires_at'   => $expires_at,
    ], ['%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s']);

    if ($saved === false) {
        set_transient('ft_debug_err_' . $hash_key, [
            'chunk'   => $total_chunks,
            'reasons' => 'DB_FINAL_WRITE_FAILED: ' . ($wpdb->last_error ?: 'Unknown DB error'),
            'src'     => 'Final byte length: ' . strlen($final_content),
            'ai_raw'  => 'Chunks retained for retry.',
            'time'    => current_time('mysql'),
        ], DAY_IN_SECONDS);
        freedomtranslate_update_progress($hash_key, $post_id, $user_lang, $total_chunks, 'timeout', $total_chunks);
        return;
    }

    $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($hash_key . '_chunk_') . '%'));
    delete_transient('ft_eta_' . $hash_key);
    freedomtranslate_invalidate_post_object_cache($post_id, $user_lang);

    freedomtranslate_release_lock($job_lock_name);
    $job_lock_held = false;

    $next_job = freedomtranslate_get_next_pending_job();
    if ($next_job) {
        $real_site_lang = freedomtranslate_get_site_source_lang();
        $args           = [$next_job->hash_key, $real_site_lang, $next_job->target_lang, (int) $next_job->post_id, uniqid('', true)];
        freedomtranslate_remove_crons_by_hash($next_job->hash_key);
        wp_schedule_single_event(time(), 'freedomtranslate_async_translate', $args);
        spawn_cron();
    }
    } finally {
        if ($job_lock_held) {
            freedomtranslate_release_lock($job_lock_name);
        }
    }
}

function freedomtranslate_split_html_into_chunks($html, $max_chars = 500) {
    $blocks = preg_split(
        '/(?=(?:<!--\s*wp:[^>]+-->\s*)?<(?:p|div|h[1-6]|li|blockquote|pre|table|ul|ol|figure|tr|section|article)[\s>])/i',
        $html,
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    if (!is_array($blocks) || empty($blocks)) {
        return [$html];
    }

    $chunks  = [];
    $current = '';
    $len_fn  = function_exists('mb_strlen') ? function($s) { return mb_strlen($s, 'UTF-8'); } : 'strlen';

    foreach ($blocks as $block) {
        if ($current !== '' && ($len_fn($current) + $len_fn($block)) > $max_chars) {
            $chunks[] = $current;
            $current  = $block;
        } else {
            $current .= $block;
        }
    }
    if ($current !== '') {
        $chunks[] = $current;
    }

    return $chunks ? $chunks : [$html];
}
add_action('freedomtranslate_async_translate', 'freedomtranslate_async_worker', 10, 5);

// ========================================================================
// CORE FILTERS FOR CONTENT TRANSLATION (BATCHED, OBJECT-CACHED, READ-ONLY)
// ========================================================================

/**
 * Batch-prefetch completed translations for a list of post IDs in a single indexed SQL query
 * to eliminate N+1 database queries on archive pages and navigation menus.
 *
 * @param int[]  $post_ids Array of post IDs.
 * @param string $lang     Target language code.
 */
function freedomtranslate_prefetch_posts_translations(array $post_ids, $lang) {
    if (empty($post_ids) || $lang === '') {
        return;
    }

    if (!isset($GLOBALS['freedomtranslate_runtime_post_cache'])) {
        $GLOBALS['freedomtranslate_runtime_post_cache'] = [];
    }

    $missing_ids = [];
    foreach ($post_ids as $pid) {
        $pid = (int) $pid;
        if ($pid <= 0) {
            continue;
        }
        if (isset($GLOBALS['freedomtranslate_runtime_post_cache'][$pid][$lang])) {
            continue;
        }
        $found  = false;
        $cached = wp_cache_get("post_{$pid}_{$lang}", FREEDOMTRANSLATE_CACHE_GROUP, false, $found);
        if ($found && is_array($cached)) {
            $GLOBALS['freedomtranslate_runtime_post_cache'][$pid][$lang] = $cached;
            continue;
        }
        $missing_ids[$pid] = $pid;
    }

    if (empty($missing_ids)) {
        return;
    }

    global $wpdb;
    $table        = $wpdb->prefix . 'freedomtranslate_cache';
    $id_list      = array_values($missing_ids);
    $placeholders = implode(', ', array_fill(0, count($id_list), '%d'));
    $params       = array_merge($id_list, [$lang]);

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT post_id, hash_key, translation, expires_at
             FROM {$table}
             WHERE post_id IN ($placeholders)
               AND target_lang = %s
               AND status = 'completed'",
            $params
        )
    );

    $grouped = [];
    foreach ($id_list as $pid) {
        // Initialize empty array sentinel so negative cache misses never re-query MySQL
        $grouped[$pid] = [];
    }

    if (is_array($rows)) {
        foreach ($rows as $row) {
            $pid = (int) $row->post_id;
            if (strpos($row->hash_key, '_chunk_') !== false) {
                continue;
            }
            $field_type = '';
            if (substr($row->hash_key, -10) === '_the_title') {
                $field_type = 'the_title';
            } elseif (substr($row->hash_key, -12) === '_the_content') {
                $field_type = 'the_content';
            } elseif (substr($row->hash_key, -12) === '_the_excerpt') {
                $field_type = 'the_excerpt';
            }

            if ($field_type !== '') {
                $grouped[$pid][$field_type] = [
                    'translation' => (string) $row->translation,
                    'expires_at'  => $row->expires_at,
                ];
            }
        }
    }

    foreach ($grouped as $pid => $fields_map) {
        $GLOBALS['freedomtranslate_runtime_post_cache'][$pid][$lang] = $fields_map;
        wp_cache_set("post_{$pid}_{$lang}", $fields_map, FREEDOMTRANSLATE_CACHE_GROUP, HOUR_IN_SECONDS);
    }
}

/**
 * Retrieve cached completed fields ('the_title', 'the_content', 'the_excerpt') for a post and language.
 *
 * @param int    $post_id Post ID.
 * @param string $lang    Target language code.
 * @return array<string, array{translation: string, expires_at: string|null}>
 */
function freedomtranslate_get_post_lang_translations($post_id, $lang) {
    $post_id = (int) $post_id;
    if ($post_id <= 0 || $lang === '') {
        return [];
    }

    if (!isset($GLOBALS['freedomtranslate_runtime_post_cache'][$post_id][$lang])) {
        freedomtranslate_prefetch_posts_translations([$post_id], $lang);
    }

    return isset($GLOBALS['freedomtranslate_runtime_post_cache'][$post_id][$lang])
        ? $GLOBALS['freedomtranslate_runtime_post_cache'][$post_id][$lang]
        : [];
}

/**
 * Automatically batch-prefetch translations for WP_Query loops on frontend requests.
 */
add_filter('the_posts', function($posts) {
    if (is_admin() || empty($posts) || !is_array($posts)) {
        return $posts;
    }
    if (get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate') === 'googlehash') {
        return $posts;
    }
    $site_lang = freedomtranslate_get_site_source_lang();
    $user_lang = freedomtranslate_get_user_lang();
    if ($user_lang === $site_lang || !freedomtranslate_is_language_enabled($user_lang)) {
        return $posts;
    }

    $ids = [];
    foreach ($posts as $p) {
        if (is_object($p) && isset($p->ID)) {
            $ids[] = (int) $p->ID;
        }
    }
    if (!empty($ids)) {
        freedomtranslate_prefetch_posts_translations($ids, $user_lang);
    }
    return $posts;
}, 10, 1);

/**
 * Automatically batch-prefetch translations for navigation menu items in a single query.
 */
add_filter('wp_nav_menu_objects', function($sorted_menu_items) {
    if (is_admin() || empty($sorted_menu_items) || !is_array($sorted_menu_items)) {
        return $sorted_menu_items;
    }
    if (get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate') === 'googlehash') {
        return $sorted_menu_items;
    }
    $site_lang = freedomtranslate_get_site_source_lang();
    $user_lang = freedomtranslate_get_user_lang();
    if ($user_lang === $site_lang || !freedomtranslate_is_language_enabled($user_lang)) {
        return $sorted_menu_items;
    }

    $ids = [];
    foreach ($sorted_menu_items as $item) {
        if (is_object($item) && isset($item->ID)) {
            $ids[] = (int) $item->ID;
        }
        if (is_object($item) && !empty($item->object_id)) {
            $ids[] = (int) $item->object_id;
        }
    }
    if (!empty($ids)) {
        freedomtranslate_prefetch_posts_translations(array_unique($ids), $user_lang);
    }
    return $sorted_menu_items;
}, 10, 1);

add_filter('the_content',     'freedomtranslate_filter_post_content', 10, 1);
add_filter('the_title',       'freedomtranslate_filter_post_content', 10, 2);
add_filter('the_excerpt',     'freedomtranslate_filter_post_content', 10, 2);
add_filter('get_the_excerpt', 'freedomtranslate_filter_post_content', 10, 2);

function freedomtranslate_filter_post_content($content, $id = null) {
    if (is_admin()) {
        return $content;
    }

    $service = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    if ($service === 'googlehash') {
        return $content;
    }

    $site_source_lang = freedomtranslate_get_site_source_lang();
    $user_lang        = freedomtranslate_get_user_lang();

    if ($user_lang === $site_source_lang || !freedomtranslate_is_language_enabled($user_lang)) {
        return $content;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return $content;
    }
    if (function_exists('wp_is_json_request') && wp_is_json_request()) {
        return $content;
    }
    if (!is_string($content) || trim($content) === '') {
        return $content;
    }

    global $post;
    $current_obj_id = 0;
    if (is_numeric($id) && $id > 0) {
        $current_obj_id = (int) $id;
    } elseif (is_object($id) && isset($id->ID)) {
        $current_obj_id = (int) $id->ID;
    } elseif (isset($post->ID)) {
        $current_obj_id = (int) $post->ID;
    } else {
        $current_obj_id = (int) get_the_ID();
    }

    if (!$current_obj_id) {
        return $content;
    }

    if (get_post_meta($current_obj_id, '_freedomtranslate_exclude', true) === '1') {
        return $content;
    }

    $filter_name = current_filter();
    if ($filter_name === 'get_the_excerpt') {
        $filter_name = 'the_excerpt';
    }

    $active_hash = md5("post_{$current_obj_id}_{$filter_name}_{$user_lang}") . '_' . $filter_name;

    static $rendered_cache = [];
    if (isset($rendered_cache[$active_hash])) {
        return $rendered_cache[$active_hash];
    }

    $post_translations = freedomtranslate_get_post_lang_translations($current_obj_id, $user_lang);
    $current_ttl       = (int) get_option(FREEDOMTRANSLATE_CACHE_TTL_OPTION, 0);
    $now               = time();

    $is_valid_entry = function($entry) use ($current_ttl, $now) {
        if (!is_array($entry) || trim((string) $entry['translation']) === '') {
            return false;
        }
        if ($current_ttl === 0 || empty($entry['expires_at'])) {
            return true;
        }
        return strtotime($entry['expires_at'] . ' UTC') > $now;
    };

    if ($filter_name === 'the_excerpt') {
        if (isset($post_translations['the_excerpt']) && $is_valid_entry($post_translations['the_excerpt'])) {
            $res                           = wp_kses_post($post_translations['the_excerpt']['translation']);
            $rendered_cache[$active_hash]  = $res;
            return $res;
        }

        if (isset($post_translations['the_content']) && $is_valid_entry($post_translations['the_content'])) {
            $stripped                      = wp_strip_all_tags(strip_shortcodes($post_translations['the_content']['translation']));
            $res                           = wp_trim_words($stripped, 55);
            $rendered_cache[$active_hash]  = $res;
            return $res;
        }

        return $content;
    }

    if (isset($post_translations[$filter_name]) && $is_valid_entry($post_translations[$filter_name])) {
        $raw_translated = $post_translations[$filter_name]['translation'];

        if ($filter_name === 'the_title') {
            // Never execute shortcodes inside the_title; enforce strict inline title sanitization
            $output = freedomtranslate_sanitize_translated_output($raw_translated, true);
        } else {
            $output = do_shortcode(wp_kses_post($raw_translated));

            if ($filter_name === 'the_content' && get_option(FREEDOMTRANSLATE_AI_LABEL_ENABLE_OPTION, '0') === '1') {
                $label_text = get_option(FREEDOMTRANSLATE_AI_LABEL_TEXT_OPTION, 'This post is translated thanks to artificial intelligence');
                if (trim((string) $label_text) !== '') {
                    $label_top    = '<div class="freedomtranslate-ai-label ft-label-top" style="font-size: 0.9em; font-style: italic; color: #777; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee;">' . esc_html($label_text) . '</div>';
                    $label_bottom = '<div class="freedomtranslate-ai-label ft-label-bottom" style="font-size: 0.9em; font-style: italic; color: #777; margin-top: 20px; padding-top: 10px; border-top: 1px solid #eee;">' . esc_html($label_text) . '</div>';
                    $output       = $label_top . $output . $label_bottom;
                }
            }
        }

        $rendered_cache[$active_hash] = $output;
        return $output;
    }

    return $content;
}

function freedomtranslate_auto_inject_selector($content) {
    if (is_admin() || !is_string($content) || trim($content) === '') {
        return $content;
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return $content;
    }

    if (get_post_meta($post_id, '_freedomtranslate_inject_selector', true) === '1') {
        return do_shortcode('[freedomtranslate_selector post_id="' . (int) $post_id . '"]') . $content;
    }

    $auto_inject = get_option(FREEDOMTRANSLATE_AUTO_INJECT_OPTION, []);
    if (empty($auto_inject) || !is_array($auto_inject)) {
        return $content;
    }

    if (in_array(get_post_type(), $auto_inject, true)) {
        return do_shortcode('[freedomtranslate_selector post_id="' . (int) $post_id . '"]') . $content;
    }

    return $content;
}
add_filter('the_content', 'freedomtranslate_auto_inject_selector', 11);

// ========================================================================
// 6. ADMIN PANEL, ROLE-SCOPED WORKSPACE & LIST TABLES
// ========================================================================

function freedomtranslate_admin_menu() {
    add_menu_page(
        __('FreedomTranslate', 'freedomtranslate-wp'),
        __('FreedomTranslate', 'freedomtranslate-wp'),
        'freedomtranslate_access',
        'freedomtranslate',
        'freedomtranslate_settings_page',
        'dashicons-translation',
        80
    );
}
add_action('admin_menu', 'freedomtranslate_admin_menu');

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class FreedomTranslate_Registry_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct([
            'singular' => 'translated_post',
            'plural'   => 'translated_posts',
            'ajax'     => false,
        ]);
    }

    public function get_columns() {
        return [
            'cb'      => '<input type="checkbox" />',
            'post_id' => __('Post Info', 'freedomtranslate-wp'),
            'langs'   => __('Cached Content Breakdown', 'freedomtranslate-wp'),
            'action'  => __('Action', 'freedomtranslate-wp'),
        ];
    }

    public function get_sortable_columns() {
        return [
            'post_id' => ['post_id', true],
        ];
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk_post_ids[]" value="%s" />',
            esc_attr($item['post_id'])
        );
    }

    public function get_bulk_actions() {
        return [
            'bulk_delete_cache' => __('Clear Cache', 'freedomtranslate-wp'),
        ];
    }

    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'post_id':
                $edit_link  = get_edit_post_link($item['post_id']);
                $title_html = !empty($item['title']) ? esc_html($item['title']) : __('(No Title)', 'freedomtranslate-wp');
                $link_html  = $edit_link ? ' <a href="' . esc_url($edit_link) . '" target="_blank">(' . esc_html__('Edit', 'freedomtranslate-wp') . ')</a>' : '';
                return '<strong>ID: ' . esc_html($item['post_id']) . '</strong><br>' . $title_html . $link_html;
            case 'langs':
                $html = '<div style="display:flex; flex-wrap:wrap; gap:10px;">';
                foreach ($item['langs'] as $lang => $types) {
                    $html .= '<div style="background:#f1f1f1; border:1px solid #ccc; border-radius:4px; padding:6px; min-width: 100px;">';
                    $html .= '<strong style="display:block; margin-bottom:5px; text-align:center; font-size:13px;">' . esc_html(strtoupper($lang)) . '</strong>';
                    $html .= '<div style="display:flex; gap:4px; flex-wrap:wrap; justify-content:center;">';
                    foreach ($types as $t) {
                        $badge_color = ($t === 'TITLE') ? '#0073aa' : (($t === 'EXCERPT') ? '#e67e22' : '#46b450');
                        $html       .= '<span style="background: ' . esc_attr($badge_color) . '; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight:bold;">' . esc_html($t) . '</span>';
                    }
                    $html .= '</div></div>';
                }
                $html .= '</div>';
                return $html;
            case 'action':
                $base_url   = 'admin.php?page=freedomtranslate&tab=tools';
                $delete_url = wp_nonce_url(admin_url($base_url . '&ft_action=delete_cache&post_id=' . intval($item['post_id'])), 'ft_del_cache_' . intval($item['post_id']));
                return '<a href="' . esc_url($delete_url) . '" class="button button-small" style="color: #d63638; border-color: #d63638;" onclick="return confirm(\'' . esc_js(__('Are you sure you want to clear the cache for this post?', 'freedomtranslate-wp')) . '\');">' . esc_html__('Clear Cache', 'freedomtranslate-wp') . '</a>';
            default:
                return '';
        }
    }

    public function prepare_items() {
        $columns               = $this->get_columns();
        $hidden                = [];
        $sortable              = $this->get_sortable_columns();
        $this->_column_headers = [$columns, $hidden, $sortable];

        global $wpdb;
        $table        = $wpdb->prefix . 'freedomtranslate_cache';
        $posts_table  = $wpdb->posts;
        $site_lang    = freedomtranslate_get_site_source_lang();
        $per_page     = 15;
        $current_page = $this->get_pagenum();
        $offset       = ($current_page - 1) * $per_page;

        $search_query = isset($_REQUEST['s']) ? trim(sanitize_text_field(wp_unslash((string) $_REQUEST['s']))) : '';
        $order_sql    = (isset($_REQUEST['order']) && strtolower(sanitize_text_field(wp_unslash((string) $_REQUEST['order']))) === 'asc') ? 'ASC' : 'DESC';

        $where_clauses = [
            "c.status = 'completed'",
            'c.post_id > 0',
            'c.target_lang != %s',
        ];
        $where_params = [$site_lang];

        if ($search_query !== '') {
            $like = '%' . $wpdb->esc_like($search_query) . '%';
            if (ctype_digit($search_query)) {
                $where_clauses[] = '(c.post_id = %d OR p.post_title LIKE %s)';
                $where_params[]  = (int) $search_query;
                $where_params[]  = $like;
            } else {
                $where_clauses[] = '(CAST(c.post_id AS CHAR) LIKE %s OR p.post_title LIKE %s)';
                $where_params[]  = $like;
                $where_params[]  = $like;
            }
        }

        $where_sql = implode(' AND ', $where_clauses);

        $total_items = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT c.post_id)
                 FROM {$table} c
                 LEFT JOIN {$posts_table} p ON p.ID = c.post_id
                 WHERE {$where_sql}",
                $where_params
            )
        );

        if ($total_items === 0) {
            $this->items = [];
            $this->set_pagination_args(['total_items' => 0, 'per_page' => $per_page, 'total_pages' => 0]);
            return;
        }

        $page_params = array_merge($where_params, [$per_page, $offset]);
        $paged_posts = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT c.post_id, MAX(p.post_title) AS post_title
                 FROM {$table} c
                 LEFT JOIN {$posts_table} p ON p.ID = c.post_id
                 WHERE {$where_sql}
                 GROUP BY c.post_id
                 ORDER BY c.post_id {$order_sql}
                 LIMIT %d OFFSET %d",
                $page_params
            )
        );

        if (empty($paged_posts)) {
            $this->items = [];
            $this->set_pagination_args(['total_items' => $total_items, 'per_page' => $per_page, 'total_pages' => (int) ceil($total_items / $per_page)]);
            return;
        }

        $unified_data = [];
        $page_ids     = [];
        foreach ($paged_posts as $row) {
            $pid                = (int) $row->post_id;
            $page_ids[]         = $pid;
            $unified_data[$pid] = [
                'post_id' => $pid,
                'title'   => (string) $row->post_title,
                'langs'   => [],
            ];
        }

        $id_placeholders = implode(', ', array_fill(0, count($page_ids), '%d'));
        $detail_params   = array_merge($page_ids, [$site_lang]);
        $db_jobs         = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_id, hash_key, target_lang
                 FROM {$table}
                 WHERE post_id IN ($id_placeholders)
                   AND status = 'completed'
                   AND target_lang != %s",
                $detail_params
            )
        );

        foreach ($db_jobs as $job) {
            $pid = (int) $job->post_id;
            if (!isset($unified_data[$pid])) {
                continue;
            }

            $content_type = 'BODY';
            if (strpos($job->hash_key, '_the_title') !== false) {
                $content_type = 'TITLE';
            } elseif (strpos($job->hash_key, '_the_excerpt') !== false) {
                $content_type = 'EXCERPT';
            }

            if (!isset($unified_data[$pid]['langs'][$job->target_lang])) {
                $unified_data[$pid]['langs'][$job->target_lang] = [$content_type];
            } elseif (!in_array($content_type, $unified_data[$pid]['langs'][$job->target_lang], true)) {
                $unified_data[$pid]['langs'][$job->target_lang][] = $content_type;
            }
        }

        // Sort language badges per post according to configured priority order
        $priority_map = freedomtranslate_get_language_priority_map();
        foreach ($unified_data as &$post_entry) {
            uksort($post_entry['langs'], function($a, $b) use ($priority_map) {
                $pa = isset($priority_map[strtolower($a)]) ? $priority_map[strtolower($a)] : 999999;
                $pb = isset($priority_map[strtolower($b)]) ? $priority_map[strtolower($b)] : 999999;
                return $pa <=> $pb;
            });
        }
        unset($post_entry);

        $this->items = array_values($unified_data);
        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total_items / $per_page),
        ]);
    }
}

class FreedomTranslate_Queue_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct([
            'singular' => 'queue_job',
            'plural'   => 'queue_jobs',
            'ajax'     => false,
        ]);
    }

    public function get_columns() {
        return [
            'cb'        => '<input type="checkbox" />',
            'post_id'   => __('Target Post', 'freedomtranslate-wp'),
            'lang'      => __('Language', 'freedomtranslate-wp'),
            'status'    => __('Status & Progress', 'freedomtranslate-wp'),
            'scheduled' => __('Scheduled Execution', 'freedomtranslate-wp'),
            'action'    => __('Action', 'freedomtranslate-wp'),
        ];
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk_hash_keys[]" value="%s" />',
            esc_attr($item['hash_key'])
        );
    }

    public function get_sortable_columns() {
        return [
            'post_id'   => ['post_id', false],
            'lang'      => ['lang', false],
            'status'    => ['status', false],
            'scheduled' => ['scheduled', false],
        ];
    }

    public function get_bulk_actions() {
        return [
            'bulk_resume' => __('Start / Resume Jobs', 'freedomtranslate-wp'),
            'bulk_pause'  => __('Pause Jobs', 'freedomtranslate-wp'),
            'bulk_cancel' => __('Cancel Jobs', 'freedomtranslate-wp'),
        ];
    }

    public function column_default($item, $column_name) {
        $group_key = isset($item['group_key']) ? $item['group_key'] : 'group_' . $item['post_id'] . '_' . $item['lang'];
        $safe_id   = md5($group_key);
        $is_string = strpos($group_key, 'string_job_') === 0;

        switch ($column_name) {
            case 'post_id':
                if ($item['post_id'] === 'Unknown' || $is_string) {
                    return '<strong>' . esc_html($item['post_id']) . '</strong>';
                }
                $edit_link = get_edit_post_link($item['post_id']);
                $link_html = $edit_link ? ' <a href="' . esc_url($edit_link) . '" target="_blank">(' . esc_html__('Edit', 'freedomtranslate-wp') . ')</a>' : '';
                return '<strong>' . esc_html($item['post_id']) . '</strong>' . $link_html;
            case 'lang':
                return '<strong>' . esc_html(strtoupper($item['lang'])) . '</strong>';
            case 'scheduled':
                if ($item['status'] === 'processing') {
                    return '<strong style="color:#27ae60;">' . esc_html__('Currently Executing', 'freedomtranslate-wp') . ' &#9881;&#65039;</strong>';
                }
                if ($item['scheduled'] === 0) {
                    return '<span style="color:#d63638; font-weight:bold;">' . esc_html__('Missing Cron', 'freedomtranslate-wp') . '</span>';
                }
                $time_diff = $item['scheduled'] - time();
                if ($time_diff <= 0) {
                    return '<strong style="color:#2271b1;">' . esc_html__('Queued', 'freedomtranslate-wp') . '</strong>';
                }
                return esc_html(sprintf(__('In %s', 'freedomtranslate-wp'), human_time_diff(time(), $item['scheduled'])));
            case 'status':
                $bg_color     = ($item['status'] === 'pending') ? '#f0b849' : (($item['status'] === 'processing') ? '#2271b1' : '#72777c');
                $status_label = strtoupper($item['status']);
                if ($item['status'] === 'cron_only') {
                    $status_label = 'ZOMBIE CRON';
                }

$html = '<div style="margin-bottom: 5px;" id="ft_status_wrap_' . esc_attr($safe_id) . '"><span id="ft_status_badge_' . esc_attr($safe_id) . '" style="background: ' . esc_attr($bg_color) . '; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">' . esc_html($status_label) . '</span></div>';

$debug_data = get_transient('ft_debug_err_' . $item['hash_key']);
if ($debug_data && is_array($debug_data)) {
    $diag = sprintf(
        "%s: %d\n%s: %s\n\n--- %s ---\n%s\n\n--- %s ---\n%s",
        __('CHUNK', 'freedomtranslate-wp'),
        (int) $debug_data['chunk'],
        __('REASON', 'freedomtranslate-wp'),
        (string) $debug_data['reasons'],
        __('TEXT SENT TO THE AI', 'freedomtranslate-wp'),
        (string) $debug_data['src'],
        __('REPLY OF THE AI', 'freedomtranslate-wp'),
        (string) $debug_data['ai_raw']
    );
    $html .= '<div style="margin-top:4px;"><a href="#" class="ft-show-err-details" data-diag="' . esc_attr($diag) . '" style="color:#d63638; font-weight:bold; font-size:11px;">' . esc_html__('Show error details', 'freedomtranslate-wp') . '</a></div>';
}

                if (in_array($item['status'], ['pending', 'processing', 'timeout', 'paused'], true)) {
                    $percent      = 0;
                    $visual_width = 5;
                    $label        = 'Chunk: ' . intval($item['progress']) . ' / ? (Waiting...)';

                    if (isset($item['total_chunks']) && $item['total_chunks'] > 0) {
                        $percent      = round(($item['progress'] / $item['total_chunks']) * 100);
                        $visual_width = max(5, $percent);
                        $label        = 'Chunk: ' . intval($item['progress']) . ' / ' . intval($item['total_chunks']) . ' (' . $percent . '%)';
                    }

                    $text_color = $visual_width > 50 ? '#fff' : '#000';
                    $html .= '<div style="background: #e1e1e1; width: 100%; height: 20px; border-radius: 10px; overflow: hidden; position: relative;">
                                <div id="ft_bar_fill_' . esc_attr($safe_id) . '" style="background: #27ae60; width: ' . esc_attr($visual_width) . '%; height: 100%; transition: width 0.5s;"></div>
                                <span id="ft_bar_text_' . esc_attr($safe_id) . '" style="position: absolute; top: 0; left: 50%; transform: translateX(-50%); font-size: 12px; font-weight: bold; color: ' . esc_attr($text_color) . '; line-height: 20px; white-space: nowrap;">
                                    ' . esc_html($label) . '
                                </span>
                              </div>';

                    $eta_info = freedomtranslate_get_eta_info($item['hash_key'], $item['progress'], $item['total_chunks'], $item['status']);
                    $html    .= '<div id="ft_eta_label_' . esc_attr($safe_id) . '" style="text-align: center; margin-top: 4px; font-size: 11px; color: #555;">' . esc_html($eta_info['label']) . '</div>';

                    $content_type = 'BODY';
                    if (strpos($item['hash_key'], '_the_title') !== false) {
                        $content_type = 'TITLE';
                    } elseif (strpos($item['hash_key'], '_the_excerpt') !== false) {
                        $content_type = 'EXCERPT';
                    }
                    $badge_color = ($content_type === 'TITLE') ? '#0073aa' : (($content_type === 'EXCERPT') ? '#e67e22' : '#46b450');

                    $html .= '<div id="ft_type_label_' . esc_attr($safe_id) . '" style="text-align: center; margin-top: 6px;">';
                    $html .= '<span style="background: ' . esc_attr($badge_color) . '; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-style: normal; font-weight: bold; display: inline-block;">' . esc_html($content_type) . '</span>';
                    $html .= '</div>';
                }
                return $html;
            case 'action':
                if ($is_string) {
                    return '<span style="color:#888;">(' . esc_html__('Fast String Job', 'freedomtranslate-wp') . ')</span>';
                }

                $nonce_val = wp_create_nonce('freedomtranslate_queue_action');
                $html      = '<div style="display: flex; gap: 8px; align-items: center;">';

                if (in_array($item['status'], ['pending', 'timeout', 'paused'], true)) {
                    $btn_text = in_array($item['status'], ['timeout', 'paused'], true) ? __('Resume Job', 'freedomtranslate-wp') : __('Start Now', 'freedomtranslate-wp');
                    $html    .= '<button class="button button-small button-primary ft-ajax-start" data-hash="' . esc_attr($item['hash_key']) . '" data-nonce="' . esc_attr($nonce_val) . '">' . esc_html($btn_text) . '</button>';
                }

                if (in_array($item['status'], ['pending', 'processing'], true)) {
                    $html .= '<button class="button button-small ft-ajax-pause" style="margin-left: 4px;" data-hash="' . esc_attr($item['hash_key']) . '" data-nonce="' . esc_attr($nonce_val) . '">' . esc_html__('Pause', 'freedomtranslate-wp') . '</button>';
                }

                $html .= '<button class="button button-small ft-ajax-cancel" style="color: #d63638; border-color: #d63638; margin-left: 4px;" data-hash="' . esc_attr($item['hash_key']) . '" data-nonce="' . esc_attr($nonce_val) . '">' . esc_html__('Cancel', 'freedomtranslate-wp') . '</button>';
                $html .= '</div>';

                return $html;
            default:
                return '';
        }
    }

    public function prepare_items() {
        $columns               = $this->get_columns();
        $hidden                = [];
        $sortable              = $this->get_sortable_columns();
        $this->_column_headers = [$columns, $hidden, $sortable];

        global $wpdb;
        $table    = $wpdb->prefix . 'freedomtranslate_cache';
        $is_admin = current_user_can('manage_options');

        // Select only lightweight metadata columns (never pull LONGTEXT translation)
        $db_jobs      = $wpdb->get_results("SELECT hash_key, post_id, target_lang, status, progress, total_chunks FROM {$table} WHERE status IN ('pending', 'processing', 'timeout', 'paused')");
        $unified_data = [];

        foreach ($db_jobs as $job) {
            if (!$is_admin && (!is_numeric($job->post_id) || !current_user_can('edit_post', (int) $job->post_id))) {
                continue;
            }

            $group_key = $job->hash_key;

            if (!isset($unified_data[$group_key])) {
                $unified_data[$group_key] = [
                    'group_key'    => $group_key,
                    'hash_key'     => $job->hash_key,
                    'post_id'      => $job->post_id,
                    'lang'         => $job->target_lang,
                    'status'       => $job->status,
                    'progress'     => (int) $job->progress,
                    'total_chunks' => (int) $job->total_chunks,
                    'scheduled'    => 0,
                ];
            } else {
                $unified_data[$group_key]['progress']     += (int) $job->progress;
                $unified_data[$group_key]['total_chunks'] += (int) $job->total_chunks;
                if ($job->status === 'processing') {
                    $unified_data[$group_key]['status'] = 'processing';
                }
            }
        }

        $plugin_crons = freedomtranslate_get_plugin_cron_events();
        foreach ($plugin_crons as $timestamp => $cron_hooks) {
            if (!empty($cron_hooks['freedomtranslate_async_translate'])) {
                foreach ($cron_hooks['freedomtranslate_async_translate'] as $sig => $event) {
                    $hash_key  = isset($event['args'][0]) ? $event['args'][0] : 'Unknown';
                    $post_id   = isset($event['args'][3]) ? $event['args'][3] : 'Unknown';
                    $lang      = isset($event['args'][2]) ? $event['args'][2] : 'Unknown';
                    $group_key = $hash_key;

                    if (!$is_admin && (!is_numeric($post_id) || !current_user_can('edit_post', (int) $post_id))) {
                        continue;
                    }

                    if (isset($unified_data[$group_key])) {
                        if ($unified_data[$group_key]['scheduled'] === 0 || $timestamp < $unified_data[$group_key]['scheduled']) {
                            $unified_data[$group_key]['scheduled'] = $timestamp;
                        }
                    } else {
                        $unified_data[$group_key] = [
                            'group_key'    => $group_key,
                            'hash_key'     => $hash_key,
                            'post_id'      => $post_id,
                            'lang'         => $lang,
                            'status'       => 'cron_only',
                            'progress'     => 0,
                            'total_chunks' => 0,
                            'scheduled'    => $timestamp,
                        ];
                    }
                }
            }

            if (freedomtranslate_user_can_manage_strings() && !empty($cron_hooks['freedomtranslate_async_string_translate'])) {
                foreach ($cron_hooks['freedomtranslate_async_string_translate'] as $sig => $event) {
                    $string_id   = isset($event['args'][0]) ? $event['args'][0] : 'Unknown';
                    $target_lang = isset($event['args'][3]) ? $event['args'][3] : 'Unknown';
                    $hash_key    = 'string_job_' . $string_id . '_' . $target_lang . '_' . $sig;

                    $unified_data[$hash_key] = [
                        'group_key'    => $hash_key,
                        'hash_key'     => $hash_key,
                        'post_id'      => 'String: ' . $string_id,
                        'lang'         => $target_lang,
                        'status'       => 'pending',
                        'progress'     => 0,
                        'total_chunks' => 0,
                        'scheduled'    => $timestamp,
                    ];
                }
            }
        }

        $data = array_values($unified_data);

        $search_query = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash((string) $_REQUEST['s'])) : '';
        if ($search_query !== '') {
            $data = array_filter($data, function($item) use ($search_query) {
                return (stripos((string) $item['post_id'], $search_query) !== false || stripos((string) $item['lang'], $search_query) !== false);
            });
        }

        // Sort queue table by execution status, configured language priority, and content type
        $priority_map    = freedomtranslate_get_language_priority_map();
        $has_user_sort   = isset($_REQUEST['orderby']);
        $allowed_orderby = ['post_id', 'lang', 'status', 'scheduled'];
        $orderby         = $has_user_sort ? sanitize_key(wp_unslash((string) $_REQUEST['orderby'])) : 'scheduled';
        if (!in_array($orderby, $allowed_orderby, true)) {
            $orderby = 'scheduled';
        }
        $order = (isset($_REQUEST['order']) && strtolower(sanitize_text_field(wp_unslash((string) $_REQUEST['order']))) === 'desc') ? 'desc' : 'asc';

        usort($data, function($a, $b) use ($orderby, $order, $has_user_sort, $priority_map) {
            $pa = isset($priority_map[strtolower($a['lang'])]) ? $priority_map[strtolower($a['lang'])] : 999999;
            $pb = isset($priority_map[strtolower($b['lang'])]) ? $priority_map[strtolower($b['lang'])] : 999999;

            if (!$has_user_sort) {
                $status_rank = ['processing' => 0, 'pending' => 1, 'paused' => 2, 'timeout' => 3, 'cron_only' => 4];
                $sa          = isset($status_rank[$a['status']]) ? $status_rank[$a['status']] : 9;
                $sb          = isset($status_rank[$b['status']]) ? $status_rank[$b['status']] : 9;
                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
                if ($pa !== $pb) {
                    return $pa <=> $pb;
                }
                if ((string) $a['post_id'] !== (string) $b['post_id']) {
                    return $a['post_id'] <=> $b['post_id'];
                }

                $type_rank = function($h) {
                    if (strpos($h, '_the_title') !== false) {
                        return 1;
                    }
                    if (strpos($h, '_the_content') !== false) {
                        return 2;
                    }
                    if (strpos($h, '_the_excerpt') !== false) {
                        return 3;
                    }
                    return 4;
                };
                return $type_rank($a['hash_key']) <=> $type_rank($b['hash_key']);
            }

            if ($orderby === 'lang') {
                $result = ($pa === $pb) ? strcmp((string) $a['lang'], (string) $b['lang']) : ($pa <=> $pb);
            } else {
                $result = ($a[$orderby] == $b[$orderby]) ? 0 : (($a[$orderby] < $b[$orderby]) ? -1 : 1);
            }
            return ($order === 'asc') ? $result : -$result;
        });

        $per_page     = 15;
        $current_page = $this->get_pagenum();
        $this->items  = array_slice($data, (($current_page - 1) * $per_page), $per_page);
        $this->set_pagination_args(['total_items' => count($data), 'per_page' => $per_page, 'total_pages' => (int) ceil(count($data) / $per_page)]);
    }
}

class FreedomTranslate_Strings_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct([
            'singular' => 'static_string',
            'plural'   => 'static_strings',
            'ajax'     => false,
        ]);
    }

    public function get_columns() {
        return [
            'cb'               => '<input type="checkbox" />',
            'id'               => __('String ID', 'freedomtranslate-wp'),
            'original'         => __('Original Text', 'freedomtranslate-wp'),
            'translated_langs' => __('Translations', 'freedomtranslate-wp'),
            'action'           => __('Action', 'freedomtranslate-wp'),
        ];
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk_string_ids[]" value="%s" />',
            esc_attr($item['id'])
        );
    }

    public function get_sortable_columns() {
        return [
            'id'       => ['id', false],
            'original' => ['original', false],
        ];
    }

    public function get_bulk_actions() {
        return [
            'bulk_retranslate_strings' => __('Retranslate Selected', 'freedomtranslate-wp'),
            'bulk_delete_strings'      => __('Delete Selected', 'freedomtranslate-wp'),
        ];
    }

    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'original':
                return esc_html($item['original']);

            case 'translated_langs':
                if (empty($item['translated_langs'])) {
                    return '<span style="color:#d63638; font-weight:bold;">' . esc_html__('No translations yet', 'freedomtranslate-wp') . '</span>';
                }

                $badges = '';
                foreach ($item['translated_langs'] as $l) {
                    $badges .= '<span style="background:#46b450; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px; margin-right:4px;">' . esc_html(strtoupper($l)) . '</span>';
                }
                return $badges . '<br><small style="color:#666; margin-top:4px; display:inline-block;">' . intval($item['done_count']) . ' / ' . intval($item['expected_count']) . ' ' . esc_html__('languages completed', 'freedomtranslate-wp') . '</small>';

            case 'action':
                $base_url        = 'admin.php?page=freedomtranslate&tab=static_strings';
                $retranslate_url = wp_nonce_url(admin_url($base_url . '&ft_action=retranslate_string&string_id=' . rawurlencode($item['id'])), 'ft_ret_string_' . $item['id']);
                $delete_url      = wp_nonce_url(admin_url($base_url . '&ft_action=delete_string&string_id=' . rawurlencode($item['id'])), 'ft_del_string_' . $item['id']);

                return '<a href="' . esc_url($retranslate_url) . '" class="button button-small" style="margin-right:5px;">' . esc_html__('Retranslate', 'freedomtranslate-wp') . '</a>' .
                       '<a href="' . esc_url($delete_url) . '" class="button button-small" style="color: #d63638; border-color: #d63638;" onclick="return confirm(\'' . esc_js(__('Delete this string permanently?', 'freedomtranslate-wp')) . '\');">' . esc_html__('Delete', 'freedomtranslate-wp') . '</a>';

            default:
                return '';
        }
    }

    public function column_id($item) {
        $shortcode = '[ft_string id="' . esc_attr($item['id']) . '"]';

        $html  = '<strong>' . esc_html($item['id']) . '</strong><br>';
        $html .= '<input type="text" readonly value="' . esc_attr($shortcode) . '" ';
        $html .= 'onclick="this.select();" ';
        $html .= 'style="width: 100%; max-width: 220px; font-family: monospace; font-size: 11px; padding: 2px 6px; margin-top: 4px; background: #f6f7f7; color: #2c3338; border: 1px solid #c3c4c7; border-radius: 3px; cursor: pointer;" ';
        $html .= 'title="' . esc_attr__('Click to select all for easy copy', 'freedomtranslate-wp') . '" />';

        return $html;
    }

    public function prepare_items() {
        $columns               = $this->get_columns();
        $hidden                = [];
        $sortable              = $this->get_sortable_columns();
        $this->_column_headers = [$columns, $hidden, $sortable];

        $strings           = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
        $enabled_languages = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, []);
        $site_lang         = freedomtranslate_get_site_source_lang();
        $expected_count    = is_array($enabled_languages) ? (count($enabled_languages) - (in_array($site_lang, $enabled_languages, true) ? 1 : 0)) : 0;

        $data = [];
        if (is_array($strings)) {
            foreach ($strings as $id => $sdata) {
                $done_count = isset($sdata['translations']) && is_array($sdata['translations']) ? count($sdata['translations']) : 0;
                $data[]     = [
                    'id'               => $id,
                    'original'         => isset($sdata['original']) ? $sdata['original'] : '',
                    'done_count'       => $done_count,
                    'expected_count'   => max(0, $expected_count),
                    'translated_langs' => isset($sdata['translations']) && is_array($sdata['translations']) ? array_keys($sdata['translations']) : [],
                ];
            }
        }

        $search_query = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash((string) $_REQUEST['s'])) : '';
        if ($search_query !== '') {
            $data = array_filter($data, function($item) use ($search_query) {
                return (stripos((string) $item['id'], $search_query) !== false || stripos((string) $item['original'], $search_query) !== false);
            });
        }

        $allowed_orderby = ['id', 'original'];
        $orderby         = isset($_REQUEST['orderby']) ? sanitize_key(wp_unslash((string) $_REQUEST['orderby'])) : 'id';
        if (!in_array($orderby, $allowed_orderby, true)) {
            $orderby = 'id';
        }
        $order = (isset($_REQUEST['order']) && strtolower(sanitize_text_field(wp_unslash((string) $_REQUEST['order']))) === 'desc') ? 'desc' : 'asc';

        usort($data, function($a, $b) use ($orderby, $order) {
            $result = strcasecmp((string) $a[$orderby], (string) $b[$orderby]);
            return ($order === 'asc') ? $result : -$result;
        });

        $per_page     = 15;
        $current_page = $this->get_pagenum();
        $total_items  = count($data);

        $this->items = array_slice($data, (($current_page - 1) * $per_page), $per_page);

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total_items / $per_page),
        ]);
    }
}

class FreedomTranslate_Users_Credits_Table extends WP_List_Table {
    public function __construct() {
        parent::__construct([
            'singular' => 'user_credit',
            'plural'   => 'user_credits',
            'ajax'     => false,
        ]);
    }

    public function get_columns() {
        return [
            'user'         => __('User', 'freedomtranslate-wp'),
            'roles'        => __('Roles & Access', 'freedomtranslate-wp'),
            'usage'        => __('Current Period Usage', 'freedomtranslate-wp'),
            'custom_limit' => __('Custom Limit Override (-1 = Unlimited, empty = Global)', 'freedomtranslate-wp'),
        ];
    }

    public function column_default($item, $column_name) {
        $user_id   = (int) $item['ID'];
        $credits   = $item['credits'];
        $nonce_val = wp_create_nonce('ft_user_credit_' . $user_id);

        switch ($column_name) {
            case 'user':
                return '<strong>' . esc_html($item['display_name']) . '</strong><br><small>' . esc_html($item['user_login']) . ' (' . esc_html($item['user_email']) . ')</small>';
            case 'roles':
                $access_badge = $item['has_access']
                    ? '<span style="background:#46b450;color:#fff;padding:2px 6px;border-radius:3px;font-size:11px;">' . esc_html__('Enabled', 'freedomtranslate-wp') . '</span>'
                    : '<span style="background:#72777c;color:#fff;padding:2px 6px;border-radius:3px;font-size:11px;">' . esc_html__('No Access', 'freedomtranslate-wp') . '</span>';
                return esc_html(implode(', ', $item['role_names'])) . '<br>' . $access_badge;
            case 'usage':
                $limit_label = ($credits['limit'] <= -1.0) ? __('Unlimited', 'freedomtranslate-wp') : freedomtranslate_format_credits($credits['limit']);
                $rem_label   = ($credits['remaining'] <= -1.0) ? __('Unlimited', 'freedomtranslate-wp') : freedomtranslate_format_credits($credits['remaining']);
                return sprintf(
                    '<strong>%s</strong> / %s<br><small>%s: %s</small>',
                    esc_html(freedomtranslate_format_credits($credits['used'])),
                    esc_html((string) $limit_label),
                    esc_html__('Remaining', 'freedomtranslate-wp'),
                    esc_html((string) $rem_label)
                );
            case 'custom_limit':
                $custom_val = $credits['is_custom'] ? (string) $credits['limit'] : '';
                $html  = '<form method="post" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">';
                $html .= '<input type="hidden" name="ft_credit_user_id" value="' . esc_attr($user_id) . '">';
                $html .= '<input type="hidden" name="ft_credit_nonce" value="' . esc_attr($nonce_val) . '">';
                $html .= '<input type="number" name="ft_user_custom_limit" value="' . esc_attr($custom_val) . '" min="-1" step="0.1" placeholder="' . esc_attr__('Global', 'freedomtranslate-wp') . '" style="width:90px;">';
                $html .= '<button type="submit" name="freedomtranslate_update_user_credit" class="button button-small button-primary">' . esc_html__('Save', 'freedomtranslate-wp') . '</button>';
                $html .= '<button type="submit" name="freedomtranslate_reset_user_credit" class="button button-small" onclick="return confirm(\'' . esc_js(__('Reset used credits to 0 for this user?', 'freedomtranslate-wp')) . '\');">' . esc_html__('Reset Used', 'freedomtranslate-wp') . '</button>';
                $html .= '</form>';
                return $html;
            default:
                return '';
        }
    }

    public function prepare_items() {
        $columns               = $this->get_columns();
        $hidden                = [];
        $sortable              = [];
        $this->_column_headers = [$columns, $hidden, $sortable];

        $search_query = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash((string) $_REQUEST['s'])) : '';
        $per_page     = 15;
        $current_page = $this->get_pagenum();

        $args = [
            'number'  => $per_page,
            'offset'  => ($current_page - 1) * $per_page,
            'orderby' => 'display_name',
            'order'   => 'ASC',
        ];

        if ($search_query !== '') {
            $args['search']         = '*' . $search_query . '*';
            $args['search_columns'] = ['user_login', 'user_nicename', 'user_email', 'display_name'];
        }

        $user_query = new WP_User_Query($args);
        $users      = $user_query->get_results();
        $total      = (int) $user_query->get_total();
        $wp_roles   = wp_roles()->get_names();

        $items = [];
        foreach ($users as $u) {
            $role_names = [];
            foreach ($u->roles as $r) {
                $role_names[] = isset($wp_roles[$r]) ? translate_user_role($wp_roles[$r]) : $r;
            }
            $items[] = [
                'ID'           => $u->ID,
                'display_name' => $u->display_name,
                'user_login'   => $u->user_login,
                'user_email'   => $u->user_email,
                'role_names'   => $role_names,
                'has_access'   => freedomtranslate_user_can_access($u->ID),
                'credits'      => freedomtranslate_get_user_credits_info($u->ID),
            ];
        }

        $this->items = $items;
        $this->set_pagination_args([
            'total_items' => $total,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total / $per_page),
        ]);
    }
}

/**
 * Handle static strings, single-row GET actions, bulk actions, and admin-only user credit updates.
 */
add_action('admin_init', function() {
    if (!freedomtranslate_user_can_access()) {
        return;
    }

    // 1. Save static string (Admins + Editors when enabled)
    if (isset($_POST['freedomtranslate_save_static_string'])) {
        if (!freedomtranslate_user_can_manage_strings()) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_save_static_string', 'freedomtranslate_nonce_static');

        $id   = isset($_POST['new_string_id']) ? sanitize_key(wp_unslash((string) $_POST['new_string_id'])) : '';
        $text = isset($_POST['new_string_text']) ? sanitize_textarea_field(wp_unslash((string) $_POST['new_string_text'])) : '';

        if ($id !== '' && $text !== '') {
            $text_len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
            if ($text_len > 500) {
                wp_safe_redirect(admin_url('admin.php?page=freedomtranslate&tab=static_strings&ft_msg=string_too_long'));
                exit;
            }

            $enabled_langs = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, []);
            $site_lang     = freedomtranslate_get_site_source_lang();
            $target_langs  = [];

            if (is_array($enabled_langs)) {
                foreach ($enabled_langs as $lang) {
                    if ($lang !== $site_lang) {
                        $target_langs[] = $lang;
                    }
                }
            }

            $string_cost    = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)), 2);
            $needed_credits = round(count($target_langs) * $string_cost, 2);

            if ($needed_credits > 0 && !freedomtranslate_consume_user_credits(get_current_user_id(), $needed_credits)) {
                wp_safe_redirect(admin_url('admin.php?page=freedomtranslate&tab=static_strings&ft_msg=insufficient_credits'));
                exit;
            }

            $lock_name = 'static_strings';
            $locked    = freedomtranslate_acquire_lock($lock_name, 10, 30, 25000);
            try {
                wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
                $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
                if (!is_array($strings)) {
                    $strings = [];
                }

                $strings[$id] = ['original' => $text, 'translations' => []];
                update_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, $strings, false);
            } finally {
                if ($locked) {
                    freedomtranslate_release_lock($lock_name);
                }
            }

            $delay = 0;
            foreach ($target_langs as $lang) {
                wp_schedule_single_event(time() + $delay, 'freedomtranslate_async_string_translate', [$id, $text, $site_lang, $lang, uniqid('', true)]);
                $delay += 15;
            }

            wp_safe_redirect(admin_url('admin.php?page=freedomtranslate&tab=static_strings&ft_msg=string_saved'));
            exit;
        }
    }

    // 2. Per-user credit override/reset (strictly manage_options only)
    if (isset($_POST['freedomtranslate_update_user_credit']) || isset($_POST['freedomtranslate_reset_user_credit'])) {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Only administrators can modify credit limits.', 'freedomtranslate-wp'));
        }
        $target_uid = isset($_POST['ft_credit_user_id']) ? intval($_POST['ft_credit_user_id']) : 0;
        $nonce_val  = isset($_POST['ft_credit_nonce']) ? sanitize_text_field(wp_unslash((string) $_POST['ft_credit_nonce'])) : '';
        if (!$target_uid || !wp_verify_nonce($nonce_val, 'ft_user_credit_' . $target_uid)) {
            wp_die(esc_html__('Security check failed.', 'freedomtranslate-wp'));
        }

        $clean_url = admin_url('admin.php?page=freedomtranslate&tab=credits_permissions');
        if (isset($_POST['freedomtranslate_reset_user_credit'])) {
            $period_data = freedomtranslate_get_current_credit_period_data();
            update_user_meta($target_uid, '_freedomtranslate_credits_used', 0);
            update_user_meta($target_uid, '_freedomtranslate_credits_period_key', $period_data['period_key']);
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'user_credit_reset', $clean_url)));
            exit;
        } else {
            $raw_limit = isset($_POST['ft_user_custom_limit']) ? trim(sanitize_text_field(wp_unslash((string) $_POST['ft_user_custom_limit']))) : '';
            if ($raw_limit === '') {
                delete_user_meta($target_uid, '_freedomtranslate_credits_custom_limit');
            } else {
                $val = ($raw_limit === '-1' || (float) $raw_limit < 0) ? -1 : round((float) $raw_limit, 2);
                update_user_meta($target_uid, '_freedomtranslate_credits_custom_limit', (string) $val);
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'user_credit_saved', $clean_url)));
            exit;
        }
    }

    if (!isset($_GET['page']) || $_GET['page'] !== 'freedomtranslate') {
        return;
    }

    global $wpdb;
    $table    = $wpdb->prefix . 'freedomtranslate_cache';
    $is_admin = current_user_can('manage_options');

    // 3. Single-row GET actions
    if (isset($_GET['ft_action'])) {
        $action    = sanitize_text_field(wp_unslash((string) $_GET['ft_action']));
        $clean_url = remove_query_arg(['ft_action', 'job_hash', 'post_id', 'string_id', '_wpnonce']);
        $site_lang = freedomtranslate_get_site_source_lang();

        if ($action === 'start_job' && isset($_GET['job_hash'])) {
            $hash_key = sanitize_text_field(wp_unslash((string) $_GET['job_hash']));
            check_admin_referer('ft_start_' . $hash_key);

            $job = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s", $hash_key));
            if ($job && ($is_admin || current_user_can('edit_post', (int) $job->post_id))) {
                $wpdb->update($table, ['status' => 'pending'], ['hash_key' => $hash_key]);
                $args = [$hash_key, $site_lang, $job->target_lang, (int) $job->post_id, uniqid('', true)];
                freedomtranslate_remove_crons_by_hash($hash_key);
                wp_schedule_single_event(time(), 'freedomtranslate_async_translate', $args);
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'started', $clean_url)));
            exit;
        } elseif ($action === 'cancel_job' && isset($_GET['job_hash'])) {
            $hash_key = sanitize_text_field(wp_unslash((string) $_GET['job_hash']));
            check_admin_referer('ft_cancel_' . $hash_key);

            $job = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s", $hash_key));
            if ($job && ($is_admin || current_user_can('edit_post', (int) $job->post_id))) {
                delete_transient('ft_debug_err_' . $hash_key);
                delete_transient('ft_eta_' . $hash_key);
                $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($hash_key . '_chunk_') . '%'));
                $wpdb->delete($table, ['hash_key' => $hash_key]);
                freedomtranslate_remove_crons_by_hash($hash_key);
                freedomtranslate_invalidate_post_object_cache((int) $job->post_id, $job->target_lang);
            }

            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'cancelled', $clean_url)));
            exit;
        } elseif ($action === 'delete_cache' && isset($_GET['post_id'])) {
            if (!$is_admin) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            $post_id = intval($_GET['post_id']);
            check_admin_referer('ft_del_cache_' . $post_id);
            if ($post_id > 0) {
                $wpdb->delete($table, ['post_id' => $post_id]);
                freedomtranslate_invalidate_post_object_cache($post_id);
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'deleted_cache', $clean_url)));
            exit;
        } elseif ($action === 'retranslate_string' && isset($_GET['string_id'])) {
            if (!freedomtranslate_user_can_manage_strings()) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            $id = sanitize_key(wp_unslash((string) $_GET['string_id']));
            check_admin_referer('ft_ret_string_' . $id);

            $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
            if (isset($strings[$id])) {
                $text          = $strings[$id]['original'];
                $enabled_langs = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, []);
                $target_langs  = is_array($enabled_langs) ? array_values(array_filter($enabled_langs, function($l) use ($site_lang) { return $l !== $site_lang; })) : [];
                $string_cost   = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)), 2);
                $needed        = round(count($target_langs) * $string_cost, 2);

                if ($needed > 0 && !freedomtranslate_consume_user_credits(get_current_user_id(), $needed)) {
                    wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'insufficient_credits', $clean_url)));
                    exit;
                }

                $delay = 0;
                foreach ($target_langs as $lang) {
                    wp_schedule_single_event(
                        time() + $delay,
                        'freedomtranslate_async_string_translate',
                        [$id, $text, $site_lang, $lang, uniqid('', true)]
                    );
                    $delay += 15;
                }
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'retranslated', $clean_url)));
            exit;
        } elseif ($action === 'delete_string' && isset($_GET['string_id'])) {
            if (!freedomtranslate_user_can_manage_strings()) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            $id = sanitize_key(wp_unslash((string) $_GET['string_id']));
            check_admin_referer('ft_del_string_' . $id);

            $lock_name = 'static_strings';
            $locked    = freedomtranslate_acquire_lock($lock_name, 10, 30, 25000);
            try {
                wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
                $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
                if (is_array($strings) && isset($strings[$id])) {
                    unset($strings[$id]);
                    update_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, $strings, false);
                }
            } finally {
                if ($locked) {
                    freedomtranslate_release_lock($lock_name);
                }
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'deleted_string', $clean_url)));
            exit;
        }
    }

    // 4. Bulk Actions
    $bulk_action = '';
    if (isset($_REQUEST['action']) && $_REQUEST['action'] !== '-1') {
        $bulk_action = sanitize_text_field(wp_unslash((string) $_REQUEST['action']));
    } elseif (isset($_REQUEST['action2']) && $_REQUEST['action2'] !== '-1') {
        $bulk_action = sanitize_text_field(wp_unslash((string) $_REQUEST['action2']));
    }

    if ($bulk_action !== '') {
        $clean_url = remove_query_arg(['action', 'action2', '_wpnonce', '_wp_http_referer', 'bulk_post_ids', 'bulk_hash_keys', 'bulk_string_ids']);

        if ($bulk_action === 'bulk_delete_cache' && !empty($_REQUEST['bulk_post_ids'])) {
            if (!$is_admin) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            check_admin_referer('bulk-translated_posts');
            $post_ids = array_map('intval', (array) $_REQUEST['bulk_post_ids']);
            foreach ($post_ids as $p_id) {
                if ($p_id > 0) {
                    $wpdb->delete($table, ['post_id' => $p_id]);
                    freedomtranslate_invalidate_post_object_cache($p_id);
                }
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_cache_cleared', $clean_url)));
            exit;
        } elseif ($bulk_action === 'bulk_cancel' && !empty($_REQUEST['bulk_hash_keys'])) {
            check_admin_referer('bulk-queue_jobs');
            $hashes     = array_map('sanitize_text_field', wp_unslash((array) $_REQUEST['bulk_hash_keys']));
            $allowed_hs = [];
            foreach ($hashes as $h) {
                $job         = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s LIMIT 1", $h));
                $job_post_id = $job ? (int) $job->post_id : freedomtranslate_find_scheduled_job_post_id($h);
                if ($is_admin || ($job_post_id > 0 && current_user_can('edit_post', $job_post_id))) {
                    $allowed_hs[] = $h;
                    if ($job_post_id > 0) {
                        freedomtranslate_invalidate_post_object_cache($job_post_id, $job ? $job->target_lang : '');
                    }
                }
            }
            if (!empty($allowed_hs)) {
                freedomtranslate_cancel_remote_job($allowed_hs);
                foreach ($allowed_hs as $h) {
                    delete_transient('ft_debug_err_' . $h);
                    delete_transient('ft_eta_' . $h);
                    $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($h . '_chunk_') . '%'));
                    $wpdb->delete($table, ['hash_key' => $h]);
                }
                freedomtranslate_remove_crons_by_hash($allowed_hs);
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_cancelled', $clean_url)));
            exit;
        } elseif ($bulk_action === 'bulk_pause' && !empty($_REQUEST['bulk_hash_keys'])) {
            check_admin_referer('bulk-queue_jobs');
            $hashes     = array_map('sanitize_text_field', wp_unslash((array) $_REQUEST['bulk_hash_keys']));
            $allowed_hs = [];
            foreach ($hashes as $h) {
                $job = $wpdb->get_row($wpdb->prepare("SELECT post_id FROM {$table} WHERE hash_key = %s LIMIT 1", $h));
                if ($job && ($is_admin || current_user_can('edit_post', (int) $job->post_id))) {
                    set_transient('freedomtranslate_pause_' . $h, '1', 600);
                    $wpdb->update($table, ['status' => 'paused'], ['hash_key' => $h]);
                    $allowed_hs[] = $h;
                }
            }
            if (!empty($allowed_hs)) {
                freedomtranslate_remove_crons_by_hash($allowed_hs);
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_paused', $clean_url)));
            exit;
        } elseif ($bulk_action === 'bulk_resume' && !empty($_REQUEST['bulk_hash_keys'])) {
            check_admin_referer('bulk-queue_jobs');
            $hashes    = array_map('sanitize_text_field', wp_unslash((array) $_REQUEST['bulk_hash_keys']));
            $site_lang = freedomtranslate_get_site_source_lang();

            foreach ($hashes as $h) {
                $job = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s LIMIT 1", $h));
                if ($job && ($is_admin || current_user_can('edit_post', (int) $job->post_id))) {
                    delete_transient('freedomtranslate_pause_' . $h);
                    $wpdb->update($table, ['status' => 'pending'], ['hash_key' => $h]);
                    freedomtranslate_remove_crons_by_hash($h);
                    wp_schedule_single_event(time(), 'freedomtranslate_async_translate', [$h, $site_lang, $job->target_lang, (int) $job->post_id, uniqid('', true)]);
                }
            }
            spawn_cron();
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_resumed', $clean_url)));
            exit;
        } elseif ($bulk_action === 'bulk_delete_strings' && !empty($_REQUEST['bulk_string_ids'])) {
            if (!freedomtranslate_user_can_manage_strings()) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            check_admin_referer('bulk-static_strings');
            $ids = array_map('sanitize_key', wp_unslash((array) $_REQUEST['bulk_string_ids']));

            $lock_name = 'static_strings';
            $locked    = freedomtranslate_acquire_lock($lock_name, 10, 30, 25000);
            try {
                wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
                $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
                $changed = false;

                if (is_array($strings)) {
                    foreach ($ids as $id) {
                        if (isset($strings[$id])) {
                            unset($strings[$id]);
                            $changed = true;
                        }
                    }
                }
                if ($changed) {
                    update_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, $strings, false);
                }
            } finally {
                if ($locked) {
                    freedomtranslate_release_lock($lock_name);
                }
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_strings_deleted', $clean_url)));
            exit;
        } elseif ($bulk_action === 'bulk_retranslate_strings' && !empty($_REQUEST['bulk_string_ids'])) {
            if (!freedomtranslate_user_can_manage_strings()) {
                wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
            }
            check_admin_referer('bulk-static_strings');
            $ids           = array_map('sanitize_key', wp_unslash((array) $_REQUEST['bulk_string_ids']));
            $strings       = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);
            $enabled_langs = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, []);
            $site_lang     = freedomtranslate_get_site_source_lang();
            $target_langs  = is_array($enabled_langs) ? array_values(array_filter($enabled_langs, function($l) use ($site_lang) { return $l !== $site_lang; })) : [];

            $valid_ids   = array_values(array_filter($ids, function($id) use ($strings) { return is_array($strings) && isset($strings[$id]); }));
            $string_cost = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)), 2);
            $needed      = round(count($valid_ids) * count($target_langs) * $string_cost, 2);

            if ($needed > 0 && !freedomtranslate_consume_user_credits(get_current_user_id(), $needed)) {
                wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'insufficient_credits', $clean_url)));
                exit;
            }

            $delay = 0;
            foreach ($valid_ids as $id) {
                $text = $strings[$id]['original'];
                foreach ($target_langs as $lang) {
                    wp_schedule_single_event(
                        time() + $delay,
                        'freedomtranslate_async_string_translate',
                        [$id, $text, $site_lang, $lang, uniqid('', true)]
                    );
                    $delay += 15;
                }
            }
            wp_safe_redirect(esc_url_raw(add_query_arg('ft_msg', 'bulk_strings_retranslated', $clean_url)));
            exit;
        }
    }
});

/**
 * Show admin notices when auto-prewarm skips languages due to insufficient credits.
 */
add_action('admin_notices', function() {
    $uid = get_current_user_id();
    if (!$uid) {
        return;
    }
    $notice = get_transient('freedomtranslate_post_notice_' . $uid);
    if ($notice) {
        delete_transient('freedomtranslate_post_notice_' . $uid);
        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html($notice) . '</p></div>';
    }
});

function freedomtranslate_get_clean_post_id($input) {
    if (is_numeric($input)) {
        return intval($input);
    }

    $parsed = wp_parse_url($input);
    if (isset($parsed['path'])) {
        $path      = $parsed['path'];
        $site_path = wp_parse_url(home_url(), PHP_URL_PATH);
        $site_path = $site_path ? rtrim($site_path, '/') : '';

        $relative = ($site_path && strpos($path, $site_path) === 0) ? substr($path, strlen($site_path)) : $path;

        if (preg_match('#^/([a-z]{2})(?:/|$)#i', $relative, $matches)) {
            $lang_code      = $matches[1];
            $clean_relative = (string) preg_replace('#^/' . preg_quote($lang_code, '#') . '(/|$)#i', '/', $relative);
            $new_path       = $site_path . $clean_relative;
            $input          = str_replace($path, $new_path, $input);
        }
    }

    $post_id = url_to_postid($input);
    if ($post_id === 0 && function_exists('attachment_url_to_postid')) {
        $post_id = attachment_url_to_postid($input);
    }

    return $post_id;
}

function freedomtranslate_settings_page() {
    if (!freedomtranslate_user_can_access()) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'freedomtranslate-wp'));
    }

    global $wpdb;
    $table           = $wpdb->prefix . 'freedomtranslate_cache';
    $is_admin        = current_user_can('manage_options');
    $can_strings     = freedomtranslate_user_can_manage_strings();
    $current_user_id = get_current_user_id();
    $current_service = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');

    $active_jobs_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status IN ('pending', 'processing', 'timeout')");

    // --- WORKSPACE HANDLER: DIRECT TRANSLATE (Accessible to enabled roles, scoped by edit_post) ---
    if (isset($_POST['freedomtranslate_direct_push'])) {
        check_admin_referer('freedomtranslate_direct_push', 'freedomtranslate_nonce_direct');

        $input         = isset($_POST['direct_post_input']) ? sanitize_text_field(wp_unslash((string) $_POST['direct_post_input'])) : '';
        $post_id       = freedomtranslate_get_clean_post_id($input);
        $raw_langs     = isset($_POST['direct_langs']) ? array_map('sanitize_text_field', wp_unslash((array) $_POST['direct_langs'])) : [];
        $allowed_langs = freedomtranslate_get_allowed_author_languages();
        $site_lang     = freedomtranslate_get_site_source_lang();

        // Filter allowed_langs to preserve the configured priority order
        $selected_langs = array_values(array_filter($allowed_langs, function($code) use ($raw_langs, $site_lang) {
            return $code !== $site_lang && in_array($code, $raw_langs, true);
        }));

        update_user_meta($current_user_id, '_freedomtranslate_direct_last_langs', $selected_langs);

        if ($post_id > 0 && !empty($selected_langs)) {
            if (!current_user_can('edit_post', $post_id)) {
                echo '<div class="notice notice-error"><p>' . esc_html__('Permission denied: you do not have permission to edit/translate this post.', 'freedomtranslate-wp') . '</p></div>';
            } else {
                $post = get_post($post_id);
                if ($post) {
                    $needed_credits = count($selected_langs);
                    if (!freedomtranslate_consume_user_credits($current_user_id, $needed_credits)) {
                        $c_info = freedomtranslate_get_user_credits_info($current_user_id);
                        echo '<div class="notice notice-error"><p>' . sprintf(
                            esc_html__('Insufficient translation credits. Required: %1$s, Remaining: %2$s.', 'freedomtranslate-wp'),
                            esc_html(freedomtranslate_format_credits($needed_credits)),
                            esc_html(freedomtranslate_format_credits($c_info['remaining']))
                        ) . '</p></div>';
                    } else {
                        $queued_count = 0;
                        $delay        = 5;
                        foreach ($selected_langs as $lang) {
                            $queued_count += freedomtranslate_queue_post_language_jobs($post_id, $lang, $delay, true);
                        }

                        echo '<div class="notice notice-success"><p>' . sprintf(
                            esc_html__('Success! Queued %1$d translation tasks (%2$d credit(s) used) for Post ID %3$d. Check the Queue Monitor!', 'freedomtranslate-wp'),
                            intval($queued_count),
                            intval($needed_credits),
                            intval($post_id)
                        ) . '</p></div>';

                        delete_option('freedomtranslate_last_panic_time');
                        spawn_cron();
                    }
                } else {
                    echo '<div class="notice notice-error"><p>' . esc_html__('Post not found in the database.', 'freedomtranslate-wp') . '</p></div>';
                }
            }
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html__('Please enter a valid URL/ID and select at least one allowed language.', 'freedomtranslate-wp') . '</p></div>';
        }
    }

    // --- STATUS MESSAGES ---
    if (isset($_GET['ft_msg'])) {
        $msg      = sanitize_text_field(wp_unslash((string) $_GET['ft_msg']));
        $messages = [
            'started'                   => __('Job forced to restart!', 'freedomtranslate-wp'),
            'cancelled'                 => __('Job killed and removed.', 'freedomtranslate-wp'),
            'deleted_cache'             => __('Cache cleared successfully.', 'freedomtranslate-wp'),
            'retranslated'              => __('String queued for retranslation!', 'freedomtranslate-wp'),
            'deleted_string'            => __('String deleted.', 'freedomtranslate-wp'),
            'string_saved'              => __('String saved and queued for translation!', 'freedomtranslate-wp'),
            'bulk_cache_cleared'        => __('Bulk cache cleared successfully.', 'freedomtranslate-wp'),
            'bulk_cancelled'            => __('Bulk jobs cancelled and removed.', 'freedomtranslate-wp'),
            'bulk_paused'               => __('Bulk jobs paused.', 'freedomtranslate-wp'),
            'bulk_resumed'              => __('Bulk jobs resumed and queued.', 'freedomtranslate-wp'),
            'bulk_strings_deleted'      => __('Bulk strings deleted successfully.', 'freedomtranslate-wp'),
            'bulk_strings_retranslated' => __('Bulk strings queued for retranslation.', 'freedomtranslate-wp'),
            'user_credit_saved'         => __('User credit limit updated.', 'freedomtranslate-wp'),
            'user_credit_reset'         => __('User credit usage reset to 0.', 'freedomtranslate-wp'),
            'insufficient_credits'      => __('Insufficient translation credits to perform this action.', 'freedomtranslate-wp'),
            'string_too_long'           => __('Static strings cannot exceed 500 characters.', 'freedomtranslate-wp'),
        ];
        if (isset($messages[$msg])) {
            $notice_class = in_array($msg, ['insufficient_credits', 'string_too_long'], true) ? 'notice-error' : 'notice-success';
            echo '<div class="notice ' . esc_attr($notice_class) . ' is-dismissible"><p>' . esc_html($messages[$msg]) . '</p></div>';
        }
    }

    // --- ADMIN-ONLY HANDLERS (manage_options) ---
    if (isset($_POST['freedomtranslate_save_general'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_save_general', 'freedomtranslate_nonce_general');

        $allowed_services = ['ollama', 'openai', 'libretranslate', 'google_official', 'googlehash'];
        $raw_service      = isset($_POST['translation_service']) ? sanitize_key(wp_unslash((string) $_POST['translation_service'])) : 'libretranslate';
        $new_service      = in_array($raw_service, $allowed_services, true) ? $raw_service : 'libretranslate';
        $old_service      = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');

        if ($active_jobs_count > 0 && $new_service !== $old_service) {
            echo '<div class="notice notice-error"><p><strong>' . esc_html__('Error:', 'freedomtranslate-wp') . '</strong> ' . esc_html__('You cannot change the translation service while there are active jobs in the queue. Please clear or complete the queue first.', 'freedomtranslate-wp') . '</p></div>';
            $new_service = $old_service;
        }

        update_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, $new_service);

        if (isset($_POST['lang_detection_mode'])) {
            $mode = sanitize_key(wp_unslash((string) $_POST['lang_detection_mode']));
            if (in_array($mode, ['auto', 'manual'], true)) {
                update_option(FREEDOMTRANSLATE_LANG_DETECTION_MODE_OPTION, $mode);
                if ($mode === 'manual' && isset($_POST['default_language'])) {
                    $candidate_lang = sanitize_key(wp_unslash((string) $_POST['default_language']));
                    $valid_all      = freedomtranslate_get_all_languages();
                    if (isset($valid_all[$candidate_lang])) {
                        update_option(FREEDOMTRANSLATE_DEFAULT_LANG_OPTION, $candidate_lang);
                    }
                }
            }
        }

        if (isset($_POST['freedomtranslate_api_url'])) {
            $url = freedomtranslate_sanitize_api_url(wp_unslash((string) $_POST['freedomtranslate_api_url']));
            if ($url !== '') {
                update_option(FREEDOMTRANSLATE_API_URL_OPTION, $url, false);
            }
        }
        if (isset($_POST['freedomtranslate_api_key'])) {
            update_option(FREEDOMTRANSLATE_API_KEY_OPTION, sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_api_key'])), false);
        }
        if (isset($_POST['freedomtranslate_google_api_key'])) {
            update_option(FREEDOMTRANSLATE_GOOGLE_API_KEY_OPTION, sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_google_api_key'])), false);
        }
        if (isset($_POST['freedomtranslate_ollama_model'])) {
            update_option('freedomtranslate_ollama_model', sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_ollama_model'])), false);
        }
        if (isset($_POST['freedomtranslate_keep_alive'])) {
            update_option('freedomtranslate_keep_alive', sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_keep_alive'])), false);
        }

        $disable_think = isset($_POST['freedomtranslate_ollama_disable_think']) ? '1' : '0';
        update_option('freedomtranslate_ollama_disable_think', $disable_think, false);

        if (isset($_POST['freedomtranslate_openai_model'])) {
            update_option(FREEDOMTRANSLATE_OPENAI_MODEL_OPTION, sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_openai_model'])), false);
        }
        if (isset($_POST['freedomtranslate_openai_max_tokens'])) {
            $openai_max_tokens = max(64, min(32768, absint(wp_unslash($_POST['freedomtranslate_openai_max_tokens']))));
            update_option(FREEDOMTRANSLATE_OPENAI_MAX_TOKENS_OPTION, $openai_max_tokens, false);
        }
        $openai_disable_think = isset($_POST['freedomtranslate_openai_disable_think']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_OPENAI_DISABLE_THINK_OPTION, $openai_disable_think, false);

        if (isset($_POST['freedomtranslate_openai_repetition_penalty'])) {
            $raw_rep = trim(sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_openai_repetition_penalty'])));
            $val_rep = ($raw_rep === '') ? '' : (string) round(max(0.0, min(5.0, (float) $raw_rep)), 2);
            update_option(FREEDOMTRANSLATE_OPENAI_REP_PENALTY_OPTION, $val_rep, false);
        }
        if (isset($_POST['freedomtranslate_openai_repetition_context_size'])) {
            $raw_ctx = trim(sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_openai_repetition_context_size'])));
            $val_ctx = ($raw_ctx === '') ? '' : (string) max(1, min(4096, absint($raw_ctx)));
            update_option(FREEDOMTRANSLATE_OPENAI_REP_CTX_OPTION, $val_ctx, false);
        }
        if (isset($_POST['freedomtranslate_openai_frequency_penalty'])) {
            $raw_freq = trim(sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_openai_frequency_penalty'])));
            $val_freq = ($raw_freq === '') ? '' : (string) round(max(-2.0, min(2.0, (float) $raw_freq)), 2);
            update_option(FREEDOMTRANSLATE_OPENAI_FREQ_PENALTY_OPTION, $val_freq, false);
        }
        if (isset($_POST['freedomtranslate_openai_stop_sequences'])) {
            $stop_raw = sanitize_textarea_field(wp_unslash((string) $_POST['freedomtranslate_openai_stop_sequences']));
            update_option(FREEDOMTRANSLATE_OPENAI_STOP_OPTION, $stop_raw, false);
        }

        $prewarm = isset($_POST['freedomtranslate_prewarm_on_save']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_PREWARM_OPTION, $prewarm, false);

        $ttl = isset($_POST['freedomtranslate_cache_ttl_global']) ? max(0, min(365, absint(wp_unslash($_POST['freedomtranslate_cache_ttl_global'])))) : 30;
        update_option(FREEDOMTRANSLATE_CACHE_TTL_OPTION, $ttl);

        $max_concurrent = isset($_POST['freedomtranslate_max_concurrent_jobs']) ? max(1, min(50, absint(wp_unslash($_POST['freedomtranslate_max_concurrent_jobs'])))) : 2;
        update_option(FREEDOMTRANSLATE_MAX_CONCURRENT_OPTION, $max_concurrent, false);

        $chunk_size = isset($_POST['freedomtranslate_chunk_size']) ? max(100, min(6000, absint(wp_unslash($_POST['freedomtranslate_chunk_size'])))) : 500;
        update_option(FREEDOMTRANSLATE_CHUNK_SIZE_OPTION, $chunk_size, false);

        $api_timeout = isset($_POST['freedomtranslate_api_timeout']) ? max(30, min(1800, absint(wp_unslash($_POST['freedomtranslate_api_timeout'])))) : 120;
        update_option('freedomtranslate_api_timeout', $api_timeout, false);

        $num_ctx = isset($_POST['freedomtranslate_num_ctx']) ? max(512, min(131072, absint(wp_unslash($_POST['freedomtranslate_num_ctx'])))) : 4096;
        update_option(FREEDOMTRANSLATE_NUM_CTX_OPTION, $num_ctx, false);

        if (isset($_POST['freedomtranslate_words_exclude'])) {
            $lines = preg_split('/\R/', sanitize_textarea_field(wp_unslash((string) $_POST['freedomtranslate_words_exclude'])));
            $words = is_array($lines) ? array_values(array_filter(array_map('trim', $lines))) : [];
            update_option(FREEDOMTRANSLATE_WORDS_EXCLUDE_OPTION, $words, false);
        }

        $ai_label_enable = isset($_POST['freedomtranslate_ai_label_enable']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_AI_LABEL_ENABLE_OPTION, $ai_label_enable);

        if (isset($_POST['freedomtranslate_ai_label_text'])) {
            update_option(FREEDOMTRANSLATE_AI_LABEL_TEXT_OPTION, sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_ai_label_text'])));
        }

        echo '<div class="notice notice-success"><p>' . esc_html__('General settings saved.', 'freedomtranslate-wp') . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_save_languages'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_save_languages', 'freedomtranslate_nonce_languages');

        $valid_all = freedomtranslate_get_all_languages();
        $raw_langs = isset($_POST['freedomtranslate_languages']) ? array_map('sanitize_key', wp_unslash((array) $_POST['freedomtranslate_languages'])) : [];
        $languages = array_values(array_filter($raw_langs, function($c) use ($valid_all) { return isset($valid_all[$c]); }));
        update_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, $languages);

        $allowed_author_langs = isset($_POST['freedomtranslate_allowed_author_langs']) ? array_map('sanitize_key', wp_unslash((array) $_POST['freedomtranslate_allowed_author_langs'])) : [];
        $allowed_author_langs = array_values(array_intersect($allowed_author_langs, $languages));
        update_option(FREEDOMTRANSLATE_ALLOWED_AUTHOR_LANGS_OPTION, $allowed_author_langs, false);

        $seo_permalinks = isset($_POST['freedomtranslate_seo_permalinks']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, $seo_permalinks);

        // Flush WordPress rewrite rules so newly enabled/disabled languages and SEO mode apply immediately
        flush_rewrite_rules(false);

        echo '<div class="notice notice-success"><p>' . esc_html__('Enabled languages, author permissions, and permalink settings saved.', 'freedomtranslate-wp') . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_save_credits_permissions'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_save_credits_permissions', 'freedomtranslate_nonce_credits');

        $credits_enabled = isset($_POST['freedomtranslate_credits_enabled']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION, $credits_enabled, false);

        $period = isset($_POST['freedomtranslate_credits_period']) ? sanitize_text_field(wp_unslash((string) $_POST['freedomtranslate_credits_period'])) : 'monthly';
        update_option(FREEDOMTRANSLATE_CREDITS_PERIOD_OPTION, in_array($period, ['daily', 'monthly'], true) ? $period : 'monthly', false);

        $global_limit = isset($_POST['freedomtranslate_credits_global_limit']) ? max(0, absint(wp_unslash($_POST['freedomtranslate_credits_global_limit']))) : 50;
        update_option(FREEDOMTRANSLATE_CREDITS_GLOBAL_LIMIT_OPTION, $global_limit, false);

        $string_cost = isset($_POST['freedomtranslate_credits_string_cost']) ? round(max(0.0, min(10.0, (float) wp_unslash($_POST['freedomtranslate_credits_string_cost']))), 2) : 0.2;
        update_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, $string_cost, false);

        $allowed_roles = isset($_POST['freedomtranslate_allowed_roles']) ? array_map('sanitize_key', wp_unslash((array) $_POST['freedomtranslate_allowed_roles'])) : [];
        if (!in_array('administrator', $allowed_roles, true)) {
            $allowed_roles[] = 'administrator';
        }
        update_option(FREEDOMTRANSLATE_ALLOWED_ROLES_OPTION, array_values(array_unique($allowed_roles)), false);

        $allow_editor_strings = isset($_POST['freedomtranslate_allow_editor_strings']) ? '1' : '0';
        update_option(FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION, $allow_editor_strings, false);

        echo '<div class="notice notice-success"><p>' . esc_html__('Credits & Permissions settings saved.', 'freedomtranslate-wp') . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_purge_cache'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_purge_cache', 'freedomtranslate_nonce_cache');
        $wpdb->query("TRUNCATE TABLE {$table}");
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('_transient_ft_eta_') . '%', $wpdb->esc_like('_transient_timeout_ft_eta_') . '%', $wpdb->esc_like('_transient_ft_debug_err_') . '%', $wpdb->esc_like('_transient_timeout_ft_debug_err_') . '%'));
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group(FREEDOMTRANSLATE_CACHE_GROUP);
        } else {
            wp_cache_flush();
        }
        $GLOBALS['freedomtranslate_runtime_post_cache'] = [];
        echo '<div class="notice notice-success"><p>' . esc_html__('Entire translation database cache cleared successfully.', 'freedomtranslate-wp') . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_purge_cron'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_purge_cron', 'freedomtranslate_nonce_cron');

        $active_hashes = $wpdb->get_col("SELECT hash_key FROM {$table} WHERE status IN ('pending', 'processing')");
        if (!empty($active_hashes)) {
            freedomtranslate_cancel_remote_job($active_hashes);
        }

        update_option('freedomtranslate_last_panic_time', time(), false);

        // Unschedule all FreedomTranslate background hooks cleanly via public WordPress Cron APIs
        wp_clear_scheduled_hook('freedomtranslate_async_translate');
        wp_clear_scheduled_hook('freedomtranslate_async_string_translate');
        wp_clear_scheduled_hook('freedomtranslate_trigger_prewarm');
        wp_clear_scheduled_hook('freedomtranslate_queue_watchdog');

        $plugin_crons = freedomtranslate_get_plugin_cron_events();
        foreach ($plugin_crons as $ts => $hooks) {
            foreach ($hooks as $hook_name => $events) {
                foreach ($events as $event) {
                    $args = isset($event['args']) && is_array($event['args']) ? $event['args'] : [];
                    wp_unschedule_event((int) $ts, $hook_name, $args);
                }
            }
        }

        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", '%' . $wpdb->esc_like('_chunk_') . '%'));
        $wpdb->query("DELETE FROM {$table} WHERE status IN ('pending', 'processing', 'timeout', 'paused')");
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('_transient_ft_eta_') . '%', $wpdb->esc_like('_transient_timeout_ft_eta_') . '%', $wpdb->esc_like('_transient_ft_debug_err_') . '%', $wpdb->esc_like('_transient_timeout_ft_debug_err_') . '%'));

        echo '<div class="notice notice-success"><p>' . esc_html__('PANIC BUTTON ACTIVATED: All active background workers killed, queue cleared, and half-baked translations removed from the database.', 'freedomtranslate-wp') . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_repair_strings'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_repair_strings', 'freedomtranslate_nonce_repair');

        $lock_name      = 'static_strings';
        $locked         = freedomtranslate_acquire_lock($lock_name, 10, 30, 25000);
        $repaired_count = 0;

        try {
            wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
            $strings = get_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, []);

            if (!is_array($strings)) {
                $strings        = [];
                $repaired_count = 1;
            } else {
                foreach ($strings as $id => &$sdata) {
                    if (!isset($sdata['original'])) {
                        unset($strings[$id]);
                        $repaired_count++;
                    } elseif (isset($sdata['translations']) && is_array($sdata['translations'])) {
                        foreach ($sdata['translations'] as $lang => $trans) {
                            if (is_numeric($lang) || trim((string) $trans) === '') {
                                unset($sdata['translations'][$lang]);
                                $repaired_count++;
                            }
                        }
                    }
                }
                unset($sdata);
            }
            update_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, $strings, false);
        } finally {
            if ($locked) {
                freedomtranslate_release_lock($lock_name);
            }
        }
        echo '<div class="notice notice-success is-dismissible"><p>' . sprintf(esc_html__('Repair Complete! %d corrupted elements were removed from the array.', 'freedomtranslate-wp'), intval($repaired_count)) . '</p></div>';
    }

    if (isset($_POST['freedomtranslate_purge_strings'])) {
        if (!$is_admin) {
            wp_die(esc_html__('Permission denied.', 'freedomtranslate-wp'));
        }
        check_admin_referer('freedomtranslate_purge_strings', 'freedomtranslate_nonce_purge_strings');
        delete_option(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION);
        wp_cache_delete(FREEDOMTRANSLATE_STATIC_STRINGS_OPTION, 'options');
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('All static strings and translations have been permanently deleted.', 'freedomtranslate-wp') . '</p></div>';
    }

    // Load Variables & Resolve Default Active Tab Based on Capabilities
    $current_service      = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    $all_languages        = freedomtranslate_get_all_languages();
    $enabled_languages    = get_option(FREEDOMTRANSLATE_LANGUAGES_OPTION, array_keys($all_languages));
    $allowed_author_langs = freedomtranslate_get_allowed_author_languages();
    $api_url              = get_option(FREEDOMTRANSLATE_API_URL_OPTION, FREEDOMTRANSLATE_API_URL_DEFAULT);
    $api_key              = get_option(FREEDOMTRANSLATE_API_KEY_OPTION, '');
    $global_ttl           = get_option(FREEDOMTRANSLATE_CACHE_TTL_OPTION, 30);
    $max_concurrent       = get_option(FREEDOMTRANSLATE_MAX_CONCURRENT_OPTION, 2);
    $queue_ajax_nonce     = wp_create_nonce('freedomtranslate_queue_action');
    $my_credits           = freedomtranslate_get_user_credits_info($current_user_id);

    $default_tab = $is_admin ? 'general' : ($current_service !== 'googlehash' ? 'direct_translate' : 'roles_limits');
    $active_tab  = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : $default_tab;

    $admin_only_tabs = ['general', 'languages', 'credits_permissions', 'tools'];
    if (in_array($active_tab, $admin_only_tabs, true) && !$is_admin) {
        $active_tab = $default_tab;
    }
    if ($active_tab === 'static_strings' && !$can_strings) {
        $active_tab = $default_tab;
    }
    ?>
    <div class="wrap">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h1 style="margin:0;"><?php esc_html_e('FreedomTranslate', 'freedomtranslate-wp'); ?></h1>
            <div style="background:#fff; border:1px solid #ccd0d4; padding:8px 14px; border-radius:4px; font-size:13px;">
                <strong><?php esc_html_e('Your Credits:', 'freedomtranslate-wp'); ?></strong>
                <?php if (!$my_credits['enabled'] || $my_credits['limit'] <= -1.0): ?>
                    <span style="color:#27ae60; font-weight:bold;"><?php esc_html_e('Unlimited', 'freedomtranslate-wp'); ?></span>
                <?php else: ?>
                    <span style="color:<?php echo $my_credits['remaining'] > 0 ? '#2271b1' : '#d63638'; ?>; font-weight:bold;">
                        <?php echo esc_html(freedomtranslate_format_credits($my_credits['remaining'])); ?> / <?php echo esc_html(freedomtranslate_format_credits($my_credits['limit'])); ?>
                    </span>
                    <span style="color:#666;">(<?php echo $my_credits['period'] === 'daily' ? esc_html__('Daily', 'freedomtranslate-wp') : esc_html__('Monthly', 'freedomtranslate-wp'); ?>)</span>
                <?php endif; ?>
            </div>
        </div>

        <h2 class="nav-tab-wrapper" style="margin-top:15px;">
            <?php if ($is_admin): ?>
                <a href="?page=freedomtranslate&tab=general" class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('General & API', 'freedomtranslate-wp'); ?></a>
                <a href="?page=freedomtranslate&tab=languages" class="nav-tab <?php echo $active_tab === 'languages' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Languages', 'freedomtranslate-wp'); ?></a>
                <a href="?page=freedomtranslate&tab=credits_permissions" class="nav-tab <?php echo $active_tab === 'credits_permissions' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Credits & Permissions', 'freedomtranslate-wp'); ?></a>
            <?php endif; ?>

            <?php if ($current_service !== 'googlehash'): ?>
                <?php if ($can_strings): ?>
                    <a href="?page=freedomtranslate&tab=static_strings" class="nav-tab <?php echo $active_tab === 'static_strings' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Static Strings', 'freedomtranslate-wp'); ?></a>
                <?php endif; ?>
                <a href="?page=freedomtranslate&tab=direct_translate" class="nav-tab <?php echo $active_tab === 'direct_translate' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Direct Translate', 'freedomtranslate-wp'); ?></a>
                <a href="?page=freedomtranslate&tab=queue_monitor" class="nav-tab <?php echo $active_tab === 'queue_monitor' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Queue Monitor', 'freedomtranslate-wp'); ?></a>
                <?php if ($is_admin): ?>
                    <a href="?page=freedomtranslate&tab=tools" class="nav-tab <?php echo $active_tab === 'tools' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Tools & Database', 'freedomtranslate-wp'); ?></a>
                <?php endif; ?>
            <?php endif; ?>

            <a href="?page=freedomtranslate&tab=roles_limits" class="nav-tab <?php echo $active_tab === 'roles_limits' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Roles & My Limits', 'freedomtranslate-wp'); ?></a>
        </h2>

        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; box-shadow:0 1px 1px rgba(0,0,0,.04); margin-top:15px;">

        <?php if ($active_tab === 'general' && $is_admin): ?>
            <form method="post">
                <?php wp_nonce_field('freedomtranslate_save_general', 'freedomtranslate_nonce_general'); ?>

                <table class="form-table">
                    <tr valign="top">
                        <th scope="row"><?php esc_html_e('Translation Service', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label><input type="radio" name="translation_service" value="ollama" <?php checked($current_service, 'ollama'); ?>> Ollama (Local AI Server)</label><br>
                            <label><input type="radio" name="translation_service" value="openai" <?php checked($current_service, 'openai'); ?>> OpenAI Engine (OpenAI / MLX / LM Studio / vLLM)</label><br>
                            <label><input type="radio" name="translation_service" value="libretranslate" <?php checked($current_service, 'libretranslate'); ?>> LibreTranslate API</label><br>
                            <label><input type="radio" name="translation_service" value="google_official" <?php checked($current_service, 'google_official'); ?>> Google Translate Official API</label><br>
                            <label><input type="radio" name="translation_service" value="googlehash" <?php checked($current_service, 'googlehash'); ?>> Google Hash (Free/On-the-fly)</label>
                        </td>
                    </tr>

                    <tr valign="top" class="ft-row-shared">
                        <th scope="row"><label for="freedomtranslate_api_url"><?php esc_html_e('API Server URL', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="url" id="freedomtranslate_api_url" name="freedomtranslate_api_url" value="<?php echo esc_attr($api_url); ?>" class="regular-text">
                            <p class="description">Ollama: http://localhost:11434 | OpenAI / MLX: http://localhost:11435/v1/chat/completions | LibreTranslate: http://localhost:5000/translate</p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-row-shared">
                        <th scope="row"><label for="freedomtranslate_api_key"><?php esc_html_e('API Secret Key', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="password" id="freedomtranslate_api_key" name="freedomtranslate_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" autocomplete="new-password">
                            <p class="description"><?php esc_html_e('Leave blank if your local server does not require authentication.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top" class="ft-ollama-only">
                        <th scope="row"><label for="freedomtranslate_ollama_model">Ollama Model (LLM)</label></th>
                        <td>
                            <input type="text" id="freedomtranslate_ollama_model" name="freedomtranslate_ollama_model" value="<?php echo esc_attr(get_option('freedomtranslate_ollama_model', '')); ?>" placeholder="e.g., llama3.2, qwen2.5, mistral" class="regular-text">
                        </td>
                    </tr>
                    <tr valign="top" class="ft-ollama-only">
                        <th scope="row"><label for="freedomtranslate_num_ctx">AI num_ctx</label></th>
                        <td>
                            <input type="number" id="freedomtranslate_num_ctx" name="freedomtranslate_num_ctx" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_NUM_CTX_OPTION, 8192)); ?>" class="small-text">
                        </td>
                    </tr>
                    <tr valign="top" class="ft-ollama-only">
                        <th scope="row"><label for="freedomtranslate_keep_alive">AI Keep Alive</label></th>
                        <td>
                            <input type="text" id="freedomtranslate_keep_alive" name="freedomtranslate_keep_alive" value="<?php echo esc_attr(get_option('freedomtranslate_keep_alive', '1m')); ?>" class="small-text">
                        </td>
                    </tr>
                    <tr valign="top" class="ft-ollama-only">
                        <th scope="row"><?php esc_html_e('Disable AI Thinking', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label>
                                <?php $disable_think_val = get_option('freedomtranslate_ollama_disable_think', '1'); ?>
                                <input type="checkbox" name="freedomtranslate_ollama_disable_think" value="1" <?php checked($disable_think_val, '1'); ?>>
                                <strong>Send <code>'think': false</code> in API payload</strong>
                            </label>
                            <p class="description"><?php esc_html_e('Useful for modern reasoning models to suppress internal "Chain of Thought" outputs during translation.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>

                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_model"><?php esc_html_e('OpenAI / Compatible Model', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="text" id="freedomtranslate_openai_model" name="freedomtranslate_openai_model" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_OPENAI_MODEL_OPTION, '')); ?>" placeholder="e.g., gpt-4o-mini or local model ID" class="regular-text">
                            <p class="description"><?php esc_html_e('Enter the exact model ID exposed by your OpenAI, MLX, LM Studio, or vLLM server.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_max_tokens"><?php esc_html_e('Max Tokens', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_openai_max_tokens" name="freedomtranslate_openai_max_tokens" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_OPENAI_MAX_TOKENS_OPTION, 4096)); ?>" min="64" max="32768" class="small-text">
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><?php esc_html_e('Disable AI Thinking (MLX / vLLM)', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label>
                                <?php $openai_disable_think_val = get_option(FREEDOMTRANSLATE_OPENAI_DISABLE_THINK_OPTION, '1'); ?>
                                <input type="checkbox" name="freedomtranslate_openai_disable_think" value="1" <?php checked($openai_disable_think_val, '1'); ?>>
                                <strong>Send <code>"chat_template_kwargs": {"enable_thinking": false}</code></strong>
                            </label>
                            <p class="description"><?php esc_html_e('Recommended for local reasoning models on MLX / vLLM. Automatically skipped if the URL points to api.openai.com.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_repetition_penalty"><?php esc_html_e('Repetition Penalty (Local MLX / vLLM)', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_openai_repetition_penalty" name="freedomtranslate_openai_repetition_penalty" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_OPENAI_REP_PENALTY_OPTION, '')); ?>" placeholder="1.15" min="0" max="5" step="0.05" class="small-text">
                            <p class="description"><?php esc_html_e('Optional (recommended: 1.1 - 1.15 for local models to prevent repetition loops). Leave empty to omit. Skipped on api.openai.com.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_repetition_context_size"><?php esc_html_e('Repetition Context Size', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_openai_repetition_context_size" name="freedomtranslate_openai_repetition_context_size" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_OPENAI_REP_CTX_OPTION, '')); ?>" placeholder="64" min="1" max="4096" step="1" class="small-text">
                            <p class="description"><?php esc_html_e('Optional number of recent tokens checked by Repetition Penalty (e.g., 64). Leave empty to use server default.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_frequency_penalty"><?php esc_html_e('Frequency Penalty', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_openai_frequency_penalty" name="freedomtranslate_openai_frequency_penalty" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_OPENAI_FREQ_PENALTY_OPTION, '')); ?>" placeholder="0.2" min="-2" max="2" step="0.05" class="small-text">
                            <p class="description"><?php esc_html_e('Optional standard OpenAI parameter (-2.0 to 2.0, e.g., 0.2) to discourage repetitive tokens. Leave empty to omit.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr valign="top" class="ft-openai-only">
                        <th scope="row"><label for="freedomtranslate_openai_stop_sequences"><?php esc_html_e('Stop Sequences', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <textarea id="freedomtranslate_openai_stop_sequences" name="freedomtranslate_openai_stop_sequences" rows="2" class="regular-text" placeholder="One stop sequence per line"><?php echo esc_textarea((string) get_option(FREEDOMTRANSLATE_OPENAI_STOP_OPTION, '')); ?></textarea>
                            <p class="description"><?php esc_html_e('Optional stop strings (one per line) to halt generation immediately if emitted. Leave empty to omit.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                </table>

                <div id="ui_block_google_official" class="ft-service-block" style="display:none;">
                    <h3><?php esc_html_e('Google Cloud API Configuration', 'freedomtranslate-wp'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="freedomtranslate_google_api_key">Google API Key</label></th>
                            <td><input type="password" id="freedomtranslate_google_api_key" name="freedomtranslate_google_api_key" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_GOOGLE_API_KEY_OPTION, '')); ?>" class="regular-text" autocomplete="new-password"></td>
                        </tr>
                    </table>
                </div>

                <div id="ui_block_googlehash" class="ft-service-block" style="display:none;">
                    <div style="padding:15px; background:#e5f5fa; border-left:4px solid #00a0d2; margin-top:20px;">
                        <p style="margin:0;"><strong><?php esc_html_e('Google Translate (Hash-based) is active.', 'freedomtranslate-wp'); ?></strong><br><?php esc_html_e('This mode works entirely on the client side. It does not require API keys, background tasks, or local caching.', 'freedomtranslate-wp'); ?></p>
                    </div>
                </div>

                <div id="ui_block_ai_label">
                    <hr>
                    <h3><?php esc_html_e('Display Settings', 'freedomtranslate-wp'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e('AI Translation Label', 'freedomtranslate-wp'); ?></th>
                            <td>
                                <label>
                                    <?php $ai_label_val = get_option(FREEDOMTRANSLATE_AI_LABEL_ENABLE_OPTION, '0'); ?>
                                    <input type="checkbox" name="freedomtranslate_ai_label_enable" value="1" <?php checked($ai_label_val, '1'); ?>>
                                    <strong><?php esc_html_e('Append a label to translated posts', 'freedomtranslate-wp'); ?></strong>
                                </label>
                                <p class="description"><?php esc_html_e('If enabled, the text below will be added at the top and bottom of the content when viewing a translated post.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="freedomtranslate_ai_label_text"><?php esc_html_e('Label Text', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <?php $label_text_val = get_option(FREEDOMTRANSLATE_AI_LABEL_TEXT_OPTION, 'This post is translated thanks to artificial intelligence'); ?>
                                <input type="text" id="freedomtranslate_ai_label_text" name="freedomtranslate_ai_label_text" value="<?php echo esc_attr($label_text_val); ?>" class="regular-text" style="width: 100%; max-width: 500px;">
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="ui_block_automation">
                    <hr>
                    <h3><?php esc_html_e('Cache & Background Performance', 'freedomtranslate-wp'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e('Auto-Translate on Save', 'freedomtranslate-wp'); ?></th>
                            <td>
                                <label>
                                    <?php $prewarm_val = get_option(FREEDOMTRANSLATE_PREWARM_OPTION, '0'); ?>
                                    <input type="checkbox" name="freedomtranslate_prewarm_on_save" value="1" <?php checked($prewarm_val, '1'); ?>>
                                    <strong><?php esc_html_e('Automatically translate posts in background when saved', 'freedomtranslate-wp'); ?></strong>
                                </label>
                                <p class="description"><?php esc_html_e('Translations run exclusively in background via save_post or Direct Translate. Frontend page visits always serve cached translations without triggering live API requests.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="freedomtranslate_cache_ttl_global"><?php esc_html_e('Cache TTL (Days)', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <input type="number" id="freedomtranslate_cache_ttl_global" name="freedomtranslate_cache_ttl_global" value="<?php echo esc_attr($global_ttl); ?>" min="0" max="365" style="width: 80px;">
                                <p class="description"><?php esc_html_e('Set to 0 to make cache permanent (it will never expire). Otherwise, set the expiration in days (e.g. 30).', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr class="ft-processing-limit">
                            <th scope="row"><label for="freedomtranslate_max_concurrent_jobs"><?php esc_html_e('Max Concurrent Translations', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <input type="number" id="freedomtranslate_max_concurrent_jobs" name="freedomtranslate_max_concurrent_jobs" value="<?php echo esc_attr($max_concurrent); ?>" min="1" max="50" style="width: 80px;">
                                <p class="description"><?php esc_html_e('Limit simultaneous background AI translation jobs. Local LLMs perform best with 1 or 2 concurrent jobs to prevent RAM exhaustion and slowdowns.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr class="ft-processing-limit">
                            <th scope="row"><label for="freedomtranslate_chunk_size"><?php esc_html_e('HTML Chunk Size', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                               <?php $current_chunk = get_option(FREEDOMTRANSLATE_CHUNK_SIZE_OPTION, 500); ?>
                                <input type="number" id="freedomtranslate_chunk_size" name="freedomtranslate_chunk_size" value="<?php echo esc_attr($current_chunk); ?>" min="100" max="6000" step="100" style="width: 80px;">
                                <p class="description"><?php esc_html_e('Maximum characters per translation block. Increase this (e.g., 1000-1500) for complex page builders to preserve HTML layout. Lower it (400-600) on shared hosting or if the AI server goes into Timeout. For very long posts, a real system cron is recommended. Max: 6000', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr class="ft-processing-limit">
                            <th scope="row"><label for="freedomtranslate_api_timeout"><?php esc_html_e('AI API Timeout (Seconds)', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <?php $current_timeout = get_option('freedomtranslate_api_timeout', 120); ?>
                                <input type="number" id="freedomtranslate_api_timeout" name="freedomtranslate_api_timeout" value="<?php echo esc_attr($current_timeout); ?>" min="30" max="1800" step="30" style="width: 80px;">
                                <p class="description"><?php esc_html_e('Maximum time WordPress will wait for the AI to reply before giving up on a chunk. Max: 1800.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="ui_block_security">
                    <hr>
                    <h3><?php esc_html_e('Content Protection', 'freedomtranslate-wp'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="freedomtranslate_words_exclude"><?php esc_html_e('Excluded Words', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <?php $excluded = get_option(FREEDOMTRANSLATE_WORDS_EXCLUDE_OPTION, []); ?>
                                <textarea id="freedomtranslate_words_exclude" name="freedomtranslate_words_exclude" rows="4" cols="50" class="large-text"><?php echo esc_textarea(is_array($excluded) ? implode("\n", $excluded) : ''); ?></textarea>
                                <p class="description"><?php esc_html_e('List words or brand names (one per line) that should NEVER be translated.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <p class="submit"><input type="submit" name="freedomtranslate_save_general" class="button button-primary" value="<?php esc_attr_e('Save Settings', 'freedomtranslate-wp'); ?>"></p>
            </form>

            <?php
            $general_js = "
            function ftToggleServiceUI() {
                var selectedRadio = document.querySelector('input[name=\"translation_service\"]:checked');
                if (!selectedRadio) return;
                var service = selectedRadio.value;

                var blockGoogle = document.getElementById('ui_block_google_official');
                var blockHash = document.getElementById('ui_block_googlehash');
                var blockAuto = document.getElementById('ui_block_automation');

                if (blockGoogle) blockGoogle.style.display = (service === 'google_official') ? 'block' : 'none';
                if (blockHash) blockHash.style.display = (service === 'googlehash') ? 'block' : 'none';
                if (blockAuto) blockAuto.style.display = (service === 'googlehash') ? 'none' : 'block';

                document.querySelectorAll('.ft-ollama-only').forEach(function(row) {
                    row.style.display = (service === 'ollama') ? 'table-row' : 'none';
                });

                document.querySelectorAll('.ft-openai-only').forEach(function(row) {
                    row.style.display = (service === 'openai') ? 'table-row' : 'none';
                });

                document.querySelectorAll('.ft-row-shared').forEach(function(row) {
                    row.style.display = (service === 'ollama' || service === 'libretranslate' || service === 'openai') ? 'table-row' : 'none';
                });

                document.querySelectorAll('.ft-processing-limit').forEach(function(row) {
                    row.style.display = (service === 'ollama' || service === 'libretranslate' || service === 'google_official' || service === 'openai') ? 'table-row' : 'none';
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                ftToggleServiceUI();
                document.querySelectorAll('input[name=\"translation_service\"]').forEach(function(radio) {
                    radio.addEventListener('change', ftToggleServiceUI);
                });
            });";
            wp_add_inline_script('freedomtranslate-admin', $general_js);
            ?>

        <?php elseif ($active_tab === 'languages' && $is_admin): ?>
            <div style="background:#e5f5fa; border-left:4px solid #00a0d2; padding:15px; margin-bottom:20px; max-width: 800px;">
                <h4 style="margin-top:0; font-size: 14px;"><?php esc_html_e('Language Selector Shortcode', 'freedomtranslate-wp'); ?></h4>
                <p style="margin-bottom:10px;"><?php esc_html_e('To display the language dropdown menu anywhere on your site (like in a widget, sidebar, header, or footer), use the following shortcode:', 'freedomtranslate-wp'); ?></p>
                <p><code style="font-size: 16px; padding: 5px 10px; background: #fff; border: 1px solid #ccc;">[freedomtranslate_selector]</code></p>
                <p class="description" style="margin-bottom:0;"><em><?php esc_html_e('If you want to force the selector to translate a specific post ID regardless of the page it is placed on, you can use:', 'freedomtranslate-wp'); ?> <code>[freedomtranslate_selector post_id="123"]</code></em></p>
            </div>

            <form method="post">
                <?php wp_nonce_field('freedomtranslate_save_languages', 'freedomtranslate_nonce_languages'); ?>
                <h3><?php esc_html_e('Enable Languages, Priority & Author Selection Permissions', 'freedomtranslate-wp'); ?></h3>
                <p class="description" style="margin-bottom: 15px;">
                    <?php esc_html_e('Drag and drop the items below to set the priority order. Check "Site Active" to enable the language on your site, and check "Selectable in Editor / Direct Translate" to allow users to choose it when translating posts.', 'freedomtranslate-wp'); ?>
                </p>

                <?php $site_source_lang = freedomtranslate_get_site_source_lang(); ?>
                <ul id="ft-lang-sortable" style="list-style-type: none; margin: 0; padding: 0; max-width: 720px;">
                    <?php
                    if (is_array($enabled_languages)) {
                        foreach ($enabled_languages as $code) {
                            if (isset($all_languages[$code])) {
                                $is_source       = ($code === $site_source_lang);
                                $author_checked  = (!$is_source && in_array($code, $allowed_author_langs, true)) ? 'checked' : '';
                                $author_disabled = $is_source ? 'disabled' : '';
                                echo '<li style="background:#fff; border:1px solid #ccc; padding:10px 15px; margin-bottom:8px; border-radius:4px; cursor:grab; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                                        <div style="display:flex; align-items:center;">
                                            <span style="color:#aaa; margin-right:15px; cursor:grab;">&#9776;</span>
                                            <label style="cursor:pointer;">
                                                <input type="checkbox" name="freedomtranslate_languages[]" value="' . esc_attr($code) . '" checked>
                                                <strong style="margin-left:8px;">' . esc_html(strtoupper($code)) . '</strong> - ' . esc_html($all_languages[$code]) . ($is_source ? ' <em>(' . esc_html__('Source', 'freedomtranslate-wp') . ')</em>' : '') . '
                                            </label>
                                        </div>
                                        <label style="cursor:pointer; font-size:12px; color:#2271b1;">
                                            <input type="checkbox" name="freedomtranslate_allowed_author_langs[]" value="' . esc_attr($code) . '" ' . $author_checked . ' ' . $author_disabled . '>
                                            ' . esc_html__('Selectable in Editor / Direct Translate', 'freedomtranslate-wp') . '
                                        </label>
                                      </li>';
                            }
                        }
                    }

                    foreach ($all_languages as $code => $label) {
                        if (!is_array($enabled_languages) || !in_array($code, $enabled_languages, true)) {
                            $is_source       = ($code === $site_source_lang);
                            $author_disabled = $is_source ? 'disabled' : '';
                            echo '<li style="background:#f9f9f9; border:1px dashed #ccc; padding:10px 15px; margin-bottom:8px; border-radius:4px; cursor:grab; opacity:0.7; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                                    <div style="display:flex; align-items:center;">
                                        <span style="color:#ddd; margin-right:15px; cursor:grab;">&#9776;</span>
                                        <label style="cursor:pointer;">
                                            <input type="checkbox" name="freedomtranslate_languages[]" value="' . esc_attr($code) . '">
                                            <strong style="margin-left:8px;">' . esc_html(strtoupper($code)) . '</strong> - ' . esc_html($label) . ($is_source ? ' <em>(' . esc_html__('Source', 'freedomtranslate-wp') . ')</em>' : '') . '
                                        </label>
                                    </div>
                                    <label style="cursor:pointer; font-size:12px; color:#555;">
                                        <input type="checkbox" name="freedomtranslate_allowed_author_langs[]" value="' . esc_attr($code) . '" ' . $author_disabled . '>
                                        ' . esc_html__('Selectable in Editor / Direct Translate', 'freedomtranslate-wp') . '
                                    </label>
                                  </li>';
                        }
                    }
                    ?>
                </ul>

                <?php
                wp_add_inline_script(
                    'freedomtranslate-admin',
                    "jQuery(document).ready(function($) { $('#ft-lang-sortable').sortable({ cursor: 'grabbing', opacity: 0.8 }).disableSelection(); });"
                );
                ?>

                <hr style="margin: 30px 0 20px 0; border: 0; border-top: 1px solid #ccc;">
                <h3><?php esc_html_e('Advanced URL Structure', 'freedomtranslate-wp'); ?></h3>
                <table class="form-table" style="margin-bottom: 20px;">
                    <tr valign="top">
                        <th scope="row" style="width: 200px; padding-left: 0;"><?php esc_html_e('Permalink Mode', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="freedomtranslate_seo_permalinks" value="1" <?php checked(get_option(FREEDOMTRANSLATE_SEO_PERMALINKS_OPTION, '0'), '1'); ?>>
                                <strong><?php esc_html_e('Enable SEO-Friendly Subdirectory Structure', 'freedomtranslate-wp'); ?></strong> (e.g., <code>example.com/it/my-post/</code>)
                            </label>
                            <?php if (empty(get_option('permalink_structure'))): ?>
                                <p class="description" style="color: #d63638; font-weight: bold; margin-top: 5px;">
                                    <?php esc_html_e('Warning: WordPress Permalinks are currently set to "Plain". Please select a pretty permalink structure (e.g., "Post name") in Settings -> Permalinks for SEO language URLs to work.', 'freedomtranslate-wp'); ?>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <p class="submit"><input type="submit" name="freedomtranslate_save_languages" class="button button-primary" value="<?php esc_attr_e('Save Languages & Structure Settings', 'freedomtranslate-wp'); ?>"></p>
            </form>

        <?php elseif ($active_tab === 'credits_permissions' && $is_admin): ?>
            <h3><?php esc_html_e('Credits & Role Permissions (Administrator Only)', 'freedomtranslate-wp'); ?></h3>
            <p class="description"><?php esc_html_e('Configure translation credit limits (1 credit = 1 target language translation for a post) and choose which WordPress roles can access the FreedomTranslate workspace.', 'freedomtranslate-wp'); ?></p>

            <form method="post">
                <?php wp_nonce_field('freedomtranslate_save_credits_permissions', 'freedomtranslate_nonce_credits'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Enable Credits System', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="freedomtranslate_credits_enabled" value="1" <?php checked(get_option(FREEDOMTRANSLATE_CREDITS_ENABLED_OPTION, '1'), '1'); ?>>
                                <strong><?php esc_html_e('Enforce per-user credit limits for all users (including Administrators unless overridden)', 'freedomtranslate-wp'); ?></strong>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="freedomtranslate_credits_period"><?php esc_html_e('Automatic Reset Period', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <?php $cur_period = get_option(FREEDOMTRANSLATE_CREDITS_PERIOD_OPTION, 'monthly'); ?>
                            <select id="freedomtranslate_credits_period" name="freedomtranslate_credits_period">
                                <option value="monthly" <?php selected($cur_period, 'monthly'); ?>><?php esc_html_e('Monthly (resets on the 1st of each month)', 'freedomtranslate-wp'); ?></option>
                                <option value="daily" <?php selected($cur_period, 'daily'); ?>><?php esc_html_e('Daily (resets every day at midnight)', 'freedomtranslate-wp'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="freedomtranslate_credits_global_limit"><?php esc_html_e('Global Default Limit', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_credits_global_limit" name="freedomtranslate_credits_global_limit" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_CREDITS_GLOBAL_LIMIT_OPTION, 50)); ?>" min="0" style="width:100px;">
                            <p class="description"><?php esc_html_e('Default credits per period for any user without a custom override (1 credit = 1 language translated for a post).', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="freedomtranslate_credits_string_cost"><?php esc_html_e('Static String Cost (per language)', 'freedomtranslate-wp'); ?></label></th>
                        <td>
                            <input type="number" id="freedomtranslate_credits_string_cost" name="freedomtranslate_credits_string_cost" value="<?php echo esc_attr(get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)); ?>" min="0" max="10" step="0.1" style="width:100px;">
                            <p class="description"><?php esc_html_e('Credits consumed per target language when translating a Static String (default: 0.2, i.e., 5 string translations = 1 post credit). Static strings are capped at 500 characters.', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Allowed WordPress Roles', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <?php
                            $wp_roles      = wp_roles()->get_names();
                            $allowed_roles = freedomtranslate_get_allowed_roles();
                            foreach ($wp_roles as $role_slug => $role_label):
                                $is_admin_role = ($role_slug === 'administrator');
                                $checked       = ($is_admin_role || in_array($role_slug, $allowed_roles, true)) ? 'checked' : '';
                                $disabled      = $is_admin_role ? 'disabled' : '';
                            ?>
                                <label style="display:block; margin-bottom:4px;">
                                    <input type="checkbox" name="freedomtranslate_allowed_roles[]" value="<?php echo esc_attr($role_slug); ?>" <?php echo $checked; ?> <?php echo $disabled; ?>>
                                    <strong><?php echo esc_html(translate_user_role($role_label)); ?></strong> <code>(<?php echo esc_html($role_slug); ?>)</code>
                                </label>
                            <?php endforeach; ?>
                            <p class="description"><?php esc_html_e('Selected roles can access Direct Translate, their Queue Monitor jobs, and post translation options (always restricted to posts they are allowed to edit).', 'freedomtranslate-wp'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Static Strings Access', 'freedomtranslate-wp'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="freedomtranslate_allow_editor_strings" value="1" <?php checked(get_option(FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION, '1'), '1'); ?>>
                                <strong><?php esc_html_e('Allow Editors / Moderators (roles with edit_others_posts) to manage Static Strings', 'freedomtranslate-wp'); ?></strong>
                            </label>
                        </td>
                    </tr>
                </table>
                <p class="submit"><input type="submit" name="freedomtranslate_save_credits_permissions" class="button button-primary" value="<?php esc_attr_e('Save Credits & Permissions', 'freedomtranslate-wp'); ?>"></p>
            </form>

            <hr style="margin:30px 0;">
            <h3><?php esc_html_e('Per-User Credit Limits & Overrides', 'freedomtranslate-wp'); ?></h3>
            <p class="description"><?php esc_html_e('Set a custom limit per user (e.g., increase or set -1 for Unlimited for specific admins/editors), or leave empty to inherit the Global Default Limit.', 'freedomtranslate-wp'); ?></p>
            <?php
            $users_table = new FreedomTranslate_Users_Credits_Table();
            $users_table->prepare_items();
            echo '<form method="get" style="margin-bottom:10px;">';
            echo '<input type="hidden" name="page" value="freedomtranslate" />';
            echo '<input type="hidden" name="tab" value="credits_permissions" />';
            $users_table->search_box(__('Search Users', 'freedomtranslate-wp'), 'search_users');
            echo '</form>';
            $users_table->display();
            ?>

        <?php elseif ($active_tab === 'static_strings' && $can_strings): ?>

            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <h3 style="margin: 0;"><?php esc_html_e('Global Static Strings Manager', 'freedomtranslate-wp'); ?></h3>

                <?php if ($is_admin): ?>
                <div style="display: flex; gap: 10px;">
                    <form method="post" onsubmit="return confirm('<?php echo esc_js(__('Are you sure you want to run the repair tool?', 'freedomtranslate-wp')); ?>');">
                        <?php wp_nonce_field('freedomtranslate_repair_strings', 'freedomtranslate_nonce_repair'); ?>
                        <input type="submit" name="freedomtranslate_repair_strings" class="button button-secondary" value="<?php esc_attr_e('Repair Strings', 'freedomtranslate-wp'); ?>">
                    </form>

                    <form method="post" onsubmit="return confirm('<?php echo esc_js(__('ATTENTION! This will PERMANENTLY DELETE all your strings and their translations from the database. This action cannot be undone. Are you absolutely sure?', 'freedomtranslate-wp')); ?>');">
                        <?php wp_nonce_field('freedomtranslate_purge_strings', 'freedomtranslate_nonce_purge_strings'); ?>
                        <input type="submit" name="freedomtranslate_purge_strings" class="button button-secondary" style="color: #d63638; border-color: #d63638;" value="<?php esc_attr_e('Purge All Strings', 'freedomtranslate-wp'); ?>">
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <p class="description" style="margin-top: 10px;"><?php esc_html_e('Use this to translate global theme elements once and for all.', 'freedomtranslate-wp'); ?></p>

            <div style="background:#f9f9f9; padding:15px; border:1px solid #ccc; margin-bottom:20px;">
                <h4><?php esc_html_e('Add New String', 'freedomtranslate-wp'); ?></h4>
                <form method="post">
                    <?php wp_nonce_field('freedomtranslate_save_static_string', 'freedomtranslate_nonce_static'); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label><?php esc_html_e('String ID (e.g., footer_credits)', 'freedomtranslate-wp'); ?></label></th>
                            <td><input type="text" name="new_string_id" required pattern="[a-zA-Z0-9_-]+" title="<?php esc_attr_e('Only letters, numbers, dashes, and underscores', 'freedomtranslate-wp'); ?>"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label><?php esc_html_e('Original Text (Default Language)', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <textarea name="new_string_text" rows="3" maxlength="500" class="large-text" required></textarea>
                                <p class="description">
                                    <?php
                                    $sc_cost = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)), 2);
                                    printf(
                                        esc_html__('Maximum 500 characters. Translating a static string consumes %s credit(s) per target language.', 'freedomtranslate-wp'),
                                        esc_html(freedomtranslate_format_credits($sc_cost))
                                    );
                                    ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    <p><input type="submit" name="freedomtranslate_save_static_string" class="button button-primary" value="<?php esc_attr_e('Translate in all languages & Save', 'freedomtranslate-wp'); ?>"></p>
                </form>
            </div>

            <h4><?php esc_html_e('Saved Strings', 'freedomtranslate-wp'); ?></h4>
            <?php
            $strings_table = new FreedomTranslate_Strings_Table();
            $strings_table->prepare_items();

            $is_searching = isset($_REQUEST['s']) && !empty($_REQUEST['s']);

            if (!$strings_table->has_items() && !$is_searching) {
                echo '<div style="padding:15px; background:#e5f5fa; border-left:4px solid #00a0d2; margin-top:20px;">
                        <p style="margin:0;">' . esc_html__('No static strings added yet.', 'freedomtranslate-wp') . '</p>
                      </div>';
            } else {
                echo '<form method="get">';
                echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_key(wp_unslash((string) ($_REQUEST['page'] ?? 'freedomtranslate')))) . '" />';
                echo '<input type="hidden" name="tab" value="' . esc_attr($active_tab) . '" />';

                $strings_table->search_box(__('Search Strings', 'freedomtranslate-wp'), 'search_strings');
                $strings_table->display();

                echo '</form>';
            }
            ?>

        <?php elseif ($active_tab === 'direct_translate'): ?>
            <h3><?php esc_html_e('Manual Direct Translation', 'freedomtranslate-wp'); ?></h3>
            <p class="description">
                <?php esc_html_e('Paste a post URL or ID here and push it to the background translation queue manually. Each selected language consumes 1 credit.', 'freedomtranslate-wp'); ?>
            </p>

            <?php if (empty($allowed_author_langs)): ?>
                <div class="notice notice-warning inline" style="margin-top:15px;">
                    <p><?php esc_html_e('No target languages are currently enabled for translation by the site administrator.', 'freedomtranslate-wp'); ?></p>
                </div>
            <?php else: ?>
            <div style="background:#f9f9f9; padding:20px; border:1px solid #ccc; margin-top: 15px; border-radius: 5px;">
                <form method="post" id="ft_direct_push_form">
                    <?php wp_nonce_field('freedomtranslate_direct_push', 'freedomtranslate_nonce_direct'); ?>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><label><?php esc_html_e('Target Post/Page', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <input type="text" name="direct_post_input" placeholder="e.g., https://yoursite.com/my-post/ OR Post ID (123)" class="large-text" required style="max-width: 600px;">
                                <p class="description"><?php esc_html_e('Paste the full URL of the post or its ID. You can only translate posts you are permitted to edit.', 'freedomtranslate-wp'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label><?php esc_html_e('Translate Into...', 'freedomtranslate-wp'); ?></label></th>
                            <td>
                                <div style="column-count: 3; background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 4px; max-width: 600px;">
                                    <?php
                                    $last_langs = get_user_meta($current_user_id, '_freedomtranslate_direct_last_langs', true);
                                    if (!is_array($last_langs)) {
                                        $last_langs = $allowed_author_langs;
                                    }
                                    foreach ($allowed_author_langs as $code):
                                        if (!isset($all_languages[$code])) {
                                            continue;
                                        }
                                        $is_checked = in_array($code, $last_langs, true) ? 'checked' : '';
                                    ?>
                                        <label style="display:block;margin-bottom:5px;">
                                            <input type="checkbox" name="direct_langs[]" value="<?php echo esc_attr($code); ?>" <?php echo $is_checked; ?>>
                                            <strong><?php echo esc_html(strtoupper($code)); ?></strong> - <?php echo esc_html($all_languages[$code]); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="description" style="margin-top: 10px;">
                                    <a href="#" onclick="jQuery('input[name=\'direct_langs[]\']').prop('checked', true); return false;"><?php esc_html_e('Select All', 'freedomtranslate-wp'); ?></a> |
                                    <a href="#" onclick="jQuery('input[name=\'direct_langs[]\']').prop('checked', false); return false;"><?php esc_html_e('Deselect All', 'freedomtranslate-wp'); ?></a>
                                </p>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <input type="submit" name="freedomtranslate_direct_push" class="button button-primary button-large" value="<?php esc_attr_e('Push to Translation Queue', 'freedomtranslate-wp'); ?>">
                    </p>
                </form>
            </div>
            <?php
            $direct_js = "
            document.addEventListener('DOMContentLoaded', function() {
                var form = document.getElementById('ft_direct_push_form');
                if (!form) return;

                form.addEventListener('submit', function(e) {
                    e.preventDefault();

                    var submitBtn = form.querySelector('input[type=\"submit\"]');
                    var originalBtnText = submitBtn.value;
                    submitBtn.value = '" . esc_js(__('Checking database...', 'freedomtranslate-wp')) . "';
                    submitBtn.disabled = true;

                    var postInput = form.querySelector('input[name=\"direct_post_input\"]').value;
                    var checkboxes = form.querySelectorAll('input[name=\"direct_langs[]\"]:checked');
                    var selectedLangs = Array.from(checkboxes).map(function(cb) { return cb.value; });

                    if (selectedLangs.length === 0) {
                        triggerRealSubmit(form);
                        return;
                    }

                    var formData = new FormData();
                    formData.append('action', 'freedomtranslate_check_existing_translations');
                    formData.append('nonce', '" . esc_js($queue_ajax_nonce) . "');
                    formData.append('post_id', postInput);
                    selectedLangs.forEach(function(lang) { formData.append('langs[]', lang); });

                    fetch('" . esc_url(admin_url('admin-ajax.php')) . "', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(data) {
                        submitBtn.value = originalBtnText;
                        submitBtn.disabled = false;

                        if (data.exists) {
                            if (confirm('" . esc_js(__('Are you sure you want to overwrite this post for the selected languages? The existing cache for the selected languages will be destroyed and retranslated from scratch.', 'freedomtranslate-wp')) . "')) {
                                triggerRealSubmit(form);
                            }
                        } else {
                            triggerRealSubmit(form);
                        }
                    })
                    .catch(function() {
                        triggerRealSubmit(form);
                    });
                });

                function triggerRealSubmit(targetForm) {
                    var hiddenTrigger = document.createElement('input');
                    hiddenTrigger.type = 'hidden';
                    hiddenTrigger.name = 'freedomtranslate_direct_push';
                    hiddenTrigger.value = '1';
                    targetForm.appendChild(hiddenTrigger);
                    targetForm.submit();
                }
            });";
            wp_add_inline_script('freedomtranslate-admin', $direct_js);
            ?>
            <?php endif; ?>

        <?php elseif ($active_tab === 'queue_monitor'): ?>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;"><?php esc_html_e('Unified Translation Queue', 'freedomtranslate-wp'); ?></h3>
                <?php if ($is_admin): ?>
                <form method="post" onsubmit="return confirm('<?php echo esc_js(__('Are you sure you want to delete ALL pending background translations and cronjobs?', 'freedomtranslate-wp')); ?>');">
                    <?php wp_nonce_field('freedomtranslate_purge_cron', 'freedomtranslate_nonce_cron'); ?>
                    <input type="submit" name="freedomtranslate_purge_cron" class="button button-secondary" style="border-color: #d63638; color: #d63638;" value="<?php esc_attr_e('Clear ALL Pending Jobs', 'freedomtranslate-wp'); ?>">
                </form>
                <?php endif; ?>
            </div>

            <p class="description">
                <?php if ($is_admin): ?>
                    <?php esc_html_e('This table merges database translation intents with scheduled WP-Cron system jobs across the whole site.', 'freedomtranslate-wp'); ?>
                <?php else: ?>
                    <?php esc_html_e('This table displays background translation jobs for posts you are allowed to edit.', 'freedomtranslate-wp'); ?>
                <?php endif; ?>
            </p>

            <?php
            $queue_table = new FreedomTranslate_Queue_Table();
            $queue_table->prepare_items();

            $is_searching = isset($_REQUEST['s']) && !empty($_REQUEST['s']);

            if (!$queue_table->has_items() && !$is_searching) {
                echo '<div style="padding:15px; background:#e5f5fa; border-left:4px solid #00a0d2; margin-top:20px;">
                        <p style="margin:0;"><strong>' . esc_html__('The translation queue is perfectly clear!', 'freedomtranslate-wp') . '</strong> ' . esc_html__('No jobs are currently pending or processing.', 'freedomtranslate-wp') . '</p>
                      </div>';
            } else {
                echo '<form method="get">';
                echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_key(wp_unslash((string) ($_REQUEST['page'] ?? 'freedomtranslate')))) . '" />';
                echo '<input type="hidden" name="tab" value="' . esc_attr($active_tab) . '" />';

                $queue_table->search_box(__('Search by Post ID or Lang', 'freedomtranslate-wp'), 'search_queue');
                $queue_table->display();

                echo '</form>';
            }

            echo '<div id="ft_err_modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:100000;align-items:center;justify-content:center;padding:20px;">
                    <div style="background:#fff;border-radius:6px;max-width:800px;width:100%;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 8px 30px rgba(0,0,0,0.3);">
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:1px solid #ddd;">
                            <strong>' . esc_html__('Translation Error Details', 'freedomtranslate-wp') . '</strong>
                            <button type="button" id="ft_err_modal_close" class="button button-small">' . esc_html__('Close', 'freedomtranslate-wp') . '</button>
                        </div>
                        <div style="padding:12px 16px;overflow:auto;">
                            <textarea id="ft_err_modal_text" readonly style="width:100%;height:55vh;font-family:monospace;font-size:12px;line-height:1.45;"></textarea>
                        </div>
                    </div>
                  </div>';

            $queue_js = "
            document.addEventListener('DOMContentLoaded', function() {
                var ajaxUrl = '" . esc_url(admin_url('admin-ajax.php')) . "';
                var queueNonce = '" . esc_js($queue_ajax_nonce) . "';
                var errModal = document.getElementById('ft_err_modal');
                var errModalText = document.getElementById('ft_err_modal_text');
                var errModalClose = document.getElementById('ft_err_modal_close');

                if (errModal && errModalClose) {
                    errModalClose.addEventListener('click', function() {
                        errModal.style.display = 'none';
                    });
                    errModal.addEventListener('click', function(ev) {
                        if (ev.target === errModal) {
                            errModal.style.display = 'none';
                        }
                    });
                }

                document.body.addEventListener('click', function(e) {
                    var errLink = e.target.closest('.ft-show-err-details');
                    if (errLink) {
                        e.preventDefault();
                        var diagText = errLink.getAttribute('data-diag') || '';
                        if (errModal && errModalText) {
                            errModalText.value = diagText;
                            errModal.style.display = 'flex';
                        } else {
                            alert(diagText);
                        }
                        return;
                    }
                    if (e.target.classList.contains('ft-ajax-start') || e.target.classList.contains('ft-ajax-cancel') || e.target.classList.contains('ft-ajax-pause')) {
                        e.preventDefault();
                        var btn = e.target;

                        var action = '';
                        if (btn.classList.contains('ft-ajax-start')) action = 'freedomtranslate_queue_start';
                        else if (btn.classList.contains('ft-ajax-cancel')) action = 'freedomtranslate_queue_cancel';
                        else if (btn.classList.contains('ft-ajax-pause')) action = 'freedomtranslate_queue_pause';

                        if (action === 'freedomtranslate_queue_cancel' && !confirm('" . esc_js(__('Are you sure you want to delete this translation? The data will be destroyed.', 'freedomtranslate-wp')) . "')) return;

                        btn.disabled = true;
                        btn.textContent = '...';

                        var formData = new FormData();
                        formData.append('action', action);
                        formData.append('hash_key', btn.getAttribute('data-hash'));
                        formData.append('nonce', btn.getAttribute('data-nonce'));

                        fetch(ajaxUrl, { method: 'POST', body: formData })
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if ((action === 'freedomtranslate_queue_start' || action === 'freedomtranslate_queue_pause') && data.success) {
                                btn.style.display = 'none';
                            } else if (!data || !data.success) {
                                btn.disabled = false;
                            }
                        });
                    }
                });

                var hasTableOnLoad = document.querySelector('.wp-list-table') !== null;
                var pollTimer = null;
                var isPolling = false;

                function scheduleNextPoll(delayMs) {
                    if (pollTimer) clearTimeout(pollTimer);
                    pollTimer = setTimeout(pollQueueStatus, delayMs);
                }

                function pollQueueStatus() {
                    if (!hasTableOnLoad) return;
                    if (document.hidden || isPolling) {
                        scheduleNextPoll(3000);
                        return;
                    }

                    isPolling = true;
                    var searchParam = new URLSearchParams(window.location.search).get('s') || '';
                    var url = ajaxUrl + '?action=freedomtranslate_queue_monitor_data&nonce=' + encodeURIComponent(queueNonce) + '&s=' + encodeURIComponent(searchParam) + '&_t=' + Date.now();

                    fetch(url, { credentials: 'same-origin' })
                    .then(function(res) { return res.ok ? res.json() : null; })
                    .then(function(parsed) {
                        isPolling = false;
                        if (!parsed) {
                            scheduleNextPoll(5000);
                            return;
                        }
                        var data = parsed.success ? parsed.data : parsed;
                        if (!data || typeof data !== 'object') {
                            scheduleNextPoll(5000);
                            return;
                        }

                        var activeCount = Object.keys(data).length;
                        if (activeCount === 0) {
                            window.location.reload();
                            return;
                        }

                        document.querySelectorAll('.displaying-num').forEach(function(num) {
                            num.textContent = activeCount + (activeCount === 1 ? ' item' : ' items');
                        });

                        var totalPages = Math.ceil(activeCount / 15);
                        document.querySelectorAll('.total-pages').forEach(function(p) {
                            p.textContent = totalPages.toString();
                        });

                        if (totalPages <= 1) {
                            document.querySelectorAll('.tablenav-pages').forEach(function(nav) {
                                nav.classList.add('one-page');
                                var links = nav.querySelector('.pagination-links');
                                if (links) links.style.display = 'none';
                            });
                        }

                        window.ftProgressTracker = window.ftProgressTracker || {};
                        var nowTime = Date.now();

                        document.querySelectorAll('div[id^=\"ft_status_wrap_\"]').forEach(function(wrap) {
                            var safe_id = wrap.id.replace('ft_status_wrap_', '');

                            if (!data[safe_id]) {
                                var row = wrap.closest('tr');
                                if (row && row.style.opacity !== '0.2') {
                                    row.style.transition = 'opacity 0.6s ease';
                                    row.style.opacity = '0.2';
                                    setTimeout(function() { row.style.display = 'none'; }, 600);
                                }
                                return;
                            }

                            var job = data[safe_id];
                            var isSlow = false;

                            if (job.s === 'processing') {
                                if (!window.ftProgressTracker[safe_id]) {
                                    window.ftProgressTracker[safe_id] = { p: job.p, time: nowTime };
                                } else if (window.ftProgressTracker[safe_id].p !== job.p) {
                                    window.ftProgressTracker[safe_id].p = job.p;
                                    window.ftProgressTracker[safe_id].time = nowTime;
                                } else if ((nowTime - window.ftProgressTracker[safe_id].time) > 300000) {
                                    isSlow = true;
                                }
                            } else if (window.ftProgressTracker[safe_id]) {
                                delete window.ftProgressTracker[safe_id];
                            }

                            var badge = document.getElementById('ft_status_badge_' + safe_id);
                            if (badge) {
                                badge.textContent = job.s.toUpperCase();
                                if (job.s === 'pending') badge.style.background = '#f0b849';
                                else if (job.s === 'processing') badge.style.background = '#2271b1';
                                else if (job.s === 'timeout') badge.style.background = '#d63638';
                                else if (job.s === 'paused') badge.style.background = '#8e44ad';
                                else badge.style.background = '#72777c';
                            }

                            var rowNode = wrap.closest('tr');
                            if (rowNode) {
                                var actionBtn = rowNode.querySelector('.ft-ajax-start');
                                var pauseBtn = rowNode.querySelector('.ft-ajax-pause');

                                if (actionBtn) {
                                    if (job.s === 'processing') {
                                        actionBtn.style.display = 'none';
                                    } else if (job.s === 'timeout' || job.s === 'pending' || job.s === 'paused') {
                                        actionBtn.style.display = 'inline-block';
                                        actionBtn.textContent = (job.s === 'timeout' || job.s === 'paused') ? 'Resume Job' : 'Start Now';
                                        actionBtn.disabled = false;
                                    }
                                }
                                if (pauseBtn) {
                                    if (job.s === 'processing' || job.s === 'pending') {
                                        pauseBtn.style.display = 'inline-block';
                                        pauseBtn.textContent = 'Pause';
                                        pauseBtn.disabled = false;
                                    } else {
                                        pauseBtn.style.display = 'none';
                                    }
                                }
                            }

                            var barFill = document.getElementById('ft_bar_fill_' + safe_id);
                            var barText = document.getElementById('ft_bar_text_' + safe_id);

                            if (barFill && barText) {
                                var visual_width = 5;
                                var label = 'Chunk: ' + job.p + ' / ? (Waiting...)';

                                if (job.s === 'timeout') {
                                    barFill.style.background = '#d63638';
                                    barFill.style.width = '100%';
                                    barText.textContent = 'API TIMEOUT (Needs Restart)';
                                    barText.style.color = '#fff';
                                } else if (job.s === 'paused') {
                                    barFill.style.background = '#8e44ad';
                                    barFill.style.width = (job.t > 0) ? Math.max(5, Math.round((job.p / job.t) * 100)) + '%' : '100%';
                                    barText.textContent = 'PAUSED (Chunk ' + job.p + '/' + job.t + ')';
                                    barText.style.color = '#fff';
                                } else {
                                    barFill.style.background = isSlow ? '#f39c12' : '#27ae60';

                                    if (job.t > 0) {
                                        var percent = Math.round((job.p / job.t) * 100);
                                        visual_width = Math.max(5, percent);
                                        label = 'Chunk: ' + job.p + ' / ' + job.t + ' (' + percent + '%)';
                                        if (isSlow) label += ' (Slow AI)';
                                    } else if (isSlow) {
                                        label += ' (Slow AI)';
                                    }

                                    barFill.style.width = visual_width + '%';
                                    barText.textContent = label;
                                    barText.style.color = (visual_width > 50 || isSlow) ? '#fff' : '#000';
                                }
                                var etaLabel = document.getElementById('ft_eta_label_' + safe_id);
                                if (etaLabel) {
                                    etaLabel.textContent = job.eta || '';
                                }
                                var typeLabel = document.getElementById('ft_type_label_' + safe_id);
                                if (typeLabel && job.type) {
                                    var badgeColor = '#46b450';
                                    if (job.type.toUpperCase() === 'TITLE') badgeColor = '#0073aa';
                                    if (job.type.toUpperCase() === 'EXCERPT') badgeColor = '#e67e22';
                                    typeLabel.textContent = '';
                                    var span = document.createElement('span');
                                    span.style.cssText = 'background:' + badgeColor + ';color:white;padding:2px 6px;border-radius:4px;font-size:10px;font-style:normal;font-weight:bold;display:inline-block;';
                                    span.textContent = job.type.toUpperCase();
                                    typeLabel.appendChild(span);
                                }
                            }
                        });

                        scheduleNextPoll(3000);
                    })
                    .catch(function() {
                        isPolling = false;
                        scheduleNextPoll(5000);
                    });
                }

                document.addEventListener('visibilitychange', function() {
                    if (!document.hidden && hasTableOnLoad && !isPolling) {
                        scheduleNextPoll(500);
                    }
                });

                if (hasTableOnLoad) {
                    scheduleNextPoll(3000);
                }
            });";
            wp_add_inline_script('freedomtranslate-admin', $queue_js);
            ?>

        <?php elseif ($active_tab === 'tools' && $is_admin): ?>
            <h3><?php esc_html_e('Database Cache Management', 'freedomtranslate-wp'); ?></h3>

            <div style="margin-bottom:30px;">
                <h4><?php esc_html_e('Clear ALL Cache (Danger Zone)', 'freedomtranslate-wp'); ?></h4>
                <p class="description"><?php esc_html_e('Clear the entire translation custom database to force re-translation of ALL content across the site.', 'freedomtranslate-wp'); ?></p>
                <form method="post" onsubmit="return confirm('<?php echo esc_js(__('WARNING: Clearing the entire database means the AI will have to re-translate EVERY SINGLE PAGE on your site from scratch! Are you absolutely sure you want to proceed?', 'freedomtranslate-wp')); ?>');">
                    <?php wp_nonce_field('freedomtranslate_purge_cache', 'freedomtranslate_nonce_cache'); ?>
                    <input type="submit" name="freedomtranslate_purge_cache" class="button button-secondary" style="border-color: #d63638; color: #d63638;" value="<?php esc_attr_e('Clear ALL Database Cache', 'freedomtranslate-wp'); ?>">
                </form>
            </div>

            <hr style="margin: 40px 0;">
            <h3><?php esc_html_e('Translated Posts Registry', 'freedomtranslate-wp'); ?></h3>
            <p class="description"><?php esc_html_e('This table lists all posts/pages that have been successfully cached in the custom database.', 'freedomtranslate-wp'); ?></p>

            <?php
            $registry_table = new FreedomTranslate_Registry_Table();
            $registry_table->prepare_items();

            $is_searching = isset($_REQUEST['s']) && !empty($_REQUEST['s']);

            if (!$registry_table->has_items() && !$is_searching) {
                echo '<div style="padding:15px; background:#e5f5fa; border-left:4px solid #00a0d2; margin-top:20px;">
                        <p style="margin:0;"><strong>' . esc_html__('The custom translation database is currently empty.', 'freedomtranslate-wp') . '</strong> ' . esc_html__('Use Direct Translate or Auto-Translate on Save to start caching.', 'freedomtranslate-wp') . '</p>
                      </div>';
            } else {
                echo '<form method="get">';
                echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_key(wp_unslash((string) ($_REQUEST['page'] ?? 'freedomtranslate')))) . '" />';
                echo '<input type="hidden" name="tab" value="' . esc_attr($active_tab) . '" />';

                $registry_table->search_box(__('Search Posts', 'freedomtranslate-wp'), 'search_id');
                $registry_table->display();
                echo '</form>';
            }
            ?>

        <?php elseif ($active_tab === 'roles_limits'): ?>
            <?php
            $current_user   = wp_get_current_user();
            $wp_roles       = wp_roles()->get_names();
            $my_role_labels = [];
            foreach ($current_user->roles as $r) {
                $my_role_labels[] = isset($wp_roles[$r]) ? translate_user_role($wp_roles[$r]) : $r;
            }
            $allowed_roles_list = freedomtranslate_get_allowed_roles();
            $editor_strings_on  = (get_option(FREEDOMTRANSLATE_ALLOW_EDITOR_STRINGS_OPTION, '1') === '1');
            ?>
            <h3><?php esc_html_e('Your Account Limits & Role Permissions', 'freedomtranslate-wp'); ?></h3>
            <p class="description"><?php esc_html_e('This overview explains your current translation credit quota, reset schedule, and what actions your WordPress role can perform.', 'freedomtranslate-wp'); ?></p>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-top:20px;">
                <div style="background:#f9f9f9; border:1px solid #ccd0d4; border-radius:4px; padding:16px;">
                    <h4 style="margin-top:0;"><?php esc_html_e('Your Credit Balance', 'freedomtranslate-wp'); ?></h4>
                    <p><strong><?php esc_html_e('User:', 'freedomtranslate-wp'); ?></strong> <?php echo esc_html($current_user->display_name); ?> (<code><?php echo esc_html(implode(', ', $my_role_labels)); ?></code>)</p>
                    <?php if (!$my_credits['enabled']): ?>
                        <p><strong><?php esc_html_e('Status:', 'freedomtranslate-wp'); ?></strong> <span style="color:#27ae60; font-weight:bold;"><?php esc_html_e('Credits system disabled (Unlimited)', 'freedomtranslate-wp'); ?></span></p>
                    <?php elseif ($my_credits['limit'] <= -1.0): ?>
                        <p><strong><?php esc_html_e('Quota:', 'freedomtranslate-wp'); ?></strong> <span style="color:#27ae60; font-weight:bold;"><?php esc_html_e('Unlimited (Admin override)', 'freedomtranslate-wp'); ?></span></p>
                    <?php else: ?>
                        <p><strong><?php esc_html_e('Used this period:', 'freedomtranslate-wp'); ?></strong> <?php echo esc_html(freedomtranslate_format_credits($my_credits['used'])); ?> / <?php echo esc_html(freedomtranslate_format_credits($my_credits['limit'])); ?> <?php echo $my_credits['is_custom'] ? '<em>(' . esc_html__('Custom limit', 'freedomtranslate-wp') . ')</em>' : '<em>(' . esc_html__('Global default', 'freedomtranslate-wp') . ')</em>'; ?></p>
                        <p><strong><?php esc_html_e('Remaining:', 'freedomtranslate-wp'); ?></strong> <span style="font-size:16px; font-weight:bold; color:<?php echo $my_credits['remaining'] > 0 ? '#2271b1' : '#d63638'; ?>;"><?php echo esc_html(freedomtranslate_format_credits($my_credits['remaining'])); ?></span></p>
                        <p><strong><?php esc_html_e('Reset Period:', 'freedomtranslate-wp'); ?></strong> <?php echo $my_credits['period'] === 'daily' ? esc_html__('Daily', 'freedomtranslate-wp') : esc_html__('Monthly', 'freedomtranslate-wp'); ?> &mdash; <?php esc_html_e('Next reset:', 'freedomtranslate-wp'); ?> <?php echo esc_html($my_credits['next_reset']); ?></p>
                    <?php endif; ?>
                    <p class="description" style="margin-bottom:0;">
                        <?php
                        $sc_cost = round(max(0.0, (float) get_option(FREEDOMTRANSLATE_CREDITS_STRING_COST_OPTION, 0.2)), 2);
                        printf(
                            esc_html__('Cost rule: 1 credit = 1 target language translation for a post; %s credit(s) = 1 target language for a Static String (max 500 chars). Manual edits in the Post Editor do not consume credits.', 'freedomtranslate-wp'),
                            esc_html(freedomtranslate_format_credits($sc_cost))
                        );
                        ?>
                    </p>
                </div>

                <div style="background:#f9f9f9; border:1px solid #ccd0d4; border-radius:4px; padding:16px;">
                    <h4 style="margin-top:0;"><?php esc_html_e('Your Active Capabilities', 'freedomtranslate-wp'); ?></h4>
                    <ul style="margin:0; padding-left:18px;">
                        <li><?php esc_html_e('Translate posts you can edit (Direct Translate & Post Metabox):', 'freedomtranslate-wp'); ?> <strong><?php esc_html_e('Yes', 'freedomtranslate-wp'); ?></strong></li>
                        <li><?php esc_html_e('Manual Translation Editor (cache editing without credits):', 'freedomtranslate-wp'); ?> <strong><?php esc_html_e('Yes (on editable posts)', 'freedomtranslate-wp'); ?></strong></li>
                        <li><?php esc_html_e('Manage Static Strings:', 'freedomtranslate-wp'); ?> <strong><?php echo $can_strings ? esc_html__('Yes', 'freedomtranslate-wp') : esc_html__('No (Admins/Editors only)', 'freedomtranslate-wp'); ?></strong></li>
                        <li><?php esc_html_e('Plugin Configuration, Credit Limits & Global Cache Tools:', 'freedomtranslate-wp'); ?> <strong><?php echo $is_admin ? esc_html__('Yes (Administrator)', 'freedomtranslate-wp') : esc_html__('No (Administrator only)', 'freedomtranslate-wp'); ?></strong></li>
                    </ul>
                    <hr>
                    <p style="margin-bottom:4px;"><strong><?php esc_html_e('Selectable Target Languages:', 'freedomtranslate-wp'); ?></strong></p>
                    <?php if (empty($allowed_author_langs)): ?>
                        <span style="color:#d63638;"><?php esc_html_e('None currently enabled by Administrator.', 'freedomtranslate-wp'); ?></span>
                    <?php else: ?>
                        <?php foreach ($allowed_author_langs as $code): ?>
                            <span style="display:inline-block; background:#2271b1; color:#fff; padding:2px 7px; border-radius:3px; font-size:11px; margin:2px;"><?php echo esc_html(strtoupper($code)); ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <hr style="margin:25px 0;">
            <h4><?php esc_html_e('Role Permissions Matrix (Configured by Administrator)', 'freedomtranslate-wp'); ?></h4>
            <table class="widefat striped" style="max-width:900px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Role', 'freedomtranslate-wp'); ?></th>
                        <th><?php esc_html_e('Workspace Access', 'freedomtranslate-wp'); ?></th>
                        <th><?php esc_html_e('Editable Scope', 'freedomtranslate-wp'); ?></th>
                        <th><?php esc_html_e('Static Strings', 'freedomtranslate-wp'); ?></th>
                        <th><?php esc_html_e('Plugin Settings & Credits', 'freedomtranslate-wp'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wp_roles as $role_slug => $role_label):
                        $role_obj      = get_role($role_slug);
                        $has_workspace = in_array($role_slug, $allowed_roles_list, true);
                        $is_role_admin = ($role_obj && $role_obj->has_cap('manage_options'));
                        $can_others    = ($role_obj && $role_obj->has_cap('edit_others_posts'));
                        $has_strings   = $is_role_admin || ($has_workspace && $editor_strings_on && $can_others);
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html(translate_user_role($role_label)); ?></strong> <code>(<?php echo esc_html($role_slug); ?>)</code></td>
                        <td><?php echo $has_workspace ? '<span style="color:#27ae60;font-weight:bold;">' . esc_html__('Enabled', 'freedomtranslate-wp') . '</span>' : '<span style="color:#888;">' . esc_html__('Disabled', 'freedomtranslate-wp') . '</span>'; ?></td>
                        <td>
                            <?php
                            if ($is_role_admin || $can_others) {
                                esc_html_e('Own & others posts (edit_others_posts)', 'freedomtranslate-wp');
                            } elseif ($role_obj && $role_obj->has_cap('edit_posts')) {
                                esc_html_e('Own editable posts only', 'freedomtranslate-wp');
                            } else {
                                esc_html_e('None', 'freedomtranslate-wp');
                            }
                            ?>
                        </td>
                        <td><?php echo $has_strings ? esc_html__('Yes', 'freedomtranslate-wp') : esc_html__('No', 'freedomtranslate-wp'); ?></td>
                        <td><?php echo $is_role_admin ? esc_html__('Full Admin Control', 'freedomtranslate-wp') : esc_html__('Read-only own limits', 'freedomtranslate-wp'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        </div>
    </div>
    <?php
}

// FT COOKIE HANDLER (Cache-safe: HTTP Set-Cookie only on explicit query switch; client-side sync on pretty URLs)
add_action('init', function() {
    if (isset($_GET['freedomtranslate_lang']) && is_scalar($_GET['freedomtranslate_lang'])) {
        $lang = sanitize_text_field(wp_unslash((string) $_GET['freedomtranslate_lang']));
        if ($lang !== '' && freedomtranslate_is_language_enabled($lang)) {
            $domain = defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '';
            $path   = (defined('COOKIEPATH') && COOKIEPATH) ? COOKIEPATH : '/';
            if (!headers_sent()) {
                setcookie('freedomtranslate_lang', $lang, [
                    'expires'  => time() + (DAY_IN_SECONDS * 30),
                    'path'     => $path,
                    'domain'   => $domain,
                    'secure'   => is_ssl(),
                    'httponly' => false, // Required false for googlehash client-side mode compatibility
                    'samesite' => 'Lax',
                ]);
            }
            $_COOKIE['freedomtranslate_lang'] = $lang;
        }
    }
});

/**
 * AUTO-PREWARM ON SAVE, METABOX DATA SAVING & CREDIT ENFORCEMENT
 */
add_action('save_post', function($post_id) {
    if (isset($_POST['ft_meta_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['ft_meta_nonce'])), 'ft_meta_save')) {
        if (!defined('DOING_AUTOSAVE') || !DOING_AUTOSAVE) {
            if (current_user_can('edit_post', $post_id)) {
                $exclude = isset($_POST['ft_exclude_post']) ? '1' : '0';
                update_post_meta($post_id, '_freedomtranslate_exclude', $exclude);

                $inject = isset($_POST['ft_inject_selector']) ? '1' : '0';
                update_post_meta($post_id, '_freedomtranslate_inject_selector', $inject);

                if (isset($_POST['ft_target_langs_present']) && freedomtranslate_user_can_access()) {
                    $allowed_author = freedomtranslate_get_allowed_author_languages();
                    $raw_langs      = isset($_POST['ft_target_langs']) ? array_map('sanitize_text_field', wp_unslash((array) $_POST['ft_target_langs'])) : [];
                    // Intersect starting from allowed_author to preserve configured language priority
                    $clean_langs    = array_values(array_intersect($allowed_author, $raw_langs));
                    update_post_meta($post_id, '_freedomtranslate_target_langs', $clean_langs);
                }
            }
        }
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id)) {
        return;
    }
    if (isset($_GET['meta-box-loader'])) {
        return;
    }
    $req_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_URI'])) : '';
    if (strpos($req_uri, 'meta-box-loader') !== false) {
        return;
    }

    if (get_option(FREEDOMTRANSLATE_PREWARM_OPTION, '0') !== '1') {
        return;
    }
    if (get_post_meta($post_id, '_freedomtranslate_exclude', true) === '1') {
        return;
    }

    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') {
        return;
    }

    $service = get_option(FREEDOMTRANSLATE_TRANSLATION_SERVICE_OPTION, 'libretranslate');
    if (!in_array($service, ['libretranslate', 'ollama', 'google_official', 'openai'], true)) {
        return;
    }

    $acting_user_id = get_current_user_id();
    if (!$acting_user_id) {
        $acting_user_id = (int) $post->post_author;
    }
    if (!freedomtranslate_user_can_access($acting_user_id)) {
        return;
    }

    $site_lang     = freedomtranslate_get_site_source_lang();
    $allowed_langs = freedomtranslate_get_allowed_author_languages();
    $saved_targets = get_post_meta($post_id, '_freedomtranslate_target_langs', true);

    if (is_array($saved_targets)) {
        $target_langs = array_values(array_intersect($allowed_langs, $saved_targets));
    } else {
        $target_langs = $allowed_langs;
    }

    if (empty($target_langs)) {
        return;
    }

    $content = is_string($post->post_content) ? $post->post_content : '';
    $title   = is_string($post->post_title)   ? $post->post_title   : '';
    $excerpt = is_string($post->post_excerpt) ? $post->post_excerpt : '';

    if ($content === '' && $title === '' && $excerpt === '') {
        return;
    }

    $delay         = 5;
    $queued_any    = false;
    $skipped_langs = [];

    foreach ($target_langs as $lang) {
        if ($lang === $site_lang) {
            continue;
        }

        $needs_content = ($content !== '') && !freedomtranslate_get_status_db(md5("post_{$post_id}_the_content_{$lang}") . '_the_content');
        $needs_title   = ($title !== '')   && !freedomtranslate_get_status_db(md5("post_{$post_id}_the_title_{$lang}")   . '_the_title');
        $needs_excerpt = ($excerpt !== '') && !freedomtranslate_get_status_db(md5("post_{$post_id}_the_excerpt_{$lang}") . '_the_excerpt');

        if (!$needs_content && !$needs_title && !$needs_excerpt) {
            continue;
        }

        // Consume 1 credit per target language for this post
        if (!freedomtranslate_consume_user_credits($acting_user_id, 1)) {
            $skipped_langs[] = strtoupper($lang);
            continue;
        }

        freedomtranslate_queue_post_language_jobs($post_id, $lang, $delay, false);
        $queued_any = true;
    }

    if (!empty($skipped_langs) && get_current_user_id() > 0) {
        set_transient(
            'freedomtranslate_post_notice_' . get_current_user_id(),
            sprintf(
                __('FreedomTranslate: Insufficient credits. The following languages were skipped during Auto-Translate on Save: %s', 'freedomtranslate-wp'),
                implode(', ', $skipped_langs)
            ),
            120
        );
    }

    if ($queued_any) {
        delete_option('freedomtranslate_last_panic_time');
        spawn_cron();
    }
});

// ==========================================
// WATCHDOG QUEUE (SELF-HEALING)
// ==========================================
add_filter('cron_schedules', function($schedules) {
    $schedules['ft_five_minutes'] = ['interval' => 300, 'display' => __('Every 5 Minutes', 'freedomtranslate-wp')];
    return $schedules;
});

add_action('admin_init', function() {
    if (!wp_next_scheduled('freedomtranslate_queue_watchdog')) {
        wp_schedule_event(time(), 'ft_five_minutes', 'freedomtranslate_queue_watchdog');
    }
});

add_action('freedomtranslate_queue_watchdog', function() {
    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    $api_timeout_setting = (int) get_option('freedomtranslate_api_timeout', 120);
    // Allow enough time for a slow chunk plus a retry before marking the job stalled
    $timeout_seconds     = $api_timeout_setting > 0 ? max(300, ($api_timeout_setting * 2) + 60) : 600;

    $active_jobs  = $wpdb->get_results("SELECT hash_key, progress FROM {$table} WHERE status = 'processing'");
    $current_time = time();

    foreach ($active_jobs as $job) {
        $transient_key = 'freedomtranslate_watchdog_tracker_' . md5($job->hash_key);
        $tracker       = get_transient($transient_key);

        if ($tracker === false || !is_array($tracker) || (int) $tracker['progress'] !== (int) $job->progress) {
            $new_tracker = [
                'progress'  => (int) $job->progress,
                'timestamp' => $current_time,
            ];
            set_transient($transient_key, $new_tracker, 14400);
        } else {
            $time_elapsed = $current_time - (int) $tracker['timestamp'];
            if ($time_elapsed >= $timeout_seconds) {
                $wpdb->update(
                    $table,
                    ['status' => 'timeout'],
                    ['hash_key' => $job->hash_key]
                );
                set_transient('ft_debug_err_' . $job->hash_key, [
                    'chunk'   => (int) $job->progress,
                    'reasons' => sprintf('WATCHDOG_TIMEOUT: No chunk progress for %ds (limit: %ds)', $time_elapsed, $timeout_seconds),
                    'src'     => 'Job stalled while processing this chunk (possible slow response, retry, or repetition loop on the AI server).',
                    'ai_raw'  => 'Marked as timeout by watchdog. Click Resume Job to continue from this chunk.',
                    'time'    => current_time('mysql'),
                ], DAY_IN_SECONDS);
                delete_transient($transient_key);
            }
        }
    }
});

// Auto-purge cron & lifecycle hooks
register_activation_hook(__FILE__, function() {
    if (!wp_next_scheduled('freedomtranslate_auto_purge')) {
        wp_schedule_event(time(), 'daily', 'freedomtranslate_auto_purge');
    }
    if (!wp_next_scheduled('freedomtranslate_queue_watchdog')) {
        wp_schedule_event(time(), 'ft_five_minutes', 'freedomtranslate_queue_watchdog');
    }
    flush_rewrite_rules(false);
});

register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('freedomtranslate_auto_purge');
    wp_clear_scheduled_hook('freedomtranslate_queue_watchdog');
    remove_filter('rewrite_rules_array', 'freedomtranslate_add_language_rewrite_rules', 999);
    flush_rewrite_rules(false);
});

add_action('freedomtranslate_auto_purge', function() {
    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    // Remove expired cache entries only; stalled jobs are handled safely by freedomtranslate_queue_watchdog
    $wpdb->query("DELETE FROM {$table} WHERE expires_at IS NOT NULL AND expires_at < UTC_TIMESTAMP()");
});

// ========================================================================
// 7. AJAX QUEUE MONITOR (SCOPED BY ROLE & edit_post)
// ========================================================================
add_action('wp_ajax_freedomtranslate_queue_monitor_data', function() {
    check_ajax_referer('freedomtranslate_queue_action', 'nonce');
    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Forbidden', 403);
    }

    global $wpdb;
    $table    = $wpdb->prefix . 'freedomtranslate_cache';
    $is_admin = current_user_can('manage_options');

    $db_jobs     = $wpdb->get_results("SELECT hash_key, post_id, target_lang, status, progress, total_chunks FROM {$table} WHERE status IN ('pending', 'processing', 'timeout', 'paused')");
    $unified     = [];
    $has_pending = false;
    $has_running = false;

    foreach ($db_jobs as $job) {
        if ($job->status === 'pending') {
            $has_pending = true;
        } elseif ($job->status === 'processing') {
            $has_running = true;
        }

        if (!$is_admin && (!is_numeric($job->post_id) || !current_user_can('edit_post', (int) $job->post_id))) {
            continue;
        }

        $is_string = (strpos($job->hash_key, 'string_job_') === 0);
        $safe_id   = md5($job->hash_key);

        $content_type = 'BODY';
        if (strpos($job->hash_key, '_the_title') !== false) {
            $content_type = 'TITLE';
        } elseif (strpos($job->hash_key, '_the_excerpt') !== false) {
            $content_type = 'EXCERPT';
        } elseif ($is_string) {
            $content_type = 'STATIC STRING';
        }

        $eta_info = freedomtranslate_get_eta_info($job->hash_key, (int) $job->progress, (int) $job->total_chunks, $job->status);
        if (!isset($unified[$safe_id])) {
            $unified[$safe_id] = [
                's'       => $job->status,
                'p'       => (int) $job->progress,
                't'       => (int) $job->total_chunks,
                'type'    => $content_type,
                'post_id' => $job->post_id,
                'lang'    => $job->target_lang,
                'eta'     => $eta_info['label'],
            ];
        } else {
            $unified[$safe_id]['p'] += (int) $job->progress;
            $unified[$safe_id]['t'] += (int) $job->total_chunks;

            if ($job->status === 'processing') {
                $unified[$safe_id]['s']    = 'processing';
                $unified[$safe_id]['type'] = $content_type;
            }
        }
    }

    if ($has_pending && !$has_running) {
        spawn_cron();
    }

    $plugin_crons = freedomtranslate_get_plugin_cron_events();
    foreach ($plugin_crons as $cron_hooks) {
        if (!empty($cron_hooks['freedomtranslate_async_translate'])) {
            foreach ($cron_hooks['freedomtranslate_async_translate'] as $event) {
                $hash_key = isset($event['args'][0]) ? $event['args'][0] : '';
                if ($hash_key === '') {
                    continue;
                }

                $post_id = isset($event['args'][3]) ? $event['args'][3] : 'Unknown';
                if (!$is_admin && (!is_numeric($post_id) || !current_user_can('edit_post', (int) $post_id))) {
                    continue;
                }

                $safe_id = md5($hash_key);
                if (!isset($unified[$safe_id])) {
                    $lang              = isset($event['args'][2]) ? $event['args'][2] : 'Unknown';
                    $unified[$safe_id] = [
                        's'       => 'pending',
                        'p'       => 0,
                        't'       => 0,
                        'post_id' => $post_id,
                        'lang'    => $lang,
                    ];
                }
            }
        }

        if (freedomtranslate_user_can_manage_strings() && !empty($cron_hooks['freedomtranslate_async_string_translate'])) {
            foreach ($cron_hooks['freedomtranslate_async_string_translate'] as $sig => $event) {
                $string_id   = isset($event['args'][0]) ? $event['args'][0] : 'Unknown';
                $target_lang = isset($event['args'][3]) ? $event['args'][3] : 'Unknown';
                $hash_key    = 'string_job_' . $string_id . '_' . $target_lang . '_' . $sig;
                $safe_id     = md5($hash_key);

                if (!isset($unified[$safe_id])) {
                    $unified[$safe_id] = [
                        's'       => 'pending',
                        'p'       => 0,
                        't'       => 0,
                        'post_id' => 'String: ' . $string_id,
                        'lang'    => $target_lang,
                    ];
                }
            }
        }
    }

    $search_query = isset($_GET['s']) ? sanitize_text_field(wp_unslash((string) $_GET['s'])) : '';
    if ($search_query !== '') {
        $unified = array_filter($unified, function($item) use ($search_query) {
            return (stripos((string) $item['post_id'], $search_query) !== false || stripos((string) $item['lang'], $search_query) !== false);
        });
    }

    wp_send_json_success($unified);
});

add_action('wp_ajax_freedomtranslate_queue_start', function() {
    check_ajax_referer('freedomtranslate_queue_action', 'nonce');
    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Forbidden', 403);
    }

    $hash_key = isset($_POST['hash_key']) ? sanitize_text_field(wp_unslash((string) $_POST['hash_key'])) : '';
    if ($hash_key === '') {
        wp_send_json_error('Invalid hash key', 400);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    $job = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s AND status IN ('pending', 'timeout', 'paused') LIMIT 1", $hash_key));
    if (!$job) {
        wp_send_json_error('Job not found', 404);
    }

    if (!current_user_can('manage_options') && !current_user_can('edit_post', (int) $job->post_id)) {
        wp_send_json_error('Forbidden', 403);
    }

    delete_transient('freedomtranslate_pause_' . $hash_key);
    delete_transient('ft_debug_err_' . $hash_key);
    delete_option('freedomtranslate_last_panic_time');

    $wpdb->update($table, ['status' => 'pending'], ['hash_key' => $hash_key]);
    $site_lang = freedomtranslate_get_site_source_lang();

    freedomtranslate_remove_crons_by_hash($hash_key);
    wp_schedule_single_event(time(), 'freedomtranslate_async_translate', [$hash_key, $site_lang, $job->target_lang, (int) $job->post_id, uniqid('', true)]);

    spawn_cron();

    wp_send_json_success();
});

add_action('wp_ajax_freedomtranslate_queue_pause', function() {
    check_ajax_referer('freedomtranslate_queue_action', 'nonce');
    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Forbidden', 403);
    }

    $hash_key = isset($_POST['hash_key']) ? sanitize_text_field(wp_unslash((string) $_POST['hash_key'])) : '';
    if ($hash_key === '') {
        wp_send_json_error('Invalid hash key', 400);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    $job = $wpdb->get_row($wpdb->prepare("SELECT post_id FROM {$table} WHERE hash_key = %s LIMIT 1", $hash_key));
    if (!$job) {
        wp_send_json_error('Job not found', 404);
    }

    if (!current_user_can('manage_options') && !current_user_can('edit_post', (int) $job->post_id)) {
        wp_send_json_error('Forbidden', 403);
    }

    set_transient('freedomtranslate_pause_' . $hash_key, '1', 600);
    $wpdb->update($table, ['status' => 'paused'], ['hash_key' => $hash_key]);

    freedomtranslate_remove_crons_by_hash($hash_key);
    wp_send_json_success();
});

add_action('wp_ajax_freedomtranslate_queue_cancel', function() {
    check_ajax_referer('freedomtranslate_queue_action', 'nonce');
    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Forbidden', 403);
    }

    $hash_key = isset($_POST['hash_key']) ? sanitize_text_field(wp_unslash((string) $_POST['hash_key'])) : '';
    if ($hash_key === '') {
        wp_send_json_error('Invalid hash key', 400);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    $job         = $wpdb->get_row($wpdb->prepare("SELECT post_id, target_lang FROM {$table} WHERE hash_key = %s LIMIT 1", $hash_key));
    $job_post_id = $job ? (int) $job->post_id : freedomtranslate_find_scheduled_job_post_id($hash_key);

    if (!$job && $job_post_id <= 0 && !current_user_can('manage_options')) {
        wp_send_json_error('Job not found', 404);
    }

    if (!current_user_can('manage_options') && ($job_post_id <= 0 || !current_user_can('edit_post', $job_post_id))) {
        wp_send_json_error('Forbidden', 403);
    }

    freedomtranslate_cancel_remote_job($hash_key);
    delete_transient('ft_debug_err_' . $hash_key);
    delete_transient('ft_eta_' . $hash_key);
    $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE hash_key LIKE %s", $wpdb->esc_like($hash_key . '_chunk_') . '%'));
    $wpdb->delete($table, ['hash_key' => $hash_key]);

    freedomtranslate_remove_crons_by_hash($hash_key);
    if ($job_post_id > 0) {
        freedomtranslate_invalidate_post_object_cache($job_post_id, $job ? $job->target_lang : '');
    }
    wp_send_json_success();
});

add_action('wp_ajax_freedomtranslate_check_existing_translations', function() {
    check_ajax_referer('freedomtranslate_queue_action', 'nonce');
    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Forbidden', 403);
    }

    $post_id_raw = isset($_POST['post_id']) ? sanitize_text_field(wp_unslash((string) $_POST['post_id'])) : '';
    $langs       = isset($_POST['langs']) ? array_map('sanitize_text_field', wp_unslash((array) $_POST['langs'])) : [];
    $post_id     = freedomtranslate_get_clean_post_id($post_id_raw);

    if ($post_id > 0 && !current_user_can('edit_post', $post_id)) {
        wp_send_json_error('Forbidden', 403);
    }

    $existing = false;
    if ($post_id > 0 && !empty($langs)) {
        global $wpdb;
        $table = $wpdb->prefix . 'freedomtranslate_cache';

        foreach ($langs as $lang) {
            $c_hash = md5("post_{$post_id}_the_content_{$lang}") . '_the_content';
            $row    = $wpdb->get_row($wpdb->prepare("SELECT status FROM {$table} WHERE hash_key = %s AND status = 'completed'", $c_hash));
            if ($row) {
                $existing = true;
                break;
            }
        }
    }

    wp_send_json(['exists' => $existing]);
});

// ========================================================================
// 8. MANUAL TRANSLATION EDITOR (METABOX & AJAX) - VISUAL EDITOR
// ========================================================================

add_action('add_meta_boxes', function() {
    if (!freedomtranslate_user_can_access()) {
        return;
    }

    $post_types = get_post_types(['public' => true]);
    foreach ($post_types as $type) {
        add_meta_box(
            'ft_manual_translation_metabox',
            __('FreedomTranslate - Manual Editor', 'freedomtranslate-wp'),
            'freedomtranslate_manual_editor_html',
            $type,
            'normal',
            'high',
            [
                '__block_editor_compatible_meta_box' => true,
            ]
        );
    }
});

function freedomtranslate_manual_editor_html($post) {
    if (!freedomtranslate_user_can_access()) {
        return;
    }

    $enabled_langs = freedomtranslate_get_allowed_author_languages();
    $site_lang     = freedomtranslate_get_site_source_lang();
    $all_langs     = freedomtranslate_get_all_languages();
    $nonce         = wp_create_nonce('freedomtranslate_manual_editor_nonce');
    ?>
    <div id="ft_manual_editor_container" style="margin-top: 10px;">
        <p>
            <label for="ft_manual_lang" style="font-weight: bold; margin-right: 10px;"><?php esc_html_e('Select Language to Edit:', 'freedomtranslate-wp'); ?></label>
            <select id="ft_manual_lang">
                <option value=""><?php echo esc_html(strtoupper($site_lang)); ?> (<?php esc_html_e('Default Language - Use main editor', 'freedomtranslate-wp'); ?>)</option>
                <?php
                if (is_array($enabled_langs)) {
                    foreach ($enabled_langs as $lang) {
                        if ($lang === $site_lang) {
                            continue;
                        }
                        $lang_name = isset($all_langs[$lang]) ? $all_langs[$lang] : strtoupper($lang);
                        echo '<option value="' . esc_attr($lang) . '">' . esc_html($lang_name) . '</option>';
                    }
                }
                ?>
            </select>
            <span id="ft_manual_loading" style="display:none; color: #2271b1; font-weight: bold; margin-left: 10px;">
                <span class="spinner is-active" style="float:none; margin:0 5px 0 0;"></span> <?php esc_html_e('Fetching...', 'freedomtranslate-wp'); ?>
            </span>
        </p>

        <div id="ft_manual_fields" style="display:none; margin-top: 15px;">
            <div class="notice notice-warning inline" style="margin-bottom: 15px;">
                <p><strong><?php esc_html_e('Warning:', 'freedomtranslate-wp'); ?></strong> <?php esc_html_e('These edits are saved directly to the translation cache. If you trigger an automatic background translation for this language, these manual changes will be overwritten.', 'freedomtranslate-wp'); ?></p>
            </div>

            <p>
                <label for="ft_manual_title"><strong><?php esc_html_e('Translated Title:', 'freedomtranslate-wp'); ?></strong></label><br>
                <input type="text" id="ft_manual_title" style="width: 100%;" class="large-text">
            </p>

            <p>
                <label for="ft_manual_excerpt"><strong><?php esc_html_e('Translated Excerpt:', 'freedomtranslate-wp'); ?></strong></label><br>
                <textarea id="ft_manual_excerpt" style="width: 100%;" class="large-text" rows="3"></textarea>
            </p>

            <div style="margin-top: 15px;">
                <label><strong><?php esc_html_e('Translated Content:', 'freedomtranslate-wp'); ?></strong></label><br>
                <?php
                wp_editor('', 'ft_manual_content', [
                    'textarea_rows' => 12,
                    'media_buttons' => true,
                    'tinymce'       => true,
                    'quicktags'     => true,
                ]);
                ?>
            </div>

            <div style="margin-top: 15px; display: flex; align-items: center; gap: 10px;">
                <button type="button" id="ft_manual_save" class="button button-primary button-large"><?php esc_html_e('Save Manual Translation', 'freedomtranslate-wp'); ?></button>
                <span id="ft_manual_save_status" style="font-weight: bold;"></span>
            </div>
        </div>
    </div>
    <?php
    $metabox_js = "
    document.addEventListener('DOMContentLoaded', function() {
        var langSelect = document.getElementById('ft_manual_lang');
        if (!langSelect) return;

        var fieldsContainer = document.getElementById('ft_manual_fields');
        var loadingIndicator = document.getElementById('ft_manual_loading');
        var saveBtn = document.getElementById('ft_manual_save');
        var saveStatus = document.getElementById('ft_manual_save_status');

        var inputTitle = document.getElementById('ft_manual_title');
        var inputExcerpt = document.getElementById('ft_manual_excerpt');

        var postId = " . intval($post->ID) . ";
        var nonce = '" . esc_js($nonce) . "';

        function setEditorContent(content) {
            if (typeof tinymce !== 'undefined' && tinymce.get('ft_manual_content')) {
                tinymce.get('ft_manual_content').setContent(content);
            }
            var ta = document.getElementById('ft_manual_content');
            if (ta) ta.value = content;
        }

        function getEditorContent() {
            if (typeof tinymce !== 'undefined' && tinymce.get('ft_manual_content') && !tinymce.get('ft_manual_content').isHidden()) {
                return tinymce.get('ft_manual_content').getContent();
            }
            var ta = document.getElementById('ft_manual_content');
            return ta ? ta.value : '';
        }

        langSelect.addEventListener('change', function() {
            var selectedLang = this.value;
            saveStatus.textContent = '';

            if (!selectedLang) {
                fieldsContainer.style.display = 'none';
                return;
            }

            fieldsContainer.style.display = 'none';
            loadingIndicator.style.display = 'inline-block';

            var formData = new FormData();
            formData.append('action', 'freedomtranslate_get_manual_translation');
            formData.append('nonce', nonce);
            formData.append('post_id', postId);
            formData.append('lang', selectedLang);

            fetch(ajaxurl, { method: 'POST', body: formData })
                .then(function(res) { return res.json(); })
                .then(function(res) {
                    loadingIndicator.style.display = 'none';
                    if (res.success) {
                        inputTitle.value = res.data.title || '';
                        inputExcerpt.value = res.data.excerpt || '';
                        setEditorContent(res.data.content || '');
                        fieldsContainer.style.display = 'block';
                    } else {
                        alert('" . esc_js(__('Error fetching translation.', 'freedomtranslate-wp')) . "');
                    }
                })
                .catch(function() {
                    loadingIndicator.style.display = 'none';
                    alert('" . esc_js(__('Network error while fetching.', 'freedomtranslate-wp')) . "');
                });
        });

        saveBtn.addEventListener('click', function() {
            var selectedLang = langSelect.value;
            if (!selectedLang) return;

            saveBtn.disabled = true;
            saveStatus.textContent = '" . esc_js(__('Saving...', 'freedomtranslate-wp')) . "';
            saveStatus.style.color = '#2271b1';

            var currentContent = getEditorContent();

            var formData = new FormData();
            formData.append('action', 'freedomtranslate_save_manual_translation');
            formData.append('nonce', nonce);
            formData.append('post_id', postId);
            formData.append('lang', selectedLang);
            formData.append('title', inputTitle.value);
            formData.append('excerpt', inputExcerpt.value);
            formData.append('content', currentContent);

            fetch(ajaxurl, { method: 'POST', body: formData })
                .then(function(res) { return res.json(); })
                .then(function(res) {
                    saveBtn.disabled = false;
                    if (res.success) {
                        saveStatus.textContent = '" . esc_js(__('Saved successfully!', 'freedomtranslate-wp')) . "';
                        saveStatus.style.color = '#27ae60';
                        setTimeout(function() { saveStatus.textContent = ''; }, 3000);
                    } else {
                        saveStatus.textContent = '" . esc_js(__('Error saving.', 'freedomtranslate-wp')) . "';
                        saveStatus.style.color = '#d63638';
                    }
                })
                .catch(function() {
                    saveBtn.disabled = false;
                    saveStatus.textContent = '" . esc_js(__('Network error.', 'freedomtranslate-wp')) . "';
                    saveStatus.style.color = '#d63638';
                });
        });
    });";
    wp_add_inline_script('freedomtranslate-metabox', $metabox_js);
}

/**
 * Verify if the current user can manually edit a given target language for a post.
 *
 * @param string $lang Target language code.
 * @return bool
 */
function freedomtranslate_can_user_manual_edit_lang($lang) {
    if ($lang === '' || $lang === freedomtranslate_get_site_source_lang()) {
        return false;
    }
    if (current_user_can('manage_options')) {
        return freedomtranslate_is_language_enabled($lang);
    }
    return in_array($lang, freedomtranslate_get_allowed_author_languages(), true);
}

add_action('wp_ajax_freedomtranslate_get_manual_translation', function() {
    check_ajax_referer('freedomtranslate_manual_editor_nonce', 'nonce');

    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Permission denied', 403);
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        wp_send_json_error('Permission denied', 403);
    }

    $lang = isset($_POST['lang']) ? sanitize_text_field(wp_unslash((string) $_POST['lang'])) : '';
    if (!freedomtranslate_can_user_manual_edit_lang($lang)) {
        wp_send_json_error('Invalid or unauthorized language', 403);
    }

    $t_hash = md5("post_{$post_id}_the_title_{$lang}") . '_the_title';
    $c_hash = md5("post_{$post_id}_the_content_{$lang}") . '_the_content';
    $e_hash = md5("post_{$post_id}_the_excerpt_{$lang}") . '_the_excerpt';

    $title   = freedomtranslate_get_cache($t_hash);
    $content = freedomtranslate_get_cache($c_hash);
    $excerpt = freedomtranslate_get_cache($e_hash);

    wp_send_json_success([
        'title'   => $title !== false ? $title : '',
        'content' => $content !== false ? $content : '',
        'excerpt' => $excerpt !== false ? $excerpt : '',
    ]);
});

add_action('wp_ajax_freedomtranslate_save_manual_translation', function() {
    check_ajax_referer('freedomtranslate_manual_editor_nonce', 'nonce');

    if (!freedomtranslate_user_can_access()) {
        wp_send_json_error('Permission denied', 403);
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        wp_send_json_error('Permission denied', 403);
    }

    $lang = isset($_POST['lang']) ? sanitize_text_field(wp_unslash((string) $_POST['lang'])) : '';
    if (!freedomtranslate_can_user_manual_edit_lang($lang)) {
        wp_send_json_error('Invalid or unauthorized language', 403);
    }

    $title       = isset($_POST['title']) ? freedomtranslate_sanitize_translated_output(wp_unslash((string) $_POST['title']), true) : '';
    $excerpt     = isset($_POST['excerpt']) ? sanitize_textarea_field(wp_unslash((string) $_POST['excerpt'])) : '';
    $content_raw = isset($_POST['content']) ? wp_unslash((string) $_POST['content']) : '';
    $content     = current_user_can('unfiltered_html') ? $content_raw : wp_kses_post($content_raw);

    $t_hash = md5("post_{$post_id}_the_title_{$lang}") . '_the_title';
    $c_hash = md5("post_{$post_id}_the_content_{$lang}") . '_the_content';
    $e_hash = md5("post_{$post_id}_the_excerpt_{$lang}") . '_the_excerpt';

    $ttl_days    = freedomtranslate_get_ttl_days($post_id);
    $ttl_seconds = $ttl_days > 0 ? (DAY_IN_SECONDS * $ttl_days) : 0;

    global $wpdb;
    $table = $wpdb->prefix . 'freedomtranslate_cache';

    if (trim($title) === '') {
        $wpdb->delete($table, ['hash_key' => $t_hash], ['%s']);
    } else {
        freedomtranslate_set_cache($t_hash, $title, $post_id, $lang, $ttl_seconds, 'completed');
    }

    if (trim($content) === '') {
        $wpdb->delete($table, ['hash_key' => $c_hash], ['%s']);
    } else {
        freedomtranslate_set_cache($c_hash, $content, $post_id, $lang, $ttl_seconds, 'completed');
    }

    if (trim($excerpt) === '') {
        $wpdb->delete($table, ['hash_key' => $e_hash], ['%s']);
    } else {
        freedomtranslate_set_cache($e_hash, $excerpt, $post_id, $lang, $ttl_seconds, 'completed');
    }

    freedomtranslate_invalidate_post_object_cache($post_id, $lang);

    wp_send_json_success();
});

// ========================================================================
// 9. POST OPTIONS METABOX (ALLOWED LANGUAGES & CREDITS STATUS)
// ========================================================================

add_action('add_meta_boxes', function() {
    $post_types = get_post_types(['public' => true]);
    foreach ($post_types as $type) {
        add_meta_box(
            'ft_exclude_metabox',
            __('FreedomTranslate Options', 'freedomtranslate-wp'),
            'freedomtranslate_exclude_metabox_html',
            $type,
            'side',
            'default',
            [
                '__block_editor_compatible_meta_box' => true,
            ]
        );
    }
});

function freedomtranslate_exclude_metabox_html($post) {
    $exclude_val   = get_post_meta($post->ID, '_freedomtranslate_exclude', true);
    $inject_val    = get_post_meta($post->ID, '_freedomtranslate_inject_selector', true);
    $saved_targets = get_post_meta($post->ID, '_freedomtranslate_target_langs', true);
    $allowed_langs = freedomtranslate_get_allowed_author_languages();
    $all_langs     = freedomtranslate_get_all_languages();
    $credits       = freedomtranslate_get_user_credits_info(get_current_user_id());

    wp_nonce_field('ft_meta_save', 'ft_meta_nonce');
    ?>
    <p>
        <label>
            <input type="checkbox" name="ft_exclude_post" value="1" <?php checked($exclude_val, '1'); ?>>
            <strong><?php esc_html_e('Exclude from translation', 'freedomtranslate-wp'); ?></strong>
        </label>
    </p>
    <p class="description"><?php esc_html_e('If active, the plugin will not show the translations.', 'freedomtranslate-wp'); ?></p>
    <hr>
    <p>
        <label>
            <input type="checkbox" name="ft_inject_selector" value="1" <?php checked($inject_val, '1'); ?>>
            <strong><?php esc_html_e('Show language selector', 'freedomtranslate-wp'); ?></strong>
        </label>
    </p>
    <hr>
    <p style="margin-bottom:6px;"><strong><?php esc_html_e('Target Languages (Auto-Translate)', 'freedomtranslate-wp'); ?></strong></p>
    <input type="hidden" name="ft_target_langs_present" value="1">
    <?php if (!freedomtranslate_user_can_access()): ?>
        <p class="description"><?php esc_html_e('Your current role is not enabled for automatic translations.', 'freedomtranslate-wp'); ?></p>
    <?php elseif (empty($allowed_langs)): ?>
        <p class="description"><?php esc_html_e('No languages enabled by the administrator.', 'freedomtranslate-wp'); ?></p>
    <?php else: ?>
        <div style="max-height:140px; overflow-y:auto; border:1px solid #ddd; padding:6px; background:#fafafa;">
            <?php foreach ($allowed_langs as $code):
                $checked = is_array($saved_targets) ? in_array($code, $saved_targets, true) : true;
                $label   = isset($all_langs[$code]) ? $all_langs[$code] : strtoupper($code);
            ?>
                <label style="display:block; margin-bottom:3px;">
                    <input type="checkbox" name="ft_target_langs[]" value="<?php echo esc_attr($code); ?>" <?php checked($checked, true); ?>>
                    <strong><?php echo esc_html(strtoupper($code)); ?></strong> - <?php echo esc_html($label); ?>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="description" style="margin-top:6px;">
            <?php
            if (!$credits['enabled'] || $credits['limit'] <= -1.0) {
                esc_html_e('Your Credits: Unlimited (1 credit = 1 language)', 'freedomtranslate-wp');
            } else {
                printf(
                    esc_html__('Your Credits: %1$s / %2$s remaining (%3$s)', 'freedomtranslate-wp'),
                    esc_html(freedomtranslate_format_credits($credits['remaining'])),
                    esc_html(freedomtranslate_format_credits($credits['limit'])),
                    $credits['period'] === 'daily' ? esc_html__('Daily', 'freedomtranslate-wp') : esc_html__('Monthly', 'freedomtranslate-wp')
                );
            }
            ?>
        </p>
    <?php endif; ?>
    <?php
}
