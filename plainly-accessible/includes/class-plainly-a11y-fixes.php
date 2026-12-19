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
		if ( self::any_on( array( 'focus', 'skip_link', 'underline', 'motion', 'new_tab', 'read_more' ) ) ) {
			add_action( 'wp_head', array( __CLASS__, 'styles' ), 99 );
		}
		if ( Plainly_A11y_Settings::fix_on( 'labels' ) ) {
			add_filter( 'get_search_form', array( __CLASS__, 'label_search_form' ), 99 );
			add_filter( 'render_block_core/search', array( __CLASS__, 'label_search_form' ), 99 );
			add_filter( 'comment_form_fields', array( __CLASS__, 'label_comment_fields' ), 99 );
		}
		if ( self::any_on( self::buffer_fixes() ) ) {
			add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 0 );
		}
	}

	/**
	 * Fixes that adjust the finished page. Add-ons can add their own keys
	 * and filter the page with the plainly_a11y_fix_page filter.
	 *
	 * @return string[]
	 */
	private static function buffer_fixes() {
		/**
		 * Safe-fix keys that need the finished page.
		 *
		 * @param string[] $keys Fix keys.
		 */
		return (array) apply_filters( 'plainly_a11y_buffer_fixes', array( 'zoom', 'lang', 'new_tab', 'iframe', 'social', 'read_more' ) );
	}

	/**
	 * Whether any of these fixes is on.
	 *
	 * @param string[] $keys Fix keys.
	 * @return bool
	 */
	private static function any_on( $keys ) {
		foreach ( $keys as $key ) {
			if ( Plainly_A11y_Settings::fix_on( $key ) ) {
				return true;
			}
		}
		return false;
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
		if ( Plainly_A11y_Settings::fix_on( 'new_tab' ) || Plainly_A11y_Settings::fix_on( 'read_more' ) ) {
			$css .= '.plainly-sr{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}';
		}
		if ( Plainly_A11y_Settings::fix_on( 'underline' ) ) {
			$links = array();
			foreach ( array( '.entry-content', '.wp-block-post-content', '.post-content', '.page-content' ) as $area ) {
				$links[] = $area . ' p a:not(.wp-element-button):not(.button):not(.wp-block-button__link)';
				$links[] = $area . ' li a:not(.wp-element-button):not(.button):not(.wp-block-button__link)';
			}
			$css .= implode( ',', $links ) . '{text-decoration:underline!important;text-underline-offset:.15em}';
		}
		if ( Plainly_A11y_Settings::fix_on( 'motion' ) ) {
			$css .= '@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}}';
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
		$body = strpos( $html, '<body' );
		if ( false !== $body ) {
			$head = substr( $html, 0, $body );
			$rest = substr( $html, $body );
			// Social links first, so a named icon link can then get its new-tab note.
			if ( Plainly_A11y_Settings::fix_on( 'social' ) ) {
				$rest = self::fix_social_links( $rest );
			}
			if ( Plainly_A11y_Settings::fix_on( 'new_tab' ) ) {
				$rest = self::fix_new_tab_links( $rest );
			}
			if ( Plainly_A11y_Settings::fix_on( 'iframe' ) ) {
				$rest = self::fix_iframe_titles( $rest );
			}
			if ( Plainly_A11y_Settings::fix_on( 'read_more' ) ) {
				$rest = self::fix_read_more_links( $rest );
			}
			$html = $head . $rest;
		}
		/**
		 * Lets add-ons apply their own safe fixes to the finished page.
		 *
		 * @param string $html Whole page.
		 */
		return (string) apply_filters( 'plainly_a11y_fix_page', $html );
	}

	/**
	 * Text inside a link, without tags.
	 *
	 * @param string $inner Link contents.
	 * @return string
	 */
	private static function link_text( $inner ) {
		return trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Add hidden "(opens in a new tab)" text to links that open a new tab.
	 *
	 * @param string $html Page body.
	 * @return string
	 */
	public static function fix_new_tab_links( $html ) {
		$note = __( '(opens in a new tab)', 'plainly-accessible' );
		return (string) preg_replace_callback(
			'#(<a\b[^>]*\btarget\s*=\s*["\']?_blank\b[^>]*>)(.*?)(</a>)#is',
			static function ( $m ) use ( $note ) {
				$open  = $m[1];
				$inner = $m[2];
				if ( preg_match( '/new (tab|window)/i', $open . ' ' . $inner ) ) {
					return $m[0];
				}
				if ( preg_match( '/\baria-label\s*=\s*(["\'])(.*?)\1/is', $open, $label ) ) {
					$open = str_replace( $label[0], 'aria-label=' . $label[1] . esc_attr( $label[2] . ' ' . $note ) . $label[1], $open );
					return $open . $inner . $m[3];
				}
				if ( '' === self::link_text( $inner ) && false === stripos( $inner, '<img' ) && false === stripos( $inner, '<svg' ) ) {
					return $m[0];
				}
				return $open . $inner . '<span class="plainly-sr"> ' . esc_html( $note ) . '</span>' . $m[3];
			},
			$html
		);
	}

	/**
	 * Give embedded content without a title a title from its address.
	 *
	 * @param string $html Page body.
	 * @return string
	 */
	public static function fix_iframe_titles( $html ) {
		return (string) preg_replace_callback(
			'#<iframe\b[^>]*>#i',
			static function ( $m ) {
				$tag = $m[0];
				if ( preg_match( '/\btitle\s*=\s*(["\'])\s*\S/i', $tag ) || preg_match( '/\baria-label(ledby)?\s*=/i', $tag ) ) {
					return $tag;
				}
				$host = '';
				if ( preg_match( '/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $src ) ) {
					$host = (string) wp_parse_url( html_entity_decode( $src[2] ), PHP_URL_HOST );
					$host = preg_replace( '/^www\./i', '', $host );
				}
				/* translators: %s: website the content comes from, such as youtube.com */
				$title = '' !== $host ? sprintf( __( 'Embedded content from %s', 'plainly-accessible' ), $host ) : __( 'Embedded content', 'plainly-accessible' );
				$tag   = preg_replace( '/\stitle\s*=\s*(["\'])\s*\1/i', '', $tag );
				return preg_replace( '/^<iframe\b/i', '<iframe title="' . esc_attr( $title ) . '"', $tag );
			},
			$html
		);
	}

	/**
	 * Social sites recognised by their address.
	 *
	 * @return array<string, string> Domain => name.
	 */
	private static function social_sites() {
		return array(
			'facebook.com'  => 'Facebook',
			'instagram.com' => 'Instagram',
			'twitter.com'   => 'X (Twitter)',
			'x.com'         => 'X (Twitter)',
			'linkedin.com'  => 'LinkedIn',
			'youtube.com'   => 'YouTube',
			'youtu.be'      => 'YouTube',
			'tiktok.com'    => 'TikTok',
			'pinterest.com' => 'Pinterest',
			'threads.net'   => 'Threads',
			'bsky.app'      => 'Bluesky',
			'mastodon.social' => 'Mastodon',
			'github.com'    => 'GitHub',
			'wa.me'         => 'WhatsApp',
			'whatsapp.com'  => 'WhatsApp',
			'snapchat.com'  => 'Snapchat',
			'reddit.com'    => 'Reddit',
			'vimeo.com'     => 'Vimeo',
			'discord.gg'    => 'Discord',
			'discord.com'   => 'Discord',
			'tumblr.com'    => 'Tumblr',
			'yelp.com'      => 'Yelp',
		);
	}

	/**
	 * Name social links that show only an icon.
	 *
	 * @param string $html Page body.
	 * @return string
	 */
	public static function fix_social_links( $html ) {
		$sites = self::social_sites();
		return (string) preg_replace_callback(
			'#(<a\b[^>]*\bhref\s*=\s*(["\'])(https?://[^"\']+)\2[^>]*>)(.*?)(</a>)#is',
			static function ( $m ) use ( $sites ) {
				$open  = $m[1];
				$inner = $m[4];
				if ( preg_match( '/\baria-label(ledby)?\s*=|\btitle\s*=\s*(["\'])\s*\S/i', $open ) || '' !== self::link_text( $inner ) ) {
					return $m[0];
				}
				// An image with a description, or an SVG with a title, already names it.
				if ( preg_match( '/<img\b[^>]*\balt\s*=\s*(["\'])\s*\S/i', $inner ) || preg_match( '/<title\b|aria-label\s*=/i', $inner ) ) {
					return $m[0];
				}
				$host = strtolower( (string) wp_parse_url( html_entity_decode( $m[3] ), PHP_URL_HOST ) );
				$host = preg_replace( '/^(www|m)\./', '', $host );
				foreach ( $sites as $domain => $name ) {
					if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
						return preg_replace( '/^<a\b/i', '<a aria-label="' . esc_attr( $name ) . '"', $open ) . $inner . $m[5];
					}
				}
				return $m[0];
			},
			$html
		);
	}

	/**
	 * Add the post title, hidden from view, to "Read more" style links that
	 * point at a post or page on this site.
	 *
	 * @param string $html Page body.
	 * @return string
	 */
	public static function fix_read_more_links( $html ) {
		$looked_up = 0;
		$cache     = array();
		return (string) preg_replace_callback(
			'#(<a\b[^>]*\bhref\s*=\s*(["\'])([^"\']+)\2[^>]*>)(.*?)(</a>)#is',
			static function ( $m ) use ( &$looked_up, &$cache ) {
				$text = self::link_text( $m[4] );
				if ( ! preg_match( '/^(read more|continue reading|learn more|more|keep reading|read the rest|read full (post|article|story))\s*([»›→…]|\.\.\.|&raquo;)?$/iu', rtrim( $text, " \t\n\r\0\x0B" ) ) ) {
					return $m[0];
				}
				if ( preg_match( '/\baria-label(ledby)?\s*=/i', $m[1] ) || preg_match( '/screen-reader-text|plainly-sr|sr-only/i', $m[4] ) ) {
					return $m[0];
				}
				$url = html_entity_decode( $m[3] );
				if ( ! isset( $cache[ $url ] ) ) {
					if ( $looked_up >= 50 ) {
						return $m[0];
					}
					++$looked_up;
					$id            = url_to_postid( $url );
					$cache[ $url ] = $id ? wp_strip_all_tags( get_the_title( $id ) ) : '';
				}
				if ( '' === $cache[ $url ] ) {
					return $m[0];
				}
				/* translators: %s: post title */
				$extra = sprintf( __( ': %s', 'plainly-accessible' ), $cache[ $url ] );
				return $m[1] . $m[4] . '<span class="plainly-sr">' . esc_html( $extra ) . '</span>' . $m[5];
			},
			$html
		);
	}
}
