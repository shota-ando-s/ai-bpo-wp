<?php
/**
 * 著者を「かんたんAI編集部」（運営: 株式会社ふえん）にそろえる。
 *
 * WordPress のユーザー名（aibpo）が、構造化データ・共有用のメタ情報・RSS・oEmbed に
 * 著者として出ていたため、ここでまとめて差し替える。ユーザーそのものは変えない。
 * 監修者（functions.php の hikitsugi_supervisor）とは別。実際に監修した記事にだけ監修を出す。
 */

defined( 'ABSPATH' ) || exit;

const KANTAN_EDITORIAL_NAME = 'かんたんAI編集部';

/**
 * 構造化データに入れる著者（組織）。
 *
 * @return array
 */
function kantan_editorial_entity() {
	return [
		'@type'              => 'Organization',
		'@id'                => home_url( '/#editorial' ),
		'name'               => KANTAN_EDITORIAL_NAME,
		'url'                => home_url( '/' ),
		'parentOrganization' => [
			'@type' => 'Organization',
			'name'  => '株式会社ふえん',
			'url'   => 'https://fuenn.co.jp/',
		],
	];
}

/**
 * Rank Math の構造化データのうち、WordPress ユーザーの Person と、それを指す author を差し替える。
 *
 * @param array $data Rank Math の構造化データ。
 * @return array
 */
function kantan_replace_schema_author( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	foreach ( $data as $key => $entity ) {
		if ( ! is_array( $entity ) ) {
			continue;
		}
		$types = (array) ( $entity['@type'] ?? [] );
		if ( in_array( 'Person', $types, true ) && false !== strpos( (string) ( $entity['@id'] ?? '' ), '/author/' ) ) {
			$data[ $key ] = kantan_editorial_entity();
			continue;
		}
		if ( isset( $entity['author'] ) ) {
			$data[ $key ]['author'] = [
				'@id'  => home_url( '/#editorial' ),
				'name' => KANTAN_EDITORIAL_NAME,
			];
		}
	}
	return $data;
}
// 著者アーカイブ（noindex）は対象外。監修者を加える処理（優先度99）のあとに動かす
add_filter( 'rank_math/json_ld', function ( $data ) {
	return is_author() ? $data : kantan_replace_schema_author( $data );
}, 100 );

// 共有したときに出る「執筆者」（twitter:label1 / data1。値がユーザー名のものだけ差し替える）
add_filter( 'rank_math/opengraph/slack_enhanced_data', function ( $data ) {
	if ( ! is_array( $data ) || is_author() ) {
		return $data;
	}
	$user = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', get_queried_object_id() ) );
	$new  = [];
	foreach ( $data as $label => $value ) {
		if ( '' !== $user && $value === $user ) {
			$new['執筆'] = KANTAN_EDITORIAL_NAME;
		} else {
			$new[ $label ] = $value;
		}
	}
	return $new;
} );

// RSS の著者名
add_filter( 'the_author', function ( $name ) {
	return is_feed() ? KANTAN_EDITORIAL_NAME : $name;
} );

// ほかのサイトに埋め込まれたとき（oEmbed）の著者名
add_filter( 'oembed_response_data', function ( $data ) {
	$data['author_name'] = KANTAN_EDITORIAL_NAME;
	$data['author_url']  = home_url( '/' );
	return $data;
} );

// 記事のタイトルの下に、執筆者と運営会社を出す
add_action( 'generate_after_entry_title', function () {
	if ( ! is_singular( 'post' ) || ! is_main_query() ) {
		return;
	}
	echo '<p class="entry-editorial">執筆：' . esc_html( KANTAN_EDITORIAL_NAME )
		. '（運営：<a href="https://fuenn.co.jp/" target="_blank" rel="noopener">株式会社ふえん</a>）</p>';
}, 20 );
