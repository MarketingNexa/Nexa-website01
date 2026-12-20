# NexaVue WordPress Blog Theme

This theme provides the public-facing blog at `/blog/`. WordPress itself provides the admin publishing workflow: sign in to `/blog/wp-admin/`, open **Posts → Add New**, add the article and optional featured image, then publish it. Published posts appear on the blog automatically.

## Install with cPanel

1. Install WordPress in a `blog` directory using your hosting provider's WordPress installer. Keep the existing static website in the domain's document root.
2. Upload the `nexavue-blog` theme folder into `public_html/blog/wp-content/themes/` using cPanel File Manager. The theme folder must contain `style.css`, `functions.php`, and the PHP templates directly (not an extra nested copy of the folder).
3. In `/blog/wp-admin/`, activate **NexaVue Blog** under **Appearance → Themes**.
4. In **Settings → Reading**, select **Your latest posts** as the homepage display.
5. In **Settings → Permalinks**, choose **Post name** and save.
6. To customize the WordPress blog navigation, create a menu under **Appearance → Menus** and assign it to **Primary Menu**. The theme provides a default menu if none is assigned.

The static website's header links to `/blog/`. Verify that the WordPress installation is available at that path before publishing the static-site changes.
