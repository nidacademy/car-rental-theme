<?php
/**
 * Blog: helpers and styles for the blog page (home.php), category pages (archive.php)
 * and articles (single.php). Colours follow the active design theme (--hx-*) and dark mode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Is this screen part of the blog? */
function orego_is_blog() {
	return is_home() || is_category() || is_tag() || is_date() || is_author() || is_singular( 'post' ) || ( is_search() && ! is_post_type_archive() );
}

/** Address of the blog page (Settings → Reading → Posts page), or the home page when none. */
function orego_blog_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

/** "4 min read" */
function orego_read_time( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 220 ) ) . ' min read';
}

/** Small arrow that points forward in both reading directions. */
function orego_blog_arrow() {
	return '<svg class="ogbl-arr" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

/** First category of a post (skips "Uncategorized"). */
function orego_post_cat( $post = null ) {
	foreach ( (array) get_the_category( $post ? $post : 0 ) as $c ) {
		if ( 'uncategorized' !== $c->slug ) {
			return $c;
		}
	}
	return null;
}

/** One post card, used on the blog page, category pages and "Keep reading". */
function orego_post_card( $big = false ) {
	$cat = orego_post_cat();
	?>
	<article <?php post_class( 'ogbl-card' . ( $big ? ' is-big' : '' ) ); ?>>
		<a class="ogbl-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( $big ? 'large' : 'medium_large', array( 'loading' => $big ? 'eager' : 'lazy' ) );
			} else {
				echo '<span class="ogbl-noimg">' . ( function_exists( 'orego_icon' ) ? orego_icon( 'car', 40 ) : '' ) . '</span>'; // phpcs:ignore
			}
			?>
		</a>
		<div class="ogbl-body">
			<div class="ogbl-meta">
				<?php if ( $cat ) : ?>
					<a class="ogbl-cat" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
				<?php endif; ?>
				<span><?php echo esc_html( get_the_date() ); ?></span>
				<span class="ogbl-dot" aria-hidden="true">·</span>
				<span><?php echo esc_html( orego_read_time() ); ?></span>
			</div>
			<h2 class="ogbl-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<p class="ogbl-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $big ? 34 : 22 ) ); ?></p>
			<a class="ogbl-more" href="<?php the_permalink(); ?>">Read more <?php echo orego_blog_arrow(); // phpcs:ignore ?></a>
		</div>
	</article>
	<?php
}

/** Category chips: "All" plus every category that has posts. */
function orego_blog_chips() {
	$cats = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
	if ( ! $cats ) {
		return;
	}
	$cur = is_category() ? (int) get_queried_object_id() : 0;
	echo '<nav class="ogbl-chips" aria-label="Blog categories">';
	echo '<a class="ogbl-chip' . ( $cur ? '' : ' is-on' ) . '" href="' . esc_url( orego_blog_url() ) . '">All</a>';
	foreach ( $cats as $c ) {
		echo '<a class="ogbl-chip' . ( $cur === (int) $c->term_id ? ' is-on' : '' ) . '" href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a>';
	}
	echo '</nav>';
}

