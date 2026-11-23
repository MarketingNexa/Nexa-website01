<?php
/**
 * Blog index and archive template.
 *
 * @package NexaVue_Blog
 */

get_header();
?>
<section class="blog-hero">
	<div class="nv-container">
		<p class="eyebrow"><?php esc_html_e( 'Insights & Updates', 'nexavue-blog' ); ?></p>
		<h1>
			<?php
			if ( is_search() ) {
				printf(
					/* translators: %s: search query */
					esc_html__( 'Search results for: %s', 'nexavue-blog' ),
					esc_html( get_search_query() )
				);
			} elseif ( is_category() || is_tag() || is_author() || is_date() ) {
				the_archive_title();
			} else {
				esc_html_e( 'Ideas for Growing Your Business', 'nexavue-blog' );
			}
			?>
		</h1>
		<p><?php esc_html_e( 'News, practical guides, and perspectives from the NexaVue Technologies team.', 'nexavue-blog' ); ?></p>
	</div>
</section>

<main id="main-content" class="blog-content">
	<div class="nv-container">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'post-card' ); ?>>
						<a class="post-card-image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
							<?php else : ?>
								<span class="post-card-placeholder" aria-hidden="true">N</span>
							<?php endif; ?>
						</a>
						<div class="post-card-body">
							<p class="post-meta">
								<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
								<?php
								$categories = get_the_category_list( ', ' );
								if ( $categories ) :
									?>
									<span aria-hidden="true"> &middot; </span><?php echo wp_kses_post( $categories ); ?>
								<?php endif; ?>
							</p>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<div class="post-excerpt"><?php the_excerpt(); ?></div>
							<a class="read-more" href="<?php the_permalink(); ?>">
								<?php esc_html_e( 'Read article', 'nexavue-blog' ); ?>
								<span aria-hidden="true">&rarr;</span>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<?php
			the_posts_pagination(
				array(
					'mid_size'           => 1,
					'prev_text'          => esc_html__( 'Previous', 'nexavue-blog' ),
					'next_text'          => esc_html__( 'Next', 'nexavue-blog' ),
					'screen_reader_text' => esc_html__( 'Posts navigation', 'nexavue-blog' ),
					'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Page', 'nexavue-blog' ) . ' </span>',
					'class'              => 'pagination',
				)
			);
			?>
		<?php else : ?>
			<div class="empty-state">
				<h2><?php esc_html_e( 'No articles published yet', 'nexavue-blog' ); ?></h2>
				<p><?php esc_html_e( 'Please check back soon for updates from NexaVue Technologies.', 'nexavue-blog' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
