<?php
/**
 * Block editor sidebar assets.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the editor sidebar for enabled post types.
 */
class Plainly_Readable_Editor {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Built-in plain-language swaps. Filterable so add-ons and site owners can extend it.
	 *
	 * @return array<string,string> Wordy phrase => plainer alternative.
	 */
	public static function wordy_phrases() {
		$phrases = array(
			'utilize'                     => 'use',
			'utilise'                     => 'use',
			'utilization'                 => 'use',
			'commence'                    => 'start',
			'terminate'                   => 'end',
			'facilitate'                  => 'help',
			'endeavor'                    => 'try',
			'endeavour'                   => 'try',
			'ascertain'                   => 'find out',
			'approximately'               => 'about',
			'subsequently'                => 'later',
			'prior to'                    => 'before',
			'in order to'                 => 'to',
			'in the event that'           => 'if',
			'due to the fact that'        => 'because',
			'owing to the fact that'      => 'because',
			'in light of the fact that'   => 'because',
			'despite the fact that'       => 'although',
			'at this point in time'       => 'now',
			'at the present time'         => 'now',
			'in the near future'          => 'soon',
			'a large number of'           => 'many',
			'a majority of'               => 'most',
			'a number of'                 => 'some',
			'with regard to'              => 'about',
			'with respect to'             => 'about',
			'in regard to'                => 'about',
			'in reference to'             => 'about',
			'in relation to'              => 'about',
			'for the purpose of'          => 'for',
			'in accordance with'          => 'under',
			'in addition to'              => 'and',
			'in excess of'                => 'more than',
			'is able to'                  => 'can',
			'are able to'                 => 'can',
			'has the ability to'          => 'can',
			'have the ability to'         => 'can',
			'make a decision'             => 'decide',
			'take into consideration'     => 'consider',
			'give consideration to'       => 'consider',
			'provide assistance'          => 'help',
			'demonstrate'                 => 'show',
			'implement'                   => 'carry out',
			'additional'                  => 'more',
			'numerous'                    => 'many',
			'sufficient'                  => 'enough',
			'purchase'                    => 'buy',
			'obtain'                      => 'get',
			'request'                     => 'ask for',
			'require'                     => 'need',
			'regarding'                   => 'about',
			'nevertheless'                => 'but',
			'notwithstanding'             => 'despite',
			'therefore'                   => 'so',
			'whereas'                     => 'while',
			'individuals'                 => 'people',
			'remuneration'                => 'pay',
			'inform'                      => 'tell',
			'indicate'                    => 'show',
			'modify'                      => 'change',
			'optimal'                     => 'best',
			'objective'                   => 'aim',
			'it is important to note that' => '(cut this phrase)',
			'it should be noted that'     => '(cut this phrase)',
			'needless to say'             => '(cut this phrase)',
			'each and every'              => 'each',
			'first and foremost'          => 'first',
		);

		/**
		 * Filter the wordy phrase list.
		 *
		 * @param array<string,string> $phrases Wordy phrase => plainer alternative.
		 */
		return apply_filters( 'plainly_readable_wordy_phrases', $phrases );
	}

	/**
	 * Swaps that depend on the sentence around them. The sidebar offers a
	 * one-click swap only where it will still read correctly.
	 *
	 * @return array<string,string[]>
	 */
	public static function swap_rules() {
		$rules = array(
			// Always changed by hand.
			'review'        => array( 'in addition to', 'objective', 'provide assistance' ),
			// Swapped only where they are clearly verbs ("to request", not "a request").
			'verbs'         => array( 'request', 'purchase', 'endeavor', 'endeavour' ),
			// Swapped only at the start of a sentence.
			'sentenceStart' => array( 'therefore', 'nevertheless' ),
			// Not swapped after "a", "the", "your" and similar.
			'noDeterminer'  => array( 'additional', 'sufficient', 'numerous' ),
			// Not swapped after "a" or "an".
			'noArticle'     => array( 'optimal' ),
			// Plain words when they name a thing ("a request"), so not flagged there.
			'nouns'         => array( 'request', 'purchase' ),
		);

		/**
		 * Filter the one-click swap rules. All phrases are lowercase.
		 *
		 * @param array<string,string[]> $rules Rules.
		 */
		return (array) apply_filters( 'plainly_readable_swap_rules', $rules );
	}

	/**
	 * Enqueue sidebar scripts.
	 */
	public static function enqueue() {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$settings = Plainly_Readable_Settings::get();
		if ( ! $screen || empty( $screen->post_type ) || ! in_array( $screen->post_type, $settings['post_types'], true ) ) {
			return;
		}

		wp_enqueue_script(
			'plainly-readable-analyzer',
			PLAINLY_READABLE_URL . 'assets/js/analyzer.js',
			array(),
			PLAINLY_READABLE_VERSION,
			true
		);

		wp_enqueue_script(
			'plainly-readable-swaps',
			PLAINLY_READABLE_URL . 'assets/js/swaps.js',
			array( 'plainly-readable-analyzer' ),
			PLAINLY_READABLE_VERSION,
			true
		);

		wp_enqueue_script(
			'plainly-readable-highlights',
			PLAINLY_READABLE_URL . 'assets/js/highlights.js',
			array( 'plainly-readable-analyzer' ),
			PLAINLY_READABLE_VERSION,
			true
		);

		wp_enqueue_script(
			'plainly-readable-sidebar',
			PLAINLY_READABLE_URL . 'assets/js/sidebar.js',
			array( 'plainly-readable-analyzer', 'plainly-readable-swaps', 'plainly-readable-highlights', 'wp-a11y', 'wp-preferences', 'wp-rich-text', 'wp-hooks', 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-block-editor', 'wp-compose' ),
			PLAINLY_READABLE_VERSION,
			true
		);

		wp_set_script_translations( 'plainly-readable-sidebar', 'plainly-readable' );

		/**
		 * Target reading grade for a post type.
		 *
		 * @param int    $target    Target grade from the settings.
		 * @param string $post_type Post type.
		 */
		$target = (int) apply_filters( 'plainly_readable_target_grade', (int) $settings['target_grade'], $screen->post_type );

		$config = array(
			'targetGrade'       => $target,
			'maxSentenceWords'  => (int) $settings['max_sentence_words'],
			'maxParagraphWords' => (int) $settings['max_paragraph_words'],
			'wordyPhrases'      => self::wordy_phrases(),
			'swapRules'         => self::swap_rules(),
			'summary'           => Plainly_Readable_Summary::supported( $screen->post_type ) ? array( 'place' => Plainly_Readable_Summary::place( 0 ) ) : null,
			'settingsUrl'       => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=plainly-readable' ) : '',
		);

		/**
		 * Settings passed to the editor sidebar.
		 *
		 * @param array  $config    Sidebar settings.
		 * @param string $post_type Post type being edited.
		 */
		$config = apply_filters( 'plainly_readable_editor_config', $config, $screen->post_type );

		wp_add_inline_script(
			'plainly-readable-analyzer',
			'window.plainlyReadableConfig = ' . wp_json_encode( $config ) . ';',
			'before'
		);

		wp_enqueue_style(
			'plainly-readable-sidebar',
			PLAINLY_READABLE_URL . 'assets/css/sidebar.css',
			array(),
			PLAINLY_READABLE_VERSION
		);
	}
}
