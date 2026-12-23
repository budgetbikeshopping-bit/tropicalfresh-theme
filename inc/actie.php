<?php
/**
 * Voorraadactie dec 2026: 5 flesjes (2 Creamy Vanilla + 3 Juicy Green Apple) voor de prijs van 3.
 *
 * Opdracht eigenaar 11 dec ("met een goede actie van die voorraad wegkomen", samenstelling "2 vanille en
 * 3 appel"). De gewone prijzen (regel TF-P01: los 12,45, set 19,90, NL gratis verzonden) blijven gelijk:
 * de actie is een apart, verborgen product (slug actiepakket-5-flesjes) dat alleen via /actie/ te koop is.
 *
 * Aan of uit: optie sim_actie_aan (1 of 0). Einddatum: optie sim_actie_einde (NL-tijd, 'Y-m-d H:i:s').
 * Na de einddatum stopt alles vanzelf: /actie/ verwijst naar de 2+1 set en het pakket is niet meer te koop.
 * Proef: /actie/?proef=<sleutel uit sim_actie_proefsleutel()> zet een cookie, zodat wij kunnen testen
 * terwijl de actie voor bezoekers nog uit staat.
 */

defined( 'ABSPATH' ) || exit;

const SIM_ACTIE_SLUG    = 'actiepakket-5-flesjes';
const SIM_ACTIE_FLESJES = 5;

/** Id van het actieproduct, 0 als het er niet is. */
function sim_actie_id() {
	static $id = 0; // 0 niet onthouden: het product kan in hetzelfde verzoek nog komen
	if ( ! $id ) {
		$p  = get_page_by_path( SIM_ACTIE_SLUG, OBJECT, 'product' );
		$id = $p ? (int) $p->ID : 0;
	}
	return $id;
}

/** Voor lijsten (llms.txt, 404, feeds): het actieproduct hoort daar niet in. */
function sim_actie_uitsluiten() {
	return sim_actie_id() ? array( sim_actie_id() ) : array();
}

function sim_actie_einde() {
	$e = (string) get_option( 'sim_actie_einde', '2026-12-20 23:59:59' );
	try {
		return new DateTimeImmutable( $e, new DateTimeZone( 'Europe/Amsterdam' ) );
	} catch ( Exception $x ) {
		return new DateTimeImmutable( '2026-12-20 23:59:59', new DateTimeZone( 'Europe/Amsterdam' ) );
	}
}

/** 'zondag 20 december' */
function sim_actie_einde_tekst() {
	return wp_date( 'l j F', sim_actie_einde()->getTimestamp(), new DateTimeZone( 'Europe/Amsterdam' ) );
}

function sim_actie_proefsleutel() {
	return substr( hash_hmac( 'sha256', 'sim-actie-proef', wp_salt( 'auth' ) ), 0, 20 );
}

function sim_actie_is_proef() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
	$k = isset( $_GET['proef'] ) ? sanitize_key( wp_unslash( $_GET['proef'] ) ) : ( isset( $_COOKIE['sim_actie_proef'] ) ? sanitize_key( wp_unslash( $_COOKIE['sim_actie_proef'] ) ) : '' );
	return '' !== $k && hash_equals( sim_actie_proefsleutel(), $k );
}

/** Loopt de actie (of kijkt er iemand met de proefsleutel), en zijn beide geuren leverbaar? */
function sim_actie_open() {
	if ( ! sim_actie_id() || new DateTimeImmutable( 'now' ) > sim_actie_einde() ) {
		return false;
	}
	if ( ! get_option( 'sim_actie_aan' ) && ! sim_actie_is_proef() ) {
		return false;
	}
	return function_exists( 'sim_promo_active' ) && sim_promo_active();
}

function sim_actie_prijs() {
	$p = sim_actie_id() ? wc_get_product( sim_actie_id() ) : null;
	return $p ? (float) wc_get_price_to_display( $p ) : 0.0;
}

/** '€ 19,90' als platte tekst met een vaste spatie. */
function sim_actie_bedrag( $bedrag ) {
	return "\u{20AC}\u{00A0}" . number_format( (float) $bedrag, 2, ',', '.' );
}

/** Waarschuwing van het etiket (vlamsymbool, H225 met de bijbehorende P-zinnen in de officiele vertaling). */
function sim_actie_waarschuwing() {
	return 'Gevaar. Licht ontvlambare vloeistof en damp. Buiten het bereik van kinderen houden. Verwijderd houden van warmte, hete oppervlakken, vonken, open vuur en andere ontstekingsbronnen. Niet roken.';
}

/** 'open', 'voorbij' (liep en is afgelopen) of 'dicht' (nog niet begonnen of uitgezet). */
function sim_actie_fase() {
	if ( sim_actie_open() ) {
		return 'open';
	}
	$was_aan = sim_actie_id() && ( get_option( 'sim_actie_aan' ) || sim_actie_is_proef() );
	return $was_aan && new DateTimeImmutable( 'now' ) > sim_actie_einde() ? 'voorbij' : 'dicht';
}

/**
 * Een kortingscode gaat niet samen met een aanbieding. Staat er al een code in de winkelwagen, dan halen we
 * hem eraf; anders weigert WooCommerce de hele afrekenpagina ('problemen met de artikelen in je winkelwagen').
 */
