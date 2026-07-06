<?php
/**
 * "View details" provider for the plugins screen.
 *
 * WordPress only serves the plugin-information modal for wp.org-hosted
 * plugins, so a privately-distributed plugin gets no "View details" link at
 * all. This adds the row link and answers the plugins_api request from the
 * bundled readme.txt — description, FAQ, and changelog tabs, no wp.org
 * listing required.
 *
 * @package bbg_fse_blocks
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BBG_FSE_Blocks_Plugin_Details {

	const SLUG = 'bbg-fse-blocks';

	/** Absolute path to the plugin's main file. */
	private static $plugin_file = '';

	/**
	 * Hook up the row link and the plugins_api handler.
	 *
	 * @param string $plugin_file Absolute path to the plugin's main file.
	 */
	public static function register( string $plugin_file ): void {
		self::$plugin_file = $plugin_file;
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 20, 2 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_information' ), 10, 3 );
	}

	/**
	 * Add a "View details" link to our row unless one is already there.
	 *
	 * @param array  $meta Row meta links.
	 * @param string $file Plugin basename being rendered.
	 * @return array
	 */
	public static function row_meta( $meta, $file ) {
		if ( plugin_basename( self::$plugin_file ) !== $file ) {
			return $meta;
		}
		foreach ( $meta as $link ) {
			if ( false !== strpos( $link, 'tab=plugin-information' ) ) {
				return $meta;
			}
		}

		$url = self_admin_url(
			'plugin-install.php?tab=plugin-information&plugin=' . self::SLUG
			. '&TB_iframe=true&width=600&height=550'
		);

		$meta[] = '<a href="' . esc_url( $url ) . '" class="thickbox open-plugin-details-modal">'
			. esc_html__( 'View details', 'bbg-fse-blocks' ) . '</a>';

		return $meta;
	}

	/**
	 * Serve the plugin-information modal from readme.txt.
	 *
	 * @param object|\WP_Error|false $res    Result so far (false = unanswered).
	 * @param string                 $action plugins_api action.
	 * @param object                 $args   Request args (->slug).
	 * @return object|\WP_Error|false
	 */
	public static function plugin_information( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $res;
		}
		if ( false !== $res && ! is_wp_error( $res ) ) {
			return $res;
		}
		return self::info();
	}

	/**
	 * Build the plugin_information object from plugin headers + readme.txt.
	 *
	 * @return object
	 */
	private static function info() {
		$plugin = get_file_data(
			self::$plugin_file,
			array(
				'Name'        => 'Plugin Name',
				'PluginURI'   => 'Plugin URI',
				'Version'     => 'Version',
				'Description' => 'Description',
				'Author'      => 'Author',
				'AuthorURI'   => 'Author URI',
				'RequiresWP'  => 'Requires at least',
				'RequiresPHP' => 'Requires PHP',
			)
		);

		$readme = self::parse_readme( dirname( self::$plugin_file ) . '/readme.txt' );

		$author = esc_html( $plugin['Author'] );
		if ( $plugin['AuthorURI'] ) {
			$author = '<a href="' . esc_url( $plugin['AuthorURI'] ) . '">' . $author . '</a>';
		}

		$sections = $readme['sections'];
		if ( empty( $sections ) ) {
			$sections = array( 'description' => '<p>' . esc_html( $plugin['Description'] ) . '</p>' );
		}

		return (object) array(
			'name'         => $plugin['Name'],
			'slug'         => self::SLUG,
			'version'      => $plugin['Version'],
			'author'       => $author,
			'homepage'     => $plugin['PluginURI'],
			'requires'     => ! empty( $readme['headers']['Requires at least'] ) ? $readme['headers']['Requires at least'] : $plugin['RequiresWP'],
			'tested'       => ! empty( $readme['headers']['Tested up to'] ) ? $readme['headers']['Tested up to'] : '',
			'requires_php' => ! empty( $readme['headers']['Requires PHP'] ) ? $readme['headers']['Requires PHP'] : $plugin['RequiresPHP'],
			'sections'     => $sections,
		);
	}

	/**
	 * Minimal wp.org-style readme parser: `Key: value` preamble headers plus
	 * `== Section ==` blocks converted to the modal's HTML tabs. Only handles
	 * the constructs our own readmes use (sub-headings, bullet lists,
	 * paragraphs, `code`, **strong**) — it is not a general Markdown parser.
	 *
	 * @param string $file Absolute path to readme.txt.
	 * @return array{headers:array<string,string>,sections:array<string,string>}
	 */
	private static function parse_readme( string $file ): array {
		$out = array(
			'headers'  => array(),
			'sections' => array(),
		);

		if ( ! is_readable( $file ) ) {
			return $out;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- bundled plugin file, not a remote resource.
		$raw = str_replace( "\r\n", "\n", (string) file_get_contents( $file ) );

		// Split the preamble from the `== Section ==` blocks. `[^=]` keeps the
		// top `=== Plugin Name ===` line in the preamble.
		$parts    = preg_split( '/^==\s*([^=].*?)\s*==\s*$/m', $raw, -1, PREG_SPLIT_DELIM_CAPTURE );
		$preamble = (string) array_shift( $parts );

		foreach ( explode( "\n", $preamble ) as $line ) {
			if ( preg_match( '/^([A-Za-z][A-Za-z ]+?):\s*(.+)$/', trim( $line ), $m ) ) {
				$out['headers'][ $m[1] ] = trim( $m[2] );
			}
		}

		// Section titles the modal knows how to tab; anything else is skipped.
		$titles = array(
			'description'                => 'description',
			'installation'               => 'installation',
			'frequently asked questions' => 'faq',
			'faq'                        => 'faq',
			'changelog'                  => 'changelog',
			'upgrade notice'             => 'upgrade_notice',
		);

		$count = count( $parts );
		for ( $i = 0; $i + 1 < $count; $i += 2 ) {
			$key = strtolower( trim( $parts[ $i ] ) );
			if ( isset( $titles[ $key ] ) ) {
				$out['sections'][ $titles[ $key ] ] = self::to_html( $parts[ $i + 1 ] );
			}
		}

		return $out;
	}

	/**
	 * Convert one readme section body to modal HTML.
	 *
	 * @param string $text Section body.
	 * @return string
	 */
	private static function to_html( string $text ): string {
		$html = array();

		foreach ( preg_split( '/\n{2,}/', trim( $text ) ) as $block ) {
			$block = trim( $block );
			if ( '' === $block ) {
				continue;
			}
			$lines = explode( "\n", $block );

			// `= Sub-heading =` on the block's first line (FAQ questions,
			// changelog versions).
			if ( preg_match( '/^=\s*(.+?)\s*=$/', trim( $lines[0] ), $m ) ) {
				$html[] = '<h4>' . self::inline( $m[1] ) . '</h4>';
				array_shift( $lines );
				if ( ! $lines ) {
					continue;
				}
			}

			// Bullet-list block.
			if ( preg_match( '/^[*-]\s+/', trim( $lines[0] ) ) ) {
				$items = array();
				foreach ( $lines as $line ) {
					$items[] = '<li>' . self::inline( preg_replace( '/^\s*[*-]\s+/', '', $line ) ) . '</li>';
				}
				$html[] = '<ul>' . implode( '', $items ) . '</ul>';
				continue;
			}

			$html[] = '<p>' . self::inline( implode( "\n", $lines ) ) . '</p>';
		}

		return implode( "\n", $html );
	}

	/**
	 * Escape a text run, then apply the two inline styles our readmes use.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	private static function inline( string $text ): string {
		$text = esc_html( trim( $text ) );
		$text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
		$text = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text );
		return $text;
	}
}
