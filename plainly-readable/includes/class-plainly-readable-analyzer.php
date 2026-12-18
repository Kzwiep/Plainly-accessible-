<?php
/**
 * Server-side readability scoring. Mirrors the core metrics in assets/js/analyzer.js
 * so list-table scores match what writers see in the editor.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plain-text readability analyzer.
 */
class Plainly_Readable_Analyzer {

	/**
	 * Turn post content (blocks/HTML) into plain text with paragraph breaks.
	 *
	 * @param string $content Raw post content.
	 * @return string
	 */
	public static function content_to_text( $content ) {
		$content = strip_shortcodes( (string) $content );
		$content = preg_replace( '/<!--.*?-->/s', '', $content );
		// Block-level tags end a sentence/paragraph.
		$content = preg_replace( '#</(p|h[1-6]|li|blockquote|div|td|th|figcaption|pre)>#i', "\n\n", $content );
		$content = preg_replace( '#<br\s*/?>#i', "\n", $content );
		$content = wp_strip_all_tags( $content );
		$content = html_entity_decode( $content, ENT_QUOTES, 'UTF-8' );
		return trim( $content );
	}

	/**
	 * Split text into sentences.
	 *
	 * @param string $text Plain text.
	 * @return string[]
	 */
	public static function sentences( $text ) {
		$text  = preg_replace( '/\b(Mr|Mrs|Ms|Dr|Prof|Sr|Jr|St|vs|etc|e\.g|i\.e|Inc|Ltd|No)\./i', '$1<DOT>', $text );
		$parts = preg_split( '/(?<=[.!?])["\'\x{201D}\x{2019})\]]*\s+|\n{2,}|\n/u', $text );
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( str_replace( '<DOT>', '.', $part ) );
			if ( '' !== $part && self::count_words( $part ) > 0 ) {
				$out[] = $part;
			}
		}
		return $out;
	}

	/**
	 * Words in a string.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function words( $text ) {
		preg_match_all( "/[\\p{L}\\p{N}]+(?:['\x{2019}-][\\p{L}\\p{N}]+)*/u", $text, $m );
		return $m[0];
	}

	/**
	 * Word count.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function count_words( $text ) {
		return count( self::words( $text ) );
	}

	/**
	 * Estimate English syllables in a word.
	 *
	 * @param string $word Word.
	 * @return int
	 */
	public static function syllables( $word ) {
		static $simple = null;
		if ( null === $simple ) {
			/**
			 * Words the site treats as plain, such as brand names or technical
			 * terms its readers know. They count as one syllable.
			 *
			 * @param string[] $words Lowercase words.
			 */
			$simple = array_flip( array_map( 'strtolower', (array) apply_filters( 'plainly_readable_simple_words', array() ) ) );
		}
		if ( isset( $simple[ strtolower( $word ) ] ) ) {
			return 1;
		}
		$word = strtolower( preg_replace( '/[^a-zA-Z]/', '', $word ) );
		if ( '' === $word ) {
			return 1; // Numbers etc.
		}
		if ( strlen( $word ) <= 3 ) {
			return 1;
		}
		$word = preg_replace( '/(?:[^laeiouy]es|[^laeiouy]ed|[^laeiouy]e)$/', '', $word );
		$word = preg_replace( '/^y/', '', $word );
		preg_match_all( '/[aeiouy]{1,2}/', $word, $m );
		return max( 1, count( $m[0] ) );
	}

	/**
	 * Score a block of text.
	 *
	 * @param string $text        Plain text.
	 * @param int    $max_words   Long-sentence limit.
	 * @return array{words:int,sentences:int,syllables:int,grade:float,ease:float,long_sentences:int,reading_minutes:int}
	 */
	public static function score( $text, $max_words = 20 ) {
		$sentences      = self::sentences( $text );
		$word_count     = 0;
		$syllable_count = 0;
		$long           = 0;

		foreach ( $sentences as $sentence ) {
			$words = self::words( $sentence );
			$n     = count( $words );
			$word_count += $n;
			if ( $n > $max_words ) {
				++$long;
			}
			foreach ( $words as $w ) {
				$syllable_count += self::syllables( $w );
			}
		}

		$sentence_count = count( $sentences );
		if ( 0 === $word_count || 0 === $sentence_count ) {
			return array(
				'words'           => 0,
				'sentences'       => 0,
				'syllables'       => 0,
				'grade'           => 0.0,
				'ease'            => 0.0,
				'long_sentences'  => 0,
				'reading_minutes' => 0,
			);
		}

		$wps   = $word_count / $sentence_count;
		$spw   = $syllable_count / $word_count;
		$grade = 0.39 * $wps + 11.8 * $spw - 15.59;
		$ease  = 206.835 - 1.015 * $wps - 84.6 * $spw;

		return array(
			'words'           => $word_count,
			'sentences'       => $sentence_count,
			'syllables'       => $syllable_count,
			'grade'           => round( max( 0, $grade ), 1 ),
			'ease'            => round( min( 100, max( 0, $ease ) ), 1 ),
			'long_sentences'  => $long,
			'reading_minutes' => (int) max( 1, ceil( $word_count / 238 ) ),
		);
	}

	/**
	 * Score a post and cache the result in post meta.
	 *
	 * @param WP_Post|int $post Post.
	 * @return array|null
	 */
	public static function score_post( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return null;
		}
		$settings = Plainly_Readable_Settings::get();
		$text     = self::content_to_text( $post->post_content );
		$result   = self::score( $text, (int) $settings['max_sentence_words'] );

		$result['modified'] = $post->post_modified_gmt;
		update_post_meta( $post->ID, '_plainly_readable_score', $result );
		update_post_meta( $post->ID, '_plainly_readable_grade', $result['grade'] );

		return $result;
	}
}
