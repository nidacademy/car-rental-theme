<?php
/**
 * Your Cars -> Emails: the look and wording of the emails sent to customers.
 * Logo, business name, sender, contact details, colours, and the subject / title / text of each email.
 * Everything is optional: an empty field keeps the built-in default.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The saved email settings, merged over the defaults. */
function orego_mail_settings() {
	$s = get_option( 'orego_email', array() );
	$s = is_array( $s ) ? $s : array();
	return array_merge(
		array(
			'logo'       => 0,
			'logo_w'     => 150,
			'brand'      => '',
			'from_name'  => '',
			'phone'      => '',
			'whatsapp'   => '',
			'email'      => '',
			'address'    => '',
			'help'       => '',
			'hero'       => '#111318',
			'button'     => '#111318',
			'texts'      => array(),
		),
		$s
	);
}

/** Business name used in the emails (defaults to the site title). */
function orego_mail_brand() {
	$b = trim( (string) orego_mail_settings()['brand'] );
	return '' !== $b ? $b : orego_brand();
}

/** Sender name of the emails (defaults to the business name). */
function orego_mail_from_name() {
	$n = trim( (string) orego_mail_settings()['from_name'] );
	return '' !== $n ? $n : orego_mail_brand();
}

/** Address customers reply to (the contact email, else the site admin email). */
function orego_mail_reply_to() {
	$e = (string) orego_mail_settings()['email'];
	return is_email( $e ) ? $e : get_option( 'admin_email' );
}

/** A colour setting, safe for inline CSS. */
function orego_mail_color( $key ) {
	$c = sanitize_hex_color( (string) orego_mail_settings()[ $key ] );
	return $c ? $c : '#111318';
}

/** Logo URL for the email header: the uploaded logo (WebP turned into PNG for Outlook), else the theme logo. */
function orego_mail_logo_url() {
	$id = (int) orego_mail_settings()['logo'];
	if ( $id && wp_attachment_is_image( $id ) ) {
		$src = get_attached_file( $id );
		$ext = strtolower( (string) pathinfo( (string) $src, PATHINFO_EXTENSION ) );
		if ( 'webp' !== $ext ) {
			return (string) wp_get_attachment_url( $id );
		}
		$up   = wp_upload_dir();
		$file = $up['basedir'] . '/orego-email/logo-' . $id . '.png';
		$url  = $up['baseurl'] . '/orego-email/logo-' . $id . '.png';
		if ( file_exists( $file ) ) {
			return $url;
		}
		if ( $src && function_exists( 'imagecreatefromwebp' ) && ( $im = @imagecreatefromwebp( $src ) ) ) { // phpcs:ignore
			wp_mkdir_p( dirname( $file ) );
			imagealphablending( $im, false );
			imagesavealpha( $im, true );
			imagepng( $im, $file );
			return $url;
		}
		return (string) wp_get_attachment_url( $id );
	}
	return get_template_directory_uri() . '/assets/email/logo-light.png';
}

/** Logo width in the email, in pixels. */
function orego_mail_logo_width() {
	return max( 60, min( 300, (int) orego_mail_settings()['logo_w'] ) );
}

/** The emails a site owner can reword, with their labels. */
function orego_mail_editable_types() {
	return array(
		'received'  => 'Request received',
		'confirmed' => 'Booking confirmed',
		'onroad'    => 'On the road (car picked up)',
		'pickup'    => 'Pick-up reminder (day before)',
		'return'    => 'Return reminder (day before)',
		'completed' => 'Car returned',
		'fees'      => 'Extra charges',
		'declined'  => 'Request not confirmed',
		'cancelled' => 'Booking cancelled',
	);
}

/** A custom text for one email ('subject', 'title' or 'intro'), or ''. */
function orego_mail_text( $type, $field ) {
	$t = orego_mail_settings()['texts'];
	return trim( (string) ( $t[ $type ][ $field ] ?? '' ) );
}

/** Fill the placeholders of a custom text for booking $id. */
function orego_mail_fill( $text, $id ) {
	$i = function_exists( 'orego_bk_info' ) ? orego_bk_info( $id ) : array();
	return strtr(
		$text,
		array(
			'{customer}' => (string) ( $i['name'] ?? '' ),
			'{car}'      => ! empty( $i['car'] ) ? get_the_title( $i['car'] ) : '',
			'{booking}'  => '#' . $id,
			'{business}' => orego_mail_brand(),
			'{pickup}'   => (string) ( $i['start'] ?? '' ),
			'{return}'   => (string) ( $i['end'] ?? '' ),
		)
	);
}

