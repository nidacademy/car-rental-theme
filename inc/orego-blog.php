<?php
/**
 * Blog: magazine-style blog page (home.php), category / tag / search pages (archive.php, search.php)
 * and articles (single-post.php) with a widget sidebar.
 *
 * Customize → Blog: sidebar position, sticky sidebar, columns, card style, featured post,
 * article hero, table of contents, share buttons, author box, related posts, call to action, accent colour.
 * Appearance → Widgets → Blog sidebar: any widget. While it is empty a ready-made sidebar is shown
 * (search, "Find your car", latest posts, categories, cars).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Settings                                                            */
/* ------------------------------------------------------------------ */

function orego_blog_defaults() {
	return array(
		'side_post'   => 'right', // right | left | none
		'side_list'   => 'none',
		'sticky'      => 1,
		'cols'        => '2',     // 2 | 3 (cards per row next to the sidebar; 3 or 4 without)
		'card'        => 'shadow', // shadow | border | flat
		'featured'    => 0,
		'hero'        => 'overlay', // overlay | split | plain
		'toc'         => 1,
		'share'       => 1,
		'author'      => 1,
		'readtime'    => 1,
		'progress'    => 1,
		'related'     => 0,
		'cta'         => 1,
		'cta_title'   => 'Ready for your next trip?',
		'cta_text'    => 'Pick a car, choose your dates and book online in a few minutes.',
		'cta_btn'     => 'Find your car',
		'accent'      => '',
		'title'       => '',
		'intro'       => '',
	);
}

function orego_blog_opt( $k ) {
	$d = orego_blog_defaults();
	return get_theme_mod( 'og_blog_' . $k, $d[ $k ] ?? '' );
}

/** Is this screen part of the blog? */
function orego_is_blog() {
	return is_home() || is_category() || is_tag() || is_date() || is_author() || is_singular( 'post' ) || ( is_search() && 'post' === get_query_var( 'post_type' ) );
}

/** Address of the blog page (Settings → Reading → Posts page), or the home page when none. */
function orego_blog_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

function orego_blog_name() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_the_title( $id ) : 'Blog';
}

/** "4 min read" */
function orego_read_time( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 220 ) ) . ' min read';
}

/** Arrow that points forward in both reading directions. */
function orego_blog_arrow( $size = 18 ) {
	return '<svg class="ogbl-arr" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

function orego_blog_ic( $n, $s = 18 ) {
	$p = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'cal'      => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
		'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'link'     => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
		'car'      => '<path d="M5 16H3v-4l2-5h11l3 5h2v4h-2"/><circle cx="7.5" cy="16.5" r="2"/><circle cx="16.5" cy="16.5" r="2"/><path d="M9.5 16.5h5"/>',
		'chev'     => '<path d="m6 9 6 6 6-6"/>',
		'facebook' => '<path d="M15 3h-2.5A3.5 3.5 0 0 0 9 6.5V9H7v3.5h2V21h3.5v-8.5H15l.5-3.5h-3V7a1 1 0 0 1 1-1H15z"/>',
		'x'        => '<path d="M4 4l16 16M20 4 4 20"/>',
		'whatsapp' => '<path d="M3.5 20.5 5 16a8.5 8.5 0 1 1 3 3z"/><path d="M9 9.5c.3 2.2 2.3 4.4 5 5l1-1.5 2 1-.5 1.5c-3.5.5-8-3.5-8-7.5L10 7l1 2z"/>',
		'linkedin' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M7.5 10v7M7.5 7v.01M11.5 17v-4a2 2 0 0 1 4 0v4M11.5 10v7"/>',
	);
	return '<svg width="' . (int) $s . '" height="' . (int) $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $n ] ?? '' ) . '</svg>';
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

/** Author shown on posts: their display name, or the business name when it is just the login name. */
function orego_post_author_name( $post = null ) {
	$p = get_post( $post );
	$u = $p ? get_userdata( (int) $p->post_author ) : null;
	if ( ! $u || '' === trim( (string) $u->display_name ) || $u->display_name === $u->user_login ) {
		return get_bloginfo( 'name' );
	}
	return $u->display_name;
}

/** Round badge with initials (no external avatar service). */
function orego_post_avatar( $post = null, $size = 36 ) {
	$name  = orego_post_author_name( $post );
	$parts = preg_split( '/\s+/', trim( $name ) );
	$ini   = mb_strtoupper( mb_substr( $parts[0] ?? 'A', 0, 1 ) . ( isset( $parts[1] ) ? mb_substr( $parts[1], 0, 1 ) : '' ) );
	return '<span class="ogbl-av" style="width:' . (int) $size . 'px;height:' . (int) $size . 'px;font-size:' . round( $size * .38 ) . 'px" aria-hidden="true">' . esc_html( $ini ) . '</span>';
}

/** Date, read time (and author) of the current post. */
function orego_post_meta( $with_author = false ) {
	echo '<div class="ogbl-meta">';
	if ( $with_author && orego_blog_opt( 'author' ) ) {
		echo '<span class="ogbl-by">' . orego_post_avatar( null, 28 ) . '<b>' . esc_html( orego_post_author_name() ) . '</b></span>'; // phpcs:ignore
	}
	echo '<span class="ogbl-mi">' . orego_blog_ic( 'cal', 14 ) . '<time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time></span>'; // phpcs:ignore
	if ( orego_blog_opt( 'readtime' ) ) {
		echo '<span class="ogbl-mi">' . orego_blog_ic( 'clock', 14 ) . esc_html( orego_read_time() ) . '</span>'; // phpcs:ignore
	}
	echo '</div>';
}

/* ------------------------------------------------------------------ */
/* Cards and lists                                                     */
/* ------------------------------------------------------------------ */

/** One post card. */
function orego_post_card() {
	$cat = orego_post_cat();
	?>
	<article <?php post_class( 'ogbl-card' ); ?>>
		<a class="ogbl-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) );
			} else {
				echo '<span class="ogbl-noimg">' . orego_blog_ic( 'car', 44 ) . '</span>'; // phpcs:ignore
			}
			?>
		</a>
		<?php if ( $cat ) : ?>
			<a class="ogbl-cat on-img" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
		<?php endif; ?>
		<div class="ogbl-body">
			<h2 class="ogbl-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<p class="ogbl-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
			<div class="ogbl-foot">
				<?php orego_post_meta( true ); ?>
			</div>
		</div>
	</article>
	<?php
}

/** Big featured post at the top of the blog page. */
function orego_blog_featured_card() {
	$cat = orego_post_cat();
	?>
	<article <?php post_class( 'ogbl-feat' ); ?>>
		<a class="ogbl-feat-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) );
			}
			?>
		</a>
		<div class="ogbl-feat-body">
			<div class="ogbl-feat-tags">
				<span class="ogbl-pill">Featured</span>
				<?php if ( $cat ) : ?>
					<a class="ogbl-cat" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
				<?php endif; ?>
			</div>
			<h2 class="ogbl-feat-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<p class="ogbl-feat-ex"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 32 ) ); ?></p>
			<div class="ogbl-feat-foot">
				<?php orego_post_meta( true ); ?>
				<a class="ogbl-btn" href="<?php the_permalink(); ?>">Read article <?php echo orego_blog_arrow( 16 ); // phpcs:ignore ?></a>
			</div>
		</div>
	</article>
	<?php
}

/** Search box that only searches blog posts. */
function orego_blog_search_form( $class = '' ) {
	?>
	<form role="search" method="get" class="ogbl-search <?php echo esc_attr( $class ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="ogbl-s-<?php echo esc_attr( $class ); ?>">Search the blog</label>
		<?php echo orego_blog_ic( 'search', 18 ); // phpcs:ignore ?>
		<input type="search" id="ogbl-s-<?php echo esc_attr( $class ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Search articles…">
		<input type="hidden" name="post_type" value="post">
		<button type="submit">Search</button>
	</form>
	<?php
}

