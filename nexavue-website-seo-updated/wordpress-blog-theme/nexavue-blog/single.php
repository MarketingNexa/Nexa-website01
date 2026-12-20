<?php
/**
 * Single post template.
 *
 * @package NexaVue_Blog
 */

get_header();
?>
<main id="main-content" class="single-article">
	<div class="article-wrap">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class(); ?>>
				<header class="article-header">
					<p class="post-meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<span aria-hidden="true"> &middot; </span>
						<?php
						printf(
							/* translators: %s: post author */
							esc_html__( 'By %s', 'nexavue-blog' ),
							esc_html( get_the_author() )
						);
						?>
					</p>
					<h1><?php the_title(); ?></h1>
					<?php
					$categories = get_the_category_list( ', ' );
					if ( $categories ) :
						?>
						<p class="post-meta"><?php echo wp_kses_post( $categories ); ?></p>
					<?php endif; ?>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="article-featured-image">
						<?php the_post_thumbnail( 'large' ); ?>
					</figure>
				<?php endif; ?>

				<div class="entry-content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'nexavue-blog' ),
							'after'  => '</div>',
						)
					);
					?>
				</div>

				<nav class="post-navigation" aria-label="<?php esc_attr_e( 'Post navigation', 'nexavue-blog' ); ?>">
					<?php
					$previous_post = get_previous_post();
					$next_post     = get_next_post();
					if ( $previous_post ) {
						previous_post_link( '%link', '&larr; %title' );
					}
					if ( $next_post ) {
						next_post_link( '%link', '%title &rarr;' );
					}
					?>
				</nav>
			</article>
			<?php
		endwhile;
		?>
	</div>
</main>
<?php
get_footer();
