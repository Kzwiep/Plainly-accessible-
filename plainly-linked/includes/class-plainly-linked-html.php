<?php
/**
 * Finds links and pictures in a piece of content, and edits one of them
 * without touching anything around it.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads content with WordPress's own HTML reader. It knows about blocks, so each
 * link can say which block it is in and which heading it is under.
 */
class Plainly_Linked_Html extends WP_HTML_Tag_Processor {

	/**
	 * Blocks that keep their address in the block settings instead of the HTML.
	 */
	const SETTING_BLOCKS = array( 'navigation-link', 'navigation-submenu', 'social-link' );

	/**
	 * Every link and picture, in order.
	 *
	 * @param string $html Content.
	 * @return array Each with kind, raw, nth, label, block, heading, removable.
	 */
	public static function find( $html ) {
		$items = array();
		$p     = new self( $html );
		$p->walk(
			function ( $item ) use ( &$items ) {
				unset( $item['tag'], $item['comment'] );
				$items[] = $item;
				return false;
			}
		);
		// Words inside a link are only known once the link ends.
		foreach ( $items as $i => $item ) {
			if ( isset( $p->labels[ $i ] ) ) {
				$items[ $i ]['label'] = trim( preg_replace( '/\s+/u', ' ', $p->labels[ $i ] ) );
			}
		}
		return $items;
	}

	/**
	 * Words found inside each link, by item number.
	 *
	 * @var array
	 */
	private $labels = array();

