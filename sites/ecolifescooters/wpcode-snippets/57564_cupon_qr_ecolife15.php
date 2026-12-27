<?php
/**
 * Snippet Name: Ecolife - Cupón QR 15 EUR Patinetes (ECOLIFE15 · 1 Uso por Persona Anti-Abuso)
 * Description: Auto-aplica el cupón ECOLIFE15 (-15 € fijos) al escanear el QR de tarjetas físicas
 *              de tienda (https://ecolifescooters.com/?cupon=ECOLIFE15), compatible con LiteSpeed Cache.
 *              Solo válido al comprar al menos un patinete eléctrico, no acumulable, y con bloqueo
 *              reforzado de 1 solo uso por persona (cuenta, email normalizado sin alias/puntos Gmail,
 *              teléfono, NIF/DNI y dirección+CP mediante hashes SHA-256 sin guardar PII en claro).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'ECOLIFE_QR15_CODE' ) ) {
	define( 'ECOLIFE_QR15_CODE', 'ecolife15' );
}
if ( ! defined( 'ECOLIFE_QR15_OPTION' ) ) {
	define( 'ECOLIFE_QR15_OPTION', 'ecolife_qr15_used_ledger_v1' );
}
if ( ! defined( 'ECOLIFE_QR15_COOKIE' ) ) {
	define( 'ECOLIFE_QR15_COOKIE', 'ecolife_qr_coupon' );
}

/**
 * Categorías válidas de patinetes eléctricos (id 25 = Patinetes Eléctricos, 33 = Movilidad Infantil, 109 = Mascooter).
 */
function ecolife_qr15_scooter_cat_ids() {
	return array( 25, 33, 109 );
}

/**
 * Comprueba si un producto pertenece a la categoría de patinetes eléctricos o a cualquier subcategoría hija.
 */
