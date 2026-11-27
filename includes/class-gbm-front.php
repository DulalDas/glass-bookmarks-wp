<?php
/**
 * Shortcode [glass_bookmarks].
 *
 * @package GlassBookmarks
 */

defined( 'ABSPATH' ) || exit;

class GBM_Front {

	public static function init() {
		add_shortcode( 'glass_bookmarks', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', function () {
			wp_register_style( 'glass-bookmarks', GBM_URL . 'assets/front.css', array(), GBM_VERSION );
			wp_register_script( 'glass-bookmarks', GBM_URL . 'assets/front.js', array(), GBM_VERSION, array( 'in_footer' => true ) );
		} );
	}

	/**
	 * Only published bookmarks are shown on the site. Private ones stay in the admin.
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'tag' => '', 'limit' => 50, 'search' => 'yes' ), $atts, 'glass_bookmarks' );
		wp_enqueue_style( 'glass-bookmarks' );
		wp_enqueue_script( 'glass-bookmarks' );
		$args = array(
			'post_type'      => GBM_Core::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 200, (int) $a['limit'] ) ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( '' !== $a['tag'] ) {
			$args['tax_query'] = array( array( 'taxonomy' => GBM_Core::TAX, 'field' => 'name', 'terms' => array_map( 'trim', explode( ',', $a['tag'] ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		$q = new WP_Query( $args );
		$uid = 'gbm-' . wp_rand( 1000, 9999 );
		ob_start();
		echo '<div class="gbm-box" id="' . esc_attr( $uid ) . '">';
		if ( 'yes' === $a['search'] && $q->have_posts() ) {
			echo '<input type="search" class="gbm-search" placeholder="' . esc_attr__( 'Search links', 'glass-bookmarks' ) . '" aria-label="' . esc_attr__( 'Search links', 'glass-bookmarks' ) . '">';
		}
		echo '<div class="gbm-grid">';
		if ( ! $q->have_posts() ) {
			echo '<p class="gbm-empty">' . esc_html__( 'No links yet.', 'glass-bookmarks' ) . '</p>';
		}
		foreach ( $q->posts as $p ) {
			$url  = GBM_Core::clean_url( (string) get_post_meta( $p->ID, 'gbm_url', true ) );
			if ( '' === $url ) {
				continue;
			}
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			$note = (string) get_post_meta( $p->ID, 'gbm_note', true );
			$tags = wp_get_object_terms( $p->ID, GBM_Core::TAX, array( 'fields' => 'names' ) );
			echo '<a class="gbm-card" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer nofollow">';
			echo '<span class="gbm-ico" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( preg_replace( '/^www\./', '', $host ), 0, 1 ) ) ) . '</span>';
			echo '<span class="gbm-body"><strong>' . esc_html( get_the_title( $p ) ) . '</strong><em>' . esc_html( preg_replace( '/^www\./', '', $host ) ) . '</em>';
			if ( '' !== $note ) {
				echo '<span class="gbm-note">' . esc_html( $note ) . '</span>';
			}
			if ( is_array( $tags ) && $tags ) {
				echo '<span class="gbm-tags">';
				foreach ( array_slice( $tags, 0, 4 ) as $t ) {
					echo '<b>' . esc_html( $t ) . '</b>';
				}
				echo '</span>';
			}
			echo '</span></a>';
		}
		echo '</div><p class="gbm-credit">Created by <a href="https://www.facebook.com/share/1CJkZsQtna/" target="_blank" rel="noopener noreferrer">Dulal Das</a></p></div>';
		return ob_get_clean();
	}
}
