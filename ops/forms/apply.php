<?php
/**
 * お問い合わせフォーム（Contact Form 7）の設定を反映する。
 *
 *   wp eval-file ops/forms/apply.php          変更される項目を表示するだけ
 *   wp eval-file ops/forms/apply.php apply    控えを取ってから反映する
 *   wp eval-file ops/forms/apply.php restore <控えのファイル>
 *
 * CF7 の保存処理を通さず、変える項目だけを書き換える。
 * 通知先・Slack（_ctz_zapier）には触れない。
 *
 * @package Hikitsugi
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}

$mode = $args[0] ?? 'show';
$keys = [ '_form', '_mail', '_mail_2', '_messages', '_additional_settings' ];
$menu = 17; // ヘッダーメニュー「お問い合わせ」

if ( 'restore' === $mode ) {
	$old = json_decode( file_get_contents( $args[1] ), true );
	if ( ! isset( $old['forms'], $old['menu'] ) ) {
		WP_CLI::error( '控えのファイルが読めません。' );
	}
	foreach ( $old['forms'] as $id => $props ) {
		foreach ( $props as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
	}
	update_post_meta( $menu, '_menu_item_url', $old['menu'] );
	WP_CLI::success( '控えの内容に戻しました。' );
	return;
}

$accept = '個人情報保護方針への同意にチェックを入れてください。';
$pdf    = "▼ サービス紹介資料（PDF）\n" . home_url( '/wp-content/themes/generatepress-child/assets/docs/hikitsugi-ai-service-guide.pdf' );
$before = [ 'forms' => [], 'menu' => get_post_meta( $menu, '_menu_item_url', true ) ];
$after  = [];

foreach ( [ 19 => 'contact-19.html', 1092 => 'lp-1092.html' ] as $id => $file ) {
	if ( 'wpcf7_contact_form' !== get_post_type( $id ) ) {
		WP_CLI::error( "フォーム {$id} がありません。" );
	}
	foreach ( $keys as $key ) {
		$before['forms'][ $id ][ $key ] = get_post_meta( $id, $key, true );
	}
	$new          = $before['forms'][ $id ];
	$new['_form'] = trim( file_get_contents( __DIR__ . '/' . $file ) );

	$new['_messages']['accept_terms'] = $accept;
	// 同意がないときも送信ボタンを押せるようにし、押したら理由を出す
	$new['_additional_settings'] = 'acceptance_as_validation: on';

	if ( 19 === $id ) {
		if ( false === strpos( $new['_mail']['body'], '[_url]' ) ) {
			$new['_mail']['body'] .= "\nページ: [_url]";
		}
		if ( false === strpos( $new['_mail_2']['body'], '.pdf' ) ) {
			$new['_mail_2']['body'] = str_replace( "■ 受付内容\n", $pdf . "\n\n■ 受付内容\n", $new['_mail_2']['body'], $n );
			if ( 1 !== $n ) {
				WP_CLI::error( '自動返信メールの文面が想定と違います。' );
			}
		}
		foreach ( [ '_mail', '_mail_2' ] as $m ) {
			$new[ $m ]['body'] = str_replace( [ '担当者名: ', 'お問い合わせ種別: ', 'お問い合わせ内容:' ], [ 'お名前: ', 'ご用件: ', 'ご相談内容:' ], $new[ $m ]['body'] );
		}
	} else {
		// 任意の項目が空のとき、その行をメールに出さない
		$new['_mail']['exclude_blank']   = true;
		$new['_mail_2']['exclude_blank'] = true;
	}
	$after[ $id ] = $new;
}

foreach ( $after as $id => $props ) {
	foreach ( $props as $key => $value ) {
		WP_CLI::log( sprintf( '%d %-22s %s', $id, $key, $value === $before['forms'][ $id ][ $key ] ? '変更なし' : '変更あり' ) );
	}
}
$menu_url = home_url( '/contact/' );
WP_CLI::log( "メニュー「お問い合わせ」 {$before['menu']} → {$menu_url}" );

if ( 'apply' !== $mode ) {
	WP_CLI::log( '表示だけです。反映するには apply を付けます。' );
	return;
}

$dir = getenv( 'HOME' ) . '/backups';
if ( ! is_dir( $dir ) ) {
	mkdir( $dir, 0700, true );
}
$backup = $dir . '/contact-forms-' . gmdate( 'YmdHis' ) . '.json';
if ( ! file_put_contents( $backup, wp_json_encode( $before, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ) ) {
	WP_CLI::error( '控えを保存できませんでした。' );
}
chmod( $backup, 0600 );

foreach ( $after as $id => $props ) {
	foreach ( $props as $key => $value ) {
		update_post_meta( $id, $key, wp_slash( $value ) );
	}
}
update_post_meta( $menu, '_menu_item_url', $menu_url );
WP_CLI::success( "反映しました。控え: {$backup}" );