/** Category chips with post counts. */
function orego_blog_chips() {
	$cats = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
	if ( ! $cats ) {
		return;
	}
	$cur = is_category() ? (int) get_queried_object_id() : 0;
	echo '<nav class="ogbl-chips" aria-label="Blog categories">';
	echo '<a class="ogbl-chip' . ( $cur || is_search() || is_tag() ? '' : ' is-on' ) . '" href="' . esc_url( orego_blog_url() ) . '">All</a>';
	foreach ( $cats as $c ) {
		echo '<a class="ogbl-chip' . ( $cur === (int) $c->term_id ? ' is-on' : '' ) . '" href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '<small>' . (int) $c->count . '</small></a>';
	}
	echo '</nav>';
}

/** Classes of the main + sidebar layout. */
function orego_blog_layout_class( $where ) {
	$side = orego_blog_opt( 'post' === $where ? 'side_post' : 'side_list' );
	$side = in_array( $side, array( 'left', 'right', 'none' ), true ) ? $side : 'right';
	return 'ogbl-layout side-' . $side . ( orego_blog_opt( 'sticky' ) ? ' is-sticky' : '' );
}

function orego_blog_has_side( $where ) {
	return 'none' !== orego_blog_opt( 'post' === $where ? 'side_post' : 'side_list' );
}