/** Blog list body shared by home.php and archive.php. */
function orego_blog_list( $title, $intro = '' ) {
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	?>
	<section class="ogbl-head">
		<div class="container">
			<?php if ( ! is_home() ) : ?>
				<a class="ogbl-crumb" href="<?php echo esc_url( orego_blog_url() ); ?>"><?php echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ?: 'Blog' ); ?></a>
			<?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $intro ) : ?>
				<p><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>
			<?php orego_blog_chips(); ?>
		</div>
	</section>
	<div class="ogbl-wrap">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="ogbl-grid">
					<?php
					$i = 0;
					while ( have_posts() ) :
						the_post();
						orego_post_card( 0 === $i && 1 === $paged && is_home() );
						$i++;
					endwhile;
					?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'class'     => 'ogbl-pages',
						'mid_size'  => 1,
						'prev_text' => 'Newer',
						'next_text' => 'Older',
					)
				);
				?>
			<?php else : ?>
				<div class="ogbl-empty">
					<p>No posts here yet.</p>
					<a class="ogbl-btn" href="<?php echo esc_url( orego_blog_url() ); ?>">Back to the blog</a>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! orego_is_blog() ) {
		return;
	}
	wp_add_inline_style( 'exotic-cars-main', <<<'CSS'
.ogbl-head{padding-block:56px 28px;background:var(--surface);border-block-end:1px solid var(--line)}
.ogbl-head h1{font-size:clamp(30px,4vw,44px);line-height:1.15;letter-spacing:-.01em;color:var(--hx-ink,var(--ink))}
.ogbl-head p{color:var(--muted);margin-block-start:10px;max-width:40em;font-size:17px}
.ogbl-crumb{display:inline-block;margin-block-end:10px;font-size:14px;font-weight:600;color:var(--hx-primary,var(--accent));text-decoration:none}
.ogbl-crumb:hover{text-decoration:underline}
.ogbl-chips{display:flex;flex-wrap:wrap;gap:8px;margin-block-start:24px}
.ogbl-chip{padding:8px 16px;border-radius:999px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:14px;font-weight:600;text-decoration:none;transition:background .15s,border-color .15s,color .15s}
.ogbl-chip:hover{border-color:var(--hx-primary,var(--accent))}
.ogbl-chip.is-on{background:var(--hx-primary,var(--accent));border-color:var(--hx-primary,var(--accent));color:#fff}
.ogbl-wrap{padding-block:40px 88px}
.ogbl-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}
.ogbl-card{display:flex;flex-direction:column;background:var(--surface);border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:var(--shadow);transition:transform .2s,box-shadow .2s}
.ogbl-card:hover{transform:translateY(-3px);box-shadow:0 2px 4px rgba(20,34,70,.06),0 16px 36px rgba(20,34,70,.1)}
.ogbl-media{display:block;aspect-ratio:16/10;background:var(--hx-primary-softer,var(--bg));overflow:hidden}
.ogbl-media img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s}
.ogbl-card:hover .ogbl-media img{transform:scale(1.04)}
.ogbl-noimg{display:flex;width:100%;height:100%;align-items:center;justify-content:center;color:var(--hx-primary,var(--accent));opacity:.5}
.ogbl-body{display:flex;flex-direction:column;gap:10px;padding:20px 22px 22px;flex:1}
.ogbl-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;font-size:13px;color:var(--muted)}
.ogbl-cat{padding:3px 10px;border-radius:999px;background:var(--hx-primary-soft,var(--accent-soft));color:var(--hx-primary,var(--accent));font-weight:700;text-decoration:none;margin-inline-end:4px}
.ogbl-title{font-size:20px;line-height:1.3;margin:0}
.ogbl-title a{color:var(--hx-ink,var(--ink));text-decoration:none}
.ogbl-title a:hover{color:var(--hx-primary,var(--accent))}
.ogbl-excerpt{color:var(--muted);font-size:15px;line-height:1.6;margin:0}
.ogbl-more{margin-block-start:auto;padding-block-start:6px;display:inline-flex;align-items:center;gap:6px;font-weight:700;font-size:14px;color:var(--hx-primary,var(--accent));text-decoration:none}
.ogbl-more:hover .ogbl-arr{transform:translateX(3px)}
.ogbl-arr{transition:transform .2s;flex:none}
[dir=rtl] .ogbl-arr{transform:scaleX(-1)}
[dir=rtl] .ogbl-more:hover .ogbl-arr{transform:scaleX(-1) translateX(3px)}
.ogbl-card.is-big{grid-column:1/-1;flex-direction:row}
.ogbl-card.is-big .ogbl-media{flex:0 0 58%;aspect-ratio:auto;min-height:340px}
.ogbl-card.is-big .ogbl-body{padding:36px;justify-content:center}
.ogbl-card.is-big .ogbl-title{font-size:30px}
.ogbl-card.is-big .ogbl-excerpt{font-size:16px}
.ogbl-card.is-big .ogbl-more{margin-block-start:8px}
.ogbl-pages{margin-block-start:40px}
.ogbl-pages .nav-links{display:flex;flex-wrap:wrap;justify-content:center;gap:8px}
.ogbl-pages .page-numbers{min-width:42px;height:42px;padding:0 14px;display:inline-flex;align-items:center;justify-content:center;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-weight:600;text-decoration:none}
.ogbl-pages .page-numbers.current,.ogbl-pages a.page-numbers:hover{background:var(--hx-primary,var(--accent));border-color:var(--hx-primary,var(--accent));color:#fff}
.ogbl-pages .screen-reader-text{position:absolute;clip:rect(0 0 0 0);width:1px;height:1px;overflow:hidden}
.ogbl-empty{text-align:center;padding:60px 0;color:var(--muted)}
.ogbl-btn{display:inline-flex;align-items:center;gap:8px;margin-block-start:16px;padding:13px 24px;border-radius:10px;background:var(--hx-primary,var(--accent));color:#fff!important;font-weight:700;text-decoration:none!important}
.ogbl-btn:hover{background:var(--hx-primary-dark,var(--accent-hover))}
/* article */
.ogpost-head{padding-block:48px 0;background:var(--surface)}
.ogpost-head .container,.ogpost-body{max-width:820px}
.ogpost-head h1{font-size:clamp(30px,4.4vw,46px);line-height:1.15;letter-spacing:-.015em;color:var(--hx-ink,var(--ink));margin-block:12px 16px}
.ogpost-head .ogbl-meta{font-size:14px}
.ogpost-lead{font-size:19px;line-height:1.6;color:var(--muted);margin-block-end:8px}
.ogpost-hero{max-width:1080px;margin:32px auto 0;padding-inline:20px}
.ogpost-hero img{width:100%;height:auto;max-height:560px;object-fit:cover;border-radius:18px;display:block}
.ogpost-body{margin-inline:auto;padding:44px 20px 24px}
.ogpost-body .entry-content{max-width:none;font-size:18px;line-height:1.75;color:var(--hx-ink,var(--ink))}
.ogpost-body .entry-content > * + *{margin-block-start:1.1em}
.ogpost-body .entry-content h2{font-size:28px;line-height:1.25;margin-block-start:1.8em}
.ogpost-body .entry-content h3{font-size:22px;margin-block-start:1.5em}
.ogpost-body .entry-content ul,.ogpost-body .entry-content ol{padding-inline-start:1.4em}
.ogpost-body .entry-content ul{list-style:disc}.ogpost-body .entry-content ol{list-style:decimal}
.ogpost-body .entry-content li + li{margin-block-start:.4em}
.ogpost-body .entry-content a{color:var(--hx-primary,var(--accent))}
.ogpost-body .entry-content blockquote{border-inline-start:4px solid var(--hx-accent,var(--accent));padding:6px 0 6px 20px;font-size:20px;color:var(--muted);font-style:italic}
.ogpost-body .entry-content img{border-radius:12px;height:auto}
.ogpost-tags{display:flex;flex-wrap:wrap;gap:8px;margin-block-start:32px}
.ogpost-tags a{padding:6px 12px;border-radius:999px;background:var(--bg);border:1px solid var(--line);font-size:13px;color:var(--muted);text-decoration:none}
.ogpost-cta{margin:40px 0 0;padding:32px;border-radius:18px;background:var(--hx-primary,var(--deep));color:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.ogpost-cta h2{color:#fff;font-size:24px;margin:0}
.ogpost-cta p{color:rgba(255,255,255,.8);margin:6px 0 0}
.ogpost-cta .ogbl-btn{margin:0;background:var(--hx-accent,#fff);color:#111!important}
.ogpost-cta .ogbl-btn:hover{filter:brightness(1.06);background:var(--hx-accent,#fff)}
.ogpost-more{padding-block:56px 88px;background:var(--bg);margin-block-start:48px;border-block-start:1px solid var(--line)}
.ogpost-more h2{font-size:26px;margin-block-end:24px}
.ogpost-nav{display:flex;justify-content:space-between;gap:16px;margin-block-start:32px;padding-block-start:24px;border-block-start:1px solid var(--line);font-size:15px}
.ogpost-nav a{color:var(--hx-ink,var(--ink));font-weight:600;text-decoration:none}
.ogpost-nav a:hover{color:var(--hx-primary,var(--accent))}
.ogpost-nav span{display:block;font-size:13px;color:var(--muted);font-weight:400}
.ogpost-nav .next{text-align:end;margin-inline-start:auto}
@media (max-width:1024px){.ogbl-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:760px){
.ogbl-head{padding-block:36px 22px}
.ogbl-chips{flex-wrap:nowrap;overflow-x:auto;margin-inline:-20px;padding-inline:20px;scrollbar-width:none}
.ogbl-chip{flex:none}
.ogbl-grid{grid-template-columns:1fr;gap:18px}
.ogbl-card.is-big{flex-direction:column}
.ogbl-card.is-big .ogbl-media{flex:none;aspect-ratio:16/10;min-height:0}
.ogbl-card.is-big .ogbl-body{padding:20px 22px 22px}
.ogbl-card.is-big .ogbl-title{font-size:22px}
.ogpost-head{padding-block-start:32px}
.ogpost-hero{padding-inline:0}.ogpost-hero img{border-radius:0}
.ogpost-body .entry-content{font-size:17px}
.ogpost-cta{padding:24px}
}
html.og-dark .ogbl-chip.is-on,html.og-dark .ogbl-pages .page-numbers.current{color:#fff}
CSS
	);
}, 30 );

/* Category and tag pages: "Guides", not "Category: Guides". */
add_filter( 'get_the_archive_title_prefix', function ( $prefix ) {
	return ( is_category() || is_tag() ) ? '' : $prefix;
} );
