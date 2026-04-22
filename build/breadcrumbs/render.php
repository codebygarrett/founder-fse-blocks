<?php
/**
 * Server render: founder-fse/breadcrumbs
 *
 * WordPress's render_callback wraps this file in ob_start/ob_get_clean and
 * ignores any return value, so echo output directly — no nested buffering.
 *
 * @package FounderFSE
 * @since   0.1.0
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner block HTML (unused; breadcrumbs is a void block).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( is_front_page() ) {
	return;
}

$separator  = ( isset( $attributes['separator'] ) && '' !== $attributes['separator'] )
	? $attributes['separator']
	: '›';
$show_home  = ! isset( $attributes['showHome'] ) || (bool) $attributes['showHome'];
$home_label = ! empty( $attributes['homeLabel'] )
	? $attributes['homeLabel']
	: __( 'Home', 'founder-fse-blocks' );

$crumbs = founder_fse_build_breadcrumbs( $show_home, $home_label );

if ( empty( $crumbs ) ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'      => 'founder-fse-breadcrumbs',
		'aria-label' => __( 'Breadcrumbs', 'founder-fse-blocks' ),
	)
);

$total = count( $crumbs );
?>
<nav <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<ol class="founder-fse-breadcrumbs__list">
		<?php foreach ( $crumbs as $i => $crumb ) : ?>
			<?php $is_last = ( $i === $total - 1 ); ?>
			<li class="founder-fse-breadcrumbs__item">
				<?php if ( $is_last || empty( $crumb['url'] ) ) : ?>
					<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
				<?php else : ?>
					<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
				<?php endif; ?>
				<?php if ( ! $is_last ) : ?>
					<span class="founder-fse-breadcrumbs__separator" aria-hidden="true"><?php echo esc_html( $separator ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
<?php
// No return — WP's outer ob_get_clean captures the template output above.
