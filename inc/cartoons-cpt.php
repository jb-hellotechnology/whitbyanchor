<?php
/**
 * Cartoons ("Scuttler") custom post type.
 *
 * Each cartoon has:
 *   - a "Publish on" date  → the native WordPress post date. Setting a future
 *     date schedules the cartoon, and WordPress flips it to published (via
 *     wp-cron) exactly when that date is met, so the home page column updates
 *     to the newest cartoon automatically with no extra code.
 *   - a single image       → the featured image.
 *   - a caption            → a short line of text (the `_cartoon_caption` meta,
 *     falling back to the post title).
 *
 * @package whitbyanchor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// 1. POST TYPE
// ---------------------------------------------------------------------------

function whitbyanchor_register_cartoon_post_type() {
	register_post_type( 'cartoon', [
		'labels' => [
			'name'               => 'Cartoons',
			'singular_name'      => 'Cartoon',
			'add_new_item'       => 'Add New Cartoon',
			'edit_item'          => 'Edit Cartoon',
			'new_item'           => 'New Cartoon',
			'view_item'          => 'View Cartoon',
			'search_items'       => 'Search Cartoons',
			'not_found'          => 'No cartoons found.',
			'not_found_in_trash' => 'No cartoons found in trash.',
			'all_items'          => 'All Cartoons',
			'menu_name'          => 'Cartoons',
		],
		'public'       => true,
		'has_archive'  => 'scuttler',
		'menu_icon'    => 'dashicons-format-image',
		'menu_position'=> 6,
		'supports'     => [ 'title', 'thumbnail' ],
		'rewrite'      => [ 'slug' => 'scuttler' ],
		'show_in_rest' => false,
	] );
}
add_action( 'init', 'whitbyanchor_register_cartoon_post_type' );

/**
 * Flush rewrite rules once, after the cartoon post type is registered, so the
 * /scuttler/ archive URL resolves without a manual permalinks re-save. Bump the
 * version string if the post type's rewrite rules ever change.
 */
function whitbyanchor_cartoon_flush_rewrites() {
	if ( get_option( 'whitbyanchor_cartoon_rewrites' ) !== '1' ) {
		flush_rewrite_rules();
		update_option( 'whitbyanchor_cartoon_rewrites', '1' );
	}
}
add_action( 'init', 'whitbyanchor_cartoon_flush_rewrites', 20 );

// ---------------------------------------------------------------------------
// 2. CAPTION META BOX
// ---------------------------------------------------------------------------

function whitbyanchor_cartoon_meta_boxes() {
	add_meta_box(
		'cartoon_details',
		'Cartoon Caption',
		'whitbyanchor_cartoon_meta_box_html',
		'cartoon',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'whitbyanchor_cartoon_meta_boxes' );

function whitbyanchor_cartoon_meta_box_html( $post ) {
	wp_nonce_field( 'cartoon_meta_save', 'cartoon_meta_nonce' );

	$caption = get_post_meta( $post->ID, '_cartoon_caption', true );
	?>
	<table class="form-table">
		<tr>
			<th><label for="cartoon_caption">Caption</label></th>
			<td>
				<input type="text" id="cartoon_caption" name="cartoon_caption"
					value="<?php echo esc_attr( $caption ); ?>" class="large-text"
					placeholder="A short line of text — shown in quotes beneath the cartoon.">
				<p class="description">
					Shown in the blue caption box, e.g. <em>&ldquo;Mind that step!&rdquo;</em>.
					Leave blank to use the cartoon's title.
				</p>
			</td>
		</tr>
		<tr>
			<th><label>Image</label></th>
			<td><p class="description">Set the cartoon image using the <strong>Featured image</strong> panel.</p></td>
		</tr>
		<tr>
			<th><label>Publish on</label></th>
			<td><p class="description">Use the <strong>Publish</strong> panel's &ldquo;Publish on&rdquo; date. Pick a future date to schedule a cartoon — it goes live automatically when that date is reached.</p></td>
		</tr>
	</table>
	<?php
}

function whitbyanchor_cartoon_meta_save( $post_id ) {
	if ( ! isset( $_POST['cartoon_meta_nonce'] ) || ! wp_verify_nonce( $_POST['cartoon_meta_nonce'], 'cartoon_meta_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['cartoon_caption'] ) ) {
		update_post_meta( $post_id, '_cartoon_caption', sanitize_text_field( wp_unslash( $_POST['cartoon_caption'] ) ) );
	}
}
add_action( 'save_post_cartoon', 'whitbyanchor_cartoon_meta_save' );

// ---------------------------------------------------------------------------
// 3. HELPERS
// ---------------------------------------------------------------------------

/**
 * The caption for a cartoon, falling back to its title.
 *
 * @param int|WP_Post $post Cartoon post (ID or object).
 * @return string Plain-text caption.
 */
function whitbyanchor_cartoon_caption( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}

	$caption = get_post_meta( $post->ID, '_cartoon_caption', true );

	return $caption !== '' ? $caption : get_the_title( $post );
}

/**
 * The most recent published cartoon.
 *
 * Scheduled (future-dated) cartoons have the 'future' status, so they are
 * excluded until WordPress publishes them on their "Publish on" date. This is
 * what makes the home page column swap to a new cartoon automatically.
 *
 * @return WP_Post|null
 */
function whitbyanchor_get_latest_cartoon() {
	$posts = get_posts( [
		'post_type'        => 'cartoon',
		'post_status'      => 'publish',
		'posts_per_page'   => 1,
		'orderby'          => 'date',
		'order'            => 'DESC',
		'suppress_filters' => false,
	] );

	return ! empty( $posts ) ? $posts[0] : null;
}

/**
 * Render the "Scuttler" column shown on the home page beside the podcast.
 *
 * Mirrors the markup the brief specified:
 *   <h2>Scuttler</h2>
 *   <p><a href="/advertising-rates/">Sponsor our cartoons</a></p>
 *   <img ...>
 *   <h3>&ldquo;[Caption]&rdquo;</h3>
 *
 * @return string
 */
function whitbyanchor_render_scuttler_column() {
	$cartoon = whitbyanchor_get_latest_cartoon();

	ob_start();
	?>
	<div class="scuttler">
		<h2>Scuttler</h2>
		<p class="scuttler__sponsor"><a href="/advertising-rates/">Sponsor our cartoons</a></p>

		<?php if ( $cartoon ) : ?>
			<?php $archive_link = get_post_type_archive_link( 'cartoon' ); ?>
			<?php if ( has_post_thumbnail( $cartoon->ID ) ) : ?>
				<figure class="scuttler__image">
					<a href="<?php echo esc_url( $archive_link ); ?>">
						<?php echo get_the_post_thumbnail( $cartoon->ID, 'large', [
							'alt'   => esc_attr( whitbyanchor_cartoon_caption( $cartoon ) ),
							'sizes' => '(max-width: 760px) 100vw, 50vw',
						] ); ?>
					</a>
				</figure>
			<?php endif; ?>

			<?php $caption = whitbyanchor_cartoon_caption( $cartoon ); ?>
			<?php if ( $caption !== '' ) : ?>
				<h3 class="scuttler__caption">&ldquo;<?php echo esc_html( $caption ); ?>&rdquo;</h3>
			<?php endif; ?>
		<?php else : ?>
			<p>No cartoons yet — check back soon.</p>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