function ecolife_qr15_is_scooter_product( $product_id ) {
	$product_id = absint( $product_id );
	if ( ! $product_id ) {
		return false;
	}
	$allowed = ecolife_qr15_scooter_cat_ids();
	$terms   = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return false;
	}
	foreach ( $terms as $tid ) {
		$tid = (int) $tid;
		if ( in_array( $tid, $allowed, true ) ) {
			return true;
		}
		foreach ( $allowed as $parent_id ) {
			if ( term_is_ancestor_of( $parent_id, $tid, 'product_cat' ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Comprueba si el carrito actual contiene al menos un patinete eléctrico.
 */
function ecolife_qr15_cart_has_scooter( $cart = null ) {
	if ( ! $cart && function_exists( 'WC' ) && WC()->cart ) {
		$cart = WC()->cart;
	}
	if ( ! $cart ) {
		return false;
	}
	foreach ( $cart->get_cart() as $item ) {
		$pid = ! empty( $item['product_id'] ) ? (int) $item['product_id'] : 0;
		if ( $pid && ecolife_qr15_is_scooter_product( $pid ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Normaliza un email evitando trucos de puntos y +alias en Gmail / Googlemail.
 */
function ecolife_qr15_normalize_email( $email ) {
	$email = strtolower( trim( sanitize_email( (string) $email ) ) );
	if ( '' === $email || false === strpos( $email, '@' ) ) {
		return '';
	}
	list( $local, $domain ) = explode( '@', $email, 2 );
	if ( 'googlemail.com' === $domain ) {
		$domain = 'gmail.com';
	}
	if ( false !== strpos( $local, '+' ) ) {
		$local = substr( $local, 0, strpos( $local, '+' ) );
	}
	if ( 'gmail.com' === $domain ) {
		$local = str_replace( '.', '', $local );
	}
	return $local . '@' . $domain;
}

/**
 * Normaliza un teléfono español/internacional a sus últimos 9 dígitos.
 */
function ecolife_qr15_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( strlen( $digits ) < 9 ) {
		return '';
	}
	return substr( $digits, -9 );
}

/**
 * Normaliza un NIF/DNI/NIE/CIF a mayúsculas alfanuméricas.
 */
function ecolife_qr15_normalize_nif( $nif ) {
	$clean = strtoupper( preg_replace( '/[^A-Za-z0-9]+/', '', (string) $nif ) );
	return strlen( $clean ) >= 7 ? $clean : '';
}

/**
 * Normaliza código postal + dirección (calle y número) para evitar canjes repetidos en el mismo domicilio.
 */
function ecolife_qr15_normalize_address( $postcode, $address_1 ) {
	$pc   = strtoupper( preg_replace( '/[^A-Za-z0-9]+/', '', (string) $postcode ) );
	$addr = strtolower( remove_accents( (string) $address_1 ) );
	$addr = preg_replace( '/\b(calle|c|av|avda|avenida|plaza|pl|paseo|ps|carrer|cr)\b/', '', $addr );
	$addr = preg_replace( '/[^a-z0-9]+/', '', $addr );
	if ( strlen( $pc ) < 4 || strlen( $addr ) < 5 ) {
		return '';
	}
	return $pc . '|' . $addr;
}

/**
 * Convierte un identificador normalizado en un hash SHA-256 con sal del sitio (RGPD: nunca guarda PII en claro).
 */
function ecolife_qr15_hash( $kind, $normalized_value ) {
	if ( '' === $normalized_value ) {
		return '';
	}
	$salt = defined( 'AUTH_SALT' ) ? AUTH_SALT : 'ecolife-qr15-salt';
	return hash( 'sha256', $kind . ':' . $normalized_value . ':' . $salt );
}

/**
 * Extrae las huellas SHA-256 de un array de datos de comprador.
 */
function ecolife_qr15_collect_hashes( array $data ) {
	$hashes = array();

	if ( ! empty( $data['user_id'] ) && (int) $data['user_id'] > 0 ) {
		$hashes[] = ecolife_qr15_hash( 'uid', (string) (int) $data['user_id'] );
	}
	if ( ! empty( $data['email'] ) ) {
		$norm = ecolife_qr15_normalize_email( $data['email'] );
		if ( '' !== $norm ) {
			$hashes[] = ecolife_qr15_hash( 'email', $norm );
		}
	}
	foreach ( array( 'phone', 'shipping_phone' ) as $pk ) {
		if ( ! empty( $data[ $pk ] ) ) {
			$norm = ecolife_qr15_normalize_phone( $data[ $pk ] );
			if ( '' !== $norm ) {
				$hashes[] = ecolife_qr15_hash( 'phone', $norm );
			}
		}
	}
	if ( ! empty( $data['nif'] ) ) {
		$norm = ecolife_qr15_normalize_nif( $data['nif'] );
		if ( '' !== $norm ) {
			$hashes[] = ecolife_qr15_hash( 'nif', $norm );
		}
	}
	if ( ! empty( $data['postcode'] ) && ! empty( $data['address_1'] ) ) {
		$norm = ecolife_qr15_normalize_address( $data['postcode'], $data['address_1'] );
		if ( '' !== $norm ) {
			$hashes[] = ecolife_qr15_hash( 'addr', $norm );
		}
	}
	if ( ! empty( $data['shipping_postcode'] ) && ! empty( $data['shipping_address_1'] ) ) {
		$norm = ecolife_qr15_normalize_address( $data['shipping_postcode'], $data['shipping_address_1'] );
		if ( '' !== $norm ) {
			$hashes[] = ecolife_qr15_hash( 'addr', $norm );
		}
	}

	return array_values( array_unique( array_filter( $hashes ) ) );
}

/**
 * Extrae las huellas SHA-256 desde un pedido WC_Order.
 */
function ecolife_qr15_order_hashes( $order ) {
	if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
		return array();
	}
	$nif = '';
	foreach ( array( '_billing_nif', 'billing_nif', '_billing_vat', 'billing_vat', '_billing_dni', 'billing_dni' ) as $mk ) {
		$val = $order->get_meta( $mk, true );
		if ( ! empty( $val ) ) {
			$nif = (string) $val;
			break;
		}
	}
	return ecolife_qr15_collect_hashes(
		array(
			'user_id'            => $order->get_user_id(),
			'email'              => $order->get_billing_email(),
			'phone'              => $order->get_billing_phone(),
			'shipping_phone'     => method_exists( $order, 'get_shipping_phone' ) ? $order->get_shipping_phone() : '',
			'nif'                => $nif,
			'postcode'           => $order->get_billing_postcode(),
			'address_1'          => $order->get_billing_address_1(),
			'shipping_postcode'  => $order->get_shipping_postcode(),
			'shipping_address_1' => $order->get_shipping_address_1(),
		)
	);
}

/**
 * Comprueba si alguna huella ya fue utilizada en otro pedido real (no cancelado/fallido).
 */
function ecolife_qr15_is_already_used( array $hashes, $exclude_order_id = 0 ) {
	if ( empty( $hashes ) ) {
		return false;
	}
	$ledger = get_option( ECOLIFE_QR15_OPTION, array() );
	if ( ! is_array( $ledger ) || empty( $ledger ) ) {
		return false;
	}
	foreach ( $hashes as $h ) {
		if ( isset( $ledger[ $h ] ) ) {
			$existing_oid = (int) $ledger[ $h ];
			if ( $exclude_order_id && $existing_oid === (int) $exclude_order_id ) {
				continue;
			}
			// Doble comprobación: si ese pedido se canceló/falló/borró, liberamos la entrada.
			$existing_order = function_exists( 'wc_get_order' ) ? wc_get_order( $existing_oid ) : false;
			if ( ! $existing_order || in_array( $existing_order->get_status(), array( 'cancelled', 'failed', 'refunded', 'trash' ), true ) ) {
				continue;
			}
			return true;
		}
	}
	return false;
}

/**
 * Registra el uso del cupón para un pedido válido.
 */
function ecolife_qr15_record_order_usage( $order_id ) {
	$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
	if ( ! $order ) {
		return;
	}
	$codes = array_map( 'strtolower', $order->get_coupon_codes() );
	if ( ! in_array( ECOLIFE_QR15_CODE, $codes, true ) ) {
		return;
	}
	$hashes = ecolife_qr15_order_hashes( $order );
	if ( empty( $hashes ) ) {
		return;
	}
	$ledger = get_option( ECOLIFE_QR15_OPTION, array() );
	if ( ! is_array( $ledger ) ) {
		$ledger = array();
	}
	foreach ( $hashes as $h ) {
		$ledger[ $h ] = (int) $order_id;
	}
	update_option( ECOLIFE_QR15_OPTION, $ledger, false );
}

/**
 * Libera las huellas si el pedido se cancela, falla o se reembolsa.
 */
function ecolife_qr15_release_order_usage( $order_id ) {
	$ledger = get_option( ECOLIFE_QR15_OPTION, array() );
	if ( ! is_array( $ledger ) || empty( $ledger ) ) {
		return;
	}
	$changed = false;
	foreach ( $ledger as $h => $oid ) {
		if ( (int) $oid === (int) $order_id ) {
			unset( $ledger[ $h ] );
			$changed = true;
		}
	}
	if ( $changed ) {
		update_option( ECOLIFE_QR15_OPTION, $ledger, false );
	}
}

add_action( 'woocommerce_order_status_processing', 'ecolife_qr15_record_order_usage', 20 );
add_action( 'woocommerce_order_status_completed', 'ecolife_qr15_record_order_usage', 20 );
add_action( 'woocommerce_order_status_on-hold', 'ecolife_qr15_record_order_usage', 20 );
add_action( 'woocommerce_order_status_cancelled', 'ecolife_qr15_release_order_usage', 20 );
add_action( 'woocommerce_order_status_failed', 'ecolife_qr15_release_order_usage', 20 );
add_action( 'woocommerce_order_status_refunded', 'ecolife_qr15_release_order_usage', 20 );

/** Limpia la cookie del QR al completar un pedido para no reintentar aplicarlo en compras futuras. */
add_action( 'woocommerce_thankyou', function( $order_id ) {
	if ( ! headers_sent() ) {
		setcookie( ECOLIFE_QR15_COOKIE, '', time() - 3600, '/' );
	}
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'ecolife_qr_coupon', null );
	}
}, 20 );

/**
 * 1) Validación estricta del cupón ECOLIFE15 al aplicarlo (solo patinetes + no acumulable + anti-abuso).
 */
add_filter( 'woocommerce_coupon_is_valid', function( $valid, $coupon, $discounts ) {
	if ( ! $valid || ! $coupon || ! is_a( $coupon, 'WC_Coupon' ) ) {
		return $valid;
	}
	$code = strtolower( $coupon->get_code() );

	// Impide acumular cualquier otro cupón cuando ECOLIFE15 ya está en el carrito.
	if ( ECOLIFE_QR15_CODE !== $code && function_exists( 'WC' ) && WC()->cart ) {
		$applied = array_map( 'strtolower', WC()->cart->get_applied_coupons() );
		if ( in_array( ECOLIFE_QR15_CODE, $applied, true ) ) {
			throw new Exception( 'El cupón ECOLIFE15 de 15 € no es acumulable con otros cupones de descuento.' );
		}
		return $valid;
	}

	if ( ECOLIFE_QR15_CODE !== $code ) {
		return $valid;
	}

	// Regla A: Solo válido si hay al menos un patinete eléctrico en el carrito.
	if ( ! ecolife_qr15_cart_has_scooter() ) {
		throw new Exception( 'El cupón ECOLIFE15 de 15 € solo es válido al comprar un patinete eléctrico.' );
	}

	// Regla B: No acumulable si ya existe otro cupón aplicado.
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$applied = array_map( 'strtolower', WC()->cart->get_applied_coupons() );
		$others  = array_diff( $applied, array( ECOLIFE_QR15_CODE ) );
		if ( ! empty( $others ) ) {
			throw new Exception( 'El cupón ECOLIFE15 de 15 € no se puede acumular con otros cupones.' );
		}
	}

	// Regla C: Bloqueo inmediato para usuarios logueados o datos conocidos en sesión WooCommerce.
	$check_data = array( 'user_id' => get_current_user_id() );
	if ( function_exists( 'WC' ) && WC()->customer ) {
		$c                                = WC()->customer;
		$check_data['email']              = $c->get_billing_email();
		$check_data['phone']              = $c->get_billing_phone();
		$check_data['postcode']           = $c->get_billing_postcode();
		$check_data['address_1']          = $c->get_billing_address_1();
		$check_data['shipping_postcode']  = $c->get_shipping_postcode();
		$check_data['shipping_address_1'] = $c->get_shipping_address_1();
	}
	if ( get_current_user_id() ) {
		$u = wp_get_current_user();
		if ( $u && ! empty( $u->user_email ) && empty( $check_data['email'] ) ) {
			$check_data['email'] = $u->user_email;
		}
		foreach ( array( '_billing_nif', 'billing_nif', '_billing_vat', 'billing_vat' ) as $mk ) {
			$val = get_user_meta( get_current_user_id(), $mk, true );
			if ( ! empty( $val ) ) {
				$check_data['nif'] = (string) $val;
				break;
			}
		}
	}

	$hashes = ecolife_qr15_collect_hashes( $check_data );
	if ( ecolife_qr15_is_already_used( $hashes ) ) {
		throw new Exception( 'Este cupón de 15 € es de un solo uso por persona y ya ha sido canjeado anteriormente.' );
	}

	return $valid;
}, 20, 3 );

/**
 * 2) Validación reforzada en el Checkout (bloquea invitados que cambien de email pero repitan teléfono, DNI o dirección).
 */
add_action( 'woocommerce_after_checkout_validation', function( $data, $errors ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$applied = array_map( 'strtolower', WC()->cart->get_applied_coupons() );
	if ( ! in_array( ECOLIFE_QR15_CODE, $applied, true ) ) {
		return;
	}

	if ( ! ecolife_qr15_cart_has_scooter() ) {
		WC()->cart->remove_coupon( ECOLIFE_QR15_CODE );
		$errors->add( 'ecolife_qr15_scooter', 'El cupón ECOLIFE15 de 15 € solo es válido al comprar un patinete eléctrico.' );
		return;
	}

	$nif = '';
	foreach ( array( 'billing_nif', '_billing_nif', 'billing_vat', '_billing_vat', 'billing_dni', 'nif', 'dni' ) as $k ) {
		if ( ! empty( $data[ $k ] ) ) {
			$nif = (string) $data[ $k ];
			break;
		}
		if ( ! empty( $_POST[ $k ] ) ) {
			$nif = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
			break;
		}
	}

	$hashes = ecolife_qr15_collect_hashes(
		array(
			'user_id'            => get_current_user_id(),
			'email'              => isset( $data['billing_email'] ) ? $data['billing_email'] : '',
			'phone'              => isset( $data['billing_phone'] ) ? $data['billing_phone'] : '',
			'shipping_phone'     => isset( $data['shipping_phone'] ) ? $data['shipping_phone'] : '',
			'nif'                => $nif,
			'postcode'           => isset( $data['billing_postcode'] ) ? $data['billing_postcode'] : '',
			'address_1'          => isset( $data['billing_address_1'] ) ? $data['billing_address_1'] : '',
			'shipping_postcode'  => isset( $data['shipping_postcode'] ) ? $data['shipping_postcode'] : '',
			'shipping_address_1' => isset( $data['shipping_address_1'] ) ? $data['shipping_address_1'] : '',
		)
	);

	if ( ecolife_qr15_is_already_used( $hashes ) ) {
		WC()->cart->remove_coupon( ECOLIFE_QR15_CODE );
		$errors->add(
			'ecolife_qr15_used',
			'Este cupón de 15 € es de un solo uso por persona y ya ha sido canjeado anteriormente. Se ha retirado del carrito.'
		);
	}
}, 20, 2 );

/**
 * 3) Auto-aplicación del cupón desde cookie/sesión del QR (compatible con caché de página LiteSpeed).
 */
function ecolife_qr15_maybe_auto_apply() {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}

	$pending = '';
	if ( ! empty( $_COOKIE[ ECOLIFE_QR15_COOKIE ] ) ) {
		$pending = strtolower( sanitize_text_field( wp_unslash( $_COOKIE[ ECOLIFE_QR15_COOKIE ] ) ) );
	} elseif ( WC()->session && WC()->session->get( 'ecolife_qr_coupon' ) ) {
		$pending = strtolower( (string) WC()->session->get( 'ecolife_qr_coupon' ) );
	}

	if ( ECOLIFE_QR15_CODE !== $pending ) {
		return;
	}

	$applied = array_map( 'strtolower', WC()->cart->get_applied_coupons() );
	if ( in_array( ECOLIFE_QR15_CODE, $applied, true ) ) {
		return;
	}
	if ( ! empty( $applied ) ) {
		// Ya hay otro cupón activo; no acumulamos ni forzamos error silencioso.
		return;
	}
	if ( ! ecolife_qr15_cart_has_scooter() ) {
		// Esperamos a que el cliente añada un patinete eléctrico al carrito.
		return;
	}

	WC()->cart->apply_coupon( ECOLIFE_QR15_CODE );
}

add_action( 'woocommerce_add_to_cart', 'ecolife_qr15_maybe_auto_apply', 30 );
add_action( 'woocommerce_before_cart', 'ecolife_qr15_maybe_auto_apply', 10 );
add_action( 'woocommerce_before_checkout_form', 'ecolife_qr15_maybe_auto_apply', 10 );
add_action( 'woocommerce_check_cart_items', 'ecolife_qr15_maybe_auto_apply', 10 );

/**
 * Si el cliente quita el patinete eléctrico del carrito y deja solo accesorios, retira ECOLIFE15 automáticamente.
 */
add_action( 'woocommerce_cart_item_removed', function() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$applied = array_map( 'strtolower', WC()->cart->get_applied_coupons() );
	if ( in_array( ECOLIFE_QR15_CODE, $applied, true ) && ! ecolife_qr15_cart_has_scooter() ) {
		WC()->cart->remove_coupon( ECOLIFE_QR15_CODE );
		wc_add_notice( 'Se ha retirado el cupón ECOLIFE15 porque solo es válido con un patinete eléctrico en el carrito.', 'notice' );
	}
}, 20 );

/**
 * 4) Captura client-side de ?cupon=ECOLIFE15 (funciona incluso cuando LiteSpeed sirve HTML en caché)
 *    + barra de confirmación elegante con botón directo a Patinetes Eléctricos.
 */
add_action( 'wp_footer', function() {
	if ( is_admin() ) {
		return;
	}
	$scooters_url = esc_url( home_url( '/categoria-producto/patinetes-electricos/' ) );
	?>
<style id="ecolife-qr15-toast-css">
#ecolife-qr15-toast{position:fixed;left:50%;top:124px;transform:translateX(-50%);z-index:999999;max-width:580px;width:calc(100% - 28px);background:linear-gradient(135deg,#0B1221 0%,#15221A 100%);color:#F8FAFC;border:1.5px solid #CEFF00;border-radius:14px;padding:14px 16px;box-shadow:0 16px 40px rgba(0,0,0,.48);font-family:'Montserrat',sans-serif;display:flex;align-items:center;justify-content:space-between;gap:14px;animation:ecoQrIn .35s ease}
@keyframes ecoQrIn{from{opacity:0;transform:translate(-50%,-14px)}to{opacity:1;transform:translate(-50%,0)}}
.eco-qr15-badge{display:inline-block;background:#CEFF00;color:#0B1221;font-weight:800;font-size:10px;letter-spacing:.06em;padding:3px 8px;border-radius:999px;text-transform:uppercase;margin-bottom:5px}
.eco-qr15-txt{font-size:12.5px;line-height:1.4;color:#E2E8F0}
.eco-qr15-txt strong{color:#CEFF00}
.eco-qr15-actions{display:flex;align-items:center;gap:8px;flex:0 0 auto}
.eco-qr15-btn{background:#CEFF00;color:#0B1221!important;text-decoration:none!important;font-weight:800;font-size:11px;padding:9px 13px;border-radius:9px;white-space:nowrap;text-transform:uppercase;letter-spacing:.04em}
.eco-qr15-close{background:transparent;border:none;color:#94A3B8;font-size:18px;line-height:1;cursor:pointer;padding:4px 6px}
@media(max-width:600px){#ecolife-qr15-toast{flex-direction:column;align-items:stretch;top:94px;gap:10px}.eco-qr15-actions{justify-content:space-between}}
</style>
<script id="ecolife-qr15-client">
(function(){
  try{
    var params = new URLSearchParams(window.location.search);
    var raw = (params.get('cupon') || params.get('coupon') || '').trim().toLowerCase();
    if(raw !== 'ecolife15') return;

    document.cookie = 'ecolife_qr_coupon=ecolife15; path=/; max-age=604800; SameSite=Lax';
    params.delete('cupon');
    params.delete('coupon');
    var cleanUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
    if(window.history && window.history.replaceState){
      window.history.replaceState({}, document.title, cleanUrl);
    }

    var toast = document.createElement('div');
    toast.id = 'ecolife-qr15-toast';
    toast.innerHTML =
      '<div>' +
        '<span class="eco-qr15-badge">Cupón QR Activado · ECOLIFE15</span>' +
        '<div class="eco-qr15-txt">Tienes <strong>15 € de descuento</strong> listos. Añade tu patinete eléctrico al carrito y se aplicará automáticamente (1 uso por persona, no acumulable).</div>' +
      '</div>' +
      '<div class="eco-qr15-actions">' +
        '<a class="eco-qr15-btn" href="<?php echo $scooters_url; ?>">Ver patinetes →</a>' +
        '<button type="button" class="eco-qr15-close" aria-label="Cerrar">×</button>' +
      '</div>';
    toast.querySelector('.eco-qr15-close').addEventListener('click', function(){ toast.remove(); });
    document.body.appendChild(toast);
  }catch(e){}
})();
</script>
	<?php
}, 95 );
