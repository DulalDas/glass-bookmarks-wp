<?php
/**
 * Post type, taxonomy and helpers.
 *
 * @package GlassBookmarks
 */

defined( 'ABSPATH' ) || exit;

class GBM_Core {

	const CPT = 'glass_bookmark';
	const TAX = 'glass_bookmark_tag';

	public static function register() {
		register_post_type( self::CPT, array(
			'labels'       => array(
				'name'          => __( 'Bookmarks', 'glass-bookmarks' ),
				'singular_name' => __( 'Bookmark', 'glass-bookmarks' ),
				'add_new_item'  => __( 'Add bookmark', 'glass-bookmarks' ),
				'edit_item'     => __( 'Edit bookmark', 'glass-bookmarks' ),
				'menu_name'     => __( 'Bookmarks', 'glass-bookmarks' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-star-filled',
			'supports'     => array( 'title', 'custom-fields' ),
			'show_in_rest' => false,
			'has_archive'  => false,
			'rewrite'      => false,
			'capability_type' => 'post',
		) );
		register_taxonomy( self::TAX, self::CPT, array(
			'labels'            => array( 'name' => __( 'Bookmark tags', 'glass-bookmarks' ), 'singular_name' => __( 'Bookmark tag', 'glass-bookmarks' ) ),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'rewrite'           => false,
		) );
		register_post_meta( self::CPT, 'gbm_url', array( 'type' => 'string', 'single' => true, 'sanitize_callback' => array( __CLASS__, 'clean_url' ), 'show_in_rest' => false ) );
		register_post_meta( self::CPT, 'gbm_note', array( 'type' => 'string', 'single' => true, 'sanitize_callback' => 'sanitize_textarea_field', 'show_in_rest' => false ) );
	}

	/** Only http and https links are accepted. Anything else returns an empty string. */
	public static function clean_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || strlen( $url ) > 2000 ) {
			return '';
		}
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		return $url;
	}

	public static function find_by_url( $url ) {
		$q = get_posts( array(
			'post_type'      => self::CPT,
			'post_status'    => array( 'publish', 'private', 'draft' ),
			'meta_key'       => 'gbm_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		return $q ? (int) $q[0] : 0;
	}

	/**
	 * Create a bookmark. Returns post ID, 0 if skipped as duplicate, or WP_Error.
	 */
	public static function add( $title, $url, $note = '', array $tags = array(), $status = 'private' ) {
		$url = self::clean_url( $url );
		if ( '' === $url ) {
			return new WP_Error( 'gbm_url', 'Invalid link.' );
		}
		if ( self::find_by_url( $url ) ) {
			return 0;
		}
		$title = wp_strip_all_tags( (string) $title );
		if ( '' === trim( $title ) ) {
			$title = (string) wp_parse_url( $url, PHP_URL_HOST );
		}
		$id = wp_insert_post( array(
			'post_type'   => self::CPT,
			'post_status' => in_array( $status, array( 'publish', 'private' ), true ) ? $status : 'private',
			'post_title'  => mb_substr( $title, 0, 250 ),
		), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, 'gbm_url', $url );
		if ( '' !== $note ) {
			update_post_meta( $id, 'gbm_note', sanitize_textarea_field( $note ) );
		}
		if ( $tags ) {
			wp_set_object_terms( $id, array_slice( array_map( 'sanitize_text_field', $tags ), 0, 20 ), self::TAX );
		}
		return $id;
	}
}