function sim_codes_eraf() {
	if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->get_applied_coupons() ) {
		WC()->cart->remove_coupons();
		WC()->cart->calculate_totals();
		wc_clear_notices();
		wc_add_notice( 'Je kortingscode is vervallen: die gaat niet samen met deze aanbieding.', 'notice' );
	}
}

/** Zit het actiepakket in de winkelwagen? */
function sim_actie_in_wagen() {
	if ( ! sim_actie_id() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['product_id'] === sim_actie_id() ) {
			return true;
		}
	}
	return false;
}

/* ---------- alleen te koop zolang de actie loopt ---------- */

add_filter( 'woocommerce_is_purchasable', function ( $ok, $product ) {
	return ( $product instanceof WC_Product && sim_actie_id() && (int) $product->get_id() === sim_actie_id() ) ? ( $ok && sim_actie_open() ) : $ok;
}, 20, 2 );

/** Kortingscodes gaan niet samen met de actie (zelfde afspraak als bij de 2+1 set). */
add_filter( 'woocommerce_coupon_is_valid', function ( $valid, $coupon, $discounts = null ) {
	if ( $valid && ( ! $discounts instanceof WC_Discounts || $discounts->get_object() instanceof WC_Cart ) && sim_actie_in_wagen() ) {
		throw new Exception( 'Kortingscodes zijn niet te combineren met het actiepakket.', 100 );
	}
	return $valid;
}, 21, 3 );

/* ---------- pagina en bestelknop ---------- */

add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$bestellen = isset( $_GET['sim_actie'] );
	$op_pagina = is_page( 'actie' );
	$op_product = sim_actie_id() && is_singular( 'product' ) && (int) get_queried_object_id() === sim_actie_id();
	if ( ! $bestellen && ! $op_pagina && ! $op_product ) {
		return;
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'voorraadactie: aan, uit en einddatum altijd actueel' );
	if ( isset( $_GET['proef'] ) && sim_actie_is_proef() && ! headers_sent() ) {
		setcookie( 'sim_actie_proef', sim_actie_proefsleutel(), time() + DAY_IN_SECONDS, '/', '', true, true );
	}
	if ( $op_pagina && ! $bestellen && 'voorbij' === sim_actie_fase() ) {
		return; // page-actie.php zegt dan dat de actie is afgelopen
	}
	if ( ! sim_actie_open() ) {
		// Niet cachen door browsers: 302, want de actie kan later weer aan.
		wp_safe_redirect( sim_duo_url(), 302 );
		exit;
	}
	if ( $op_product && ! $bestellen ) {
		wp_safe_redirect( home_url( '/actie/' ), 302 );
		exit;
	}
	if ( ! $bestellen ) {
		return;
	}
	// phpcs:enable
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_safe_redirect( home_url( '/actie/' ) );
		exit;
	}
	// Nog eens tikken of terug en opnieuw tikken zet er geen tweede pakket bij; aantal wijzigen kan in de winkelwagen.
	if ( sim_actie_in_wagen() || WC()->cart->add_to_cart( sim_actie_id(), 1 ) ) {
		$bezorging = 'NL' === sim_klant_land()
			? 'Gratis verzonden in Nederland.'
			: 'Verzending naar België: ' . sim_actie_bedrag( SIM_VERZENDKOSTEN_BE ) . '.';
		sim_codes_eraf();
		wc_add_notice(
			1 === (int) WC()->cart->get_cart_contents_count()
				? sprintf( 'Je actiepakket staat klaar: %d flesjes van 60 ml voor %s. %s', SIM_ACTIE_FLESJES, sim_actie_bedrag( sim_actie_prijs() ), $bezorging )
				: 'Je actiepakket zit in je bestelling. Controleer hieronder je aantallen. ' . $bezorging,
			'success'
		);
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
	wp_safe_redirect( home_url( '/actie/' ) );
	exit;
}, 9 );

/**
 * Staan de actiepagina en het actieproduct op concept (sinds 22 dec 2026), dan geven hun adressen een 404.
 * De links in de actiemails blijven werken: ze gaan door naar de 2+1 set. 302, want de actie kan later terugkomen.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$pad = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 'actie' !== $pad && 'product/' . SIM_ACTIE_SLUG !== $pad ) {
		return;
	}
	$utm = array();
	foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 0 === strpos( (string) $k, 'utm_' ) && is_string( $v ) ) {
			$utm[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) );
		}
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'voorraadactie op concept: doorverwijzing naar de set' );
	wp_safe_redirect( $utm ? add_query_arg( array_map( 'rawurlencode', $utm ), sim_duo_url() ) : sim_duo_url(), 302 );
	exit;
}, 8 );

/** Niet vindbaar via de zoekfunctie van de site. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && '' !== (string) $q->get( 's' ) ) {
		$pg = get_page_by_path( 'actie' );
		$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), sim_actie_uitsluiten(), $pg ? array( (int) $pg->ID ) : array() ) );
	}
} );

/** De actiepagina niet in Google: hij is tijdelijk en alleen voor wie de mail krijgt. */
add_filter( 'rank_math/frontend/robots', function ( $robots ) {
	if ( is_page( 'actie' ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
} );
add_filter( 'rank_math/sitemap/entry', function ( $url, $type, $object ) {
	return ( 'post' === $type && is_object( $object ) && isset( $object->ID ) && ( (int) $object->ID === sim_actie_id() || 'actie' === get_post_field( 'post_name', $object->ID ) ) ) ? false : $url;
}, 10, 3 );
