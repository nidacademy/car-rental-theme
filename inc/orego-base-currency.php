<?php
/**
 * Booking system currency.
 *
 * The currency the owner works in: car prices are typed in it, the booking dashboard,
 * income and profit are shown in it. Every amount saved by the theme is in this currency.
 * Visitors still pick their own display currency in the header (rates come from
 * Appearance → Customize → Currencies, written as "1 USD = …").
 *
 * Changing it converts every saved amount once (cars, costs, bookings, payments),
 * so totals stay correct.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Rate of a currency from USD, as typed in Customize → Currencies (USD = 1). */
function orego_usd_rate( $code ) {
	if ( 'USD' === $code ) {
		return 1.0;
	}
	if ( function_exists( 'orego_currency_get' ) ) {
		$c = orego_currency_get( $code );
		return $c && (float) $c['rate'] > 0 ? (float) $c['rate'] : 0.0;
	}
	$r = get_option( 'orego_rates' );
	return is_array( $r ) && isset( $r[ $code ] ) && (float) $r[ $code ] > 0 ? (float) $r[ $code ] : 0.0;
}

/** Code of the booking system currency (USD until the owner picks another one). */
function orego_base_cur() {
	$c = strtoupper( (string) get_option( 'orego_base_currency', 'USD' ) );
	return preg_match( '/^[A-Z]{3}$/', $c ) && orego_usd_rate( $c ) > 0 ? $c : 'USD';
}

/** How many units of $code one unit of the booking system currency buys. */
function orego_base_rate( $code ) {
	$b = orego_usd_rate( orego_base_cur() );
	$r = orego_usd_rate( $code );
	return $b > 0 && $r > 0 ? $r / $b : ( $code === orego_base_cur() ? 1.0 : 0.0 );
}

/** Symbol of the booking system currency, e.g. $, €, MAD. */
function orego_base_symbol() {
	$code = orego_base_cur();
	if ( function_exists( 'orego_currency_get' ) ) {
		$c = orego_currency_get( $code );
		if ( $c && '' !== (string) $c['symbol'] ) {
			return (string) $c['symbol'];
		}
	}
	return 'USD' === $code ? '$' : $code;
}

/** Amount in the booking system currency, formatted like the site formats that currency. */
function orego_base_money( $v, $dec = null ) {
	if ( function_exists( 'orego_currency_format' ) ) {
		return orego_currency_format( (float) $v, orego_base_cur(), $dec );
	}
	$v = (float) $v;
	return '$' . number_format( $v, floor( $v ) == $v ? 0 : 2 );
}

/**
 * Convert every saved amount from the current booking system currency to $new, then switch.
 * Returns the factor used, or WP_Error.
 */
