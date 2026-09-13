(function () {
	'use strict';

	/**
	 * クリップボードのpasteイベントから画像ファイルを取り出す。
	 * 画像以外(テキストや通常のコピー&ペースト)の場合はnullを返し、
	 * 呼び出し元は既定の貼り付け動作をそのまま通す。
	 */
	function extractImageFile(clipboardData) {
		if (!clipboardData || !clipboardData.items) {
			return null;
		}
		for (var i = 0; i < clipboardData.items.length; i++) {
			var item = clipboardData.items[i];
			if (item.type && item.type.indexOf('image/') === 0) {
				return item.getAsFile();
			}
		}
		return null;
	}

	function getPostId() {
		var idInput = document.querySelector('#post_ID');
		return idInput ? idInput.value : 0;
	}

	/**
	 * 画像ファイルをメディアライブラリへアップロードし、成功したら
	 * insertCallback(html)を呼ぶ。呼び出し元(TinyMCE/テキストエリア)ごとに
	 * 挿入方法が異なるため、挿入処理自体は呼び出し元に委ねる。
	 */
	function uploadAndInsert(file, insertCallback) {
		var ext = (file.type && file.type.split('/')[1]) || 'png';
		var filename = 'screenshot-' + Date.now() + '.' + ext;

		var formData = new FormData();
		formData.append('action', 'kcfgep_upload');
		formData.append('nonce', window.kcfgepData.nonce);
		formData.append('post_id', getPostId());
		formData.append('file', file, filename);

		fetch(window.kcfgepData.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		}).then(function (res) {
			return res.json();
		}).then(function (res) {
			if (!res.success) {
				window.alert('画像のアップロードに失敗しました: ' + (res.data && res.data.message ? res.data.message : '不明なエラー'));
				return;
			}
			var d = res.data;
			var html = '<img src="' + d.url + '" class="wp-image-' + d.id + ' size-full" width="' + d.width + '" height="' + d.height + '" alt="" />';
			insertCallback(html);
		}).catch(function (err) {
			window.alert('画像のアップロード中にエラーが発生しました: ' + String(err));
		});
	}

	/**
	 * クラシックエディター(TinyMCE)の本文エリアへの貼り付けに対応する。
	 * tinymce.on('AddEditor')は、後から追加されるエディターインスタンス
	 * (例: 抜粋欄など他のwp_editor()呼び出し)にも同じ挙動を適用する。
	 */
	function bindTinyMCE() {
		if (typeof window.tinymce === 'undefined') {
			return;
		}
		window.tinymce.on('AddEditor', function (e) {
			e.editor.on('paste', function (event) {
				var clipboardData = event.clipboardData || (event.originalEvent && event.originalEvent.clipboardData);
				var file = extractImageFile(clipboardData);
				if (!file) {
					return; // 画像以外は既定の貼り付け動作に任せる
				}
				event.preventDefault();
				uploadAndInsert(file, function (html) {
					e.editor.insertContent(html);
				});
			});
		});
	}

	/**
	 * テキストモード(HTML編集用textarea、id="content")への貼り付けにも
	 * 一応対応する。カーソル位置にHTMLタグをそのまま挿入する。
	 */
	function bindPlainTextarea() {
		var textarea = document.querySelector('#content');
		if (!textarea) {
			return;
		}
		textarea.addEventListener('paste', function (event) {
			var file = extractImageFile(event.clipboardData);
			if (!file) {
				return;
			}
			event.preventDefault();
			uploadAndInsert(file, function (html) {
				var start = textarea.selectionStart;
				var end = textarea.selectionEnd;
				textarea.value = textarea.value.substring(0, start) + html + textarea.value.substring(end);
				textarea.selectionStart = textarea.selectionEnd = start + html.length;
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		bindTinyMCE();
		bindPlainTextarea();
	});
})();
