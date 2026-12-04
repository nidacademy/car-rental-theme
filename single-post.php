<?php
/**
 * Blog article.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$og_cat  = orego_post_cat();
	$og_blog = (int) get_option( 'page_for_posts' );
	?>
	<article <?php post_class( 'ogpost' ); ?>>
		<header class="ogpost-head">
			<div class="container">
				<a class="ogbl-crumb" href="<?php echo esc_url( orego_blog_url() ); ?>"><?php echo esc_html( $og_blog ? get_the_title( $og_blog ) : 'Blog' ); ?></a>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="ogpost-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<div class="ogbl-meta">
					<?php if ( $og_cat ) : ?>
						<a class="ogbl-cat" href="<?php echo esc_url( get_category_link( $og_cat ) ); ?>"><?php echo esc_html( $og_cat->name ); ?></a>
					<?php endif; ?>
					<span><?php echo esc_html( get_the_date() ); ?></span>
					<span class="ogbl-dot" aria-hidden="true">·</span>
					<span><?php echo esc_html( orego_read_time() ); ?></span>
				</div>
			</div>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ogpost-hero"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
		</header>
		<div class="ogpost-body">
			<div class="entry-content"><?php the_content(); ?></div>
			<?php
			wp_link_pages();
			$og_tags = get_the_tags();
			if ( $og_tags ) {
				echo '<div class="ogpost-tags">';
				foreach ( $og_tags as $og_t ) {
					echo '<a href="' . esc_url( get_tag_link( $og_t ) ) . '">#' . esc_html( $og_t->name ) . '</a>';
				}
				echo '</div>';
			}
			?>
			<aside class="ogpost-cta">
				<div>
					<h2>Ready for your next trip?</h2>
					<p>Pick a car, choose your dates and book online in a few minutes.</p>
				</div>
				<a class="ogbl-btn" href="<?php echo esc_url( function_exists( 'orego_purl' ) ? orego_purl( 'cars' ) : home_url( '/' ) ); ?>">Find your car <?php echo orego_blog_arrow(); // phpcs:ignore ?></a>
			</aside>
			<?php
			$og_prev = get_previous_post();
			$og_next = get_next_post();
			if ( $og_prev || $og_next ) :
				?>
				<nav class="ogpost-nav" aria-label="More posts">
					<?php if ( $og_prev ) : ?>
						<a class="prev" href="<?php echo esc_url( get_permalink( $og_prev ) ); ?>"><span>Previous</span><?php echo esc_html( get_the_title( $og_prev ) ); ?></a>
					<?php endif; ?>
					<?php if ( $og_next ) : ?>
						<a class="next" href="<?php echo esc_url( get_permalink( $og_next ) ); ?>"><span>Next</span><?php echo esc_html( get_the_title( $og_next ) ); ?></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
	<?php
	$og_rel = new WP_Query(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( get_the_ID() ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'cat'                 => $og_cat ? (int) $og_cat->term_id : 0,
		)
	);
	if ( $og_rel->post_count < 3 && $og_cat ) {
		$og_rel = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => array( get_the_ID() ), 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
	}
	if ( $og_rel->have_posts() ) :
		?>
		<section class="ogpost-more">
			<div class="container">
				<h2>Keep reading</h2>
				<div class="ogbl-grid">
					<?php
					while ( $og_rel->have_posts() ) :
						$og_rel->the_post();
						orego_post_card();
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;
get_footer();