/** Contact lines shown in the "Need help?" box: [label, text, link]. */
function orego_mail_contact_lines() {
	$s     = orego_mail_settings();
	$lines = array();
	if ( '' !== trim( $s['phone'] ) ) {
		$lines[] = array( 'Phone', $s['phone'], 'tel:' . preg_replace( '/[^0-9+]/', '', $s['phone'] ) );
	}
	if ( '' !== trim( $s['whatsapp'] ) ) {
		$lines[] = array( 'WhatsApp', $s['whatsapp'], 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $s['whatsapp'] ) );
	}
	if ( is_email( $s['email'] ) ) {
		$lines[] = array( 'Email', $s['email'], 'mailto:' . $s['email'] );
	}
	return $lines;
}

/* ------------------------------------------------------------------ */
/* Admin page                                                          */
/* ------------------------------------------------------------------ */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=orego_car', 'Customer emails', 'Emails', 'manage_options', 'orego-emails', 'orego_mail_settings_page' );
}, 50 );

add_filter( 'orego_app_menu', function ( $items ) {
	$slugs = array_column( $items, 2 );
	if ( in_array( 'orego-emails', $slugs, true ) ) {
		return $items;
	}
	$at = array_search( 'orego-lang', $slugs, true );
	$at = false === $at ? count( $items ) : $at;
	array_splice( $items, $at, 0, array( array( 'Emails', 'manage_options', 'orego-emails', 'Customer emails' ) ) );
	return $items;
}, 1000 );

add_action( 'admin_post_orego_email_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'orego_email_save' );
	$p   = wp_unslash( $_POST );
	$hex = function ( $v ) {
		$c = sanitize_hex_color( (string) $v );
		return $c ? $c : '#111318';
	};
	$texts = array();
	foreach ( array_keys( orego_mail_editable_types() ) as $type ) {
		foreach ( array( 'subject', 'title', 'intro' ) as $f ) {
			$v = $p['texts'][ $type ][ $f ] ?? '';
			$v = 'intro' === $f ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
			if ( '' !== $v ) {
				$texts[ $type ][ $f ] = $v;
			}
		}
	}
	update_option(
		'orego_email',
		array(
			'logo'      => absint( $p['logo'] ?? 0 ),
			'logo_w'    => max( 60, min( 300, absint( $p['logo_w'] ?? 150 ) ) ),
			'brand'     => sanitize_text_field( $p['brand'] ?? '' ),
			'from_name' => sanitize_text_field( $p['from_name'] ?? '' ),
			'phone'     => sanitize_text_field( $p['phone'] ?? '' ),
			'whatsapp'  => sanitize_text_field( $p['whatsapp'] ?? '' ),
			'email'     => sanitize_email( $p['email'] ?? '' ),
			'address'   => sanitize_textarea_field( $p['address'] ?? '' ),
			'help'      => sanitize_textarea_field( $p['help'] ?? '' ),
			'hero'      => $hex( $p['hero'] ?? '' ),
			'button'    => $hex( $p['button'] ?? '' ),
			'texts'     => $texts,
		),
		false
	);
	// Sender address: the same option the theme already uses for every site email.
	$from = sanitize_email( $p['from_email'] ?? '' );
	update_option( 'orego_mail_from', is_email( $from ) ? $from : '', false );

	$args = array( 'post_type' => 'orego_car', 'page' => 'orego-emails', 'saved' => 1 );
	if ( ! empty( $p['send_test'] ) ) {
		$args['test'] = orego_mail_send_test( $p['preview_type'] ?? 'confirmed' ) ? 'sent' : 'failed';
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
	exit;
} );

