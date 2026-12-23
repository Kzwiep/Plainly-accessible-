<?php
/**
 * The places links can be: posts and pages, comments, menus and widgets.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and saves the text that holds the links. A source has one or more
 * fields, and a field is either HTML or a single address.
 */
class Plainly_Linked_Sources {

	/**
	 * Site Editor content that can hold links. Always checked.
	 */
	const SITE_TYPES = array( 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' );

	/**
	 * Post types to check.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		/**
		 * Post types whose links are checked.
		 *
		 * @param string[] $types Post types.
		 */
		return (array) apply_filters( 'plainly_linked_post_types', array_merge( (array) Plainly_Linked_Settings::get( 'types' ), self::SITE_TYPES ) );
	}

	/**
	 * Post statuses to check.
	 *
	 * @return string[]
	 */
	public static function post_statuses() {
		return Plainly_Linked_Settings::get( 'drafts' )
			? array( 'publish', 'private', 'draft', 'pending', 'future' )
			: array( 'publish' );
	}

	/**
	 * The next few source IDs of a type.
	 *
	 * @param string $type  post, comment, menu or widget.
	 * @param int    $after Last ID done (or position, for widgets).
	 * @param int    $limit How many.
	 * @return array{ids:string[],next:int,done:bool}
	 */
	public static function ids( $type, $after, $limit ) {
		global $wpdb;
		$ids = array();

		if ( 'widget' === $type ) {
			$ids = array_keys( self::widgets() );
			return array(
				'ids'  => $ids,
				'next' => 0,
				'done' => true,
			);
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Walks by ID so long lists stay fast. The interpolated part is only placeholders.
		if ( 'comment' === $type ) {
			if ( Plainly_Linked_Settings::get( 'comments' ) ) {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM %i WHERE comment_ID > %d AND comment_approved = '1' AND comment_type IN ( 'comment', '' ) ORDER BY comment_ID LIMIT %d", $wpdb->comments, $after, $limit ) );
			}
		} else {
			$types    = 'menu' === $type ? array( 'nav_menu_item' ) : self::post_types();
			$statuses = 'menu' === $type ? array( 'publish' ) : self::post_statuses();
			$in_type  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			$in_stat  = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
			$ids      = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM %i WHERE ID > %d AND post_type IN ( $in_type ) AND post_status IN ( $in_stat ) ORDER BY ID LIMIT %d",
					array_merge( array( $wpdb->posts, $after ), $types, $statuses, array( $limit ) )
				)
			);
		}
		// phpcs:enable

