<?php
/**
 * Archive template for the Cartoons ("Scuttler") post type.
 *
 * Shows every published cartoon in reverse date order, two per row on desktop
 * and one per row on mobile.
 *
 * @package whitbyanchor
 */

get_header();
?>

<main id="primary" class="site-main narrow scuttler-archive">

	<header class="scuttler-archive__header">
		<h1>Scuttler</h1>
		<p>Our cartoons, newest first. <a href="/advertising-rates/">Sponsor our cartoons</a>.</p>
	</header>

	<?php if ( have_posts() ) : ?>

		<div class="scuttler-archive__grid">

			<?php
			while ( have_posts() ) :
				the_post();

				$caption = whitbyanchor_cartoon_caption( get_the_ID() );
				?>
				<article class="cartoon">

					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="cartoon__image">
							<?php the_post_thumbnail( 'large', [
								'alt'   => esc_attr( $caption ),
								'sizes' => '(max-width: 760px) 100vw, 50vw',
							] ); ?>
						</figure>
					<?php endif; ?>

					<?php if ( $caption !== '' ) : ?>
						<h2 class="scuttler__caption">&ldquo;<?php echo esc_html( $caption ); ?>&rdquo;</h2>
					<?php endif; ?>

					<p class="cartoon__date"><?php echo esc_html( get_the_date() ); ?></p>

				</article>
				<?php
			endwhile;
			?>

		</div>

		<?php the_posts_pagination( [
			'prev_text' => __( 'Newer cartoons', 'whitbyanchor' ),
			'next_text' => __( 'Older cartoons', 'whitbyanchor' ),
		] ); ?>

	<?php else : ?>
		<p>No cartoons yet — check back soon.</p>
	<?php endif; ?>

</main>

<?php
get_sidebar();
get_footer();
