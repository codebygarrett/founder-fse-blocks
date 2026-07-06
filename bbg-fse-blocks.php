<?php
/**
 * Plugin Name: FSE Blocks
 * Plugin URI:  https://github.com/codebygarrett/bbg-fse-blocks
 * Description: Custom blocks that complement the FSE theme. Currently ships the <code>bbg-fse/breadcrumbs</code> server-rendered breadcrumb trail. Install alongside the FSE theme; the theme's default templates will render the breadcrumb automatically when this plugin is active.
 * Version:     0.1.0
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Author:      Garrett Johnson
 * Author URI:  https://modifymedia.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bbg-fse-blocks
 *
 * @package bbg_fse_blocks
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'BBG_FSE_BLOCKS_VERSION' ) ) {
	define( 'BBG_FSE_BLOCKS_VERSION', '0.1.0' );
}

if ( ! defined( 'BBG_FSE_BLOCKS_DIR' ) ) {
	define( 'BBG_FSE_BLOCKS_DIR', plugin_dir_path( __FILE__ ) );
}

// "View details" on the plugins screen, served from the bundled readme.txt
// (no wp.org listing involved).
require_once BBG_FSE_BLOCKS_DIR . 'plugin-details.php';
BBG_FSE_Blocks_Plugin_Details::register( __FILE__ );

/**
 * Register every block this plugin ships.
 *
 * Blocks are built with @wordpress/scripts from `src/` into `build/`. The build
 * step produces `index.asset.php` alongside each compiled `index.js`, so block
 * registration picks up exact dependencies without a manual
 * `wp_register_script()` call. If the build/ directory hasn't been generated
 * yet (fresh clone), each block registration is skipped cleanly instead of
 * emitting an error.
 *
 * @since 0.1.0
 * @return void
 */
function bbg_fse_blocks_register() {
	$blocks = array( 'breadcrumbs' );

	foreach ( $blocks as $block_name ) {
		$path = BBG_FSE_BLOCKS_DIR . "build/{$block_name}";

		if ( is_readable( $path . '/block.json' ) ) {
			register_block_type( $path );
		}
	}
}
add_action( 'init', 'bbg_fse_blocks_register' );

/**
 * Load translations so block strings localize correctly when this plugin is
 * installed standalone.
 *
 * @since 0.1.0
 * @return void
 */
function bbg_fse_blocks_load_textdomain() {
	load_plugin_textdomain(
		'bbg-fse-blocks',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages/'
	);
}
add_action( 'init', 'bbg_fse_blocks_load_textdomain' );

/**
 * Build an ordered list of breadcrumb items for the current WP context.
 *
 * Covers: singular posts (with primary category trail), pages (with parent
 * chain), taxonomy archives (with term ancestry), author/date archives,
 * search, 404, and the blog page on static-front-page sites. Used by the
 * bbg-fse/breadcrumbs block's render.php.
 *
 * Function name retains the `bbg_fse_` prefix so the block's render.php
 * doesn't need to be renamed when this plugin is installed. The plugin
 * guards against double-definition if an older bundled version is still in
 * the theme.
 *
 * @since 0.1.0
 * @param bool   $show_home  Whether to prepend a Home link.
 * @param string $home_label Label for the Home link.
 * @return array<int,array{label:string,url:string}>
 */
if ( ! function_exists( 'bbg_fse_build_breadcrumbs' ) ) {
	function bbg_fse_build_breadcrumbs( bool $show_home = true, string $home_label = '' ): array {
		$crumbs = array();

		if ( '' === $home_label ) {
			$home_label = __( 'Home', 'bbg-fse-blocks' );
		}

		if ( $show_home ) {
			$crumbs[] = array(
				'label' => $home_label,
				'url'   => home_url( '/' ),
			);
		}

		if ( is_singular() ) {
			$post = get_queried_object();

			if ( is_single() && 'post' === get_post_type( $post ) ) {
				$cats = get_the_category( $post->ID );
				if ( ! empty( $cats ) ) {
					$primary = $cats[0];
					foreach ( array_reverse( get_ancestors( $primary->term_id, 'category' ) ) as $ancestor_id ) {
						$ancestor = get_term( $ancestor_id, 'category' );
						if ( ! is_wp_error( $ancestor ) && $ancestor ) {
							$crumbs[] = array(
								'label' => $ancestor->name,
								'url'   => get_term_link( $ancestor ),
							);
						}
					}
					$crumbs[] = array(
						'label' => $primary->name,
						'url'   => get_term_link( $primary ),
					);
				}
			}

			if ( is_page() && $post->post_parent ) {
				foreach ( array_reverse( get_post_ancestors( $post->ID ) ) as $ancestor_id ) {
					$crumbs[] = array(
						'label' => get_the_title( $ancestor_id ),
						'url'   => get_permalink( $ancestor_id ),
					);
				}
			}

			$crumbs[] = array(
				'label' => get_the_title( $post ),
				'url'   => '',
			);

			return $crumbs;
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->taxonomy, $term->term_id ) ) {
				foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy ) ) as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, $term->taxonomy );
					if ( ! is_wp_error( $ancestor ) && $ancestor ) {
						$crumbs[] = array(
							'label' => $ancestor->name,
							'url'   => get_term_link( $ancestor ),
						);
					}
				}
				$crumbs[] = array(
					'label' => $term->name,
					'url'   => '',
				);
			}
			return $crumbs;
		}

		if ( is_author() ) {
			$author   = get_queried_object();
			$crumbs[] = array(
				'label' => $author ? $author->display_name : __( 'Author', 'bbg-fse-blocks' ),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_year() ) {
			$crumbs[] = array(
				'label' => get_the_date( _x( 'Y', 'yearly archives date format', 'bbg-fse-blocks' ) ),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_month() ) {
			$crumbs[] = array(
				'label' => get_the_date( _x( 'F Y', 'monthly archives date format', 'bbg-fse-blocks' ) ),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_day() ) {
			$crumbs[] = array(
				'label' => get_the_date(),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_search() ) {
			$crumbs[] = array(
				/* translators: %s: search query. */
				'label' => sprintf( __( 'Search: %s', 'bbg-fse-blocks' ), get_search_query() ),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_404() ) {
			$crumbs[] = array(
				'label' => __( 'Page not found', 'bbg-fse-blocks' ),
				'url'   => '',
			);
			return $crumbs;
		}

		if ( is_home() && ! is_front_page() ) {
			$blog_id = (int) get_option( 'page_for_posts' );
			if ( $blog_id ) {
				$crumbs[] = array(
					'label' => get_the_title( $blog_id ),
					'url'   => '',
				);
			}
		}

		return $crumbs;
	}
}
