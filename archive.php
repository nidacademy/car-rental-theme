<?php
/**
 * Category, tag, author and date pages of the blog.
 */
if ( is_post_type_archive() || is_tax() ) {
	require __DIR__ . '/index.php';
	return;
}
get_header();
orego_blog_list( wp_strip_all_tags( get_the_archive_title() ), wp_strip_all_tags( get_the_archive_description() ) );
get_footer();
