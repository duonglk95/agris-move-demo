<?php
/**
 * Admin-only full export: database (.sql) + wp-content (.zip), written to uploads/agm-export-<random>/.
 * Trigger from Tools › AgriS MOVE – Xuất toàn bộ. Delete the folder after downloading.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_management_page( 'AgriS MOVE – Xuất toàn bộ', 'AgriS MOVE – Xuất toàn bộ', 'manage_options', 'agm-export', function () {
		$last = get_option( 'agm_export_last' );
		echo '<div class="wrap"><h1>Xuất toàn bộ website</h1><p>Tạo file database (.sql) và file mã nguồn + nội dung (wp-content.zip). Có thể mất vài phút.</p>';
		printf( '<p><a id="agm-export-run" class="button button-primary" href="%s">Tạo file xuất</a> ', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_export' ), 'agm_export' ) ) );
		if ( $last ) { printf( '<a class="button" href="%s">Xoá file xuất cũ</a></p>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_export_clean' ), 'agm_export_clean' ) ) ); echo '<h2>File đã tạo</h2><ul id="agm-export-files">'; foreach ( (array) $last as $f ) { printf( '<li><a href="%1$s">%2$s</a> – %3$s</li>', esc_url( $f['url'] ), esc_html( basename( $f['url'] ) ), esc_html( size_format( $f['size'] ) ) ); } echo '</ul>'; } else { echo '</p>'; }
		echo '</div>';
	} );
} );

add_action( 'admin_post_agm_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_export' );
	@set_time_limit( 0 ); @ini_set( 'memory_limit', '512M' ); // phpcs:ignore
	global $wpdb;
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'agm-export-' . wp_generate_password( 16, false );
	wp_mkdir_p( $dir );
	file_put_contents( $dir . '/index.html', '' );
	$stamp = wp_date( 'Ymd-Hi' );

	// 1) database
	$sqlf = $dir . "/agrismove-database-$stamp.sql";
	$fh   = fopen( $sqlf, 'w' );
	fwrite( $fh, "-- AgriS MOVE database export $stamp\n-- Site URL: " . home_url() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" );
	foreach ( $wpdb->get_col( 'SHOW TABLES' ) as $t ) {
		$create = $wpdb->get_row( "SHOW CREATE TABLE `$t`", ARRAY_N ); // phpcs:ignore
		fwrite( $fh, "DROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n\n" );
		$off = 0;
		while ( $rows = $wpdb->get_results( "SELECT * FROM `$t` LIMIT $off, 500", ARRAY_A ) ) { // phpcs:ignore
			foreach ( $rows as $r ) {
				$vals = array_map( function ( $v ) { return null === $v ? 'NULL' : "'" . str_replace( array( '\\', "'", "\n", "\r", "\0" ), array( '\\\\', "\\'", '\\n', '\\r', '\\0' ), $v ) . "'"; }, array_values( $r ) );
				fwrite( $fh, "INSERT INTO `$t` VALUES (" . implode( ',', $vals ) . ");\n" );
			}
			$off += 500;
		}
		fwrite( $fh, "\n" );
	}
	fwrite( $fh, "SET FOREIGN_KEY_CHECKS=1;\n" );
	fclose( $fh );

	// 2) wp-content (themes, plugins, uploads) – skips backups, caches and this export
	$zipf = $dir . "/agrismove-wp-content-$stamp.zip";
	$zip  = new ZipArchive();
	$zip->open( $zipf, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	$root = WP_CONTENT_DIR;
	$it   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$rel = 'wp-content/' . ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) ) ), '/' );
		if ( preg_match( '~^wp-content/(ai1wm-backups|cache|upgrade|uploads/agm-export-|debug\.log|plugins/all-in-one-wp-migration)~', $rel ) ) { continue; }
		$zip->addFile( $file->getPathname(), $rel );
		$zip->setCompressionName( $rel, preg_match( '~\.(jpe?g|png|webp|mp4|gif|zip)$~i', $rel ) ? ZipArchive::CM_STORE : ZipArchive::CM_DEFLATE );
	}
	$zip->close();

	$base = trailingslashit( $up['baseurl'] ) . basename( $dir ) . '/';
	update_option( 'agm_export_last', array(
		array( 'url' => $base . basename( $sqlf ), 'size' => filesize( $sqlf ) ),
		array( 'url' => $base . basename( $zipf ), 'size' => filesize( $zipf ) ),
	), false );
	update_option( 'agm_export_dir', $dir, false );
	wp_safe_redirect( admin_url( 'tools.php?page=agm-export' ) );
	exit;
} );

add_action( 'admin_post_agm_export_clean', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_export_clean' );
	$dir = get_option( 'agm_export_dir' );
	if ( $dir && false !== strpos( $dir, 'agm-export-' ) && is_dir( $dir ) ) { array_map( 'unlink', glob( $dir . '/*' ) ); rmdir( $dir ); }
	delete_option( 'agm_export_last' ); delete_option( 'agm_export_dir' );
	wp_safe_redirect( admin_url( 'tools.php?page=agm-export' ) );
	exit;
} );
