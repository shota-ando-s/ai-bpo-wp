<?php
/**
 * 独自の情報が少ない地域ページを、検索に出さない（noindex）。
 *
 * 対象は同じフォルダの area-noindex.txt。ページは公開したままで、リンクもたどれる（noindex, follow）。
 * Rank Math のサイトマップからも外す。手順と戻し方は docs/area-noindex.md。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * noindex にするページのパス（例: area/nara/ando）をキーにした配列。
 *
 * @return array<string, true>
 */
function hikitsugi_area_noindex_paths() {
	static $paths = null;
	if ( null === $paths ) {
		$file  = __DIR__ . '/area-noindex.txt';
		$lines = is_readable( $file ) ? file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : [];
		$paths = [];
		foreach ( $lines as $line ) {
			$path = trim( $line, " \t\r\n/" );
			// 市区町村のページ（area/県/市区町村）だけを受け付け、県のページや記事を誤って外さない
			if ( preg_match( '#^area/[a-z0-9-]+/[a-z0-9-]+$#', $path ) ) {
				$paths[ $path ] = true;
			}
		}
	}
	return $paths;
}

add_filter( 'rank_math/frontend/robots', function ( $robots ) {
	if ( is_page() && isset( hikitsugi_area_noindex_paths()[ get_page_uri( get_queried_object_id() ) ] ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
} );

add_filter( 'rank_math/sitemap/entry', function ( $url, $type, $object ) {
	if ( 'post' === $type && ! empty( $url['loc'] ) ) {
		$path = trim( (string) wp_parse_url( $url['loc'], PHP_URL_PATH ), '/' );
		if ( isset( hikitsugi_area_noindex_paths()[ $path ] ) ) {
			return false;
		}
	}
	return $url;
}, 10, 3 );