/** Blog list shared by the blog page, category, tag, author, date and search pages. */
function orego_blog_list( $title, $intro = '' ) {
	$paged    = max( 1, (int) get_query_var( 'paged' ) );
	$featured = is_home() && 1 === $paged && orego_blog_opt( 'featured' ) && have_posts();
	$cols     = (int) orego_blog_opt( 'cols' );
	$cols     = in_array( $cols, array( 2, 3 ), true ) ? $cols : 2;
	if ( ! orego_blog_has_side( 'list' ) ) {
		$cols++;
	}
	?>
	<div class="ogbl ogbl-card-<?php echo esc_attr( orego_blog_opt( 'card' ) ); ?>">
	<section class="ogbl-head">
		<div class="container">
			<nav class="ogbl-crumbs" aria-label="Breadcrumb">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a><span>/</span>
				<?php if ( is_home() ) : ?>
					<b><?php echo esc_html( orego_blog_name() ); ?></b>
				<?php else : ?>
					<a href="<?php echo esc_url( orego_blog_url() ); ?>"><?php echo esc_html( orego_blog_name() ); ?></a><span>/</span><b><?php echo esc_html( $title ); ?></b>
				<?php endif; ?>
			</nav>
			<div class="ogbl-head-row">
				<div>
					<h1><?php echo esc_html( $title ); ?></h1>
					<?php if ( $intro ) : ?>
						<p><?php echo esc_html( $intro ); ?></p>
					<?php endif; ?>
				</div>
				<?php orego_blog_search_form( 'is-head' ); ?>
			</div>
			<?php orego_blog_chips(); ?>
		</div>
	</section>
	<div class="ogbl-wrap">
		<div class="container">
			<?php
			if ( $featured ) {
				the_post();
				orego_blog_featured_card();
			}
			?>
			<div class="<?php echo esc_attr( orego_blog_layout_class( 'list' ) ); ?>">
				<main class="ogbl-main">
					<?php if ( have_posts() ) : ?>
						<div class="ogbl-grid cols-<?php echo (int) $cols; ?>">
							<?php
							while ( have_posts() ) :
								the_post();
								orego_post_card();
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
					<?php elseif ( ! $featured ) : ?>
						<div class="ogbl-empty">
							<?php echo orego_blog_ic( 'search', 40 ); // phpcs:ignore ?>
							<h2>No articles found</h2>
							<p><?php echo is_search() ? 'Try other words, or browse the categories.' : 'New articles are on their way.'; ?></p>
							<a class="ogbl-btn" href="<?php echo esc_url( orego_blog_url() ); ?>">Back to the blog</a>
						</div>
					<?php endif; ?>
				</main>
				<?php if ( orego_blog_has_side( 'list' ) ) { orego_blog_sidebar(); } ?>
			</div>
		</div>
	</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* Sidebar                                                             */
/* ------------------------------------------------------------------ */

add_action( 'widgets_init', function () {
	register_sidebar(
		array(
			'name'          => 'Blog sidebar',
			'id'            => 'blog-sidebar',
			'description'   => 'Shown next to blog articles and on the blog pages. While it is empty, a ready-made sidebar is shown: search, Find your car, latest articles, categories and cars. Position and style: Appearance → Customize → Blog.',
			'before_widget' => '<section id="%1$s" class="ogbl-w %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="ogbl-w-title">',
			'after_title'   => '</h3>',
		)
	);
	register_widget( 'Orego_Widget_Blog_CTA' );
	register_widget( 'Orego_Widget_Blog_Posts' );
	register_widget( 'Orego_Widget_Blog_Cars' );
} );

function orego_blog_sidebar() {
	echo '<aside class="ogbl-side" aria-label="Blog sidebar"><div class="ogbl-side-in">';
	if ( is_active_sidebar( 'blog-sidebar' ) ) {
		dynamic_sidebar( 'blog-sidebar' );
	} else {
		$w = array( 'before_widget' => '<section class="ogbl-w %s">', 'after_widget' => '</section>', 'before_title' => '<h3 class="ogbl-w-title">', 'after_title' => '</h3>' );
		echo '<section class="ogbl-w ogbl-w-search">';
		orego_blog_search_form( 'is-side' );
		echo '</section>';
		the_widget( 'Orego_Widget_Blog_CTA', array(), array_merge( $w, array( 'before_widget' => '<section class="ogbl-w ogbl-w-cta">' ) ) );
		the_widget( 'Orego_Widget_Blog_Posts', array( 'title' => 'Latest articles', 'number' => 4 ), array_merge( $w, array( 'before_widget' => '<section class="ogbl-w ogbl-w-posts">' ) ) );
		$cats = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
		if ( $cats ) {
			echo '<section class="ogbl-w ogbl-w-cats"><h3 class="ogbl-w-title">Categories</h3><ul>';
			foreach ( $cats as $c ) {
				echo '<li><a href="' . esc_url( get_category_link( $c ) ) . '"><span>' . esc_html( $c->name ) . '</span><small>' . (int) $c->count . '</small></a></li>';
			}
			echo '</ul></section>';
		}
		the_widget( 'Orego_Widget_Blog_Cars', array( 'title' => 'Popular cars', 'number' => 3 ), array_merge( $w, array( 'before_widget' => '<section class="ogbl-w ogbl-w-cars">' ) ) );
	}
	echo '</div></aside>';
}

/** Widget: "Find your car" box. */
class Orego_Widget_Blog_CTA extends WP_Widget {
	public function __construct() {
		parent::__construct( 'orego_blog_cta', 'Exotic Cars: Find your car', array( 'description' => 'A coloured box with a button to your cars (or any page).' ) );
	}
	public function widget( $args, $i ) {
		$title = '' !== ( $i['title'] ?? '' ) ? $i['title'] : 'Need a car for your trip?';
		$text  = '' !== ( $i['text'] ?? '' ) ? $i['text'] : 'Choose from our fleet, pick your dates and book online in minutes.';
		$btn   = '' !== ( $i['btn'] ?? '' ) ? $i['btn'] : 'Browse cars';
		$url   = '' !== ( $i['url'] ?? '' ) ? $i['url'] : ( function_exists( 'orego_purl' ) ? orego_purl( 'cars' ) : home_url( '/' ) );
		echo $args['before_widget']; // phpcs:ignore
		echo '<div class="ogbl-cta-box"><span class="ogbl-cta-ic">' . orego_blog_ic( 'car', 22 ) . '</span><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p><a class="ogbl-btn" href="' . esc_url( $url ) . '">' . esc_html( $btn ) . ' ' . orego_blog_arrow( 16 ) . '</a></div>'; // phpcs:ignore
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $i ) {
		foreach ( array( 'title' => 'Title', 'text' => 'Text', 'btn' => 'Button text', 'url' => 'Button link (empty: your Cars page)' ) as $k => $l ) {
			echo '<p><label for="' . esc_attr( $this->get_field_id( $k ) ) . '">' . esc_html( $l ) . '</label>';
			if ( 'text' === $k ) {
				echo '<textarea class="widefat" rows="3" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '">' . esc_textarea( $i[ $k ] ?? '' ) . '</textarea></p>';
			} else {
				echo '<input class="widefat" type="text" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '" value="' . esc_attr( $i[ $k ] ?? '' ) . '"></p>';
			}
		}
	}
	public function update( $n, $o ) {
		return array(
			'title' => sanitize_text_field( $n['title'] ?? '' ),
			'text'  => sanitize_textarea_field( $n['text'] ?? '' ),
			'btn'   => sanitize_text_field( $n['btn'] ?? '' ),
			'url'   => esc_url_raw( $n['url'] ?? '' ),
		);
	}
}

/** Widget: latest articles with pictures. */
class Orego_Widget_Blog_Posts extends WP_Widget {
	public function __construct() {
		parent::__construct( 'orego_blog_posts', 'Exotic Cars: Articles with pictures', array( 'description' => 'Latest articles, or the articles of one category, with small pictures.' ) );
	}
	public function widget( $args, $i ) {
		$q = new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => max( 1, min( 10, (int) ( $i['number'] ?? 4 ) ) ),
				'cat'                 => (int) ( $i['cat'] ?? 0 ),
				'post__not_in'        => is_singular( 'post' ) ? array( get_queried_object_id() ) : array(),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( ! $q->have_posts() ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore
		$title = '' !== ( $i['title'] ?? '' ) ? $i['title'] : 'Latest articles';
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore
		echo '<ul class="ogbl-mini">';
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '"><span class="ogbl-mini-img">' . ( has_post_thumbnail() ? get_the_post_thumbnail( null, 'thumbnail', array( 'loading' => 'lazy' ) ) : orego_blog_ic( 'car', 20 ) ) . '</span><span class="ogbl-mini-tx"><b>' . esc_html( get_the_title() ) . '</b><small>' . esc_html( get_the_date() ) . '</small></span></a></li>'; // phpcs:ignore
		}
		wp_reset_postdata();
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $i ) {
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">Title</label><input class="widefat" type="text" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $i['title'] ?? '' ) . '"></p>';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'number' ) ) . '">How many</label> <input class="tiny-text" type="number" min="1" max="10" id="' . esc_attr( $this->get_field_id( 'number' ) ) . '" name="' . esc_attr( $this->get_field_name( 'number' ) ) . '" value="' . esc_attr( $i['number'] ?? 4 ) . '"></p>';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'cat' ) ) . '">Category</label> ';
		wp_dropdown_categories( array( 'show_option_all' => 'All categories', 'name' => $this->get_field_name( 'cat' ), 'id' => $this->get_field_id( 'cat' ), 'selected' => (int) ( $i['cat'] ?? 0 ), 'hide_empty' => false ) );
		echo '</p>';
	}
	public function update( $n, $o ) {
		return array( 'title' => sanitize_text_field( $n['title'] ?? '' ), 'number' => max( 1, min( 10, (int) ( $n['number'] ?? 4 ) ) ), 'cat' => (int) ( $n['cat'] ?? 0 ) );
	}
}

/** Widget: a few cars with photo and price. */
class Orego_Widget_Blog_Cars extends WP_Widget {
	public function __construct() {
		parent::__construct( 'orego_blog_cars', 'Exotic Cars: Cars', array( 'description' => 'A few of your cars with photo, price per day and a link to book.' ) );
	}
	public function widget( $args, $i ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'orego_car',
				'posts_per_page' => max( 1, min( 8, (int) ( $i['number'] ?? 3 ) ) ),
				'orderby'        => 'cheap' === ( $i['order'] ?? '' ) ? 'meta_value_num' : ( 'rand' === ( $i['order'] ?? '' ) ? 'rand' : 'date' ),
				'meta_key'       => 'cheap' === ( $i['order'] ?? '' ) ? 'og_price' : '', // phpcs:ignore
				'order'          => 'cheap' === ( $i['order'] ?? '' ) ? 'ASC' : 'DESC',
				'no_found_rows'  => true,
			)
		);
		if ( ! $q->have_posts() ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore
		$title = '' !== ( $i['title'] ?? '' ) ? $i['title'] : 'Popular cars';
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore
		echo '<ul class="ogbl-carl">';
		while ( $q->have_posts() ) {
			$q->the_post();
			$price = (float) get_post_meta( get_the_ID(), 'og_price', true );
			echo '<li><a href="' . esc_url( get_permalink() ) . '"><span class="ogbl-carl-img">' . ( has_post_thumbnail() ? get_the_post_thumbnail( null, 'medium', array( 'loading' => 'lazy' ) ) : orego_blog_ic( 'car', 24 ) ) . '</span><span class="ogbl-carl-tx"><b>' . esc_html( get_the_title() ) . '</b>';
			if ( $price > 0 ) {
				echo '<small><span dir="ltr" class="og-money" data-usd="' . esc_attr( $price ) . '">' . esc_html( function_exists( 'orego_money' ) ? orego_money( $price, false ) : $price ) . '</span> / day</small>';
			}
			echo '</span>' . orego_blog_arrow( 16 ) . '</a></li>'; // phpcs:ignore
		}
		wp_reset_postdata();
		echo '</ul>';
		if ( function_exists( 'orego_purl' ) ) {
			echo '<a class="ogbl-w-more" href="' . esc_url( orego_purl( 'cars' ) ) . '">See all cars ' . orego_blog_arrow( 14 ) . '</a>'; // phpcs:ignore
		}
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $i ) {
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">Title</label><input class="widefat" type="text" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" value="' . esc_attr( $i['title'] ?? '' ) . '"></p>';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'number' ) ) . '">How many</label> <input class="tiny-text" type="number" min="1" max="8" id="' . esc_attr( $this->get_field_id( 'number' ) ) . '" name="' . esc_attr( $this->get_field_name( 'number' ) ) . '" value="' . esc_attr( $i['number'] ?? 3 ) . '"></p>';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'order' ) ) . '">Show</label> <select id="' . esc_attr( $this->get_field_id( 'order' ) ) . '" name="' . esc_attr( $this->get_field_name( 'order' ) ) . '">';
		foreach ( array( 'new' => 'Newest cars', 'cheap' => 'Lowest price first', 'rand' => 'Random cars' ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $i['order'] ?? 'new', $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></p>';
	}
	public function update( $n, $o ) {
		return array( 'title' => sanitize_text_field( $n['title'] ?? '' ), 'number' => max( 1, min( 8, (int) ( $n['number'] ?? 3 ) ) ), 'order' => in_array( $n['order'] ?? '', array( 'new', 'cheap', 'rand' ), true ) ? $n['order'] : 'new' );
	}
}

/* ------------------------------------------------------------------ */
/* Article helpers: table of contents, share buttons                   */
/* ------------------------------------------------------------------ */

/** Give every h2 / h3 of an article an id, so the table of contents can link to it. */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$used = array();
	return preg_replace_callback( '/<h([23])([^>]*)>(.*?)<\/h\1>/is', function ( $m ) use ( &$used ) {
		if ( preg_match( '/\sid=/i', $m[2] ) ) {
			return $m[0];
		}
		$id = sanitize_title( wp_strip_all_tags( $m[3] ) );
		$id = '' === $id ? 'section' : $id;
		$base = $id;
		$n    = 2;
		while ( isset( $used[ $id ] ) ) {
			$id = $base . '-' . $n++;
		}
		$used[ $id ] = 1;
		return '<h' . $m[1] . $m[2] . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</h' . $m[1] . '>';
	}, $html );
}, 20 );