	/**
	 * Go through the content and hand each link or picture to a callback.
	 * Stops when the callback returns true.
	 *
	 * @param callable $found Gets the item, returns true to stop.
	 * @return array|null The item it stopped at.
	 */
	private function walk( $found ) {
		$blocks  = array();
		$heading = '';
		$in_head = false;
		$in_link = null;
		$count   = -1;
		$seen    = array();

		while ( $this->next_token() ) {
			$type = $this->get_token_type();

			if ( '#text' === $type ) {
				if ( $in_head ) {
					$heading .= $this->get_modifiable_text();
				}
				if ( null !== $in_link ) {
					$this->labels[ $in_link ] .= $this->get_modifiable_text();
				}
				continue;
			}

			if ( '#comment' === $type ) {
				$text = trim( $this->get_modifiable_text() );
				if ( preg_match( '~^/wp:~', $text ) ) {
					array_pop( $blocks );
					continue;
				}
				if ( ! preg_match( '~^wp:([a-z][a-z0-9_/-]*)\s*(\{.*\})?\s*(/)?$~s', $text, $m ) ) {
					continue;
				}
				$name = preg_replace( '~^core/~', '', $m[1] );
				$this->set_bookmark( 'here' );
				$span  = $this->bookmarks['here'];
				$block = array(
					'name'  => $name,
					'start' => $span->start,
					'len'   => $span->length,
				);
				if ( empty( $m[3] ) ) {
					$blocks[] = $block;
				}
				if ( in_array( $name, self::SETTING_BLOCKS, true ) && ! empty( $m[2] ) ) {
					$attrs = json_decode( $m[2], true );
					if ( ! empty( $attrs['url'] ) && is_string( $attrs['url'] ) ) {
						$item = array(
							'kind'      => 'link',
							'raw'       => $attrs['url'],
							'label'     => isset( $attrs['label'] ) ? wp_strip_all_tags( (string) $attrs['label'] ) : ( isset( $attrs['service'] ) ? (string) $attrs['service'] : '' ),
							'block'     => $name,
							'heading'   => '',
							'removable' => false,
							'tag'       => null,
							'comment'   => $block,
						);
						++$count;
						$item['nth'] = $this->nth( $seen, $item );
						if ( $found( $item ) ) {
							return $item;
						}
					}
				}
				continue;
			}

			if ( '#tag' !== $type ) {
				continue;
			}

			$tag = $this->get_tag();
			if ( preg_match( '/^H[1-6]$/', $tag ) ) {
				$in_head = ! $this->is_tag_closer();
				if ( $in_head ) {
					$heading = '';
				}
				continue;
			}
			if ( 'A' === $tag && $this->is_tag_closer() ) {
				$in_link = null;
				continue;
			}
			if ( $this->is_tag_closer() || ( 'A' !== $tag && 'IMG' !== $tag ) ) {
				continue;
			}

			$alt = 'IMG' === $tag ? $this->get_attribute( 'alt' ) : '';
			if ( is_string( $alt ) && '' !== $alt && null !== $in_link ) {
				$this->labels[ $in_link ] .= ' ' . $alt;
			}
			$raw = $this->get_attribute( 'A' === $tag ? 'href' : 'src' );
			if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
				if ( 'A' === $tag ) {
					$in_link = null;
				}
				continue;
			}

			$block = $blocks ? end( $blocks ) : null;
			$name  = $block ? $block['name'] : '';
			$this->set_bookmark( 'here' );
			$item = array(
				'kind'      => 'A' === $tag ? 'link' : 'image',
				'raw'       => $raw,
				'label'     => is_string( $alt ) ? $alt : '',
				'block'     => $name,
				'heading'   => $in_head ? '' : trim( preg_replace( '/\s+/u', ' ', $heading ) ),
				'removable' => 'A' === $tag && 'file' !== $name,
				'tag'       => array(
					'start' => $this->bookmarks['here']->start,
					'len'   => $this->bookmarks['here']->length,
				),
				'comment'   => $block,
			);
			++$count;
			if ( 'A' === $tag ) {
				$in_link                = $count;
				$this->labels[ $count ] = '';
			}
			$item['nth'] = $this->nth( $seen, $item );
			if ( $found( $item ) ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * Count repeats of the same address.
	 *
	 * @param array $seen Running counts.
	 * @param array $item Item.
	 * @return int 0 for the first, 1 for the second, and so on.
	 */
	private function nth( &$seen, $item ) {
		$key          = $item['kind'] . '|' . $item['raw'];
		$seen[ $key ] = isset( $seen[ $key ] ) ? $seen[ $key ] + 1 : 0;
		return $seen[ $key ];
	}

	/**
	 * Change one address.
	 *
	 * @param string $html Content.
	 * @param string $kind "link" or "image".
	 * @param string $raw  Address as written now.
	 * @param int    $nth  Which one, counting from 0.
	 * @param string $new  New address.
	 * @return string|null New content, or null if the link isn't there any more.
	 */
	public static function change( $html, $kind, $raw, $nth, $new ) {
		$p    = new self( $html );
		$item = $p->locate( $kind, $raw, $nth );
		if ( ! $item ) {
			return null;
		}
		$out = $html;
		if ( $item['tag'] ) {
			$p->set_attribute( 'image' === $kind ? 'src' : 'href', $new );
			$out = $p->get_updated_html();
			// WordPress writes "&" as "&#038;". Use the form the block editor writes.
			$out = str_replace( '"' . esc_url( $new ) . '"', '"' . str_replace( '&#038;', '&amp;', esc_url( $new ) ) . '"', $out );
		}
		// Some blocks (Cover, File, menu links) also keep the address in their settings, which come before the tag.
		if ( $item['comment'] ) {
			$start   = $item['comment']['start'];
			$len     = $item['comment']['len'];
			$comment = substr( $html, $start, $len );
			$quote   = function ( $value ) {
				return substr( serialize_block_attributes( array( $value ) ), 1, -1 );
			};
			$changed = str_replace( array( $quote( $raw ), wp_json_encode( $raw ) ), $quote( $new ), $comment );
			if ( ! $item['tag'] && $changed === $comment ) {
				return null;
			}
			$out = substr( $out, 0, $start ) . $changed . substr( $out, $start + $len );
		}
		return $out;
	}

	/**
	 * Remove one link and keep its words.
	 *
	 * @param string $html Content.
	 * @param string $raw  Address as written now.
	 * @param int    $nth  Which one, counting from 0.
	 * @return string|null New content, or null if the link isn't there any more.
	 */
	public static function unlink( $html, $raw, $nth ) {
		$p    = new self( $html );
		$item = $p->locate( 'link', $raw, $nth );
		if ( ! $item || ! $item['removable'] ) {
			return null;
		}
		// A Button block needs its tag to stay a button, so only the address goes.
		if ( 'button' === $item['block'] ) {
			$p->remove_attribute( 'href' );
			$p->remove_attribute( 'target' );
			$p->remove_attribute( 'rel' );
			return $p->get_updated_html();
		}
		$start = $item['tag']['start'];
		$end   = $start + $item['tag']['len'];
		while ( $p->next_tag(
			array(
				'tag_name'    => 'A',
				'tag_closers' => 'visit',
			)
		) ) {
			if ( ! $p->is_tag_closer() ) {
				return null;
			}
			$p->set_bookmark( 'end' );
			$close = $p->bookmarks['end'];
			return substr( $html, 0, $start ) . substr( $html, $end, $close->start - $end ) . substr( $html, $close->start + $close->length );
		}
		return null;
	}

	/**
	 * Move to one link or picture.
	 *
	 * @param string $kind "link" or "image".
	 * @param string $raw  Address as written.
	 * @param int    $nth  Which one, counting from 0.
	 * @return array|null
	 */
	private function locate( $kind, $raw, $nth ) {
		return $this->walk(
			function ( $item ) use ( $kind, $raw, $nth ) {
				return $kind === $item['kind'] && $raw === $item['raw'] && (int) $nth === $item['nth'];
			}
		);
	}
}