		return array(
			'ids'  => $ids,
			'next' => $ids ? (int) end( $ids ) : $after,
			'done' => count( $ids ) < $limit,
		);
	}

	/**
	 * Text and link widgets that are in use.
	 *
	 * @return array Widget ID => sidebar name.
	 */
	private static function widgets() {
		global $wp_registered_sidebars;
		$out = array();
		foreach ( (array) get_option( 'sidebars_widgets', array() ) as $sidebar => $widgets ) {
			if ( 'wp_inactive_widgets' === $sidebar || ! is_array( $widgets ) || ! isset( $wp_registered_sidebars[ $sidebar ] ) ) {
				continue;
			}
			foreach ( $widgets as $widget ) {
				if ( preg_match( '/^(block|text|custom_html|media_image)-\d+$/', $widget ) ) {
					$out[ $widget ] = $wp_registered_sidebars[ $sidebar ]['name'];
				}
			}
		}
		return $out;
	}

	/**
	 * A widget's saved settings.
	 *
	 * @param string $id Widget ID, such as "text-2".
	 * @return array{option:string,number:int,all:array}
	 */
	private static function widget( $id ) {
		preg_match( '/^(.+)-(\d+)$/', $id, $m );
		$option = 'widget_' . ( isset( $m[1] ) ? $m[1] : '' );
		$all    = get_option( $option, array() );
		return array(
			'option' => $option,
			'number' => isset( $m[2] ) ? (int) $m[2] : 0,
			'all'    => is_array( $all ) ? $all : array(),
		);
	}

	/**
	 * The fields of a source that can hold links.
	 *
	 * @param string $type Source type.
	 * @param string $id   Source ID.
	 * @return array Name => array( 'html' | 'link' | 'image', value ).
	 */
	public static function fields( $type, $id ) {
		$fields = array();
		if ( 'post' === $type ) {
			$post = get_post( (int) $id );
			if ( $post ) {
				$fields['content'] = array( 'html', $post->post_content );
			}
		} elseif ( 'comment' === $type ) {
			$comment = get_comment( (int) $id );
			if ( $comment ) {
				$fields['content'] = array( 'html', $comment->comment_content );
				$fields['author']  = array( 'link', $comment->comment_author_url );
			}
		} elseif ( 'menu' === $type ) {
			// Menu items for a page follow that page by themselves. Only typed-in addresses can break.
			if ( 'custom' === get_post_meta( (int) $id, '_menu_item_type', true ) ) {
				$fields['url'] = array( 'link', (string) get_post_meta( (int) $id, '_menu_item_url', true ) );
			}
		} elseif ( 'widget' === $type ) {
			$widget = self::widget( $id );
			$data   = isset( $widget['all'][ $widget['number'] ] ) ? (array) $widget['all'][ $widget['number'] ] : array();
			foreach ( array(
				'content'  => 'html',
				'text'     => 'html',
				'url'      => 'image',
				'link_url' => 'link',
			) as $name => $kind ) {
				if ( ! empty( $data[ $name ] ) && is_string( $data[ $name ] ) ) {
					$fields[ $name ] = array( $kind, $data[ $name ] );
				}
			}
		}

		/**
		 * The places in a source that can hold links. Add-ons can add their own,
		 * with a kind of their own, and find the links in them with the
		 * plainly_linked_found filter.
		 *
		 * @param array  $fields Name => array( kind, value ).
		 * @param string $type   Source type.
		 * @param string $id     Source ID.
		 */
		return (array) apply_filters( 'plainly_linked_fields', $fields, $type, $id );
	}

	/**
	 * Save one field.
	 *
	 * @param string $type  Source type.
	 * @param string $id    Source ID.
	 * @param string $field Field name.
	 * @param string $value New value.
	 * @return bool
	 */
	public static function save_field( $type, $id, $field, $value ) {
		/**
		 * Lets add-ons save the fields they added.
		 *
		 * @param bool|null $saved True or false once handled, null to carry on.
		 * @param string    $type  Source type.
		 * @param string    $id    Source ID.
		 * @param string    $field Field name.
		 * @param string    $value New value.
		 */
		$saved = apply_filters( 'plainly_linked_save_field', null, $type, $id, $field, $value );
		if ( null !== $saved ) {
			return (bool) $saved;
		}
		if ( 'post' === $type ) {
			$done = wp_update_post(
				wp_slash(
					array(
						'ID'           => (int) $id,
						'post_content' => $value,
					)
				),
				true
			);
			return $done && ! is_wp_error( $done );
		}
		if ( 'comment' === $type ) {
			$done = wp_update_comment(
				wp_slash(
					array(
						'comment_ID' => (int) $id,
						'author' === $field ? 'comment_author_url' : 'comment_content' => $value,
					)
				),
				true
			);
			return ! is_wp_error( $done );
		}
		if ( 'menu' === $type ) {
			return (bool) update_post_meta( (int) $id, '_menu_item_url', wp_slash( sanitize_url( $value ) ) );
		}
		if ( 'widget' === $type ) {
			$widget = self::widget( $id );
			if ( ! isset( $widget['all'][ $widget['number'] ][ $field ] ) ) {
				return false;
			}
			$widget['all'][ $widget['number'] ][ $field ] = $value;
			return update_option( $widget['option'], $widget['all'] );
		}
		return false;
	}

	/**
	 * Can this link be changed from the list?
	 *
	 * @param object $row Link row.
	 * @return bool
	 */
	public static function can_change( $row ) {
		// Elementor shows its own copy of a page, so a change to the page's text would never reach visitors.
		$can = 'link' === $row->kind && ! ( 'post' === $row->source_type && 'content' === $row->field && self::is_elementor( $row->source_id ) );

		/**
		 * Whether a link can be changed from the list.
		 *
		 * @param bool   $can Can it?
		 * @param object $row Link row.
		 */
		return (bool) apply_filters( 'plainly_linked_can_change', $can, $row );
	}

	/**
	 * Is this page built with Elementor?
	 *
	 * @param int|string $id Post ID.
	 * @return bool
	 */
	public static function is_elementor( $id ) {
		return defined( 'ELEMENTOR_VERSION' ) && 'builder' === get_post_meta( (int) $id, '_elementor_edit_mode', true );
	}

	/**
	 * May this person change this source?
	 *
	 * @param string $type Source type.
	 * @param string $id   Source ID.
	 * @return bool
	 */
	public static function can_edit( $type, $id ) {
		if ( 'post' === $type ) {
			return current_user_can( 'edit_post', (int) $id );
		}
		if ( 'comment' === $type ) {
			return current_user_can( 'edit_comment', (int) $id );
		}
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Find every link in a source and record it.
	 *
	 * @param string $type Source type.
	 * @param string $id   Source ID.
	 * @param int    $scan Scan number.
	 */
	public static function collect( $type, $id, $scan ) {
		$base  = 'post' === $type ? (string) get_permalink( (int) $id ) : home_url( '/' );
		$items = array();
		foreach ( self::fields( $type, $id ) as $name => $field ) {
			if ( 'html' === $field[0] ) {
				$found = Plainly_Linked_Html::find( $field[1] );
			} elseif ( ! in_array( $field[0], array( 'link', 'image' ), true ) ) {
				$found = array();
			} else {
				$found = array(
					array(
						'kind'      => $field[0],
						'raw'       => $field[1],
						'nth'       => 0,
						'label'     => '',
						'block'     => '',
						'heading'   => '',
						'removable' => 'comment' === $type,
					),
				);
			}
			/**
			 * The links found in one field.
			 *
			 * @param array  $found Links. Each has kind, raw, nth, label, block, heading and removable, and can have place.
			 * @param array  $field Kind and value of the field.
			 * @param string $name  Field name.
			 * @param string $type  Source type.
			 * @param string $id    Source ID.
			 */
			$found = (array) apply_filters( 'plainly_linked_found', $found, $field, $name, $type, $id );
			foreach ( $found as $item ) {
				$url = self::absolute( $item['raw'], $base );
				if ( '' === $url || ! self::wanted( $url, $item['kind'] ) ) {
					continue;
				}
				$item['url']   = $url;
				$item['field'] = $name;
				$item['place'] = isset( $item['place'] ) ? $item['place'] : self::place( $item );
				$items[]       = $item;
			}
		}
		Plainly_Linked_Store::save_source( $type, (string) $id, $items, $scan );
	}

	/**
	 * Has the owner asked for this kind of address to be checked?
	 *
	 * @param string $url  Full address.
	 * @param string $kind "link" or "image".
	 * @return bool
	 */
	private static function wanted( $url, $kind ) {
		if ( 'image' === $kind && ! Plainly_Linked_Settings::get( 'images' ) ) {
			return false;
		}
		if ( ! Plainly_Linked_Settings::get( 'external' ) && ! Plainly_Linked_Checker::is_internal( $url ) ) {
			return false;
		}
		return ! Plainly_Linked_Settings::is_skipped( $url );
	}

	/**
	 * Turn an address as written into a full web address.
	 *
	 * @param string $raw  Address as written.
	 * @param string $base Address of the page it is on.
	 * @return string Empty if it isn't a web address (email, phone, a spot on the same page).
	 */
	public static function absolute( $raw, $base ) {
		$raw = trim( $raw );
		if ( '' === $raw || '#' === $raw[0] ) {
			return '';
		}
		if ( preg_match( '~^([a-z][a-z0-9+.-]*):~i', $raw, $m ) && ! in_array( strtolower( $m[1] ), array( 'http', 'https' ), true ) ) {
			// "localhost:8080/page" has no scheme, but nobody links to that on purpose.
			return '';
		}
		if ( 0 === strpos( $raw, '//' ) ) {
			$raw = ( is_ssl() || 0 === strpos( home_url(), 'https:' ) ? 'https:' : 'http:' ) . $raw;
		}
		$url = preg_match( '~^https?://~i', $raw ) ? $raw : WP_Http::make_absolute_url( $raw, $base ? $base : home_url( '/' ) );
		$url = preg_replace( '/#.*$/s', '', $url );
		return str_replace( ' ', '%20', $url );
	}

	/**
	 * Describe the spot inside a source.
	 *
	 * @param array $item Link found.
	 * @return string
	 */
	private static function place( $item ) {
		if ( 'author' === $item['field'] ) {
			return __( 'The commenter’s website', 'plainly-linked' );
		}
		$block = '';
		if ( '' !== $item['block'] ) {
			$name  = false === strpos( $item['block'], '/' ) ? 'core/' . $item['block'] : $item['block'];
			$type  = WP_Block_Type_Registry::get_instance()->get_registered( $name );
			$block = $type && $type->title ? $type->title : ucwords( str_replace( array( '-', '/' ), ' ', $item['block'] ) );
		}
		if ( $block && '' !== $item['heading'] ) {
			/* translators: 1: block name, such as Paragraph. 2: heading text. */
			return sprintf( __( '%1$s block, under the heading “%2$s”', 'plainly-linked' ), $block, wp_html_excerpt( $item['heading'], 80, '…' ) );
		}
		if ( $block ) {
			/* translators: %s: block name, such as Paragraph. */
			return sprintf( __( '%s block', 'plainly-linked' ), $block );
		}
		if ( '' !== $item['heading'] ) {
			/* translators: %s: heading text. */
			return sprintf( __( 'Under the heading “%s”', 'plainly-linked' ), wp_html_excerpt( $item['heading'], 80, '…' ) );
		}
		return '';
	}

	/**
	 * Name of a source and where to edit or see it.
	 *
	 * @param object $row Link row.
	 * @return array{title:string,type:string,edit:string,view:string}
	 */
	public static function describe( $row ) {
		$out = array(
			'title' => '',
			'type'  => '',
			'edit'  => '',
			'view'  => '',
		);
		$id  = (int) $row->source_id;

		if ( 'post' === $row->source_type ) {
			$post = get_post( $id );
			if ( ! $post ) {
				return $out;
			}
			$type         = get_post_type_object( $post->post_type );
			$title        = get_the_title( $post );
			$out['title'] = '' !== $title ? $title : __( '(no title)', 'plainly-linked' );
			$out['type']  = $type ? $type->labels->singular_name : '';
			$out['edit']  = (string) get_edit_post_link( $post, 'raw' );
			if ( $out['edit'] && ! in_array( $post->post_type, self::SITE_TYPES, true ) ) {
				$out['edit'] = add_query_arg( 'plainly_linked', (int) $row->id, $out['edit'] );
			}
			if ( 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ) {
				$out['view'] = (string) get_permalink( $post );
			}
		} elseif ( 'comment' === $row->source_type ) {
			$comment = get_comment( $id );
			if ( $comment ) {
				/* translators: 1: person's name. 2: post title. */
				$out['title'] = sprintf( __( 'Comment by %1$s on “%2$s”', 'plainly-linked' ), $comment->comment_author ? $comment->comment_author : __( 'Anonymous', 'plainly-linked' ), get_the_title( $comment->comment_post_ID ) );
				$out['edit']  = admin_url( 'comment.php?action=editcomment&c=' . $id );
				$out['view']  = (string) get_comment_link( $comment );
			}
		} elseif ( 'menu' === $row->source_type ) {
			$menus = wp_get_object_terms( $id, 'nav_menu' );
			$menu  = ! is_wp_error( $menus ) && $menus ? $menus[0] : null;
			/* translators: 1: menu name. 2: menu item name. */
			$out['title'] = sprintf( __( 'Menu “%1$s”, item “%2$s”', 'plainly-linked' ), $menu ? $menu->name : '', get_the_title( $id ) );
			$out['edit']  = admin_url( 'nav-menus.php' . ( $menu ? '?action=edit&menu=' . $menu->term_id : '' ) );
		} elseif ( 'widget' === $row->source_type ) {
			$widgets = self::widgets();
			/* translators: %s: widget area name, such as Footer. */
			$out['title'] = sprintf( __( 'Widget in “%s”', 'plainly-linked' ), isset( $widgets[ $row->source_id ] ) ? $widgets[ $row->source_id ] : '' );
			$out['edit']  = admin_url( 'widgets.php' );
		}
		/**
		 * Name of a source and where to edit or see it.
		 *
		 * @param array  $out Title, type, edit and view.
		 * @param object $row Link row.
		 */
		return (array) apply_filters( 'plainly_linked_describe', $out, $row );
	}
}
