<?php
/**
 * Admin screens: meta box, import and export.
 *
 * @package GlassBookmarks
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || defined( 'ABSPATH' ) || exit;

class GBM_Admin {

	const PAGE = 'glass-bookmarks-tools';
	const MAX  = 5242880; // 5 MB.

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . GBM_Core::CPT, array( __CLASS__, 'save_box' ) );
		add_action( 'admin_post_gbm_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_gbm_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_gbm_quick', array( __CLASS__, 'quick' ) );
		add_filter( 'manage_' . GBM_Core::CPT . '_posts_columns', function ( $c ) {
			$c['gbm_url'] = __( 'Link', 'glass-bookmarks' );
			return $c;
		} );
		add_action( 'manage_' . GBM_Core::CPT . '_posts_custom_column', function ( $col, $id ) {
			if ( 'gbm_url' === $col ) {
				$u = (string) get_post_meta( $id, 'gbm_url', true );
				echo $u ? '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $u ) ) . '</a>' : '&mdash;';
			}
		}, 10, 2 );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . GBM_Core::CPT, __( 'Import / Export', 'glass-bookmarks' ), __( 'Import / Export', 'glass-bookmarks' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) ) {
			wp_enqueue_style( 'gbm-admin', GBM_URL . 'assets/admin.css', array(), GBM_VERSION );
		}
	}

	public static function boxes() {
		add_meta_box( 'gbm_box', __( 'Link details', 'glass-bookmarks' ), array( __CLASS__, 'box' ), GBM_Core::CPT, 'normal', 'high' );
	}

	public static function box( $post ) {
		wp_nonce_field( 'gbm_box', 'gbm_nonce' );
		echo '<p><label for="gbm_url"><strong>' . esc_html__( 'Web address (http or https)', 'glass-bookmarks' ) . '</strong></label><br><input type="url" id="gbm_url" name="gbm_url" class="widefat" value="' . esc_attr( (string) get_post_meta( $post->ID, 'gbm_url', true ) ) . '" placeholder="https://example.com"></p>';
		echo '<p><label for="gbm_note"><strong>' . esc_html__( 'Short note (shown on the card)', 'glass-bookmarks' ) . '</strong></label><br><textarea id="gbm_note" name="gbm_note" class="widefat" rows="3">' . esc_textarea( (string) get_post_meta( $post->ID, 'gbm_note', true ) ) . '</textarea></p>';
		echo '<p class="description">' . esc_html__( 'Set the status to Published to show it with the [glass_bookmarks] shortcode. Private links stay in the admin.', 'glass-bookmarks' ) . '</p>';
	}

	public static function save_box( $post_id ) {
		if ( ! isset( $_POST['gbm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gbm_nonce'] ) ), 'gbm_box' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$url = isset( $_POST['gbm_url'] ) ? GBM_Core::clean_url( wp_unslash( $_POST['gbm_url'] ) ) : '';
		update_post_meta( $post_id, 'gbm_url', $url );
		update_post_meta( $post_id, 'gbm_note', isset( $_POST['gbm_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gbm_note'] ) ) : '' );
	}

	private static function back( $args ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'post_type' => GBM_Core::CPT, 'page' => self::PAGE ), $args ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'glass-bookmarks' ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$m = isset( $_GET['gbm_msg'] ) ? sanitize_key( wp_unslash( $_GET['gbm_msg'] ) ) : '';
		$added = isset( $_GET['added'] ) ? absint( $_GET['added'] ) : 0;
		$dups  = isset( $_GET['dups'] ) ? absint( $_GET['dups'] ) : 0;
		$bad   = isset( $_GET['bad'] ) ? absint( $_GET['bad'] ) : 0;
		// phpcs:enable
		$counts = wp_count_posts( GBM_Core::CPT );
		echo '<div class="wrap"><div class="gl-wrap"><h1>' . esc_html__( 'Bookmarks', 'glass-bookmarks' ) . '</h1><p class="gl-sub">' . esc_html__( 'Import your browser bookmarks, add links, and export them again.', 'glass-bookmarks' ) . '</p>';
		if ( 'imported' === $m ) {
			echo '<div class="gl-note ok">' . esc_html( sprintf( /* translators: 1: added 2: duplicates 3: rejected */ __( 'Imported %1$d links. Skipped %2$d duplicates and %3$d invalid links.', 'glass-bookmarks' ), $added, $dups, $bad ) ) . '</div>';
		} elseif ( 'quick' === $m ) {
			echo '<div class="gl-note ok">' . esc_html( $added ? __( 'Link added.', 'glass-bookmarks' ) : __( 'That link is already saved.', 'glass-bookmarks' ) ) . '</div>';
		} elseif ( 'badfile' === $m ) {
			echo '<div class="gl-note err">' . esc_html__( 'Choose a bookmark file (.html) up to 5 MB.', 'glass-bookmarks' ) . '</div>';
		} elseif ( 'badurl' === $m ) {
			echo '<div class="gl-note err">' . esc_html__( 'Enter a valid web address starting with http:// or https://.', 'glass-bookmarks' ) . '</div>';
		} elseif ( 'empty' === $m ) {
			echo '<div class="gl-note err">' . esc_html__( 'The file had no readable links.', 'glass-bookmarks' ) . '</div>';
		}
		echo '<div class="gl-grid" style="margin-bottom:16px"><div class="gl-stat"><b>' . esc_html( (string) ( (int) $counts->publish + (int) $counts->private ) ) . '</b><span>' . esc_html__( 'Saved links', 'glass-bookmarks' ) . '</span></div><div class="gl-stat"><b>' . esc_html( (string) (int) $counts->publish ) . '</b><span>' . esc_html__( 'Visible on site', 'glass-bookmarks' ) . '</span></div></div>';

		echo '<form class="gl-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'gbm_quick' );
		echo '<input type="hidden" name="action" value="gbm_quick"><h2>' . esc_html__( 'Add a link', 'glass-bookmarks' ) . '</h2><div class="gl-grid"><div><label for="q-url">' . esc_html__( 'Web address', 'glass-bookmarks' ) . '</label><input type="text" id="q-url" name="url" placeholder="https://"></div><div><label for="q-title">' . esc_html__( 'Title (optional)', 'glass-bookmarks' ) . '</label><input type="text" id="q-title" name="title"></div><div><label for="q-tags">' . esc_html__( 'Tags (comma separated)', 'glass-bookmarks' ) . '</label><input type="text" id="q-tags" name="tags"></div></div><p><button class="gl-btn" type="submit">' . esc_html__( 'Save link', 'glass-bookmarks' ) . '</button></p></form>';

		echo '<form class="gl-card" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'gbm_import' );
		echo '<input type="hidden" name="action" value="gbm_import"><h2>' . esc_html__( 'Import browser bookmarks', 'glass-bookmarks' ) . '</h2><p class="gl-sub">' . esc_html__( 'Export bookmarks from Chrome, Firefox, Edge or Safari as an HTML file, then upload it here. Folders become tags. Duplicates are skipped.', 'glass-bookmarks' ) . '</p><input type="file" name="file" accept=".html,.htm,text/html" style="color:#fff"><label style="color:#fff"><input type="checkbox" name="publish" value="1"> ' . esc_html__( 'Make imported links visible on the site (otherwise they stay private)', 'glass-bookmarks' ) . '</label><p><button class="gl-btn" type="submit">' . esc_html__( 'Import', 'glass-bookmarks' ) . '</button></p></form>';

		echo '<form class="gl-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'gbm_export' );
		echo '<input type="hidden" name="action" value="gbm_export"><h2>' . esc_html__( 'Export', 'glass-bookmarks' ) . '</h2><p class="gl-sub">' . esc_html__( 'Download all your links as a standard bookmark file that any browser can import.', 'glass-bookmarks' ) . '</p><p><button class="gl-btn pink" type="submit">' . esc_html__( 'Download bookmarks.html', 'glass-bookmarks' ) . '</button></p></form>';
		echo '<div class="gl-card"><h2>' . esc_html__( 'Show links on a page', 'glass-bookmarks' ) . '</h2><p>' . esc_html__( 'Add this shortcode to any page or post:', 'glass-bookmarks' ) . ' <code>[glass_bookmarks]</code> &nbsp; <code>[glass_bookmarks tag="tools" limit="20"]</code></p></div>';
		echo '<p class="gl-credit">Created by <a href="https://www.facebook.com/share/1CJkZsQtna/" target="_blank" rel="noopener noreferrer">Dulal Das</a></p></div></div>';
	}

	public static function quick() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'glass-bookmarks' ), 403 );
		}
		check_admin_referer( 'gbm_quick' );
		$url = isset( $_POST['url'] ) ? GBM_Core::clean_url( wp_unslash( $_POST['url'] ) ) : '';
		if ( '' === $url ) {
			self::back( array( 'gbm_msg' => 'badurl' ) );
		}
		$tags = isset( $_POST['tags'] ) ? array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['tags'] ) ) ) ) ) : array();
		$r    = GBM_Core::add( isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '', $url, '', $tags, 'private' );
		self::back( array( 'gbm_msg' => 'quick', 'added' => ( is_int( $r ) && $r > 0 ) ? 1 : 0 ) );
	}

	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'glass-bookmarks' ), 403 );
		}
		check_admin_referer( 'gbm_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$f = isset( $_FILES['file'] ) ? $_FILES['file'] : null;
		if ( ! $f || ! empty( $f['error'] ) || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) || (int) $f['size'] > self::MAX || (int) $f['size'] < 1 ) {
			self::back( array( 'gbm_msg' => 'badfile' ) );
		}
		$ext = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'html', 'htm' ), true ) ) {
			self::back( array( 'gbm_msg' => 'badfile' ) );
		}
		$raw = file_get_contents( $f['tmp_name'] ); // phpcs:ignore WordPress.WP_Filesystem.FileSystemReadsDisallowed
		if ( ! is_string( $raw ) || false === stripos( $raw, '<a ' ) ) {
			self::back( array( 'gbm_msg' => 'empty' ) );
		}
		if ( function_exists( 'mb_convert_encoding' ) && ! mb_check_encoding( $raw, 'UTF-8' ) ) {
			$raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		$items = GBM_Netscape::parse( $raw );
		if ( ! $items ) {
			self::back( array( 'gbm_msg' => 'empty' ) );
		}
		$status = ! empty( $_POST['publish'] ) ? 'publish' : 'private';
		$added  = 0;
		$dups   = 0;
		$bad    = 0;
		foreach ( array_slice( $items, 0, 5000 ) as $it ) {
			$r = GBM_Core::add( $it['title'], $it['url'], '', $it['tags'], $status );
			if ( is_wp_error( $r ) ) {
				++$bad;
			} elseif ( 0 === $r ) {
				++$dups;
			} else {
				++$added;
			}
		}
		self::back( array( 'gbm_msg' => 'imported', 'added' => $added, 'dups' => $dups, 'bad' => $bad ) );
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'glass-bookmarks' ), 403 );
		}
		check_admin_referer( 'gbm_export' );
		$posts = get_posts( array( 'post_type' => GBM_Core::CPT, 'post_status' => array( 'publish', 'private' ), 'posts_per_page' => 5000, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
		$html  = GBM_Netscape::build( $posts );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="bookmarks.html"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		exit;
	}
}
