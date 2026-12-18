<?php
/**
 * Safe fixes: small changes to the page code for common theme problems.
 * Every fix is off until it is turned on in Accessibility > Settings.
 *
 * These change the HTML your visitors receive. Nothing is injected as an
 * overlay or toolbar, and no outside files are loaded.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end fixes.
 */
class Plainly_A11y_Fixes {

	/**
	 * Hook up only the fixes that are turned on.
	 */
	public static function init() {
		if ( is_admin() ) {
			return;
		}
		if ( Plainly_A11y_Settings::fix_on( 'skip_link' ) ) {
			add_action( 'wp_body_open', array( __CLASS__, 'skip_link' ), 1 );
			add_action( 'wp_footer', array( __CLASS__, 'skip_link_script' ), 1 );
		}
		if ( Plainly_A11y_Settings::fix_on( 'focus' ) || Plainly_A11y_Settings::fix_on( 'skip_link' ) ) {
			add_action( 'wp_head', array( __CLASS__, 'styles' ), 99 );
		}
		if ( Plainly_A11y_Settings::fix_on( 'labels' ) ) {
			add_filter( 'get_search_form', array( __CLASS__, 'label_search_form' ), 99 );
			add_filter( 'render_block_core/search', array( __CLASS__, 'label_search_form' ), 99 );
			add_filter( 'comment_form_fields', array( __CLASS__, 'label_comment_fields' ), 99 );
		}
		if ( Plainly_A11y_Settings::fix_on( 'zoom' ) || Plainly_A11y_Settings::fix_on( 'lang' ) ) {
			add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 0 );
		}
	}

	/**
	 * Skip link at the very top of the page. A tiny script points it at
	 * the main content area and removes it if the theme already has one.
	 */
	public static function skip_link() {
		echo '<a class="plainly-skip-link" href="#main">' . esc_html__( 'Skip to content', 'plainly-accessible' ) . '</a>';
	}

	/**
	 * Point the skip link at the content, or remove it when not needed.
	 */
	public static function skip_link_script() {
		?>
		<script>
		( function () {
			var link = document.querySelector( '.plainly-skip-link' );
			if ( ! link ) {
				return;
			}
			var own = Array.prototype.some.call( document.querySelectorAll( 'a[href^="#"]' ), function ( a ) {
				return a !== link && /skip/i.test( a.className + ' ' + a.textContent );
			} );
			var main = document.querySelector( 'main, [role="main"], #main, #content, .site-main, .wp-site-blocks' );
			if ( own || ! main ) {
				link.remove();
				return;
			}
			if ( ! main.id ) {
				main.id = 'plainly-main';
			}
			if ( ! main.hasAttribute( 'tabindex' ) ) {
				main.setAttribute( 'tabindex', '-1' );
			}
			link.setAttribute( 'href', '#' + main.id );
		}() );
		</script>
		<?php
	}

	/**
	 * Styles for the skip link and the keyboard outline.
	 */
	public static function styles() {
		$css = '';
		if ( Plainly_A11y_Settings::fix_on( 'skip_link' ) ) {
			$css .= '.plainly-skip-link{position:absolute;left:-9999px;top:0;z-index:100000;padding:12px 18px;background:#fff;color:#1d2327;font-weight:600;text-decoration:underline;border:2px solid #1d2327}.plainly-skip-link:focus{left:8px;top:8px}';
		}
		if ( Plainly_A11y_Settings::fix_on( 'focus' ) ) {
			// Two-tone outline: visible on both light and dark backgrounds.
			$css .= 'a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible,[tabindex]:focus-visible,[contenteditable]:focus-visible{outline:3px solid #1d2327 !important;outline-offset:2px !important;box-shadow:0 0 0 5px #fff !important}';
		}
		if ( '' !== $css ) {
			echo '<style id="plainly-a11y-fixes">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed CSS above.
		}
	}

	/**
	 * Give search fields without a label a readable name.
	 *
	 * @param string $html Search form markup.
	 * @return string
	 */
	public static function label_search_form( $html ) {
		$name = esc_attr__( 'Search', 'plainly-accessible' );
		return (string) preg_replace_callback(
			'/<input\b[^>]*>/i',
			static function ( $m ) use ( $name, $html ) {
				$tag = $m[0];
				if ( ! preg_match( '/\btype\s*=\s*["\']?search\b|\bname\s*=\s*["\']?s["\'\s>]/i', $tag ) ) {
					return $tag;
				}
				if ( preg_match( '/\baria-label(ledby)?\s*=/i', $tag ) ) {
					return $tag;
				}
				// A real <label for="..."> already names it.
				if ( preg_match( '/\bid\s*=\s*["\']([^"\']+)/i', $tag, $id ) && preg_match( '/<label\b[^>]*\bfor\s*=\s*["\']' . preg_quote( $id[1], '/' ) . '["\']/i', $html ) ) {
					return $tag;
				}
				return preg_replace( '/^<input\b/i', '<input aria-label="' . $name . '"', $tag );
			},
			(string) $html
		);
	}

	/**
	 * Give comment form fields without a label a readable name.
	 *
	 * @param array<string, string> $fields Field markup by name.
	 * @return array<string, string>
	 */
	public static function label_comment_fields( $fields ) {
		$names = array(
			'comment' => __( 'Comment', 'plainly-accessible' ),
			'author'  => __( 'Name', 'plainly-accessible' ),
			'email'   => __( 'Email', 'plainly-accessible' ),
			'url'     => __( 'Website', 'plainly-accessible' ),
		);
		foreach ( $names as $key => $label ) {
			if ( empty( $fields[ $key ] ) || preg_match( '/<label\b|\baria-label(ledby)?\s*=/i', $fields[ $key ] ) ) {
				continue;
			}
			$fields[ $key ] = preg_replace( '/<(input|textarea)\b/i', '<$1 aria-label="' . esc_attr( $label ) . '"', $fields[ $key ], 1 );
		}
		return $fields;
	}

	/**
	 * Buffer the page so the zoom and language fixes can adjust it.
	 */
	public static function start_buffer() {
		if ( is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_robots() ) {
			return;
		}
		ob_start( array( __CLASS__, 'filter_page' ) );
	}

	/**
	 * Allow pinch-zoom, and add the page language when it is missing.
	 *
	 * @param string $html Whole page.
	 * @return string
	 */
	public static function filter_page( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		if ( Plainly_A11y_Settings::fix_on( 'zoom' ) ) {
			$html = preg_replace_callback(
				'/<meta\b[^>]*name\s*=\s*["\']viewport["\'][^>]*>/i',
				static function ( $m ) {
					return preg_replace_callback(
						'/content\s*=\s*(["\'])(.*?)\1/i',
						static function ( $c ) {
							$parts = array_filter(
								array_map( 'trim', explode( ',', $c[2] ) ),
								static function ( $part ) {
									return '' !== $part && ! preg_match( '/^(maximum-scale|user-scalable)\s*=/i', $part );
								}
							);
							return 'content=' . $c[1] . implode( ', ', $parts ) . $c[1];
						},
						$m[0]
					);
				},
				$html
			);
		}
		if ( Plainly_A11y_Settings::fix_on( 'lang' ) ) {
			$html = preg_replace_callback(
				'/<html\b[^>]*>/i',
				static function ( $m ) {
					if ( preg_match( '/\slang\s*=\s*["\']?[a-z]/i', $m[0] ) ) {
						return $m[0];
					}
					$tag = preg_replace( '/\slang\s*=\s*(["\'])\s*\1/i', '', $m[0] );
					return preg_replace( '/^<html\b/i', '<html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"', $tag );
				},
				$html,
				1
			);
		}
		return $html;
	}
}
