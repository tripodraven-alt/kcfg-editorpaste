<?php
/**
 * Plugin Name: 花鳥風月 エディタ画像貼り付け
 * Description: 投稿編集画面(クラシックエディター/TinyMCE)で、クリップボードの画像(スクリーンショット等)をCtrl+Vで直接貼り付けると、メディアライブラリへ自動アップロードし本文中に挿入する。ブロックエディターは標準でクリップボード貼り付けに対応しているため対象外。
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: matsunoyuki.net
 * License: GPL v2 or later
 * Text Domain: kcfg-editorpaste
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KCFGEP_VERSION', '1.0.0' );
define( 'KCFGEP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'KCFGEP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

if ( is_admin() ) {
	require_once KCFGEP_PLUGIN_DIR . 'includes/class-kcfgep-admin.php';
	new KCFGEP_Admin();
}
