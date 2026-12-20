<?php
/**
 * NexaVue Blog theme setup.
 *
 * @package NexaVue_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function nexavue_blog_setup() {
	load_theme_textdomain( 'nexavue-blog', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'nexavue-blog' ),
		)
	);
}
add_action( 'after_setup_theme', 'nexavue_blog_setup' );

function nexavue_blog_enqueue_assets() {
	wp_enqueue_style(
		'nexavue-blog-fonts',
		'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap',
		array(),
		null
	);
	wp_enqueue_style(
		'nexavue-blog-style',
		get_stylesheet_uri(),
		array( 'nexavue-blog-fonts' ),
		wp_get_theme()->get( 'Version' )
	);
	wp_enqueue_script(
		'nexavue-blog-navigation',
		get_template_directory_uri() . '/assets/navigation.js',
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'nexavue_blog_enqueue_assets' );

function nexavue_blog_fallback_menu() {
	$menu_items = array(
		'Home'     => '/',
		'About'    => '/about.html',
		'Products' => '/products.html',
		'Services' => '/services.html',
		'Blog'     => home_url( '/' ),
		'Contact'  => '/contact.html',
		'Careers'  => '/careers.html',
	);

	echo '<ul class="primary-menu">';
	foreach ( $menu_items as $label => $url ) {
		printf(
			'<li><a href="%1$s">%2$s</a></li>',
			esc_url( $url ),
			esc_html( $label )
		);
	}
	echo '</ul>';
}
