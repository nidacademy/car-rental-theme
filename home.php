<?php
/**
 * Blog page: the page chosen in Settings → Reading → Posts page.
 * Title, intro and layout: Appearance → Customize → Blog.
 */
get_header();
$og_pid   = (int) get_option( 'page_for_posts' );
$og_title = trim( (string) orego_blog_opt( 'title' ) );
$og_title = '' !== $og_title ? $og_title : ( $og_pid ? get_the_title( $og_pid ) : 'Blog' );
$og_intro = trim( (string) orego_blog_opt( 'intro' ) );
if ( '' === $og_intro ) {
	$og_intro = $og_pid ? (string) get_post_field( 'post_excerpt', $og_pid ) : '';
}
if ( '' === $og_intro ) {
	$og_intro = 'Travel tips, driving guides and news from ' . get_bloginfo( 'name' ) . '.';
}
orego_blog_list( $og_title, $og_intro );
get_footer();
