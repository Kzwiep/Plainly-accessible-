<?php
/**
 * The one table this plugin uses. One row is one link in one place.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This class is the only place that touches the plugin's own table, and results must be current.

/**
 * Reads and writes link rows.
 */
class Plainly_Linked_Store {

	/**
	 * Table name on this site.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'plainly_linked';
	}

	/**
	 * Create or update the table when needed.
	 */
	public static function maybe_install() {
		if ( get_option( 'plainly_linked_db' ) === PLAINLY_LINKED_DB ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			row_key char(32) NOT NULL DEFAULT '',
			url_hash char(32) NOT NULL DEFAULT '',
			url text NOT NULL,
			raw text NOT NULL,
			nth smallint(5) unsigned NOT NULL DEFAULT 0,
			kind varchar(10) NOT NULL DEFAULT 'link',
			source_type varchar(20) NOT NULL DEFAULT '',
			source_id varchar(100) NOT NULL DEFAULT '',
			field varchar(40) NOT NULL DEFAULT '',
			label text NOT NULL,
			place text NOT NULL,
			removable tinyint(1) NOT NULL DEFAULT 0,
			result varchar(20) NOT NULL DEFAULT '',
			grp varchar(10) NOT NULL DEFAULT '',
			code smallint(5) unsigned NOT NULL DEFAULT 0,
			final_url text NOT NULL,
			fails tinyint(3) unsigned NOT NULL DEFAULT 0,
			retry_at int(10) unsigned NOT NULL DEFAULT 0,
			trouble_since int(10) unsigned NOT NULL DEFAULT 0,
			checked_at int(10) unsigned NOT NULL DEFAULT 0,
			checked_scan int(10) unsigned NOT NULL DEFAULT 0,
			seen_scan int(10) unsigned NOT NULL DEFAULT 0,
			ignored tinyint(1) NOT NULL DEFAULT 0,
			emailed tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY row_key (row_key),
			KEY url_hash (url_hash),
			KEY source (source_type,source_id),
			KEY checked_scan (checked_scan),
			KEY grp (grp)
			) $charset;"
		);
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
			update_option( 'plainly_linked_db', PLAINLY_LINKED_DB );
		}
	}

	/**
	 * Short fingerprint of an address.
	 *
	 * @param string $url Full address.
	 * @return string
	 */
	public static function hash( $url ) {
		return md5( $url );
	}

	/**
	 * Record the links found in one source, and forget any that are no longer there.
	 *
	 * @param string $type  Source type.
	 * @param string $id    Source ID.
	 * @param array  $items Links found.
	 * @param int    $scan  Scan number.
	 */
	public static function save_source( $type, $id, $items, $scan ) {
		global $wpdb;
		$table = self::table();
		$old   = array();
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, row_key FROM %i WHERE source_type = %s AND source_id = %s', $table, $type, $id ) );
		foreach ( $rows as $row ) {
			$old[ $row->row_key ] = (int) $row->id;
		}
		$ignored = Plainly_Linked_Settings::ignored();

		foreach ( $items as $item ) {
			$key  = md5( implode( '|', array( $type, $id, $item['field'], $item['kind'], $item['raw'], $item['nth'] ) ) );
			$hash = self::hash( $item['url'] );
			$data = array(
				'url_hash'  => $hash,
				'url'       => $item['url'],
				'label'     => $item['label'],
				'place'     => $item['place'],
				'removable' => $item['removable'] ? 1 : 0,
				'seen_scan' => $scan,
				'ignored'   => isset( $ignored[ $hash ] ) ? 1 : 0,
			);
			if ( isset( $old[ $key ] ) ) {
				$wpdb->update( $table, $data, array( 'id' => $old[ $key ] ) );
				unset( $old[ $key ] );
				continue;
			}
			// Already know this address from somewhere else? Start from that result.
			$known = $wpdb->get_row( $wpdb->prepare( 'SELECT result, grp, code, final_url, fails, retry_at, trouble_since, checked_at, checked_scan, emailed FROM %i WHERE url_hash = %s ORDER BY checked_at DESC LIMIT 1', $table, $hash ), ARRAY_A );
			$data += array(
				'row_key'     => $key,
				'raw'         => $item['raw'],
				'nth'         => $item['nth'],
				'kind'        => $item['kind'],
				'source_type' => $type,
				'source_id'   => $id,
				'field'       => $item['field'],
			);
			$data += $known ? $known : array( 'final_url' => '' );
			$wpdb->insert( $table, $data );
		}

		foreach ( $old as $row_id ) {
			$wpdb->delete( $table, array( 'id' => $row_id ), array( '%d' ) );
		}
	}

	/**
	 * Forget one source.
	 *
	 * @param string $type Source type.
	 * @param string $id   Source ID.
	 */
	public static function delete_source( $type, $id ) {
		global $wpdb;
		$wpdb->delete(
			self::table(),
			array(
				'source_type' => $type,
				'source_id'   => (string) $id,
			)
		);
	}

	/**
	 * After collecting, forget anything this scan didn't come across.
	 *
	 * @param int $scan Scan number.
	 */
	public static function prune( $scan ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE seen_scan < %d', self::table(), $scan ) );
	}

	/**
	 * Next addresses to check.
	 *
	 * @param int $scan  Scan number.
	 * @param int $limit How many.
	 * @return array Rows with url_hash, url, raw, kind, fails, trouble_since.
	 */
	public static function queue( $scan, $limit ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT MIN(id) FROM %i WHERE checked_scan < %d AND retry_at <= %d GROUP BY url_hash ORDER BY MIN(retry_at), url_hash LIMIT %d', self::table(), $scan, time(), $limit ) );
		$out = array();
		foreach ( $ids as $id ) {
			$out[] = self::row( $id );
		}
		return array_filter( $out );
	}

	/**
	 * How many different addresses are left, and how many there are.
	 *
	 * @param int $scan Scan number.
	 * @return array{left:int,total:int}
	 */
	public static function progress( $scan ) {
		global $wpdb;
		return array(
			'left'  => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT url_hash) FROM %i WHERE checked_scan < %d', self::table(), $scan ) ),
			'total' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT url_hash) FROM %i', self::table() ) ),
		);
	}

	/**
	 * One row.
	 *
	 * @param int $id Row ID.
	 * @return object|null
	 */
	public static function row( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ) );
	}

	/**
	 * Addresses in a group, for add-ons that work on many at once.
	 *
	 * @param string $group Group name, or "" for every group.
	 * @param string $has   Only addresses that contain this text.
	 * @param int    $limit At most this many.
	 * @return array Rows, one for each address.
	 */
	public static function addresses( $group, $has = '', $limit = 500 ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT MIN(id) FROM %i WHERE ignored = 0 AND grp LIKE %s AND ( url LIKE %s OR raw LIKE %s ) GROUP BY url_hash ORDER BY MIN(id) LIMIT %d', self::table(), '' === $group ? '%' : $group, '%' . $wpdb->esc_like( $has ) . '%', '%' . $wpdb->esc_like( $has ) . '%', $limit ) );
		return array_filter( array_map( array( __CLASS__, 'row' ), $ids ) );
	}

	/**
	 * Every place an address is used.
	 *
	 * @param string $hash Address fingerprint.
	 * @return array
	 */
	public static function rows_by_hash( $hash ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE url_hash = %s ORDER BY id', self::table(), $hash ) );
	}

	/**
	 * Change every row for an address.
	 *
	 * @param string $hash Address fingerprint.
	 * @param array  $data Column => value.
	 */
	public static function update_by_hash( $hash, $data ) {
		global $wpdb;
		$wpdb->update( self::table(), $data, array( 'url_hash' => $hash ) );
	}

	/**
	 * Bring back an earlier result for an address that hasn't been checked since.
	 *
	 * @param string $hash   Address fingerprint.
	 * @param array  $result Result columns.
	 */
	public static function restore_result( $hash, $result ) {
		$rows = self::rows_by_hash( $hash );
		if ( $rows && max( array_map( 'intval', wp_list_pluck( $rows, 'checked_at' ) ) ) <= (int) $result['checked_at'] ) {
			self::update_by_hash( $hash, $result );
		}
	}

	/**
	 * How many addresses are in each group.
	 *
	 * @return array{fix:int,moved:int,unsure:int,ok:int,ignored:int}
	 */
	public static function counts() {
		global $wpdb;
		$counts = array(
			'fix'     => 0,
			'moved'   => 0,
			'unsure'  => 0,
			'ok'      => 0,
			'ignored' => 0,
		);
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT grp, COUNT(DISTINCT url_hash) AS n FROM %i WHERE ignored = 0 AND grp <> '' GROUP BY grp", self::table() ) );
		foreach ( $rows as $row ) {
			if ( isset( $counts[ $row->grp ] ) ) {
				$counts[ $row->grp ] = (int) $row->n;
			}
		}
		$counts['ignored'] = count( Plainly_Linked_Settings::ignored() );
		return $counts;
	}

	/**
	 * One page of addresses in a group.
	 *
	 * @param string $group Group name.
	 * @param string $kind  "link", "image" or "" for both.
	 * @param int    $page  Page number, from 1.
	 * @param int    $per   Addresses on a page.
	 * @return array{total:int,hashes:string[]}
	 */
	public static function page( $group, $kind, $page, $per ) {
		global $wpdb;
		$like   = '' === $kind ? '%' : $kind;
		$total  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT url_hash) FROM %i WHERE ignored = 0 AND grp = %s AND kind LIKE %s', self::table(), $group, $like ) );
		$hashes = $wpdb->get_col( $wpdb->prepare( 'SELECT url_hash FROM %i WHERE ignored = 0 AND grp = %s AND kind LIKE %s GROUP BY url_hash ORDER BY MAX(trouble_since) DESC, MIN(id) LIMIT %d OFFSET %d', self::table(), $group, $like, $per, $per * ( $page - 1 ) ) );
		return array(
			'total'  => $total,
			'hashes' => $hashes,
		);
	}

	/**
	 * Rows for the spreadsheet download, a batch at a time.
	 *
	 * @param int $after Last row ID already written.
	 * @return array
	 */
	public static function export_batch( $after ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE id > %d AND grp <> '' AND grp <> 'ok' AND ignored = 0 ORDER BY id LIMIT 500", self::table(), $after ) );
	}

	/**
	 * Broken addresses nobody has been told about yet.
	 *
	 * @return array Rows, one per address.
	 */
	public static function new_breaks() {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT MIN(id) FROM %i WHERE grp = 'fix' AND ignored = 0 GROUP BY url_hash HAVING MAX(emailed) = 0", self::table() ) );
		return array_filter( array_map( array( __CLASS__, 'row' ), $ids ) );
	}

	/**
	 * Mark everything broken right now as already reported.
	 */
	public static function mark_reported() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET emailed = 1 WHERE grp = 'fix'", self::table() ) );
	}
}
