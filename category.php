<?php
/**
 * The template for displaying all pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 * @package whitbyanchor
 */
get_header();
?>
	<main id="primary" class="site-main">
		<?php

		$category    = get_queried_object();
		$slug        = $category->slug;
		$show_events = get_term_meta($category->term_id, 'show_events', true) === '1';
		$paged       = get_query_var('paged') ? get_query_var('paged') : (get_query_var('page') ? get_query_var('page') : 1); 
			
		// On the Villages page the dropdown can narrow the grid to one combined area.
		$is_villages   = function_exists('whitbyanchor_render_village_filter') && $slug === WHITBYANCHOR_VILLAGE_PARENT_SLUG;
		$village_group = $is_villages ? whitbyanchor_current_village_group() : null;

		$heading = $village_group ? $village_group['label'] : $category->cat_name;
		echo '<h1 class="category-heading">' . wp_kses($heading, []) . '</h1>';

		if ($is_villages) {
			whitbyanchor_render_village_filter($village_group ? $village_group['key'] : null);
		}

		// The side column carries the adverts as well as the events, so render them
		// up front: a category with no events of its own may still have adverts. The
		// village filter widens the targeting via the npa_advert_category_ids filter.
		$advert_category_id = $category ? $category->term_id : null;
		$advert_top         = do_shortcode('[newspaper_advert placement="category_top" category_id="' . $advert_category_id . '"]');
		$advert_bottom      = do_shortcode('[newspaper_advert placement="category_bottom" category_id="' . $advert_category_id . '"]');
		$show_column        = $show_events || $advert_top || $advert_bottom;

		echo '<section class="articles news'; if ($show_column) { echo ' has-events';} echo '">';
		echo '<div>';
		echo '<div class="cards-grid">';

			$args = array(
				'posts_per_page' => 21,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'paged'          => $paged,
			);

			if ($village_group) {
				$args['category__in'] = $village_group['term_ids'];
			} else {
				$args['category_name'] = $slug;
			}

			$query = new WP_Query($args);

			if ($query->have_posts()) {
				while ($query->have_posts()) {
					$query->the_post();

					echo '<article class="flow">';
					echo '<figure>';
					the_post_thumbnail('full');
					echo '</figure>';
					echo '<figcaption>';
					the_post_thumbnail_caption();
					echo '</figcaption>';
					the_title('<h2>', '</h2>');
					echo '<div class="entry-meta">';
					echo '<img src="'; echo get_stylesheet_directory_uri(); echo '/icons/apple-icon-180x180.png" alt="Whitby Anchor" />';
					whitbyanchor_posted_on();
					whitbyanchor_posted_by();
					echo '</div>';
					echo '<p class="excerpt">' . get_the_excerpt() . '</p>';
					echo '<a class="article-link" href="' . get_the_permalink() . '"><span>Read: '.get_the_title().'</a>';
					echo '</article>';
				}

				wp_reset_postdata();
			}
			
			echo '</div>'; // .cards-grid

			$pagination = paginate_links( [
				'base'      => str_replace( PHP_INT_MAX, '%#%', esc_url( get_pagenum_link( PHP_INT_MAX ) ) ),
				'format'    => '?paged=%#%',
				'current'   => $paged,
				'total'     => $query->max_num_pages,
				'prev_text' => '&laquo; Previous',
				'next_text' => 'Next &raquo;',
				'add_args'  => $village_group ? [ WHITBYANCHOR_VILLAGE_QUERY_VAR => $village_group['key'] ] : [],
			] );
			if ( $pagination ) {
				echo '<nav class="category-pagination" aria-label="Category pages">';
				echo $pagination;
				echo '</nav>';
			}

			echo '</div>'; // .articles column one

		if ($show_column) {

			echo '<section class="events category-column">';
			echo $advert_top;

			if ($show_events) {
				if($slug=='wellbeing'){
					$events = get_events([
						'tag'  => $slug,
						'from_date' => current_time('Y-m-d'),
						'limit'     => 5,
					]);
				}elseif($slug=='events' OR $slug=='wellbeing'){
					$events = get_events([
						'tag'  		=> $slug,
						'from_date' => current_time('Y-m-d'),
						'limit'     => 5,
					]);
				}else{
					$events = get_events([
						'location'  => $slug,
						'from_date' => current_time('Y-m-d'),
 	 					'limit'     => 5,
					]);	
				}
				
				
				$pinned_post = whitbyanchor_get_pinned_category_post($category->term_id);
				if ($pinned_post) {
					echo '<article class="flow">';
					echo '<figure>';
					the_post_thumbnail('full');
					echo '</figure>';
					echo '<figcaption>';
					the_post_thumbnail_caption();
					echo '</figcaption>';
					the_title('<h2>', '</h2>');
					echo '<div class="entry-meta">';
					echo '<img src="'; echo get_stylesheet_directory_uri(); echo '/icons/apple-icon-180x180.png" alt="Whitby Anchor" />';
					whitbyanchor_posted_on();
					whitbyanchor_posted_by();
					echo '</div>';
					echo '<p class="excerpt">' . get_the_excerpt() . '</p>';
					echo '<a class="article-link" href="' . get_the_permalink() . '"><span>Read: '.get_the_title().'</a>';
					echo '</article>';
				}

				echo '<h2 class="category-heading">Up-coming Events</h2>';

				if ($events) :
					foreach ($events as $event) :
						$post      = $event['post'];
						$has_image = has_post_thumbnail( $post->ID );
						?>
						<article class="flow event <?php if ( $has_image ) : ?>premium<?php endif; ?>">
							<?php if ( $has_image ) : ?>
							<div class="event-media__image">
								<?php echo get_the_post_thumbnail( $post->ID, 'large' ); ?>
							</div>
							<?php endif; ?>
							<div>
								<h2><?php echo esc_html($post->post_title); ?></h2>

								<p class="event-excerpt"><?php echo esc_html($post->post_excerpt); ?></p>
						
								<div class="meta">
									<?php if ($event['venue']) : ?>
										<p class="event-venue">
											<span class="material-symbols-outlined">location_on</span>
											<?php echo esc_html($event['venue']); ?>
										</p>
									<?php endif; ?>
		
									<?php if ($event['recurring']) : ?>
										<p class="event-recurring"><span class="material-symbols-outlined">
											repeat
											</span>Repeats <?php echo esc_html($event['recurring']); ?></p>
									<?php endif; ?>
		
									<p class="event-date">
										<span class="material-symbols-outlined">calendar_clock</span>
										<?php echo esc_html($event['date_label']); ?>
										<?php if ($event['start_time']) : ?>
											at <?php echo esc_html(date('g:i A', strtotime($event['start_time']))); ?>
											<?php if ($event['end_time']) : ?>
												&ndash; <?php echo esc_html(date('g:i A', strtotime($event['end_time']))); ?>
											<?php endif; ?>
										<?php endif; ?>
									</p>
								</div>
							</div>

							<a class="event-link" href="<?php echo esc_url(get_permalink($post->ID) . '?date=' . $event['date']); ?>"></a>
						</article>
					<?php endforeach; ?>
				<?php else : ?>
					<p>No upcoming events.</p>
				<?php endif; ?>
				<?php echo '<p><a class="button more-events" href="/whats-on">More Events</a></p>';?>
				<br />
			<?php
			} // end if ($show_events)

			echo $advert_bottom;
			echo '</section>'; // .events

		} // end if ($show_column)

		echo '</section>'; // .articles
		

		?>
	</main><!-- #main -->
<?php
get_sidebar();
get_footer();