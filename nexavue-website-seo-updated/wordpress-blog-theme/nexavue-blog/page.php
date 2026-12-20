<?php
/**
 * WordPress page template.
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
					<h1><?php the_title(); ?></h1>
				</header>
				<div class="entry-content"><?php the_content(); ?></div>
			</article>
			<?php
		endwhile;
		?>
	</div>
</main>
<?php
get_footer();