/** Table of contents of the current article (two headings or more). */
function orego_blog_toc( $html ) {
	if ( ! orego_blog_opt( 'toc' ) || ! preg_match_all( '/<h2[^>]*\sid="([^"]+)"[^>]*>(.*?)<\/h2>/is', $html, $m, PREG_SET_ORDER ) || count( $m ) < 2 ) {
		return '';
	}
	$o = '<details class="ogbl-toc" open><summary>' . orego_blog_ic( 'list', 18 ) . '<b>In this article</b>' . orego_blog_ic( 'chev', 18 ) . '</summary><ol>';
	foreach ( $m as $h ) {
		$o .= '<li><a href="#' . esc_attr( $h[1] ) . '">' . esc_html( preg_replace( '/^\s*\d+\s*[.)\-:]\s*/u', '', wp_strip_all_tags( $h[2] ) ) ) . '</a></li>';
	}
	return $o . '</ol></details>';
}

function orego_blog_share() {
	if ( ! orego_blog_opt( 'share' ) ) {
		return;
	}
	$u = rawurlencode( get_permalink() );
	$t = rawurlencode( get_the_title() );
	$l = array(
		'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u ),
		'x'        => array( 'X', 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t ),
		'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . $t . '%20' . $u ),
		'linkedin' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ),
	);
	echo '<div class="ogbl-share"><span>Share</span>';
	foreach ( $l as $k => $v ) {
		echo '<a class="is-' . esc_attr( $k ) . '" href="' . esc_url( $v[1] ) . '" target="_blank" rel="noopener nofollow" aria-label="Share on ' . esc_attr( $v[0] ) . '">' . orego_blog_ic( $k, 18 ) . '</a>'; // phpcs:ignore
	}
	echo '<button type="button" class="is-copy" data-url="' . esc_attr( get_permalink() ) . '" aria-label="Copy link">' . orego_blog_ic( 'link', 18 ) . '<em>Copied</em></button>'; // phpcs:ignore
	echo '</div>';
}

/* Category and tag pages: "Guides", not "Category: Guides". */
add_filter( 'get_the_archive_title_prefix', function ( $prefix ) {
	return ( is_category() || is_tag() ) ? '' : $prefix;
} );

/* ------------------------------------------------------------------ */
/* Customizer: Appearance → Customize → Blog                           */
/* ------------------------------------------------------------------ */

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section(
		'orego_blog',
		array(
			'title'       => 'Blog',
			'priority'    => 27,
			'description' => 'Layout of the blog page and the articles. The sidebar content is edited in Appearance → Widgets → Blog sidebar (or in Widgets here).',
		)
	);
	$d   = orego_blog_defaults();
	$add = function ( $k, $label, $type, $choices = array(), $desc = '' ) use ( $wp, $d ) {
		$san = 'checkbox' === $type ? function ( $v ) {
			return $v ? 1 : 0;
		} : ( 'color' === $type ? 'sanitize_hex_color' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ) );
		$wp->add_setting( 'og_blog_' . $k, array( 'default' => $d[ $k ], 'sanitize_callback' => $san, 'transport' => 'refresh' ) );
		if ( 'color' === $type ) {
			$wp->add_control( new WP_Customize_Color_Control( $wp, 'og_blog_' . $k, array( 'label' => $label, 'section' => 'orego_blog', 'description' => $desc ) ) );
			return;
		}
		$wp->add_control( 'og_blog_' . $k, array( 'label' => $label, 'section' => 'orego_blog', 'type' => $type, 'choices' => $choices, 'description' => $desc ) );
	};
	$sides = array( 'right' => 'Right', 'left' => 'Left', 'none' => 'No sidebar' );
	$add( 'title', 'Blog page title', 'text', array(), 'Empty: the title of your Blog page.' );
	$add( 'intro', 'Blog page intro', 'textarea', array(), 'Empty: the excerpt of your Blog page.' );
	$add( 'featured', 'Show the newest article large at the top', 'checkbox' );
	$add( 'side_list', 'Sidebar on the blog pages', 'select', $sides );
	$add( 'cols', 'Articles per row (next to the sidebar)', 'select', array( '2' => '2', '3' => '3' ), 'One more per row when there is no sidebar.' );
	$add( 'card', 'Card style', 'select', array( 'shadow' => 'Soft shadow', 'border' => 'Thin border', 'flat' => 'Flat' ) );
	$add( 'side_post', 'Sidebar on articles', 'select', $sides );
	$add( 'sticky', 'Sidebar stays in view while scrolling', 'checkbox' );
	$add( 'hero', 'Article header', 'select', array( 'overlay' => 'Title on the photo', 'split' => 'Title next to the photo', 'plain' => 'Title above the photo' ) );
	$add( 'progress', 'Reading progress bar', 'checkbox' );
	$add( 'toc', 'Table of contents', 'checkbox', array(), 'Shown when an article has two headings (H2) or more.' );
	$add( 'readtime', 'Show reading time', 'checkbox' );
	$add( 'author', 'Show the author', 'checkbox', array(), 'Name from Users → Profile → Display name; the business name when none is set.' );
	$add( 'share', 'Share buttons', 'checkbox' );
	$add( 'related', 'Related articles below the article', 'checkbox' );
	$add( 'cta', 'Booking box at the end of articles', 'checkbox' );
	$add( 'cta_title', 'Booking box title', 'text' );
	$add( 'cta_text', 'Booking box text', 'textarea' );
	$add( 'cta_btn', 'Booking box button', 'text' );
	$add( 'accent', 'Blog accent colour', 'color', array(), 'Empty: the main colour of your design.' );
}, 30 );

/* Opening Customize → Blog shows the blog page; the widget area of the sidebar opens the newest article. */
add_action( 'customize_controls_enqueue_scripts', function () {
	$post = get_posts( array( 'post_type' => 'post', 'numberposts' => 1, 'fields' => 'ids' ) );
	$cfg  = array( 'blog' => orego_blog_url(), 'post' => $post ? get_permalink( $post[0] ) : orego_blog_url() );
	wp_add_inline_script(
		'customize-controls',
		'(function(api){var C=' . wp_json_encode( $cfg ) . ';function go(u){if(String(api.previewer.previewUrl.get()).replace(/\/+$/,"")!==u.replace(/\/+$/,""))api.previewer.previewUrl.set(u);}'
		. 'api.bind("ready",function(){api.section("orego_blog",function(s){s.expanded.bind(function(o){if(o)go(C.blog);});});'
		. 'api.section("sidebar-widgets-blog-sidebar",function(s){s.expanded.bind(function(o){if(o)go(C.post);});});'
		. '["og_blog_side_post","og_blog_hero","og_blog_toc","og_blog_share","og_blog_progress","og_blog_related","og_blog_cta","og_blog_cta_title","og_blog_cta_text","og_blog_cta_btn"].forEach(function(id){api.control(id,function(c){c.container.on("focusin click",function(){go(C.post);});});});'
		. '});})(wp.customize);'
	);
} );

/* ------------------------------------------------------------------ */
/* Styles and small scripts                                            */
/* ------------------------------------------------------------------ */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! orego_is_blog() ) {
		return;
	}
	wp_enqueue_style( 'wp-block-library' ); // block widgets in the sidebar
	$acc = sanitize_hex_color( (string) orego_blog_opt( 'accent' ) );
	$css = ':root{--ogbl-acc:' . ( $acc ? $acc : 'var(--hx-primary,var(--accent))' ) . ';--ogbl-acc-soft:' . ( $acc ? ( function_exists( 'orego_mix' ) ? orego_mix( $acc, '#ffffff', .9 ) : '#eef2ff' ) : 'var(--hx-primary-soft,var(--accent-soft))' ) . '}';
	wp_add_inline_style( 'exotic-cars-main', $css . orego_blog_css() );
	add_action( 'wp_footer', 'orego_blog_js', 50 );
}, 30 );