/** The latest booking, used for previews and test emails (0 when there is none). */
function orego_mail_sample_booking() {
	$q = get_posts( array( 'post_type' => 'orego_booking', 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids' ) );
	return $q ? (int) $q[0] : 0;
}

/** HTML of one email for the preview / test: the latest booking, or a made-up one on a site with no bookings yet. */
function orego_mail_sample_html( $type ) {
	$id = orego_mail_sample_booking();
	if ( $id ) {
		return orego_mail_booking_html( $id, $type );
	}
	$car = get_posts( array( 'post_type' => 'orego_car', 'numberposts' => 1, 'fields' => 'ids' ) );
	$id  = wp_insert_post( array( 'post_type' => 'orego_booking', 'post_status' => 'draft', 'post_title' => 'Email preview (temporary)' ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return '';
	}
	$start = gmdate( 'Y-m-d', strtotime( '+7 days', current_time( 'timestamp' ) ) );
	$end   = gmdate( 'Y-m-d', strtotime( '+10 days', current_time( 'timestamp' ) ) );
	$price = $car ? (float) get_post_meta( $car[0], 'og_price', true ) : 50;
	$price = $price > 0 ? $price : 50;
	foreach ( array( 'og_car' => $car ? $car[0] : 0, 'og_start' => $start, 'og_end' => $end, 'og_ptime' => '10:00', 'og_rtime' => '10:00', 'og_pickup' => 'Airport', 'og_dropoff' => 'Airport', 'og_name' => 'Sara Example', 'og_email' => 'sara@example.com', 'og_phone' => '', 'og_days' => 3, 'og_price_day' => $price, 'og_total' => $price * 3, 'og_bstatus' => 'confirmed', 'og_cur' => function_exists( 'orego_base_cur' ) ? orego_base_cur() : 'USD', 'og_rate' => 1 ) as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	$html = orego_mail_booking_html( $id, $type );
	wp_delete_post( $id, true );
	return $html;
}

/** Send a sample of one email to the site admin. */
function orego_mail_send_test( $type ) {
	$id   = orego_mail_sample_booking();
	$type = array_key_exists( $type, orego_mail_editable_types() ) ? $type : 'confirmed';
	if ( ! function_exists( 'orego_mail_booking_html' ) ) {
		return false;
	}
	$html = orego_mail_sample_html( $type );
	$subj = $id ? orego_mail_subject_for( $type, $id ) : orego_mail_brand() . ': ' . ( orego_mail_editable_types()[ $type ] ?? 'Email' );
	return '' !== $html && orego_mail_send( get_option( 'admin_email' ), '[Test] ' . $subj, $html, array( 'Reply-To: ' . orego_mail_reply_to() ) );
}

/** Preview of one email inside the settings page (uses the latest booking). */
add_action( 'admin_post_orego_email_preview', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'orego_email_preview' );
	$type = sanitize_key( $_GET['type'] ?? 'confirmed' );
	header( 'Content-Type: text/html; charset=UTF-8' );
	if ( ! function_exists( 'orego_mail_booking_html' ) ) {
		exit;
	}
	echo orego_mail_sample_html( array_key_exists( $type, orego_mail_editable_types() ) ? $type : 'confirmed' ); // phpcs:ignore
	exit;
} );

function orego_mail_settings_page() {
	$s     = orego_mail_settings();
	$types = orego_mail_editable_types();
	$defs  = function_exists( 'orego_mail_types' ) ? orego_mail_types() : array();
	wp_enqueue_media();
	$logo  = $s['logo'] ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
	$prev  = wp_nonce_url( admin_url( 'admin-post.php?action=orego_email_preview&type=confirmed' ), 'orego_email_preview' );
	$field = function ( $name, $label, $value, $help = '', $type = 'text', $ph = '' ) {
		echo '<label class="oge-f"><span>' . esc_html( $label ) . '</span>';
		if ( 'textarea' === $type ) {
			echo '<textarea name="' . esc_attr( $name ) . '" rows="3" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $ph ) . '">';
		}
		if ( $help ) {
			echo '<small>' . esc_html( $help ) . '</small>';
		}
		echo '</label>';
	};
	?>
	<div class="wrap oge">
		<h1>Customer emails</h1>
		<p class="oge-intro">Change how the booking emails look and what they say. Leave a field empty to keep the default.</p>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Email settings saved.</p></div><?php endif; ?>
		<?php if ( isset( $_GET['test'] ) ) : ?>
			<div class="notice notice-<?php echo 'sent' === $_GET['test'] ? 'success' : 'error'; ?> is-dismissible"><p><?php echo 'sent' === $_GET['test'] ? 'Test email sent to ' . esc_html( get_option( 'admin_email' ) ) . '.' : 'The test email could not be sent. It needs at least one booking, and the site must be able to send emails.'; ?></p></div>
		<?php endif; ?>
		<div class="oge-cols">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oge-form">
			<input type="hidden" name="action" value="orego_email_save"><?php wp_nonce_field( 'orego_email_save' ); ?>

			<section class="oge-card">
				<h2>Logo and name</h2>
				<div class="oge-logo">
					<div class="oge-logo-box" style="background:<?php echo esc_attr( orego_mail_color( 'hero' ) ); ?>"><img id="oge-logo-img" src="<?php echo esc_url( $logo ? $logo : orego_mail_logo_url() ); ?>" alt=""></div>
					<input type="hidden" name="logo" id="oge-logo" value="<?php echo (int) $s['logo']; ?>">
					<p><button type="button" class="button" id="oge-logo-pick">Choose logo</button> <button type="button" class="button-link" id="oge-logo-reset">Use the theme logo</button></p>
					<small>A light logo on a transparent background works best (PNG). It sits on the header colour below.</small>
				</div>
				<?php $field( 'logo_w', 'Logo width (pixels)', $s['logo_w'], '60 to 300.', 'number' ); ?>
				<?php $field( 'brand', 'Business name', $s['brand'], 'Shown in the emails. Empty: the site title.', 'text', orego_brand() ); ?>
			</section>

			<section class="oge-card">
				<h2>Sender</h2>
				<?php $field( 'from_name', 'Sender name', $s['from_name'], 'The name customers see in their inbox. Empty: the business name.', 'text', orego_mail_brand() ); ?>
				<?php $field( 'from_email', 'Sender email', (string) get_option( 'orego_mail_from', '' ), 'Use a mailbox on your own domain (for example bookings@yourdomain.com), or emails may land in spam. Empty: the WordPress default.', 'email' ); ?>
			</section>

			<section class="oge-card">
				<h2>Contact details</h2>
				<p class="oge-note">Shown in the “Need help?” box at the end of every email.</p>
				<?php $field( 'phone', 'Phone', $s['phone'], '', 'text', '+212 600 000 000' ); ?>
				<?php $field( 'whatsapp', 'WhatsApp', $s['whatsapp'], '', 'text', '+212 600 000 000' ); ?>
				<?php $field( 'email', 'Email', $s['email'], 'Also used as the reply address. Empty: the site admin email.', 'email' ); ?>
				<?php $field( 'address', 'Address', $s['address'], 'Shown in the footer.', 'textarea' ); ?>
				<?php $field( 'help', 'Help text', $s['help'], '', 'textarea', 'Just reply to this email and our team will get back to you.' ); ?>
			</section>

			<section class="oge-card">
				<h2>Colours</h2>
				<div class="oge-row">
					<label class="oge-f"><span>Header</span><input type="color" name="hero" value="<?php echo esc_attr( orego_mail_color( 'hero' ) ); ?>"></label>
					<label class="oge-f"><span>Buttons</span><input type="color" name="button" value="<?php echo esc_attr( orego_mail_color( 'button' ) ); ?>"></label>
				</div>
			</section>

			<section class="oge-card">
				<h2>Email texts</h2>
				<p class="oge-note">You can use <code>{customer}</code> <code>{car}</code> <code>{booking}</code> <code>{business}</code> <code>{pickup}</code> <code>{return}</code>.</p>
				<?php foreach ( $types as $k => $label ) : ?>
				<details class="oge-type">
					<summary><?php echo esc_html( $label ); ?><?php echo orego_mail_text( $k, 'subject' ) . orego_mail_text( $k, 'title' ) . orego_mail_text( $k, 'intro' ) ? ' <em>· changed</em>' : ''; // phpcs:ignore ?></summary>
					<?php
					$field( 'texts[' . $k . '][subject]', 'Subject', orego_mail_text( $k, 'subject' ), '', 'text', function_exists( 'orego_mail_subjects' ) ? str_replace( '#{booking}', '{booking}', orego_mail_subjects( $k, '{booking}' ) ) : '' );
					$field( 'texts[' . $k . '][title]', 'Title', orego_mail_text( $k, 'title' ), '', 'text', $defs[ $k ]['title'] ?? '' );
					$field( 'texts[' . $k . '][intro]', 'Message', orego_mail_text( $k, 'intro' ), in_array( $k, array( 'pickup', 'return' ), true ) ? 'Empty: the automatic reminder text with the time and place.' : '', 'textarea', $defs[ $k ]['intro'] ?? '' );
					?>
				</details>
				<?php endforeach; ?>
			</section>

			<p class="oge-actions">
				<button type="submit" class="button button-primary button-hero">Save email settings</button>
				<button type="submit" name="send_test" value="1" class="button button-hero">Save and send me a test</button>
				<input type="hidden" name="preview_type" id="oge-test-type" value="confirmed">
			</p>
		</form>

		<aside class="oge-preview">
			<div class="oge-ph"><b>Preview</b>
				<select id="oge-ptype"><?php foreach ( $types as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'confirmed', $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
			</div>
			<iframe id="oge-frame" src="<?php echo esc_url( $prev ); ?>" title="Email preview"></iframe>
			<small>Saved settings, shown with your latest booking.</small>
		</aside>
		</div>
	</div>
	<style>
	.oge-intro{max-width:760px;font-size:14px}
	.oge-cols{display:grid;grid-template-columns:minmax(0,560px) minmax(0,1fr);gap:24px;align-items:start;margin-top:16px}
	@media (max-width:1200px){.oge-cols{grid-template-columns:1fr}}
	.oge-card{background:#FFFFFF;border:1px solid #DCDCDE;border-radius:14px;padding:18px 20px;margin:0 0 16px}
	.oge-card h2{margin:0 0 12px;font-size:16px}
	.oge-note{margin:-6px 0 12px;color:#646970}
	.oge-f{display:block;margin:0 0 12px}
	.oge-f span{display:block;font-weight:600;margin-bottom:4px}
	.oge-f input[type=text],.oge-f input[type=email],.oge-f input[type=number],.oge-f textarea{width:100%;max-width:100%}
	.oge-f small{display:block;color:#646970;margin-top:4px}
	.oge-row{display:flex;gap:24px}
	.oge-logo-box{display:inline-flex;align-items:center;justify-content:center;min-width:220px;min-height:84px;padding:16px 22px;border-radius:12px}
	.oge-logo-box img{max-width:200px;max-height:80px}
	.oge-logo small{display:block;color:#646970;margin-bottom:12px}
	.oge-type{border:1px solid #E5E5E5;border-radius:10px;padding:10px 14px;margin:0 0 8px}
	.oge-type summary{cursor:pointer;font-weight:600}
	.oge-type summary em{font-style:normal;color:#2271B1;font-weight:400}
	.oge-type[open] summary{margin-bottom:12px}
	.oge-actions{display:flex;gap:10px;flex-wrap:wrap}
	.oge-preview{position:sticky;top:46px;background:#FFFFFF;border:1px solid #DCDCDE;border-radius:14px;padding:14px}
	.oge-ph{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
	#oge-frame{width:100%;height:760px;border:0;border-radius:10px;background:#EEF0F3}
	.oge-preview small{color:#646970}
	</style>
	<script>
	(function($){
		var frame=$('#oge-frame'),base=<?php echo wp_json_encode( $prev ); ?>;
		$('#oge-ptype').on('change',function(){var t=this.value;frame.attr('src',base.replace('type=confirmed','type='+encodeURIComponent(t)));$('#oge-test-type').val(t);});
		var media;
		$('#oge-logo-pick').on('click',function(e){e.preventDefault();if(!media){media=wp.media({title:'Email logo',library:{type:'image'},multiple:false});media.on('select',function(){var a=media.state().get('selection').first().toJSON();$('#oge-logo').val(a.id);$('#oge-logo-img').attr('src',(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url));});}media.open();});
		$('#oge-logo-reset').on('click',function(e){e.preventDefault();$('#oge-logo').val(0);$('#oge-logo-img').attr('src',<?php echo wp_json_encode( get_template_directory_uri() . '/assets/email/logo-light.png' ); ?>);});
		$('input[name=hero]').on('input',function(){$('.oge-logo-box').css('background',this.value);});
	})(jQuery);
	</script>
	<?php
}
