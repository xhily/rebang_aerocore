<?php
/**
 * AeroCore component: Hotboard.
 *
 * @version 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Keep the API loader in the child theme entry as documented in INSTALL.txt.
require_once __DIR__ . '/api.php';

return array(
    'id' => 'hotboard',
    'name' => '全网热榜',
    'render_file' => 'render.php',
    'version' => '1.1.0',
    'author' => 'Jarvis',
    'description' => '异步加载微博、百度、抖音、地震速报和历史上的今天，支持缓存与管理员强制刷新。',
    'default_data' => array(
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
    ),
    'form_schema' => array(
        array('key' => 'title', 'type' => 'text', 'label' => '组件标题'),
        array(
            'key' => 'default_platform',
            'type' => 'select',
            'label' => '默认标签',
            'options' => array(
                array('label' => '微博', 'value' => 'weibo'),
                array('label' => '百度', 'value' => 'baidu'),
                array('label' => '抖音', 'value' => 'douyin'),
                array('label' => '地震', 'value' => 'earthquake'),
                array('label' => '历史', 'value' => 'history'),
            ),
        ),
        array('key' => 'enable_weibo', 'type' => 'switch', 'label' => '启用微博'),
        array('key' => 'enable_baidu', 'type' => 'switch', 'label' => '启用百度'),
        array('key' => 'enable_douyin', 'type' => 'switch', 'label' => '启用抖音'),
        array('key' => 'enable_earthquake', 'type' => 'switch', 'label' => '启用地震速报'),
        array('key' => 'enable_history', 'type' => 'switch', 'label' => '启用历史上的今天'),
        array(
            'key' => 'item_count',
            'type' => 'number',
            'label' => '每榜显示数量',
            'min' => 5,
            'max' => 20,
            'step' => 1,
        ),
        array(
            'key' => 'cache_minutes',
            'type' => 'number',
            'label' => '缓存时间（分钟）',
            'min' => 5,
            'max' => 60,
            'step' => 5,
        ),
        array('key' => 'show_hot_value', 'type' => 'switch', 'label' => '显示普通榜单热度'),
        array('key' => 'show_update_time', 'type' => 'switch', 'label' => '显示榜单更新时间'),
        array('key' => 'show_refresh_button', 'type' => 'switch', 'label' => '显示刷新按钮'),
        array('key' => 'allow_admin_force_refresh', 'type' => 'switch', 'label' => '允许管理员强制刷新'),
        array('key' => 'show_earthquake_time', 'type' => 'switch', 'label' => '地震显示发生时间'),
        array('key' => 'show_earthquake_depth', 'type' => 'switch', 'label' => '地震显示震源深度'),
        array('key' => 'open_new_window', 'type' => 'switch', 'label' => '链接新窗口打开'),
        array('key' => 'error_text', 'type' => 'text', 'label' => '加载失败提示'),
    ),
);