function orego_blog_js() {
	?>
<script id="ogbl-js">
(function(){
	var bar=document.querySelector('.ogbl-progress span'),art=document.querySelector('.ogpost-content');
	if(bar&&art){var t=0;function upd(){t=0;var r=art.getBoundingClientRect(),h=r.height-window.innerHeight*.6,p=h>0?Math.min(1,Math.max(0,-r.top/h)):1;bar.style.transform='scaleX('+p+')';}
		window.addEventListener('scroll',function(){if(!t){t=1;requestAnimationFrame(upd);}},{passive:true});upd();}
	[].forEach.call(document.querySelectorAll('.ogbl-share .is-copy'),function(b){b.addEventListener('click',function(){var u=b.getAttribute('data-url');(navigator.clipboard?navigator.clipboard.writeText(u):Promise.reject()).catch(function(){var i=document.createElement('input');i.value=u;document.body.appendChild(i);i.select();document.execCommand('copy');i.remove();}).finally(function(){b.classList.add('is-done');setTimeout(function(){b.classList.remove('is-done');},1600);});});});
	var toc=document.querySelector('.ogbl-toc');
	if(toc&&'IntersectionObserver' in window){var links={};[].forEach.call(toc.querySelectorAll('a'),function(a){links[a.getAttribute('href').slice(1)]=a;});
		var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting&&links[e.target.id]){[].forEach.call(toc.querySelectorAll('a'),function(a){a.classList.remove('is-on');});links[e.target.id].classList.add('is-on');}});},{rootMargin:'-20% 0px -70% 0px'});
		Object.keys(links).forEach(function(id){var h=document.getElementById(id);if(h)io.observe(h);});
		if(window.innerWidth<768)toc.removeAttribute('open');}
})();
</script>
	<?php
}

