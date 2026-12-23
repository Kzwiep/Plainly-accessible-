<?php
/**
 * Tries one address and decides what the answer means.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Careful on purpose: a link is only called broken when we are sure.
 */
class Plainly_Linked_Checker {

	/**
	 * Results that often clear up by themselves. They only count as broken
	 * once they have lasted three days.
	 */
	const TEMPORARY = array( 'server', 'timeout', 'noanswer' );

	/**
	 * Results worth a second try before we believe them.
	 */
	const TRY_AGAIN = array( 'server', 'timeout', 'noanswer', 'nosite', 'ssl', 'self' );

	/**
	 * Is this address on this website?
	 *
	 * @param string $url Full address.
	 * @return bool
	 */
	public static function is_internal( $url ) {
		$strip = function ( $address ) {
			$parts = wp_parse_url( $address );
			$host  = isset( $parts['host'] ) ? strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) ) : '';
			return $host . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		};
		$home  = wp_parse_url( home_url(), PHP_URL_PATH );
		$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
		// On a network of sites in folders, only this site's folder counts.
		return $strip( $url ) === $strip( home_url() ) && ( ! $home || 0 === strpos( $path . '/', trailingslashit( $home ) ) );
	}

	/**
	 * Check one address and save the result everywhere it is used.
	 *
	 * @param object $row  Row for the address.
	 * @param int    $scan Scan number.
	 * @return string Result code, or "again" if it needs a second try later.
	 */
	public static function check_row( $row, $scan ) {
		$answer = self::answer_for( $row );
		$result = $answer['result'];

		if ( in_array( $result, self::TRY_AGAIN, true ) && (int) $row->fails < 1 ) {
			Plainly_Linked_Store::update_by_hash(
				$row->url_hash,
				array(
					'fails'    => 1,
					'retry_at' => time() + 30,
				)
			);
			return 'again';
		}

		self::save( $row, $answer, $scan );
		return $result;
	}

	/**
	 * The answer for a row, with a chance for add-ons to help.
	 *
	 * @param object $row Row for the address.
	 * @return array{result:string,code:int,final:string,chain:string[]}
	 */
	public static function answer_for( $row ) {
		/**
		 * Lets add-ons answer for addresses they know how to check.
		 *
		 * @param array|null $answer Array with result, and optionally code and final. Null to carry on.
		 * @param object     $row    Row for the address.
		 */
		$answer = apply_filters( 'plainly_linked_check', null, $row );
		$answer = is_array( $answer ) ? $answer + self::answer( 'ok' ) : self::check( $row->url, $row->raw );

		/**
		 * The answer for an address, before it is saved.
		 *
		 * @param array  $answer Result, code, final and chain.
		 * @param object $row    Row for the address.
		 */
		return (array) apply_filters( 'plainly_linked_answer', $answer, $row );
	}

	/**
	 * Save an answer.
	 *
	 * @param object $row    Row for the address.
	 * @param array  $answer Answer from check().
	 * @param int    $scan   Scan number.
	 */
	public static function save( $row, $answer, $scan ) {
		$result  = $answer['result'];
		$trouble = 0;
		$group   = self::group( $result );
		if ( 'fix' === $group || in_array( $result, self::TEMPORARY, true ) ) {
			$trouble = (int) $row->trouble_since ? (int) $row->trouble_since : time();
			if ( 'unsure' === $group && time() - $trouble > 3 * DAY_IN_SECONDS ) {
				$group = 'fix';
			}
		}
		$data = array(
			'result'        => $result,
			'grp'           => $group,
			'code'          => (int) $answer['code'],
			'final_url'     => $answer['final'],
			'fails'         => 0,
			'retry_at'      => 0,
			'trouble_since' => $trouble,
			'checked_at'    => time(),
			'checked_scan'  => $scan,
		);
		if ( 'fix' !== $group ) {
			$data['emailed'] = 0;
		}
		Plainly_Linked_Store::update_by_hash( $row->url_hash, $data );
	}

	/**
	 * Which list a result belongs in.
	 *
	 * @param string $result Result code.
	 * @return string fix, moved, unsure or ok.
	 */
	public static function group( $result ) {
		/**
		 * Which list a result belongs in: fix, moved, unsure or ok.
		 *
		 * @param string $group  Group.
		 * @param string $result Result code.
		 */
		return apply_filters( 'plainly_linked_group', self::own_group( $result ), $result );
	}

	/**
	 * Which list the built-in results belong in.
	 *
	 * @param string $result Result code.
	 * @return string
	 */
	private static function own_group( $result ) {
		if ( 'ok' === $result ) {
			return 'ok';
		}
		if ( in_array( $result, array( 'moved', 'movedhome' ), true ) ) {
			return 'moved';
		}
		if ( in_array( $result, array( 'blocked', 'self', 'ssl', 'server', 'timeout', 'noanswer' ), true ) ) {
			return 'unsure';
		}
		return 'fix';
	}

	/**
	 * Work out the answer for one address.
	 *
	 * @param string $url Full address.
	 * @param string $raw Address as written.
	 * @return array{result:string,code:int,final:string}
	 */
	public static function check( $url, $raw = '' ) {
		$internal = self::is_internal( $url );
		if ( $internal ) {
			if ( preg_match( '~^(www\.|https?//|https?:/[^/])~i', trim( $raw ) ) ) {
				return self::answer( 'typo' );
			}
			$local = self::check_local( $url );
			if ( $local ) {
				return self::answer( $local );
			}
		}

		$answer = self::request( $url, 'HEAD' );
		if ( 'ok' !== $answer['result'] && 'moved' !== $answer['result'] && 'movedhome' !== $answer['result'] && 'nosite' !== $answer['result'] ) {
			// Plenty of websites only answer properly when asked for the whole page.
			$answer = self::request( $url, 'GET' );
		}
		if ( $internal && in_array( $answer['result'], array( 'blocked', 'timeout', 'noanswer', 'nosite', 'ssl' ), true ) ) {
			$answer['result'] = 'self';
		}
		return $answer;
	}

	/**
	 * Answers we can give without visiting: our own pages and files.
	 *
	 * @param string $url Full address on this site.
	 * @return string Result code, or empty if we have to visit.
	 */
	private static function check_local( $url ) {
		$uploads = wp_get_upload_dir();
		$no_http = preg_replace( '~^https?://(www\.)?~i', '', strtok( $url, '?' ) );
		$base    = preg_replace( '~^https?://(www\.)?~i', '', $uploads['baseurl'] );
		if ( 0 === strpos( $no_http, $base . '/' ) ) {
			$file = rawurldecode( substr( $no_http, strlen( $base ) ) );
			if ( 0 === validate_file( ltrim( $file, '/' ) ) ) {
				if ( file_exists( $uploads['basedir'] . $file ) ) {
					return 'ok';
				}
				// It could be stored elsewhere (a media offload service), so let a visit decide.
				$answer = self::request( $url, 'GET' );
				return in_array( $answer['result'], array( 'ok', 'moved', 'blocked' ), true ) ? 'ok' : 'missing';
			}
		}

		$id     = url_to_postid( $url );
		$status = $id ? get_post_status( $id ) : '';
		if ( 'publish' === $status ) {
			return 'ok';
		}
		if ( 'trash' === $status ) {
			return 'trash';
		}
		if ( in_array( $status, array( 'draft', 'pending', 'future', 'private', 'auto-draft' ), true ) ) {
			return 'draft';
		}

		// WordPress renames a page when it goes in the Trash, so look for the name it used to have.
		$slug = sanitize_title( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		if ( '' !== $slug && ! $id ) {
			$found = get_posts(
				array(
					'post_type'      => 'any',
					'post_status'    => 'trash',
					'meta_key'       => '_wp_desired_post_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only the few posts in the Trash have this.
					'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( $found && 'gone' === self::request( $url, 'GET' )['result'] ) {
				return 'trash';
			}
		}
		return '';
	}

	/**
	 * Visit an address, following it if it has moved.
	 *
	 * @param string $url    Full address.
	 * @param string $method HEAD or GET.
	 * @return array{result:string,code:int,final:string}
	 */
	private static function request( $url, $method ) {
		$current   = self::encode( $url );
		$start     = $current;
		$cookies   = array();
		$permanent = true;
		$chain     = array();

		for ( $hop = 0; $hop < 8; $hop++ ) {
			// The "safe" version refuses private network addresses, so a link can't be used to poke around inside a server.
			$response = wp_safe_remote_request(
				$current,
				array(
					'method'              => $method,
					'timeout'             => 'HEAD' === $method ? 8 : 12,
					'redirection'         => 0,
					'limit_response_size' => 20480,
					'cookies'             => $cookies,
					'user-agent'          => 'Mozilla/5.0 (compatible; PlainlyLinked/' . PLAINLY_LINKED_VERSION . '; +https://plainlyplugins.com/)',
					'headers'             => array(
						'Accept'          => 'text/html,application/xhtml+xml,image/*,*/*;q=0.8',
						'Accept-Language' => str_replace( '_', '-', get_locale() ) . ',en;q=0.7',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return self::answer( self::read_error( $response, $current ), 0, $hop ? $current : '' );
			}

			$code     = (int) wp_remote_retrieve_response_code( $response );
			$location = wp_remote_retrieve_header( $response, 'location' );
			$location = is_array( $location ) ? end( $location ) : $location;

			if ( $code >= 300 && $code < 400 && 304 !== $code && $location ) {
				$permanent = $permanent && in_array( $code, array( 301, 308 ), true );
				$current   = self::encode( preg_replace( '/#.*$/s', '', WP_Http::make_absolute_url( $location, $current ) ) );
				$chain[]   = $current;
				$cookies   = array_merge( $cookies, wp_remote_retrieve_cookies( $response ) );
				continue;
			}

			$result = self::read_code( $code );
			if ( 'ok' === $result && $hop && $current !== $start ) {
				$from = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
				$to   = trim( (string) wp_parse_url( $current, PHP_URL_PATH ), '/' );
				if ( '' !== $from && '' === $to && ! wp_parse_url( $current, PHP_URL_QUERY ) ) {
					$result = 'movedhome';
				} elseif ( $permanent ) {
					$result = 'moved';
				}
			}
			return self::answer( $result, $code, $current !== $start ? $current : '', $permanent ? $chain : array() );
		}

		// Going round in circles is usually a website asking for cookies or a sign-in.
		return self::answer( 'blocked', 310, $current );
	}

	/**
	 * What a status number means.
	 *
	 * @param int $code Status number.
	 * @return string
	 */
	private static function read_code( $code ) {
		if ( $code >= 200 && $code < 400 ) {
			return 'ok';
		}
		if ( 404 === $code || 410 === $code ) {
			return 'gone';
		}
		// LinkedIn answers link checkers with 999. The other 4xx codes also mean "not for you".
		if ( ( $code >= 400 && $code < 500 ) || 999 === $code ) {
			return 'blocked';
		}
		return 'server';
	}

	/**
	 * What a failed connection means.
	 *
	 * @param WP_Error $error Error.
	 * @param string   $url   Address that was tried.
	 * @return string
	 */
	private static function read_error( $error, $url ) {
		$text = strtolower( $error->get_error_message() );
		if ( 'http_request_failed' === $error->get_error_code() && false !== strpos( $text, 'valid url' ) ) {
			// WordPress gives this same answer for private addresses and for websites that don't exist.
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			if ( '' === $host || self::resolves( $host ) ) {
				return 'blocked';
			}
			// If nothing can be looked up right now, the problem is on our side.
			return self::resolves( 'wordpress.org' ) ? 'nosite' : 'noanswer';
		}
		if ( false !== strpos( $text, 'could not resolve' ) || false !== strpos( $text, 'getaddrinfo' ) || false !== strpos( $text, 'curl error 6:' ) ) {
			return 'nosite';
		}
		if ( false !== strpos( $text, 'timed out' ) || false !== strpos( $text, 'timeout' ) ) {
			return 'timeout';
		}
		if ( false !== strpos( $text, 'ssl' ) || false !== strpos( $text, 'certificate' ) ) {
			return 'ssl';
		}
		return 'noanswer';
	}

	/**
	 * Does this website name lead anywhere?
	 *
	 * @param string $host Website name.
	 * @return bool
	 */
	private static function resolves( $host ) {
		if ( filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) || gethostbyname( $host ) !== $host ) {
			return true;
		}
		return function_exists( 'checkdnsrr' ) && checkdnsrr( $host . '.', 'AAAA' );
	}

	/**
	 * Write accents and other scripts the way servers expect them.
	 *
	 * @param string $url Full address.
	 * @return string
	 */
	private static function encode( $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( $host && preg_match( '/[^\x20-\x7e]/', $host ) && function_exists( 'idn_to_ascii' ) ) {
			$ascii = idn_to_ascii( $host );
			if ( $ascii ) {
				$url = preg_replace( '~' . preg_quote( $host, '~' ) . '~', $ascii, $url, 1 );
			}
		}
		return preg_replace_callback(
			'/[^\x21-\x7e]+/',
			function ( $m ) {
				return rawurlencode( $m[0] );
			},
			$url
		);
	}

	/**
	 * Put an answer together.
	 *
	 * @param string $result Result code.
	 * @param int    $code   Status number.
	 * @param string $final  Where it ended up, if somewhere else.
	 * @param array  $chain  Every stop on the way, when all the moves are permanent.
	 * @return array{result:string,code:int,final:string,chain:string[]}
	 */
	private static function answer( $result, $code = 0, $final = '', $chain = array() ) {
		return array(
			'result' => $result,
			'code'   => $code,
			'final'  => $final,
			'chain'  => $chain,
		);
	}
}
