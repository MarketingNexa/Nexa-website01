<?php
/**
 * Not found template.
 *
 * @package NexaVue_Blog
 */

get_header();
?>
<main id="main-content" class="blog-content">
	<div class="nv-container empty-state">
		<p class="eyebrow"><?php esc_html_e( '404 error', 'nexavue-blog' ); ?></p>
		<h1><?php esc_html_e( 'This page could not be found', 'nexavue-blog' ); ?></h1>
		<p><?php esc_html_e( 'The page may have moved or the link may be incorrect.', 'nexavue-blog' ); ?></p>
		<a class="read-more" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the blog', 'nexavue-blog' ); ?></a>
	</div>
</main>
<?php
get_footer();
