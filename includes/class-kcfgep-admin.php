<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KCFGEP_Admin {

	const NONCE_ACTION = 'kcfgep_paste_upload';

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_kcfgep_upload', array( $this, 'ajax_upload' ) );
	}

	/**
	 * 投稿編集画面(新規作成・編集)でのみスクリプトを読み込む。
	 */
	public function enqueue( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		wp_enqueue_script( 'kcfgep-editor', KCFGEP_PLUGIN_URL . 'assets/js/kcfgep-editor.js', array(), KCFGEP_VERSION, true );
		wp_localize_script( 'kcfgep-editor', 'kcfgepData', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
		) );
	}

	/**
	 * クリップボードから貼り付けられた画像データを、通常のメディア
	 * アップロードと同じ経路(media_handle_sideload)でメディアライブラリへ
	 * 登録する。この経路を通すことで、kcfg-imagesの自動AVIF生成フック
	 * (wp_generate_attachment_metadata)もそのまま効く。
	 */
	public function ajax_upload() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => '権限がありません。' ) );
		}

		if ( empty( $_FILES['file'] ) ) {
			wp_send_json_error( array( 'message' => 'ファイルが送信されていません。' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		// 標準のメディアアップロード(async-upload.php)と同じく、編集できない記事には添付しない。
		if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => '権限がありません。' ) );
		}

		$attachment_id = media_handle_sideload( $_FILES['file'], $post_id );
		if ( is_wp_error( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ) );
		}

		$src = wp_get_attachment_image_src( $attachment_id, 'full' );
		wp_send_json_success( array(
			'id'     => $attachment_id,
			'url'    => $src ? $src[0] : wp_get_attachment_url( $attachment_id ),
			'width'  => $src ? $src[1] : 0,
			'height' => $src ? $src[2] : 0,
		) );
	}
}
