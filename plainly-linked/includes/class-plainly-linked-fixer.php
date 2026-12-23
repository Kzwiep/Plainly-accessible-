<?php
/**
 * Changes or removes one link in one place, with Undo.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every change can be undone for a day, and posts keep a normal revision too.
 */
class Plainly_Linked_Fixer {

	/**
	 * Change or remove a link.
	 *
	 * @param object      $row Link row.
	 * @param string|null $new New address, or null to remove the link.
	 * @return string|WP_Error Undo code.
	 */
	public static function apply( $row, $new ) {
		$fields = Plainly_Linked_Sources::fields( $row->source_type, $row->source_id );
		$gone   = new WP_Error( 'changed', __( 'This link isn’t there any more. Someone may have edited the page since the last check. Press “Check my site” to refresh the list.', 'plainly-linked' ) );
		if ( ! isset( $fields[ $row->field ] ) ) {
			return $gone;
		}
		list( $kind, $before ) = $fields[ $row->field ];

		if ( 'html' !== $kind ) {
			if ( $before !== $row->raw ) {
				return $gone;
			}
			if ( null === $new && ! $row->removable ) {
				return new WP_Error( 'cannot', __( 'This one can only be removed in the editor.', 'plainly-linked' ) );
			}
			$after = (string) $new;
		} else {
			if ( self::would_strip( $row->source_type, $before ) ) {
				return new WP_Error( 'cannot', __( 'This page has code that your account isn’t allowed to save. Ask an administrator to make this change.', 'plainly-linked' ) );
			}
			$after = null === $new
				? Plainly_Linked_Html::unlink( $before, $row->raw, (int) $row->nth )
				: Plainly_Linked_Html::change( $before, $row->kind, $row->raw, (int) $row->nth, $new );
			if ( null === $after ) {
				return $gone;
			}
		}
		if ( $after === $before ) {
			return new WP_Error( 'same', __( 'That is the same address as before.', 'plainly-linked' ) );
		}

		if ( ! Plainly_Linked_Sources::save_field( $row->source_type, $row->source_id, $row->field, $after ) ) {
			return new WP_Error( 'failed', __( 'WordPress couldn’t save the change. Please try again.', 'plainly-linked' ) );
		}
		$saved = Plainly_Linked_Sources::fields( $row->source_type, $row->source_id );
		$token = wp_generate_password( 20, false );
		set_transient(
			'plainly_linked_undo_' . $token,
			array(
				'user'   => get_current_user_id(),
				'type'   => $row->source_type,
				'id'     => $row->source_id,
				'field'  => $row->field,
				'before' => $before,
				'after'  => md5( isset( $saved[ $row->field ] ) ? $saved[ $row->field ][1] : '' ),
				// What we knew about the old address, so Undo brings that back too.
				'hash'   => $row->url_hash,
				'result' => array_intersect_key( (array) $row, array_flip( array( 'result', 'grp', 'code', 'final_url', 'trouble_since', 'checked_at', 'checked_scan', 'emailed' ) ) ),
			),
			DAY_IN_SECONDS
		);
		self::refresh( $row->source_type, $row->source_id );
		return $token;
	}

	/**
	 * Put the last change back.
	 *
	 * @param string $token Undo code.
	 * @return true|WP_Error
	 */
	public static function undo( $token ) {
		$key  = 'plainly_linked_undo_' . $token;
		$undo = get_transient( $key );
		if ( ! is_array( $undo ) || get_current_user_id() !== $undo['user'] || ! Plainly_Linked_Sources::can_edit( $undo['type'], $undo['id'] ) ) {
			return new WP_Error( 'old', __( 'This change can’t be undone from here any more. Open the page in the editor and look under Revisions.', 'plainly-linked' ) );
		}
		$now = Plainly_Linked_Sources::fields( $undo['type'], $undo['id'] );
		if ( ! isset( $now[ $undo['field'] ] ) || md5( $now[ $undo['field'] ][1] ) !== $undo['after'] ) {
			return new WP_Error( 'edited', __( 'The page was edited after this change, so undoing it would lose those edits. Open the page in the editor and look under Revisions.', 'plainly-linked' ) );
		}
		if ( ! Plainly_Linked_Sources::save_field( $undo['type'], $undo['id'], $undo['field'], $undo['before'] ) ) {
			return new WP_Error( 'failed', __( 'WordPress couldn’t save the change. Please try again.', 'plainly-linked' ) );
		}
		delete_transient( $key );
		self::refresh( $undo['type'], $undo['id'] );
		Plainly_Linked_Store::restore_result( $undo['hash'], $undo['result'] );
		return true;
	}