function orego_base_cur_switch( $new ) {
	$old = orego_base_cur();
	$new = strtoupper( (string) $new );
	if ( $new === $old ) {
		return 1.0;
	}
	$ro = orego_usd_rate( $old );
	$rn = orego_usd_rate( $new );
	if ( $ro <= 0 || $rn <= 0 ) {
		return new WP_Error( 'orego_rate', 'This currency has no exchange rate yet. Add it in Appearance → Customize → Currencies first.' );
	}
	$f   = $rn / $ro;
	$cv  = function ( $v, $dec = 2 ) use ( $f ) {
		return '' === $v || null === $v ? $v : round( (float) $v * $f, $dec );
	};
	$cvs = function ( $v, $dec = 2 ) use ( $cv ) { // keeps "" (= not set) as it is
		return '' === (string) $v ? '' : (string) $cv( $v, $dec );
	};
	$json = function ( $id, $key ) {
		$v = json_decode( (string) get_post_meta( $id, $key, true ), true );
		return is_array( $v ) ? $v : null;
	};
	$put = function ( $id, $key, $v ) {
		update_post_meta( $id, $key, wp_slash( wp_json_encode( $v, JSON_UNESCAPED_UNICODE ) ) );
	};

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}

	/* Cars */
	$cars = get_posts( array( 'post_type' => 'orego_car', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );
	foreach ( $cars as $id ) {
		foreach ( array( 'og_price', 'og_price_weekend', 'og_deposit', 'og_cost_day', 'og_cost_trip' ) as $k ) {
			if ( metadata_exists( 'post', $id, $k ) ) {
				update_post_meta( $id, $k, $cvs( get_post_meta( $id, $k, true ) ) );
			}
		}
		$seasons = (string) get_post_meta( $id, 'og_seasons', true );
		if ( '' !== $seasons ) {
			$seasons = preg_replace_callback( '/=\s*([\d.]+)\s*$/m', fn( $m ) => '= ' . $cv( $m[1] ), $seasons );
			update_post_meta( $id, 'og_seasons', $seasons );
		}
		$maint = $json( $id, 'og_maint' );
		if ( $maint ) {
			foreach ( $maint as $i => $r ) {
				if ( is_array( $r ) && isset( $r['cost'] ) ) {
					$maint[ $i ]['cost'] = $cv( $r['cost'] );
				}
			}
			$put( $id, 'og_maint', $maint );
		}
		$cond = get_post_meta( $id, 'og_cond', true );
		if ( is_array( $cond ) && isset( $cond['deposit'] ) && '' !== (string) $cond['deposit'] ) {
			$cond['deposit'] = $cv( $cond['deposit'] );
			update_post_meta( $id, 'og_cond', $cond );
		}
	}

	/* Settings that hold amounts */
	$rules = get_option( 'orego_rules' );
	if ( is_array( $rules ) ) {
		foreach ( array( 'cost_day', 'cost_trip' ) as $k ) {
			if ( isset( $rules[ $k ] ) ) {
				$rules[ $k ] = $cv( $rules[ $k ] );
			}
		}
		update_option( 'orego_rules', $rules, false );
	}
	$cond = get_option( 'orego_cond' );
	if ( is_array( $cond ) && isset( $cond['deposit'] ) && '' !== (string) $cond['deposit'] ) {
		$cond['deposit'] = $cv( $cond['deposit'] );
		update_option( 'orego_cond', $cond );
	}

	/* Bookings: amounts move to the new currency, the rate shown to the customer is adjusted so their totals do not change */
	$bks = get_posts( array( 'post_type' => 'orego_booking', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );
	foreach ( $bks as $id ) {
		$code = (string) get_post_meta( $id, 'og_cur', true );
		$rate = (float) get_post_meta( $id, 'og_rate', true );
		if ( ! preg_match( '/^[A-Z]{3}$/', $code ) ) {
			$code = $old; // made before currencies were saved on bookings
			$rate = 1;
		}
		update_post_meta( $id, 'og_cur', $code );
		update_post_meta( $id, 'og_rate', ( $rate > 0 ? $rate : 1 ) / $f );
		foreach ( array( 'og_price_day', 'og_total', 'og_deposit', 'og_dep_kept' ) as $k ) {
			if ( metadata_exists( 'post', $id, $k ) ) {
				update_post_meta( $id, $k, $cvs( get_post_meta( $id, $k, true ), 4 ) );
			}
		}
		$q = $json( $id, 'og_quote' );
		if ( $q ) {
			foreach ( array( 'base', 'subtotal', 'discount', 'extras_total', 'total', 'avg', 'deposit' ) as $k ) {
				if ( isset( $q[ $k ] ) && is_numeric( $q[ $k ] ) ) {
					$q[ $k ] = $cv( $q[ $k ], 4 );
				}
			}
			foreach ( array( 'rows', 'extras' ) as $list ) {
				foreach ( (array) ( $q[ $list ] ?? array() ) as $i => $r ) {
					if ( is_array( $r ) && isset( $r['amount'] ) ) {
						$q[ $list ][ $i ]['amount'] = $cv( $r['amount'], 4 );
					}
				}
			}
			$put( $id, 'og_quote', $q );
		}
		foreach ( array( 'og_payments', 'og_charges' ) as $k ) {
			$list = $json( $id, $k );
			if ( $list ) {
				foreach ( $list as $i => $r ) {
					if ( is_array( $r ) && isset( $r['amount'] ) ) {
						$list[ $i ]['amount'] = $cv( $r['amount'], 4 );
					}
				}
				$put( $id, $k, $list );
			}
		}
	}

	update_option( 'orego_base_currency', $new );
	$log   = (array) get_option( 'orego_base_currency_log', array() );
	$log[] = array( 'from' => $old, 'to' => $new, 'factor' => $f, 'cars' => count( $cars ), 'bookings' => count( $bks ), 'at' => current_time( 'mysql' ) );
	update_option( 'orego_base_currency_log', array_slice( $log, -20 ), false );
	wp_cache_flush();
	return $f;
}

add_action( 'admin_post_orego_base_cur_save', function () {
	check_admin_referer( 'orego_base_cur_save' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	$new  = strtoupper( sanitize_key( wp_unslash( $_POST['base_cur'] ?? '' ) ) );
	$back = admin_url( 'edit.php?post_type=orego_car&page=orego-lang' );
	if ( ! preg_match( '/^[A-Z]{3}$/', $new ) ) {
		wp_safe_redirect( $back );
		exit;
	}
	$old = orego_base_cur();
	$res = orego_base_cur_switch( $new );
	if ( is_wp_error( $res ) ) {
		wp_safe_redirect( add_query_arg( 'cur_err', rawurlencode( $res->get_error_message() ), $back ) . '#og-base-cur' );
		exit;
	}
	wp_safe_redirect( add_query_arg( $old === $new ? array( 'cur_same' => 1 ) : array( 'cur_saved' => $new, 'cur_from' => $old ), $back ) . '#og-base-cur' );
	exit;
} );

/** The "Booking system currency" box, shown on the Booking system language page. */
function orego_base_cur_box() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$cur  = orego_base_cur();
	$list = function_exists( 'orego_currency_list' ) ? orego_currency_list() : array(
		array( 'code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'rate' => 1, 'on' => true ),
	);
	$live = fn( $t ) => array_sum( array_intersect_key( (array) wp_count_posts( $t ), array_flip( array( 'publish', 'draft', 'pending', 'private', 'future' ) ) ) );
	$cars = (int) $live( 'orego_car' );
	$bks  = (int) $live( 'orego_booking' );
	?>
	<div class="ogbc" id="og-base-cur">
		<h2>Booking system currency</h2>
		<p class="ogbc-intro">The currency you work with: you type car prices, deposits and costs in it (for example <b>Daily price (<?php echo esc_html( orego_base_symbol() ); ?>)</b>), and the dashboard shows bookings, income and profit in it. Visitors can still choose their own currency on the website.</p>
		<?php if ( isset( $_GET['cur_saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Done. The booking system now works in <b><?php echo esc_html( strtoupper( sanitize_key( wp_unslash( $_GET['cur_saved'] ) ) ) ); ?></b>. Existing prices and bookings were converted from <?php echo esc_html( strtoupper( sanitize_key( wp_unslash( $_GET['cur_from'] ?? '' ) ) ) ); ?>. Check your car prices and round them if you like.</p></div>
		<?php elseif ( isset( $_GET['cur_err'] ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['cur_err'] ) ) ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ogbc-form">
			<input type="hidden" name="action" value="orego_base_cur_save"><?php wp_nonce_field( 'orego_base_cur_save' ); ?>
			<div class="ogbc-grid">
				<?php
				foreach ( $list as $c ) :
					$r    = orego_usd_rate( $c['code'] );
					$conv = $r > 0 && orego_usd_rate( $cur ) > 0 ? $r / orego_usd_rate( $cur ) : 0;
					?>
					<label class="ogbc-opt">
						<input type="radio" name="base_cur" value="<?php echo esc_attr( $c['code'] ); ?>" data-f="<?php echo esc_attr( $conv ); ?>" <?php checked( $cur, $c['code'] ); ?> <?php disabled( $r <= 0 ); ?>>
						<span class="ogbc-sym"><?php echo esc_html( $c['symbol'] ? $c['symbol'] : $c['code'] ); ?></span>
						<span class="ogbc-tx"><b><?php echo esc_html( $c['code'] ); ?></b><small><?php echo esc_html( $c['name'] ?? '' ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="ogbc-warn" hidden>
				<b>Your prices will be converted once.</b>
				<span>Example: a car at <?php echo esc_html( orego_base_money( 50 ) ); ?> per day becomes <b class="ogbc-ex"></b>. <?php echo esc_html( $cars ); ?> cars and <?php echo esc_html( $bks ); ?> bookings will be updated with the rates from Appearance → Customize → Currencies. Customers' totals do not change.</span>
			</div>
			<p><button type="submit" class="button button-primary button-hero" id="ogbc-save">Save currency</button></p>
		</form>
		<p class="description">Missing a currency or a rate? Add it in <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=orego_currencies' ) ); ?>">Appearance → Customize → Currencies</a>.</p>
	</div>
	<style>
	.ogbc{max-width:960px;margin:34px 0 0;padding-top:26px;border-top:1px solid #DCDCDE}
	.ogbc h2{font-size:20px;margin:0 0 6px}
	.ogbc-intro{max-width:760px;font-size:14px}
	.ogbc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin:18px 0}
	.ogbc-opt{position:relative;display:flex;align-items:center;gap:12px;padding:12px 14px;border:1.5px solid #DCDCDE;border-radius:14px;background:#FFFFFF;cursor:pointer;transition:border-color .15s,box-shadow .15s}
	.ogbc-opt:hover{border-color:#8C8F94}
	.ogbc-opt input{position:absolute;opacity:0}
	.ogbc-opt:has(input:checked){border-color:#15171C;box-shadow:0 0 0 1px #15171C}
	.ogbc-opt:has(input:checked)::after{content:"✓";position:absolute;top:10px;right:12px;width:20px;height:20px;border-radius:50%;background:#15171C;color:#FFFFFF;font-size:12px;line-height:20px;text-align:center}
	.ogbc-opt:has(input:disabled){opacity:.45;cursor:not-allowed}
	.ogbc-opt:has(input:focus-visible){outline:2px solid #2271B1;outline-offset:2px}
	.ogbc-sym{min-width:40px;height:40px;padding:0 6px;border-radius:10px;background:#F0F0F1;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;color:#15171C}
	.ogbc-tx b{display:block;font-size:15px;color:#15171C}
	.ogbc-tx small{display:block;color:#646970}
	.ogbc-warn{display:flex;flex-direction:column;gap:4px;max-width:760px;margin:0 0 14px;padding:12px 16px;border-radius:12px;background:#FFF8E5;border:1px solid #F0C33C;color:#3C2E00}
	.ogbc-warn[hidden]{display:none}
	</style>
	<script>
	(function(){
		var f=document.getElementById('ogbc-form');if(!f)return;
		var cur=<?php echo wp_json_encode( $cur ); ?>,w=f.querySelector('.ogbc-warn'),ex=f.querySelector('.ogbc-ex');
		function pick(){var r=f.querySelector('input[name=base_cur]:checked');if(!r)return null;return r}
		function upd(){var r=pick();var on=r&&r.value!==cur;w.hidden=!on;if(on){var v=50*parseFloat(r.getAttribute('data-f')||0);ex.textContent=(Math.round(v*100)/100).toLocaleString('en-US')+' '+r.value}}
		f.addEventListener('change',upd);upd();
		f.addEventListener('submit',function(e){var r=pick();if(r&&r.value!==cur&&!confirm('Convert all car prices, costs and bookings from '+cur+' to '+r.value+' now?')){e.preventDefault()}});
	})();
	</script>
	<?php
}