function orego_blog_css() {
	return <<<'CSS'
.ogbl,.ogpost{--ogbl-r:18px;--ogbl-ink:var(--hx-ink,var(--ink));--ogbl-sh:0 1px 2px rgba(17,24,39,.04),0 10px 30px rgba(17,24,39,.07);--ogbl-sh2:0 2px 6px rgba(17,24,39,.06),0 22px 48px rgba(17,24,39,.13)}
.ogbl-head{padding-block:40px 26px;background:var(--surface);border-block-end:1px solid var(--line)}
.ogbl-crumbs{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:13px;color:var(--muted);margin-block-end:14px}
.ogbl-crumbs a{color:var(--muted);text-decoration:none}.ogbl-crumbs a:hover{color:var(--ogbl-acc)}
.ogbl-crumbs b{color:var(--ogbl-ink);font-weight:600}
.ogbl-crumbs span{opacity:.5}
.ogbl-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;flex-wrap:wrap}
.ogbl-head h1{font-size:clamp(32px,4.4vw,52px);line-height:1.08;letter-spacing:-.02em;color:var(--ogbl-ink);margin:0}
.ogbl-head p{color:var(--muted);margin:10px 0 0;max-width:38em;font-size:17px;line-height:1.55}
.ogbl-search{position:relative;display:flex;align-items:center;background:var(--bg);border:1.5px solid var(--line);border-radius:14px;padding:4px 4px 4px 14px;gap:8px;min-width:min(360px,100%);transition:border-color .15s,box-shadow .15s;color:var(--muted)}
.ogbl-search:focus-within{border-color:var(--ogbl-acc);box-shadow:0 0 0 4px var(--ogbl-acc-soft)}
.ogbl-search input[type=search]{flex:1;min-width:0;border:0!important;background:transparent!important;box-shadow:none!important;outline:0;padding:9px 0!important;font:inherit;font-size:15px;color:var(--ogbl-ink)}
.ogbl-search button{border:0;border-radius:10px;background:var(--ogbl-acc);color:#fff;font:inherit;font-weight:700;font-size:14px;padding:10px 16px;cursor:pointer}
.ogbl-search button:hover{filter:brightness(1.1)}
.ogbl-chips{display:flex;flex-wrap:wrap;gap:8px;margin-block-start:24px}
.ogbl-chip{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;border:1px solid var(--line);background:var(--surface);color:var(--ogbl-ink);font-size:14px;font-weight:600;text-decoration:none;transition:background .15s,border-color .15s,color .15s}
.ogbl-chip small{min-width:20px;height:20px;padding:0 6px;border-radius:999px;background:var(--bg);color:var(--muted);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
.ogbl-chip:hover{border-color:var(--ogbl-acc);color:var(--ogbl-acc)}
.ogbl-chip.is-on{background:var(--ogbl-ink);border-color:var(--ogbl-ink);color:#fff}
.ogbl-chip.is-on small{background:rgba(255,255,255,.18);color:#fff}
.ogbl-wrap{padding-block:36px 88px;background:var(--bg)}
/* featured */
.ogbl-feat{position:relative;display:grid;grid-template-columns:1.25fr 1fr;min-height:420px;border-radius:24px;overflow:hidden;background:var(--surface);box-shadow:var(--ogbl-sh);margin-block-end:40px}
.ogbl-feat-media{display:block;position:relative;overflow:hidden;background:var(--ogbl-acc-soft)}
.ogbl-feat-media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .6s}
.ogbl-feat:hover .ogbl-feat-media img{transform:scale(1.04)}
.ogbl-feat-body{display:flex;flex-direction:column;justify-content:center;gap:16px;padding:44px}
.ogbl-feat-tags{display:flex;gap:8px;flex-wrap:wrap}
.ogbl-pill{padding:5px 12px;border-radius:999px;background:var(--ogbl-ink);color:#fff;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.ogbl-feat-title{font-size:clamp(26px,3vw,38px);line-height:1.15;letter-spacing:-.015em;margin:0}
.ogbl-feat-title a{color:var(--ogbl-ink);text-decoration:none;background:linear-gradient(currentColor,currentColor) 0 100%/0 2px no-repeat;transition:background-size .3s}
.ogbl-feat-title a:hover{background-size:100% 2px}
.ogbl-feat-ex{font-size:17px;line-height:1.6;color:var(--muted);margin:0}
.ogbl-feat-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-block-start:8px;padding-block-start:20px;border-block-start:1px solid var(--line)}
/* layout */
.ogbl-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:40px;align-items:start}
.ogbl-layout.side-left{grid-template-columns:340px minmax(0,1fr)}
.ogbl-layout.side-left .ogbl-side{order:-1}
.ogbl-layout.side-none{grid-template-columns:minmax(0,1fr)}
.ogbl-layout.is-sticky .ogbl-side-in{position:sticky;top:96px}
.ogbl-grid{display:grid;gap:26px}
.ogbl-grid.cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.ogbl-grid.cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.ogbl-grid.cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
/* cards */
.ogbl-card{position:relative;display:flex;flex-direction:column;background:var(--surface);border-radius:var(--ogbl-r);overflow:hidden;transition:transform .25s,box-shadow .25s}
.ogbl-card-shadow .ogbl-card{box-shadow:var(--ogbl-sh)}
.ogbl-card-shadow .ogbl-card:hover{transform:translateY(-4px);box-shadow:var(--ogbl-sh2)}
.ogbl-card-border .ogbl-card{border:1px solid var(--line)}
.ogbl-card-border .ogbl-card:hover{border-color:var(--ogbl-acc)}
.ogbl-card-flat .ogbl-card{background:transparent;border-radius:0;overflow:visible}
.ogbl-card-flat .ogbl-media{border-radius:var(--ogbl-r)}
.ogbl-card-flat .ogbl-body{padding-inline:2px}
.ogbl-media{display:block;aspect-ratio:16/10;background:var(--ogbl-acc-soft);overflow:hidden}
.ogbl-media img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
.ogbl-card:hover .ogbl-media img{transform:scale(1.05)}
.ogbl-noimg{display:flex;width:100%;height:100%;align-items:center;justify-content:center;color:var(--ogbl-acc);opacity:.45}
.ogbl-cat{display:inline-flex;align-items:center;padding:5px 12px;border-radius:999px;background:var(--ogbl-acc-soft);color:var(--ogbl-acc);font-size:12px;font-weight:700;text-decoration:none;letter-spacing:.01em}
.ogbl-cat.on-img{position:absolute;top:14px;inset-inline-start:14px;background:rgba(255,255,255,.94);color:var(--ogbl-ink);box-shadow:0 2px 8px rgba(0,0,0,.12);backdrop-filter:blur(6px)}
.ogbl-body{display:flex;flex-direction:column;gap:10px;padding:20px 22px 20px;flex:1}
.ogbl-title{font-size:20px;line-height:1.3;margin:0;letter-spacing:-.005em}
.ogbl-title a{color:var(--ogbl-ink);text-decoration:none}
.ogbl-title a:hover{color:var(--ogbl-acc)}
.ogbl-excerpt{color:var(--muted);font-size:15px;line-height:1.6;margin:0}
.ogbl-foot{margin-block-start:auto;padding-block-start:14px;border-block-start:1px solid var(--line)}
.ogbl-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;font-size:13px;color:var(--muted)}
.ogbl-foot .ogbl-meta{flex-wrap:nowrap;gap:8px;white-space:nowrap}
.ogbl-foot .ogbl-by{min-width:0;margin-inline-end:auto}
.ogbl-foot .ogbl-by b{overflow:hidden;text-overflow:ellipsis}
.ogbl-foot .ogbl-mi svg{display:none}
.ogbl-foot .ogbl-mi + .ogbl-mi::before{content:"·";margin-inline-end:8px;opacity:.6}
.ogbl-mi{display:inline-flex;align-items:center;gap:5px}
.ogbl-mi svg{opacity:.7}
.ogbl-by{display:inline-flex;align-items:center;gap:8px;color:var(--ogbl-ink)}
.ogbl-by b{font-weight:600}
.ogbl-av{display:inline-flex;align-items:center;justify-content:center;border-radius:50%;background:var(--ogbl-acc);color:#fff;font-weight:700;flex:none;line-height:1}
.ogbl-arr{transition:transform .2s;flex:none}
[dir=rtl] .ogbl-arr{transform:scaleX(-1)}
.ogbl-btn{display:inline-flex;align-items:center;gap:8px;padding:13px 22px;border-radius:12px;background:var(--ogbl-acc);color:#fff!important;font-weight:700;font-size:15px;text-decoration:none!important;transition:filter .15s,transform .15s}
.ogbl-btn:hover{filter:brightness(1.1)}
.ogbl-btn:hover .ogbl-arr{transform:translateX(3px)}
[dir=rtl] .ogbl-btn:hover .ogbl-arr{transform:scaleX(-1) translateX(3px)}
.ogbl-pages{margin-block-start:44px}
.ogbl-pages .nav-links{display:flex;flex-wrap:wrap;justify-content:center;gap:8px}
.ogbl-pages .page-numbers{min-width:44px;height:44px;padding:0 16px;display:inline-flex;align-items:center;justify-content:center;border-radius:12px;border:1px solid var(--line);background:var(--surface);color:var(--ogbl-ink);font-weight:600;text-decoration:none}
.ogbl-pages .page-numbers.current,.ogbl-pages a.page-numbers:hover{background:var(--ogbl-ink);border-color:var(--ogbl-ink);color:#fff}
.ogbl-pages .screen-reader-text,.ogbl-search .screen-reader-text{position:absolute;clip:rect(0 0 0 0);width:1px;height:1px;overflow:hidden}
.ogbl-empty{text-align:center;padding:64px 24px;background:var(--surface);border-radius:var(--ogbl-r);color:var(--muted)}
.ogbl-empty svg{color:var(--ogbl-acc);opacity:.6}
.ogbl-empty h2{color:var(--ogbl-ink);margin:14px 0 6px;font-size:24px}
.ogbl-empty .ogbl-btn{margin-block-start:18px}
/* sidebar */
.ogbl-side-in{display:flex;flex-direction:column;gap:22px}
.ogbl-w{background:var(--surface);border-radius:var(--ogbl-r);padding:22px;box-shadow:var(--ogbl-sh);font-size:15px;color:var(--ogbl-ink)}
.ogbl-card-border .ogbl-w,.ogbl-card-flat .ogbl-w,.ogpost .ogbl-w{box-shadow:none;border:1px solid var(--line)}
.ogbl-w-title,.ogbl-w .wp-block-heading,.ogbl-w h2{font-size:15px!important;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ogbl-ink);margin:0 0 16px!important;padding-block-end:12px;border-block-end:2px solid var(--line);position:relative}
.ogbl-w-title::after,.ogbl-w .wp-block-heading::after,.ogbl-w h2::after{content:"";position:absolute;inset-inline-start:0;bottom:-2px;width:40px;height:2px;background:var(--ogbl-acc)}
.ogbl-w ul{list-style:none;margin:0;padding:0}
.ogbl-w a{color:var(--ogbl-ink);text-decoration:none}
.ogbl-w a:hover{color:var(--ogbl-acc)}
.ogbl-w-search{padding:14px}
.ogbl-w-search .ogbl-search{min-width:0;width:100%}
.ogbl-w-search .ogbl-search button{display:none}
.ogbl-w-cta{padding:0;overflow:hidden;border:0!important}
.ogbl-cta-box{padding:26px;background:linear-gradient(145deg,var(--ogbl-acc),color-mix(in srgb,var(--ogbl-acc) 60%,#000));color:#fff;position:relative;overflow:hidden}
.ogbl-cta-box::after{content:"";position:absolute;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.08);inset-inline-end:-60px;top:-60px}
.ogbl-cta-ic{width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;margin-block-end:14px}
.ogbl-cta-box h3{color:#fff;font-size:21px;line-height:1.25;margin:0 0 6px}
.ogbl-cta-box p{color:rgba(255,255,255,.82);font-size:14px;line-height:1.55;margin:0 0 18px}
.ogbl-cta-box .ogbl-btn{background:#fff;color:#111!important;padding:11px 18px;font-size:14px}
.ogbl-w .ogbl-cta-box a,.ogbl-w .ogbl-cta-box a:hover{color:#111}
.ogbl-mini li+li,.ogbl-carl li+li{margin-block-start:14px}
.ogbl-mini a,.ogbl-carl a{display:flex;align-items:center;gap:14px}
.ogbl-mini-img{flex:none;width:72px;height:72px;border-radius:12px;overflow:hidden;background:var(--ogbl-acc-soft);display:flex;align-items:center;justify-content:center;color:var(--ogbl-acc)}
.ogbl-mini-img img{width:100%;height:100%;object-fit:cover}
.ogbl-mini-tx,.ogbl-carl-tx{display:flex;flex-direction:column;gap:4px;min-width:0}
.ogbl-mini-tx b{font-size:14.5px;line-height:1.35;font-weight:600;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ogbl-mini-tx small,.ogbl-carl-tx small{font-size:12.5px;color:var(--muted)}
.ogbl-w-cats li+li{border-block-start:1px solid var(--line)}
.ogbl-w-cats a{display:flex;align-items:center;justify-content:space-between;padding:11px 0;font-weight:600}
.ogbl-w-cats small{min-width:26px;height:24px;padding:0 8px;border-radius:999px;background:var(--bg);color:var(--muted);font-size:12px;display:inline-flex;align-items:center;justify-content:center}
.ogbl-w-cats a:hover small{background:var(--ogbl-acc);color:#fff}
.ogbl-carl a{padding:8px;margin:-8px;border-radius:14px;transition:background .15s}
.ogbl-carl a:hover{background:var(--bg)}
.ogbl-carl-img{flex:none;width:84px;height:60px;border-radius:10px;background:var(--bg);display:flex;align-items:center;justify-content:center;overflow:hidden;color:var(--muted)}
.ogbl-carl-img img{width:100%;height:100%;object-fit:contain}
.ogbl-carl-tx{flex:1}
.ogbl-carl-tx b{font-size:14.5px;font-weight:600;line-height:1.3}
.ogbl-carl-tx small .og-money{color:var(--hx-price,var(--ogbl-acc));font-weight:700;font-size:14px}
.ogbl-carl .ogbl-arr{color:var(--muted)}
.ogbl-w-more{display:inline-flex;align-items:center;gap:6px;margin-block-start:16px;font-weight:700;font-size:14px;color:var(--ogbl-acc)!important}
/* block widgets */
.ogbl-w .wp-block-search__inside-wrapper{border:1.5px solid var(--line);border-radius:12px;padding:4px;background:var(--bg)}
.ogbl-w .wp-block-search__input{border:0;background:transparent;padding:8px 10px;font:inherit}
.ogbl-w .wp-block-search__button{border:0;border-radius:9px;background:var(--ogbl-acc);color:#fff;font-weight:700;margin:0;padding:8px 14px}
.ogbl-w .wp-block-latest-posts li,.ogbl-w .wp-block-categories li,.ogbl-w .wp-block-archives li,.ogbl-w .wp-block-page-list li{padding:9px 0;border-block-start:1px solid var(--line)}
.ogbl-w .wp-block-latest-posts li:first-child,.ogbl-w .wp-block-categories li:first-child,.ogbl-w .wp-block-archives li:first-child{border:0;padding-block-start:0}
.ogbl-w .wp-block-latest-posts__post-date{display:block;font-size:12.5px;color:var(--muted)}
.ogbl-w .wp-block-tag-cloud a{display:inline-block;margin:0 4px 6px 0;padding:5px 11px;border-radius:999px;border:1px solid var(--line);font-size:13px!important}
.ogbl-w .wp-block-image img{border-radius:12px}
/* article */
.ogbl-progress{position:fixed;inset-inline:0;top:0;height:3px;z-index:9999;pointer-events:none}
.ogbl-progress span{display:block;height:100%;background:var(--ogbl-acc);transform:scaleX(0);transform-origin:0 50%}
[dir=rtl] .ogbl-progress span{transform-origin:100% 50%}
.ogpost-hero{position:relative;background:var(--surface)}
.ogpost-hero .ogbl-crumbs a,.ogpost-hero .ogbl-crumbs{font-size:13px}
.ogpost-title{font-size:clamp(32px,4.6vw,54px);line-height:1.08;letter-spacing:-.02em;margin:14px 0 16px;color:var(--ogbl-ink)}
.ogpost-lead{font-size:19px;line-height:1.6;color:var(--muted);margin:0 0 22px;max-width:42em}
.ogpost-hero .ogbl-meta{font-size:14px;gap:8px 18px}
.ogpost-hero .ogbl-by b{font-size:15px}
/* hero: overlay */
.ogpost-hero.is-overlay.has-img{min-height:min(76vh,640px);display:flex;align-items:flex-end;background:#0b0f19;color:#fff}
.ogpost-hero.is-overlay.has-img .ogpost-bg{position:absolute;inset:0}
.ogpost-hero.is-overlay.has-img .ogpost-bg img{width:100%;height:100%;object-fit:cover}
.ogpost-hero.is-overlay.has-img .ogpost-bg::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(8,11,20,.25) 0%,rgba(8,11,20,.15) 35%,rgba(8,11,20,.88) 100%)}
.ogpost-hero.is-overlay.has-img .container{position:relative;padding-block:120px 56px;width:100%}
.ogpost-hero.is-overlay.has-img .ogpost-title,.ogpost-hero.is-overlay.has-img .ogbl-by,.ogpost-hero.is-overlay.has-img .ogbl-crumbs b{color:#fff}
.ogpost-hero.is-overlay.has-img .ogpost-lead,.ogpost-hero.is-overlay.has-img .ogbl-meta,.ogpost-hero.is-overlay.has-img .ogbl-crumbs,.ogpost-hero.is-overlay.has-img .ogbl-crumbs a{color:rgba(255,255,255,.82)}
.ogpost-hero.is-overlay.has-img .ogpost-inner{max-width:860px}
.ogpost-hero.is-overlay.has-img .ogbl-cat{background:var(--ogbl-acc);color:#fff}
.ogpost-hero.is-overlay.has-img .ogbl-av{box-shadow:0 0 0 2px rgba(255,255,255,.6)}
/* hero: split */
.ogpost-hero.is-split .container{display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center;padding-block:48px}
.ogpost-hero.is-split .ogpost-media img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:24px;box-shadow:var(--ogbl-sh2)}
.ogpost-hero.is-split:not(.has-img) .container{grid-template-columns:1fr}
/* hero: plain (and overlay without picture) */
.ogpost-hero.is-plain .container,.ogpost-hero.is-overlay:not(.has-img) .container{padding-block:48px 8px;max-width:1000px}
.ogpost-hero.is-plain .ogpost-media{max-width:1200px;margin:32px auto 0;padding-inline:20px}
.ogpost-hero.is-plain .ogpost-media img{width:100%;max-height:560px;object-fit:cover;border-radius:24px}
.ogpost-hero.is-overlay:not(.has-img){border-block-end:1px solid var(--line)}
.ogpost-wrap{padding-block:48px 72px;background:var(--surface)}
.ogpost .ogbl-layout{grid-template-columns:minmax(0,1fr) 320px;gap:56px}
.ogpost .ogbl-layout.side-left{grid-template-columns:320px minmax(0,1fr)}
.ogpost .ogbl-layout.side-none{grid-template-columns:minmax(0,760px);justify-content:center}
.ogpost-main{min-width:0}
.ogpost-content{font-size:18px;line-height:1.8;color:var(--ogbl-ink)}
.ogpost-content > *{margin-block:0}
.ogpost-content > * + *{margin-block-start:1.15em}
.ogpost-content > p:first-child::first-letter{float:inline-start;font-size:3.4em;line-height:.85;font-weight:800;margin:.08em .12em 0 0;color:var(--ogbl-acc)}
.ogpost-content h2{font-size:30px;line-height:1.22;letter-spacing:-.01em;margin-block-start:1.8em;scroll-margin-top:100px}
.ogpost-content h3{font-size:22px;line-height:1.3;margin-block-start:1.5em;scroll-margin-top:100px}
.ogpost-content ul,.ogpost-content ol{padding-inline-start:1.3em}
.ogpost-content ul{list-style:none;padding-inline-start:0}
.ogpost-content ul > li{position:relative;padding-inline-start:28px}
.ogpost-content ul > li::before{content:"";position:absolute;inset-inline-start:4px;top:.72em;width:9px;height:9px;border-radius:50%;background:var(--ogbl-acc);box-shadow:0 0 0 4px var(--ogbl-acc-soft)}
.ogpost-content ol{list-style:none;counter-reset:ogol;padding-inline-start:0}
.ogpost-content ol > li{position:relative;padding-inline-start:44px;counter-increment:ogol}
.ogpost-content ol > li::before{content:counter(ogol);position:absolute;inset-inline-start:0;top:.15em;width:30px;height:30px;border-radius:50%;background:var(--ogbl-acc-soft);color:var(--ogbl-acc);font-weight:800;font-size:15px;display:flex;align-items:center;justify-content:center}
.ogpost-content li + li{margin-block-start:.6em}
.ogpost-content a{color:var(--ogbl-acc);text-decoration:underline;text-underline-offset:3px}
.ogpost-content blockquote{margin-inline:0;padding:22px 26px;border-radius:16px;background:var(--ogbl-acc-soft);border-inline-start:4px solid var(--ogbl-acc);font-size:19px;line-height:1.6;color:var(--ogbl-ink)}
.ogpost-content blockquote p{margin:0}
.ogpost-content img{border-radius:16px;height:auto}
.ogpost-content figure{margin-inline:0}
.ogpost-content figcaption{font-size:14px;color:var(--muted);text-align:center;margin-block-start:8px}
.ogpost-content table{width:100%;border-collapse:collapse;font-size:16px}
.ogpost-content th,.ogpost-content td{padding:10px 12px;border-block-end:1px solid var(--line);text-align:start}
.ogbl-toc{margin:0 0 36px;border:1px solid var(--line);border-radius:16px;background:var(--bg);overflow:hidden}
.ogbl-toc summary{display:flex;align-items:center;gap:10px;padding:16px 20px;cursor:pointer;list-style:none;font-size:16px;color:var(--ogbl-ink)}
.ogbl-toc summary::-webkit-details-marker{display:none}
.ogbl-toc summary b{flex:1}
.ogbl-toc summary svg:first-child{color:var(--ogbl-acc)}
.ogbl-toc summary svg:last-child{transition:transform .2s;color:var(--muted)}
.ogbl-toc[open] summary svg:last-child{transform:rotate(180deg)}
.ogbl-toc ol{list-style:none;counter-reset:ogt;margin:0;padding:0 20px 16px}
.ogbl-toc li{counter-increment:ogt}
.ogbl-toc a{display:flex;gap:12px;padding:8px 10px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:15px;line-height:1.4}
.ogbl-toc a::before{content:counter(ogt,decimal-leading-zero);font-weight:700;color:var(--ogbl-acc);font-variant-numeric:tabular-nums}
.ogbl-toc a:hover,.ogbl-toc a.is-on{background:var(--surface);color:var(--ogbl-ink)}
.ogbl-share{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ogbl-share > span{font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-inline-end:6px}
.ogbl-share a,.ogbl-share button{position:relative;width:40px;height:40px;border-radius:50%;border:1px solid var(--line);background:var(--surface);color:var(--ogbl-ink);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s,color .15s,border-color .15s;padding:0}
.ogbl-share a:hover,.ogbl-share button:hover{background:var(--ogbl-ink);border-color:var(--ogbl-ink);color:#fff}
.ogbl-share .is-whatsapp:hover{background:#25D366;border-color:#25D366}
.ogbl-share .is-facebook:hover{background:#1877F2;border-color:#1877F2}
.ogbl-share .is-linkedin:hover{background:#0A66C2;border-color:#0A66C2}
.ogbl-share em{position:absolute;bottom:calc(100% + 8px);left:50%;transform:translateX(-50%);padding:4px 8px;border-radius:6px;background:var(--ogbl-ink);color:#fff;font-size:12px;font-style:normal;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .15s}
.ogbl-share .is-done em{opacity:1}
.ogpost-tagrow{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-block-start:44px;padding-block:22px;border-block:1px solid var(--line)}
.ogpost-tags{display:flex;flex-wrap:wrap;gap:8px}
.ogpost-tags a{padding:7px 13px;border-radius:999px;background:var(--bg);border:1px solid var(--line);font-size:13px;font-weight:600;color:var(--muted);text-decoration:none}
.ogpost-tags a:hover{color:var(--ogbl-acc);border-color:var(--ogbl-acc)}
.ogpost-author{display:flex;gap:20px;align-items:flex-start;margin-block-start:36px;padding:26px;border-radius:18px;background:var(--bg)}
.ogpost-author small{display:block;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.ogpost-author b{display:block;font-size:19px;color:var(--ogbl-ink);margin:2px 0 6px}
.ogpost-author p{margin:0;color:var(--muted);font-size:15px;line-height:1.6}
.ogpost-cta{position:relative;overflow:hidden;margin-block-start:36px;padding:34px;border-radius:22px;background:linear-gradient(135deg,var(--ogbl-acc),color-mix(in srgb,var(--ogbl-acc) 55%,#000));color:#fff;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap}
.ogpost-cta::after{content:"";position:absolute;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.07);inset-inline-end:-80px;bottom:-120px}
.ogpost-cta > *{position:relative;z-index:1}
.ogpost-cta h2{color:#fff;font-size:26px;margin:0}
.ogpost-cta p{color:rgba(255,255,255,.82);margin:6px 0 0;font-size:16px}
.ogpost-cta .ogbl-btn{background:#fff;color:#111!important}
.ogpost-nav{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-block-start:36px}
.ogpost-nav a{display:flex;align-items:center;gap:14px;padding:14px;border-radius:16px;border:1px solid var(--line);text-decoration:none;color:var(--ogbl-ink);transition:border-color .15s,box-shadow .15s}
.ogpost-nav a:hover{border-color:var(--ogbl-acc);box-shadow:var(--ogbl-sh)}
.ogpost-nav img,.ogpost-nav .ogbl-noimg{flex:none;width:64px;height:64px;border-radius:12px;object-fit:cover;background:var(--ogbl-acc-soft)}
.ogpost-nav span{display:flex;flex-direction:column;gap:3px;min-width:0}
.ogpost-nav small{font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.ogpost-nav b{font-size:15px;line-height:1.35;font-weight:600}
.ogpost-nav .next{grid-column:2;flex-direction:row-reverse;text-align:end}
.ogpost-more{padding-block:64px 88px;background:var(--bg);border-block-start:1px solid var(--line)}
.ogpost-more-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-block-end:28px}
.ogpost-more-head h2{font-size:30px;letter-spacing:-.01em;margin:0}
.ogpost-more-head a{display:inline-flex;align-items:center;gap:6px;font-weight:700;color:var(--ogbl-acc);text-decoration:none}
/* responsive */
@media (max-width:1100px){.ogbl-grid.cols-3,.ogbl-grid.cols-4{grid-template-columns:repeat(2,minmax(0,1fr))}.ogbl-layout{grid-template-columns:minmax(0,1fr) 300px;gap:28px}.ogbl-layout.side-left{grid-template-columns:300px minmax(0,1fr);gap:28px}.ogpost .ogbl-layout{grid-template-columns:minmax(0,1fr) 290px;gap:36px}.ogpost .ogbl-layout.side-left{grid-template-columns:290px minmax(0,1fr);gap:36px}.ogbl-layout.side-none,.ogpost .ogbl-layout.side-none{grid-template-columns:minmax(0,1fr)}}
@media (max-width:900px){
.ogbl-layout,.ogbl-layout.side-left,.ogpost .ogbl-layout,.ogpost .ogbl-layout.side-left{grid-template-columns:minmax(0,1fr)}
.ogbl-layout.side-left .ogbl-side{order:0}
.ogbl-layout.is-sticky .ogbl-side-in{position:static}
.ogbl-side-in{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.ogbl-w-search,.ogbl-w-cta{grid-column:1/-1}
.ogbl-feat{grid-template-columns:1fr}
.ogbl-feat-media{aspect-ratio:16/9}
.ogbl-feat-body{padding:28px}
.ogpost-hero.is-split .container{grid-template-columns:1fr;gap:28px}
}
@media (max-width:640px){
.ogbl-head{padding-block:28px 20px}
.ogbl-head-row{flex-direction:column;align-items:stretch}
.ogbl-chips{flex-wrap:nowrap;overflow-x:auto;margin-inline:-20px;padding-inline:20px;scrollbar-width:none}
.ogbl-chip{flex:none}
.ogbl-grid.cols-2,.ogbl-grid.cols-3,.ogbl-grid.cols-4{grid-template-columns:1fr;gap:20px}
.ogbl-side-in{grid-template-columns:1fr}
.ogbl-feat{border-radius:18px;margin-block-end:28px}
.ogbl-feat-body{padding:22px;gap:12px}
.ogbl-feat-ex{font-size:15px}
.ogpost-hero.is-overlay.has-img{min-height:70vh}
.ogpost-hero.is-overlay.has-img .container{padding-block:100px 32px}
.ogpost-lead{font-size:17px}
.ogpost-wrap{padding-block:32px 48px}
.ogpost-content{font-size:17px}
.ogpost-content h2{font-size:25px}
.ogpost-nav{grid-template-columns:1fr}
.ogpost-nav .next{grid-column:1}
.ogpost-cta{padding:26px}
.ogpost-author{flex-direction:column;gap:14px}
}
html.og-dark .ogbl-chip.is-on,html.og-dark .ogbl-pages .page-numbers.current{background:#fff;color:#111;border-color:#fff}
html.og-dark .ogbl-cat.on-img{background:rgba(17,24,39,.88);color:#fff}
CSS;
}
