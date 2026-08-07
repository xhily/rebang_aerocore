<?php
/**
 * AeroCore Hotboard component renderer.
 *
 * Available variables: $component_id, $component_data.
 *
 * @version 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$defaults = array(
    'title' => '全网热榜',
    'default_platform' => 'weibo',
    'enable_weibo' => true,
    'enable_baidu' => true,
    'enable_douyin' => true,
    'enable_earthquake' => true,
    'enable_history' => true,
    'item_count' => 10,
    'cache_minutes' => 10,
    'show_hot_value' => true,
    'show_update_time' => true,
    'show_refresh_button' => true,
    'allow_admin_force_refresh' => true,
    'show_earthquake_time' => true,
    'show_earthquake_depth' => true,
    'open_new_window' => true,
    'error_text' => '榜单暂时加载失败，请稍后重试',
);
$data = wp_parse_args(is_array($component_data) ? $component_data : array(), $defaults);
$to_bool = function ($value) {
    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
};

$platform_labels = array(
    'weibo' => '微博',
    'baidu' => '百度',
    'douyin' => '抖音',
    'earthquake' => '地震',
    'history' => '历史',
);
$enabled_platforms = array();
foreach ($platform_labels as $platform => $label) {
    if ($to_bool($data['enable_' . $platform])) {
        $enabled_platforms[$platform] = $label;
    }
}
if (!$enabled_platforms) {
    $enabled_platforms['weibo'] = $platform_labels['weibo'];
}

$default_platform = sanitize_key($data['default_platform']);
if (!isset($enabled_platforms[$default_platform])) {
    reset($enabled_platforms);
    $default_platform = (string) key($enabled_platforms);
}

$item_count = max(5, min(20, absint($data['item_count'])));
$cache_minutes = max(5, min(60, absint($data['cache_minutes'])));
$is_admin_refresh = $to_bool($data['allow_admin_force_refresh'])
    && is_user_logged_in()
    && current_user_can('manage_options');
if (!isset($GLOBALS['aerocore_hotboard_instance_counter'])) {
    $GLOBALS['aerocore_hotboard_instance_counter'] = 0;
}
$GLOBALS['aerocore_hotboard_instance_counter']++;
$instance_id = 'aerocore-hotboard-' . sanitize_html_class((string) $component_id)
    . '-' . absint($GLOBALS['aerocore_hotboard_instance_counter']);
?>
<section
    id="<?php echo esc_attr($instance_id); ?>"
    class="aerocore-hotboard"
    data-endpoint="<?php echo esc_url(rest_url('aerocore-hotboard/v1/list')); ?>"
    data-refresh-endpoint="<?php echo esc_url(rest_url('aerocore-hotboard/v1/refresh')); ?>"
    data-rest-nonce="<?php echo $is_admin_refresh ? esc_attr(wp_create_nonce('wp_rest')) : ''; ?>"
    data-admin-refresh="<?php echo $is_admin_refresh ? '1' : '0'; ?>"
    data-default-platform="<?php echo esc_attr($default_platform); ?>"
    data-count="<?php echo esc_attr((string) $item_count); ?>"
    data-cache-minutes="<?php echo esc_attr((string) $cache_minutes); ?>"
    data-show-hot-value="<?php echo $to_bool($data['show_hot_value']) ? '1' : '0'; ?>"
    data-show-update-time="<?php echo $to_bool($data['show_update_time']) ? '1' : '0'; ?>"
    data-show-earthquake-time="<?php echo $to_bool($data['show_earthquake_time']) ? '1' : '0'; ?>"
    data-show-earthquake-depth="<?php echo $to_bool($data['show_earthquake_depth']) ? '1' : '0'; ?>"
    data-open-new-window="<?php echo $to_bool($data['open_new_window']) ? '1' : '0'; ?>"
    data-error-text="<?php echo esc_attr($data['error_text']); ?>"
    aria-busy="true"
>
    <header class="aerocore-hotboard__header">
        <div class="aerocore-hotboard__heading">
            <span class="aerocore-hotboard__mark" aria-hidden="true"></span>
            <h2 class="aerocore-hotboard__title"><?php echo esc_html($data['title']); ?></h2>
        </div>
        <div class="aerocore-hotboard__actions">
            <span class="aerocore-hotboard__updated" aria-live="polite"></span>
            <?php if ($to_bool($data['show_refresh_button'])) : ?>
                <button
                    class="aerocore-hotboard__refresh"
                    type="button"
                    title="<?php echo $is_admin_refresh ? '强制获取当前标签的最新数据' : '重新读取当前标签'; ?>"
                    aria-label="<?php echo $is_admin_refresh ? '强制刷新当前榜单' : '刷新当前榜单'; ?>"
                >
                    <span class="aerocore-hotboard__refresh-icon" aria-hidden="true">↻</span>
                    <span class="aerocore-hotboard__refresh-text"><?php echo $is_admin_refresh ? '强刷' : '刷新'; ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="aerocore-hotboard__tabs-wrap">
        <div class="aerocore-hotboard__tabs" role="tablist" aria-label="榜单类型">
            <?php foreach ($enabled_platforms as $platform => $label) : ?>
                <?php $is_active = $platform === $default_platform; ?>
                <button
                    class="aerocore-hotboard__tab<?php echo $is_active ? ' is-active' : ''; ?>"
                    type="button"
                    role="tab"
                    data-platform="<?php echo esc_attr($platform); ?>"
                    aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
                    tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
                ><?php echo esc_html($label); ?></button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="aerocore-hotboard__panel" role="tabpanel" aria-live="polite">
        <div class="aerocore-hotboard__skeleton" aria-hidden="true">
            <?php for ($i = 0; $i < min($item_count, 8); $i++) : ?>
                <span class="aerocore-hotboard__skeleton-row"></span>
            <?php endfor; ?>
        </div>
        <ol class="aerocore-hotboard__list" hidden></ol>
        <div class="aerocore-hotboard__message" hidden>
            <span class="aerocore-hotboard__message-text"></span>
            <button class="aerocore-hotboard__retry" type="button">重新加载</button>
        </div>
    </div>

    <noscript>
        <p class="aerocore-hotboard__noscript">请启用 JavaScript 查看实时榜单。</p>
    </noscript>
</section>
