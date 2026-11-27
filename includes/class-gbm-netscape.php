<?php
/**
 * Read and write the Netscape bookmark file format used by Chrome, Firefox, Safari and Edge.
 *
 * @package GlassBookmarks
 */

defined( 'ABSPATH' ) || exit;

class GBM_Netscape {

	/**
	 * Parse a bookmark file. Folder names become tags.
	 *
	 * @param string $html File content.
	 * @return array<int,array{title:string,url:string,tags:string[]}>
	 */
	public static function parse( $html ) {
		$html  = (string) $html;
		$out   = array();
		$stack = array();
		$pend  = null;
		// The format is line based. Split on tags so one-line files work too.
		$tokens = preg_split( '/(<\/?(?:DL|H3|A)\b[^>]*>)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		$n      = count( $tokens );
		for ( $i = 0; $i < $n; $i++ ) {
			$t = $tokens[ $i ];
			if ( preg_match( '/^<DL\b/i', $t ) ) {
				if ( null !== $pend ) {
					$stack[] = $pend;
					$pend    = null;
				} else {
					$stack[] = '';
				}
			} elseif ( preg_match( '/^<\/DL\b/i', $t ) ) {
				array_pop( $stack );
			} elseif ( preg_match( '/^<H3\b/i', $t ) ) {
				$name = isset( $tokens[ $i + 1 ] ) ? self::text( $tokens[ $i + 1 ] ) : '';
				$pend = $name;
			} elseif ( preg_match( '/^<A\b/i', $t ) ) {
				if ( ! preg_match( '/\bHREF\s*=\s*(["\'])(.*?)\1/is', $t, $m ) ) {
					continue;
				}
				$url   = html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$title = isset( $tokens[ $i + 1 ] ) ? self::text( $tokens[ $i + 1 ] ) : '';
				$tags  = array_values( array_unique( array_filter( $stack, function ( $s ) {
					return '' !== $s;
				} ) ) );
				// Firefox TAGS="a,b" attribute.
				if ( preg_match( '/\bTAGS\s*=\s*(["\'])(.*?)\1/is', $t, $tm ) ) {
					foreach ( explode( ',', html_entity_decode( $tm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) as $tg ) {
						$tg = trim( $tg );
						if ( '' !== $tg ) {
							$tags[] = $tg;
						}
					}
				}
				$out[] = array( 'title' => $title, 'url' => $url, 'tags' => array_values( array_unique( $tags ) ) );
			}
		}
		return $out;
	}

	private static function text( $s ) {
		return trim( wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Build a bookmark file from posts.
	 *
	 * @param WP_Post[] $posts Bookmarks.
	 * @return string
	 */
	public static function build( array $posts ) {
		$groups = array();
		foreach ( $posts as $p ) {
			$url = (string) get_post_meta( $p->ID, 'gbm_url', true );
			if ( '' === $url ) {
				continue;
			}
			$terms = wp_get_object_terms( $p->ID, GBM_Core::TAX, array( 'fields' => 'names' ) );
			$folder = ( is_array( $terms ) && $terms ) ? $terms[0] : '';
			$groups[ $folder ][] = array( $p->post_title, $url, strtotime( $p->post_date_gmt . ' UTC' ), $terms );
		}
		ksort( $groups );
		$o  = "<!DOCTYPE NETSCAPE-Bookmark-file-1>\n<!-- This is an automatically generated file. -->\n<META HTTP-EQUIV=\"Content-Type\" CONTENT=\"text/html; charset=UTF-8\">\n<TITLE>Bookmarks</TITLE>\n<H1>Bookmarks</H1>\n<DL><p>\n";
		foreach ( $groups as $folder => $items ) {
			$ind = '    ';
			if ( '' !== (string) $folder ) {
				$o  .= '    <DT><H3>' . esc_html( $folder ) . "</H3>\n    <DL><p>\n";
				$ind = '        ';
			}
			foreach ( $items as $it ) {
				$o .= $ind . '<DT><A HREF="' . esc_attr( $it[1] ) . '" ADD_DATE="' . (int) $it[2] . '" TAGS="' . esc_attr( implode( ',', (array) $it[3] ) ) . '">' . esc_html( $it[0] ) . "</A>\n";
			}
			if ( '' !== (string) $folder ) {
				$o .= "    </DL><p>\n";
			}
		}
		return $o . "</DL><p>\n";
	}
}
