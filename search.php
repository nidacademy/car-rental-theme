<?php
/**
 * Search results. Searches started from the blog (post_type=post) use the blog layout.
 */
if ( 'post' !== get_query_var( 'post_type' ) ) {
	require __DIR__ . '/index.php';
	return;
}
get_header();
global $wp_query;
orego_blog_list( 'Search: ' . get_search_query(), sprintf( '%d %s found.', (int) $wp_query->found_posts, 1 === (int) $wp_query->found_posts ? 'article' : 'articles' ) );
get_footer();
