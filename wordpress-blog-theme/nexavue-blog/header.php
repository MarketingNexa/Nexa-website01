<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'nexavue-blog-site' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content"><?php esc_html_e( 'Skip to content', 'nexavue-blog' ); ?></a>
<header class="site-header">
	<div class="nv-container site-header-inner">
		<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'NexaVue Blog home', 'nexavue-blog' ); ?>">
			NEXA<span>VUE</span>
		</a>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation">
			<?php esc_html_e( 'Menu', 'nexavue-blog' ); ?>
		</button>
		<nav id="site-navigation" class="site-navigation" aria-label="<?php esc_attr_e( 'Main navigation', 'nexavue-blog' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'primary-menu',
					'fallback_cb'    => 'nexavue_blog_fallback_menu',
					'depth'          => 1,
				)
			);
			?>
		</nav>
	</div>
</header>
