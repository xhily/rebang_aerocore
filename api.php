<?php
/**
 * REST endpoint and cache layer for the AeroCore Hotboard component.
 *
 * @version 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (defined('AEROCORE_HOTBOARD_API_LOADED')) {
    return;
}
define('AEROCORE_HOTBOARD_API_LOADED', true);

if (!defined('AEROCORE_HOTBOARD_VERSION')) {
    define('AEROCORE_HOTBOARD_VERSION', '1.1.0');
}
if (!defined('AEROCORE_HOTBOARD_CACHE_MINUTES')) {
    define('AEROCORE_HOTBOARD_CACHE_MINUTES', 10);
}
if (!defined('AEROCORE_HOTBOARD_STALE_TTL')) {
    define('AEROCORE_HOTBOARD_STALE_TTL', DAY_IN_SECONDS);
}
if (!defined('AEROCORE_HOTBOARD_FORCE_COOLDOWN')) {
    define('AEROCORE_HOTBOARD_FORCE_COOLDOWN', 20);
}

function aerocore_hotboard_platforms()
{
    return array('weibo', 'baidu', 'douyin', 'earthquake', 'history');
}

function aerocore_hotboard_cache_key($platform, $kind = 'fresh')
{
    return 'aero_hotboard_' . sanitize_key($platform) . '_' . sanitize_key($kind) . '_v2';
}

function aerocore_hotboard_sanitize_platform($value)
{
    $platform = sanitize_key((string) $value);
    return in_array($platform, aerocore_hotboard_platforms(), true) ? $platform : '';
}

function aerocore_hotboard_sanitize_count($value)
{
    $count = absint($value);
    return max(5, min(20, $count ?: 10));
}

function aerocore_hotboard_sanitize_cache_minutes($value)
{
    $minutes = absint($value);
    return max(5, min(60, $minutes ?: AEROCORE_HOTBOARD_CACHE_MINUTES));
}

function aerocore_hotboard_is_valid_url($url, $platform)
{
    if (!is_string($url) || $url === '') {
        return false;
    }

    $allowed_hosts = array(
        'weibo' => array('s.weibo.com', 'weibo.com', 'www.weibo.com'),
        'baidu' => array('www.baidu.com', 'baidu.com'),
        'douyin' => array('www.douyin.com', 'douyin.com'),
        'earthquake' => array('www.cenc.ac.cn', 'cenc.ac.cn'),
    );
    $parts = wp_parse_url($url);
    $host = is_array($parts) && isset($parts['host']) ? strtolower($parts['host']) : '';

    return is_array($parts)
        && isset($parts['scheme'])
        && $parts['scheme'] === 'https'
        && isset($allowed_hosts[$platform])
        && in_array($host, $allowed_hosts[$platform], true);
}

function aerocore_hotboard_normalize_earthquake_extra($extra)
{
    $extra = is_array($extra) ? $extra : array();
    return array(
        'depth' => isset($extra['depth']) ? absint($extra['depth']) : 0,
        'is_major' => !empty($extra['is_major']),
        'is_significant' => !empty($extra['is_significant']),
        'latitude' => isset($extra['latitude']) ? (float) $extra['latitude'] : null,
        'location' => isset($extra['location']) ? sanitize_text_field($extra['location']) : '',
        'longitude' => isset($extra['longitude']) ? (float) $extra['longitude'] : null,
        'magnitude' => isset($extra['magnitude']) ? (float) $extra['magnitude'] : 0,
        'time' => isset($extra['time']) ? sanitize_text_field($extra['time']) : '',
    );
}

function aerocore_hotboard_normalize_payload($payload, $platform)
{
    if (!is_array($payload) || !isset($payload['list']) || !is_array($payload['list'])) {
        return new WP_Error('invalid_hotboard_payload', '热榜接口返回的数据结构无效。');
    }

    $items = array();
    foreach (array_slice($payload['list'], 0, 50) as $position => $item) {
        if (!is_array($item)) {
            continue;
        }

        $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
        if ($title === '') {
            continue;
        }

        $url = isset($item['url']) ? esc_url_raw($item['url'], array('https')) : '';
        if ($platform === 'history') {
            $url = '';
        } elseif (!aerocore_hotboard_is_valid_url($url, $platform)) {
            continue;
        }

        $rank = isset($item['index']) ? absint($item['index']) : $position + 1;
        $normalized = array(
            'index' => $rank > 0 ? $rank : $position + 1,
            'title' => $title,
            'url' => $url,
            'hot_value' => isset($item['hot_value'])
                ? preg_replace('/[^0-9.]/', '', (string) $item['hot_value'])
                : '',
            'kind' => $platform,
            'extra' => array(),
        );

        if ($platform === 'earthquake') {
            $normalized['extra'] = aerocore_hotboard_normalize_earthquake_extra(
                isset($item['extra']) ? $item['extra'] : array()
            );
            if ($normalized['extra']['magnitude'] <= 0) {
                $normalized['extra']['magnitude'] = (float) $normalized['hot_value'];
            }
        } elseif ($platform === 'history') {
            $year = isset($item['extra']['year']) ? (string) $item['extra']['year'] : '';
            $normalized['extra'] = array(
                'year' => preg_replace('/[^0-9\-]/', '', $year),
            );
        }

        $items[] = $normalized;
    }

    if (!$items) {
        return new WP_Error('empty_hotboard', '热榜接口没有返回可展示的数据。');
    }

    return array(
        'type' => $platform,
        'update_time' => isset($payload['update_time']) ? sanitize_text_field($payload['update_time']) : '',
        'fetched_at' => time(),
        'items' => $items,
    );
}

function aerocore_hotboard_fetch_remote($platform)
{
    $platform = aerocore_hotboard_sanitize_platform($platform);
    if ($platform === '') {
        return new WP_Error('invalid_platform', '不支持的榜单类型。');
    }

    $url = add_query_arg(
        array('type' => $platform),
        'https://uapis.cn/api/v1/misc/hotboard'
    );
    $response = wp_safe_remote_get(
        $url,
        array(
            'timeout' => 3,
            'redirection' => 2,
            'user-agent' => 'AeroCore-Hotboard/' . AEROCORE_HOTBOARD_VERSION . '; ' . home_url('/'),
            'headers' => array('Accept' => 'application/json'),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = wp_remote_retrieve_response_code($response);
    if ($status !== 200) {
        return new WP_Error('hotboard_upstream_status', '榜单上游暂时不可用。', array('status' => $status));
    }

    $body = wp_remote_retrieve_body($response);
    if ($body === '' || strlen($body) > 2 * MB_IN_BYTES) {
        return new WP_Error('hotboard_invalid_body', '榜单上游返回内容无效。');
    }

    $payload = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return new WP_Error('hotboard_invalid_json', '榜单上游返回的 JSON 无效。');
    }

    return aerocore_hotboard_normalize_payload($payload, $platform);
}

function aerocore_hotboard_store_data($platform, $data, $cache_minutes)
{
    set_transient(
        aerocore_hotboard_cache_key($platform, 'fresh'),
        $data,
        $cache_minutes * MINUTE_IN_SECONDS
    );
    set_transient(
        aerocore_hotboard_cache_key($platform, 'stale'),
        $data,
        AEROCORE_HOTBOARD_STALE_TTL
    );
}

function aerocore_hotboard_refresh_one($platform, $cache_minutes = AEROCORE_HOTBOARD_CACHE_MINUTES)
{
    $platform = aerocore_hotboard_sanitize_platform($platform);
    if ($platform === '') {
        return new WP_Error('invalid_platform', '不支持的榜单类型。');
    }

    $cache_minutes = aerocore_hotboard_sanitize_cache_minutes($cache_minutes);
    $lock_key = aerocore_hotboard_cache_key($platform, 'lock');
    delete_transient(aerocore_hotboard_cache_key($platform, 'scheduled'));

    if (get_transient($lock_key)) {
        return new WP_Error('hotboard_refreshing', '榜单正在更新，请稍后重试。');
    }

    set_transient($lock_key, 1, 30);
    $remote = aerocore_hotboard_fetch_remote($platform);
    delete_transient($lock_key);

    if (!is_wp_error($remote)) {
        aerocore_hotboard_store_data($platform, $remote, $cache_minutes);
    }

    return $remote;
}
add_action('aerocore_hotboard_refresh_one_event', 'aerocore_hotboard_refresh_one', 10, 2);

function aerocore_hotboard_schedule_background_refresh($platform, $cache_minutes)
{
    $scheduled_key = aerocore_hotboard_cache_key($platform, 'scheduled');
    if (get_transient($scheduled_key)) {
        return;
    }

    set_transient($scheduled_key, 1, 30);
    wp_schedule_single_event(
        time(),
        'aerocore_hotboard_refresh_one_event',
        array($platform, $cache_minutes)
    );
}

function aerocore_hotboard_get_data($platform, $cache_minutes = AEROCORE_HOTBOARD_CACHE_MINUTES)
{
    $platform = aerocore_hotboard_sanitize_platform($platform);
    if ($platform === '') {
        return new WP_Error('invalid_platform', '不支持的榜单类型。');
    }

    $cache_minutes = aerocore_hotboard_sanitize_cache_minutes($cache_minutes);
    $fresh = get_transient(aerocore_hotboard_cache_key($platform, 'fresh'));
    if (is_array($fresh) && !empty($fresh['items'])) {
        $fresh['cache_status'] = 'hit';
        return $fresh;
    }

    $stale = get_transient(aerocore_hotboard_cache_key($platform, 'stale'));
    if (is_array($stale) && !empty($stale['items'])) {
        aerocore_hotboard_schedule_background_refresh($platform, $cache_minutes);
        $stale['cache_status'] = 'stale';
        return $stale;
    }

    $remote = aerocore_hotboard_refresh_one($platform, $cache_minutes);
    if (is_wp_error($remote)) {
        return $remote;
    }

    $remote['cache_status'] = 'miss';
    return $remote;
}

function aerocore_hotboard_prepare_response($data, $count, $cache_control)
{
    $data['items'] = array_slice($data['items'], 0, $count);
    $response = rest_ensure_response($data);
    $response->header('Cache-Control', $cache_control);
    $response->header('X-Content-Type-Options', 'nosniff');
    return $response;
}

function aerocore_hotboard_rest_permissions()
{
    return true;
}

function aerocore_hotboard_rest_response(WP_REST_Request $request)
{
    $platform = aerocore_hotboard_sanitize_platform($request->get_param('type'));
    if ($platform === '') {
        return new WP_Error('invalid_platform', '不支持的榜单类型。', array('status' => 400));
    }

    $count = aerocore_hotboard_sanitize_count($request->get_param('count'));
    $cache_minutes = aerocore_hotboard_sanitize_cache_minutes($request->get_param('cache_minutes'));
    $data = aerocore_hotboard_get_data($platform, $cache_minutes);

    if (is_wp_error($data)) {
        return new WP_Error('hotboard_unavailable', '榜单暂时不可用，请稍后重试。', array('status' => 503));
    }

    return aerocore_hotboard_prepare_response(
        $data,
        $count,
        'public, max-age=60, stale-while-revalidate=300'
    );
}

function aerocore_hotboard_force_refresh_permissions(WP_REST_Request $request)
{
    $nonce = $request->get_header('X-WP-Nonce');
    if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest')) {
        return new WP_Error('invalid_nonce', '刷新凭证无效，请重新登录。', array('status' => 403));
    }
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        return new WP_Error('forbidden', '只有管理员可以强制刷新。', array('status' => 403));
    }
    return true;
}

function aerocore_hotboard_force_refresh_response(WP_REST_Request $request)
{
    $platform = aerocore_hotboard_sanitize_platform($request->get_param('type'));
    if ($platform === '') {
        return new WP_Error('invalid_platform', '不支持的榜单类型。', array('status' => 400));
    }

    $user_id = get_current_user_id();
    $cooldown_key = aerocore_hotboard_cache_key($platform, 'force_' . $user_id);
    $remaining_until = get_transient($cooldown_key);
    if ($remaining_until) {
        return new WP_Error(
            'refresh_too_frequent',
            '强制刷新过于频繁，请稍后再试。',
            array('status' => 429, 'retry_after' => max(1, absint($remaining_until) - time()))
        );
    }

    set_transient($cooldown_key, time() + AEROCORE_HOTBOARD_FORCE_COOLDOWN, AEROCORE_HOTBOARD_FORCE_COOLDOWN);
    delete_transient(aerocore_hotboard_cache_key($platform, 'fresh'));
    $cache_minutes = aerocore_hotboard_sanitize_cache_minutes($request->get_param('cache_minutes'));
    $data = aerocore_hotboard_refresh_one($platform, $cache_minutes);

    if (is_wp_error($data)) {
        return new WP_Error('hotboard_refresh_failed', '强制刷新失败，请稍后重试。', array('status' => 503));
    }

    $data['cache_status'] = 'forced';
    return aerocore_hotboard_prepare_response(
        $data,
        aerocore_hotboard_sanitize_count($request->get_param('count')),
        'private, no-store, max-age=0'
    );
}

function aerocore_hotboard_register_rest_routes()
{
    $common_args = array(
        'type' => array(
            'required' => true,
            'sanitize_callback' => 'sanitize_key',
            'validate_callback' => function ($value) {
                return in_array($value, aerocore_hotboard_platforms(), true);
            },
        ),
        'count' => array(
            'default' => 10,
            'sanitize_callback' => 'absint',
        ),
        'cache_minutes' => array(
            'default' => AEROCORE_HOTBOARD_CACHE_MINUTES,
            'sanitize_callback' => 'absint',
        ),
    );

    register_rest_route(
        'aerocore-hotboard/v1',
        '/list',
        array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => 'aerocore_hotboard_rest_response',
            'permission_callback' => 'aerocore_hotboard_rest_permissions',
            'args' => $common_args,
        )
    );
    register_rest_route(
        'aerocore-hotboard/v1',
        '/refresh',
        array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => 'aerocore_hotboard_force_refresh_response',
            'permission_callback' => 'aerocore_hotboard_force_refresh_permissions',
            'args' => $common_args,
        )
    );
}
add_action('rest_api_init', 'aerocore_hotboard_register_rest_routes');

function aerocore_hotboard_cron_refresh()
{
    foreach (aerocore_hotboard_platforms() as $platform) {
        aerocore_hotboard_refresh_one($platform, AEROCORE_HOTBOARD_CACHE_MINUTES);
    }

    if (!wp_next_scheduled('aerocore_hotboard_refresh_event')) {
        wp_schedule_single_event(time() + HOUR_IN_SECONDS, 'aerocore_hotboard_refresh_event');
    }
}
add_action('aerocore_hotboard_refresh_event', 'aerocore_hotboard_cron_refresh');

function aerocore_hotboard_schedule_refresh()
{
    if (!wp_next_scheduled('aerocore_hotboard_refresh_event')) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'aerocore_hotboard_refresh_event');
    }
}
add_action('init', 'aerocore_hotboard_schedule_refresh');
