<?php
/**
 * Blog article: photo header, table of contents, share buttons, author box,
 * booking box, previous / next, widget sidebar and related articles.
 * Everything can be switched in Appearance → Customize → Blog.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$og_cat  = orego_post_cat();
	$og_hero = orego_blog_opt( 'hero' );
	$og_hero = in_array( $og_hero, array( 'overlay', 'split', 'plain' ), true ) ? $og_hero : 'overlay';
	$og_img  = has_post_thumbnail();
	ob_start();
	the_content();
	$og_body = ob_get_clean();
	?>
	<?php if ( orego_blog_opt( 'progress' ) ) : ?>
		<div class="ogbl-progress" aria-hidden="true"><span></span></div>
	<?php endif; ?>
	<article <?php post_class( 'ogpost ogbl-card-' . sanitize_html_class( orego_blog_opt( 'card' ) ) ); ?>>
		<header class="ogpost-hero is-<?php echo esc_attr( $og_hero ); ?><?php echo $og_img ? ' has-img' : ''; ?>">
			<?php if ( 'overlay' === $og_hero && $og_img ) : ?>
				<div class="ogpost-bg"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
			<div class="container">
				<div class="ogpost-inner">
					<nav class="ogbl-crumbs" aria-label="Breadcrumb">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a><span>/</span>
						<a href="<?php echo esc_url( orego_blog_url() ); ?>"><?php echo esc_html( orego_blog_name() ); ?></a>
						<?php if ( $og_cat ) : ?>
							<span>/</span><a href="<?php echo esc_url( get_category_link( $og_cat ) ); ?>"><?php echo esc_html( $og_cat->name ); ?></a>
						<?php endif; ?>
					</nav>
					<?php if ( $og_cat ) : ?>
						<a class="ogbl-cat" href="<?php echo esc_url( get_category_link( $og_cat ) ); ?>"><?php echo esc_html( $og_cat->name ); ?></a>
					<?php endif; ?>
					<h1 class="ogpost-title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="ogpost-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<?php orego_post_meta( true ); ?>
				</div>
				<?php if ( 'split' === $og_hero && $og_img ) : ?>
					<div class="ogpost-media"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
				<?php endif; ?>
			</div>
			<?php if ( ( 'plain' === $og_hero || ( 'overlay' !== $og_hero && 'split' !== $og_hero ) ) && $og_img ) : ?>
				<div class="ogpost-media"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
			<?php endif; ?>
		</header>

		<div class="ogpost-wrap">
			<div class="container">
				<div class="<?php echo esc_attr( orego_blog_layout_class( 'post' ) ); ?>">
					<div class="ogpost-main">
						<?php echo orego_blog_toc( $og_body ); // phpcs:ignore ?>
						<div class="ogpost-content entry-content"><?php echo $og_body; // phpcs:ignore ?></div>
						<?php wp_link_pages(); ?>

						<?php
						$og_tags = get_the_tags();
						$og_tags = is_array( $og_tags ) ? $og_tags : array();
						if ( $og_tags || orego_blog_opt( 'share' ) ) :
							?>
							<div class="ogpost-tagrow">
								<div class="ogpost-tags">
									<?php foreach ( $og_tags as $og_t ) : ?>
										<a href="<?php echo esc_url( get_tag_link( $og_t ) ); ?>">#<?php echo esc_html( $og_t->name ); ?></a>
									<?php endforeach; ?>
								</div>
								<?php orego_blog_share(); ?>
							</div>
						<?php endif; ?>

						<?php if ( orego_blog_opt( 'author' ) ) : ?>
							<div class="ogpost-author">
								<?php echo orego_post_avatar( null, 64 ); // phpcs:ignore ?>
								<div>
									<small>Written by</small>
									<b><?php echo esc_html( orego_post_author_name() ); ?></b>
									<p>
										<?php
										$og_bio = trim( (string) get_the_author_meta( 'description' ) );
										echo esc_html( '' !== $og_bio ? $og_bio : 'The ' . get_bloginfo( 'name' ) . ' team shares travel tips, driving guides and news to help you plan a smooth trip.' );
										?>
									</p>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( orego_blog_opt( 'cta' ) ) : ?>
							<aside class="ogpost-cta">
								<div>
									<h2><?php echo esc_html( orego_blog_opt( 'cta_title' ) ); ?></h2>
									<p><?php echo esc_html( orego_blog_opt( 'cta_text' ) ); ?></p>
								</div>
								<a class="ogbl-btn" href="<?php echo esc_url( function_exists( 'orego_purl' ) ? orego_purl( 'cars' ) : home_url( '/' ) ); ?>"><?php echo esc_html( orego_blog_opt( 'cta_btn' ) ); ?> <?php echo orego_blog_arrow( 16 ); // phpcs:ignore ?></a>
							</aside>
						<?php endif; ?>

						<?php
						$og_prev = get_previous_post();
						$og_next = get_next_post();
						if ( $og_prev || $og_next ) :
							$og_nav = function ( $p, $cls, $label ) {
								echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( get_permalink( $p ) ) . '">';
								echo has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'thumbnail' ) : '<span class="ogbl-noimg"></span>'; // phpcs:ignore
								echo '<span><small>' . esc_html( $label ) . '</small><b>' . esc_html( get_the_title( $p ) ) . '</b></span></a>';
							};
							?>
							<nav class="ogpost-nav" aria-label="More articles">
								<?php
								if ( $og_prev ) {
									$og_nav( $og_prev, 'prev', 'Previous article' );
								}
								if ( $og_next ) {
									$og_nav( $og_next, 'next', 'Next article' );
								}
								?>
							</nav>
						<?php endif; ?>

						<?php
						if ( comments_open() || get_comments_number() ) {
							comments_template();
						}
						?>
					</div>
					<?php if ( orego_blog_has_side( 'post' ) ) { orego_blog_sidebar(); } ?>
				</div>
			</div>
		</div>
	</article>
	<?php
	if ( orego_blog_opt( 'related' ) ) :
		$og_args = array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( get_the_ID() ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$og_rel  = new WP_Query( $og_cat ? $og_args + array( 'cat' => (int) $og_cat->term_id ) : $og_args );
		if ( $og_rel->post_count < 3 ) {
			$og_rel = new WP_Query( $og_args );
		}
		if ( $og_rel->have_posts() ) :
			?>
			<section class="ogpost-more ogbl ogbl-card-<?php echo esc_attr( orego_blog_opt( 'card' ) ); ?>">
				<div class="container">
					<div class="ogpost-more-head">
						<h2>Keep reading</h2>
						<a href="<?php echo esc_url( orego_blog_url() ); ?>">All articles <?php echo orego_blog_arrow( 16 ); // phpcs:ignore ?></a>
					</div>
					<div class="ogbl-grid cols-3">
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
	endif;
endwhile;
get_footer();
