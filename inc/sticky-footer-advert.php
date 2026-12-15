<?php
/**
 * The home page sticky footer advert.
 *
 * A full-width navy bar pinned to the bottom of the browser. Inside it, a
 * container the same width as <main> so its columns line up with the page: the
 * advert across the two left-hand columns, the newsletter button in the third.
 *
 * The bar is the last child of .site-canvas, which wraps everything between the
 * navigation and the footer. A sticky element releases at the end of its parent,
 * so once the reader reaches the bottom of the page the bar leaves the viewport
 * edge and settles into the flow just above the footer — on every screen size.
 *
 * It runs on the home page only; npa_site_sticky_advert_active() decides.
 *
 * @package whitbyanchor
 */

/**
 * The newsletter button shown in the bar's right-hand column.
 *
 * Kept in step with the one in footer.php, which is hidden on wide screens while
 * the bar is on the page so only one is ever visible.
 */
function whitbyanchor_sticky_footer_cta() {
	return apply_filters( 'whitbyanchor_sticky_footer_cta', array(
		'url'   => '/subscribe/',
		'label' => 'Sign up to our newsletter',
	) );
}

/**
 * Output the bar. Called from footer.php, immediately before the footer.
 */
function whitbyanchor_render_sticky_footer_advert() {
	if ( ! function_exists( 'npa_site_sticky_advert_active' ) || ! npa_site_sticky_advert_active() ) {
		return;
	}

	$advert = npa_get_site_sticky_advert();

	if ( ! $advert ) {
		return;
	}

	$cta = whitbyanchor_sticky_footer_cta();
	?>
	<aside class="wa-sticky-ad">
		<div class="wa-sticky-ad__inner">
			<div class="wa-sticky-ad__advert">
				<?php echo npa_render_advert( $advert ); ?>
			</div>
			<div class="wa-sticky-ad__cta">
				<a class="button" href="<?php echo esc_url( $cta['url'] ); ?>">
					<?php echo esc_html( $cta['label'] ); ?>
				</a>
			</div>
		</div>
	</aside>
	<?php
}