	/**
	 * Would saving as this person remove code from the content?
	 *
	 * @param string $type    Source type.
	 * @param string $content Content as it is now.
	 * @return bool
	 */
	private static function would_strip( $type, $content ) {
		if ( current_user_can( 'unfiltered_html' ) || 'comment' === $type ) {
			return false;
		}
		return wp_unslash( wp_filter_post_kses( wp_slash( $content ) ) ) !== $content;
	}

	/**
	 * Read a source again after a change.
	 *
	 * @param string $type Source type.
	 * @param string $id   Source ID.
	 */
	private static function refresh( $type, $id ) {
		// Posts are read again by the save itself.
		if ( 'post' !== $type ) {
			Plainly_Linked_Sources::collect( $type, $id, Plainly_Linked_Scan::state()['number'] );
		}
	}

	/**
	 * The best guess at a replacement.
	 *
	 * @param object $row Link row.
	 * @return array{url:string,why:string}|null
	 */
	public static function suggest( $row ) {
		if ( 'moved' === $row->result && $row->final_url ) {
			return array(
				'url' => $row->final_url,
				'why' => __( 'The new address of the same page', 'plainly-linked' ),
			);
		}
		if ( 'typo' === $row->result ) {
			return array(
				'url' => 'https://' . preg_replace( '~^https?:?/*~i', '', trim( $row->raw, " \n\r\t" ) ),
				'why' => __( 'The same address, with the start corrected', 'plainly-linked' ),
			);
		}
		if ( 'link' !== $row->kind || ! Plainly_Linked_Checker::is_internal( $row->url ) || 'missing' === $row->result ) {
			return null;
		}

		$slug  = sanitize_title( basename( (string) wp_parse_url( $row->url, PHP_URL_PATH ) ) );
		$words = array_filter(
			explode( '-', $slug ),
			function ( $word ) {
				return strlen( $word ) > 3;
			}
		);
		usort(
			$words,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		$best  = null;
		$score = 55;
		foreach ( array_slice( $words, 0, 2 ) as $word ) {
			$posts = get_posts(
				array(
					'post_type'      => array_keys( Plainly_Linked_Settings::content_types() ),
					'post_status'    => 'publish',
					's'              => $word,
					'posts_per_page' => 30,
				)
			);
			foreach ( $posts as $post ) {
				similar_text( $slug, $post->post_name, $percent );
				if ( $percent > $score ) {
					$score = $percent;
					$best  = $post;
				}
			}
		}
		return $best ? array(
			'url' => get_permalink( $best ),
			/* translators: %s: page title. */
			'why' => sprintf( __( 'Your page “%s” has a similar name', 'plainly-linked' ), get_the_title( $best ) ),
		) : null;
	}

	/**
	 * Tidy an address someone typed.
	 *
	 * @param string $typed What they typed.
	 * @return string Empty if it can't be used.
	 */
	public static function clean( $typed ) {
		$typed = trim( $typed, " \n\r\t" );
		if ( preg_match( '~^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(/|$)~i', $typed ) ) {
			$typed = 'https://' . $typed;
		}
		if ( ! preg_match( '~^(https?://[^/\s]+|/|#|mailto:.+@|tel:[+0-9])~i', $typed ) ) {
			return '';
		}
		return sanitize_url( $typed, array( 'http', 'https', 'mailto', 'tel' ) );
	}
}
