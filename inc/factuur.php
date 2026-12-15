<?php
/**
 * Factuur als PDF, automatisch bij elke betaalde bestelling (opdracht eigenaar 15 dec 2026: "factuur maken
 * voor die laatste bestelling ... automatisch instellen vanaf nu ook naar email sturen zodat we die kunnen printen").
 *
 * Hoe het werkt:
 * - Komt er een betaalde bestelling binnen, dan krijgt die een factuurnummer (TF-<jaar>-<volgnummer>, zonder
 *   gaten) en zit de PDF als bijlage bij onze eigen mail 'nieuwe bestelling'.
 * - Lukt dat niet, of komt de betaling pas later, dan stuurt een vangnet na tien minuten een losse mail met de
 *   factuur naar dezelfde adressen. Een fout hier houdt nooit een bestelling of mail tegen.
 * - De klant krijgt de factuur NIET; dat pas na een ja van de eigenaar.
 * - In wp-admin staat bij elke betaalde bestelling een knop om de factuur te openen en te printen.
 *
 * De PDF's staan buiten de webmap (~/tf-facturen/<jaar>/) en blijven zoals ze gemaakt zijn (fiscale
 * bewaarplicht 7 jaar). Is een bestand weg, dan wordt het opnieuw gemaakt met hetzelfde nummer en dezelfde datum.
 *
 * Btw: alle prijzen in de winkel zijn incl. 21% btw. De factuur rekent de btw uit het betaalde bedrag terug,
 * ook voor Belgie: WooCommerce heeft daar geen tarief voor en boekt 0, maar er zit wel 21% in de prijs.
 */

defined( 'ABSPATH' ) || exit;

const SIM_FACTUUR_BTW   = 21;
const SIM_FACTUUR_VANAF = 2003; // oudere bestellingen krijgen alleen een factuur via de knop in wp-admin

function sim_factuur_tijd( $datum = null ) {
	$zone = new DateTimeZone( 'Europe/Amsterdam' );
	return $datum instanceof DateTimeInterface ? ( new DateTimeImmutable( '@' . $datum->getTimestamp() ) )->setTimezone( $zone ) : new DateTimeImmutable( 'now', $zone );
}

function sim_factuur_bedrag( $bedrag ) {
	$bedrag = round( (float) $bedrag, 2 );
	return ( $bedrag < 0 ? "-\u{00A0}" : '' ) . "\u{20AC}\u{00A0}" . number_format( abs( $bedrag ), 2, ',', '.' );
}

function sim_factuur_platte_tekst( $tekst ) {
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $tekst ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

/* ---------- nummer en bestand ---------- */

/** Factuurnummer uit de database (niet uit een cache), of '' als er nog geen is. */
function sim_factuur_nr( WC_Order $order ) {
	global $wpdb;
	$nr = (string) $order->get_meta( '_sim_factuur_nr' );
	if ( '' === $nr && 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ) ) {
		$nr = (string) $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->prefix}wc_orders_meta WHERE order_id = %d AND meta_key = '_sim_factuur_nr' ORDER BY id LIMIT 1", $order->get_id() ) ); // phpcs:ignore WordPress.DB
	}
	return $nr;
}

/** Geef de bestelling een nummer als hij dat nog niet heeft. Een slot voorkomt dubbele nummers en gaten. */
function sim_factuur_nummer( WC_Order $order ) {
	global $wpdb;
	$nr = sim_factuur_nr( $order );
	if ( '' !== $nr ) {
		return $nr;
	}
	$slot = 'sim_factuur_' . substr( md5( DB_NAME . $wpdb->prefix ), 0, 12 );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $slot ) ) ) { // phpcs:ignore WordPress.DB
		throw new RuntimeException( 'Factuurnummer is bezet, probeer het zo opnieuw.' );
	}
	try {
		$nr = sim_factuur_nr( $order ); // een ander verzoek kan net voor zijn gegaan
		if ( '' === $nr ) {
			$jaar  = sim_factuur_tijd()->format( 'Y' );
			$optie = 'sim_factuur_teller_' . $jaar;
			$stand = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $optie ) ); // phpcs:ignore WordPress.DB
			$nr    = sprintf( 'TF-%s-%04d', $jaar, $stand );
			if ( false === $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off') ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)", $optie, (string) $stand ) ) ) { // phpcs:ignore WordPress.DB
				throw new RuntimeException( 'Factuurteller kon niet worden bijgewerkt.' );
			}
			wp_cache_delete( $optie, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			$order->update_meta_data( '_sim_factuur_nr', $nr );
			$order->update_meta_data( '_sim_factuur_datum', sim_factuur_tijd()->format( 'Y-m-d' ) );
			$order->save_meta_data();
			$order->add_order_note( 'Factuur ' . $nr . ' gemaakt.' );
		}
	} finally {
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $slot ) ); // phpcs:ignore WordPress.DB
	}
	return $nr;
}

function sim_factuur_map() {
	return dirname( untrailingslashit( ABSPATH ) ) . '/tf-facturen';
}

/** Maak de factuur (of pak de bestaande) en geef het pad van de PDF. Alleen voor betaalde bestellingen. */
function sim_factuur_bestand( WC_Order $order ) {
	if ( ! $order->is_paid() && '' === sim_factuur_nr( $order ) ) {
		throw new RuntimeException( 'Deze bestelling is nog niet betaald.' );
	}
	$nr  = sim_factuur_nummer( $order );
	$map = sim_factuur_map() . '/' . substr( $nr, 3, 4 );
	$pad = $map . '/Factuur-' . $nr . '-bestelling-' . $order->get_order_number() . '.pdf';
	if ( is_readable( $pad ) && filesize( $pad ) > 1000 ) {
		return $pad;
	}
	if ( ! is_dir( $map ) && ! mkdir( $map, 0700, true ) && ! is_dir( $map ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		throw new RuntimeException( 'De map voor facturen kon niet gemaakt worden.' );
	}
	$vers = wc_get_order( $order->get_id() );
	$pdf  = sim_factuur_pdf( sim_factuur_gegevens( $vers ? $vers : $order, $nr ) );
	$tmp  = $pad . '.' . wp_generate_password( 6, false ) . '.tmp';
	if ( strlen( $pdf ) !== file_put_contents( $tmp, $pdf ) || ! rename( $tmp, $pad ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		throw new RuntimeException( 'De factuur kon niet worden opgeslagen.' );
	}
	chmod( $pad, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $pad;
}

/* ---------- inhoud ---------- */

/** Adres als losse regels; het land alleen als het niet Nederland is. */
function sim_factuur_adres( array $a ) {
	$landen = WC()->countries ? WC()->countries->get_countries() : array();
	$land   = (string) ( $a['country'] ?? '' );
	$regels = array(
		$a['company'] ?? '',
		trim( ( $a['first_name'] ?? '' ) . ' ' . ( $a['last_name'] ?? '' ) ),
		$a['address_1'] ?? '',
		$a['address_2'] ?? '',
		trim( ( $a['postcode'] ?? '' ) . '  ' . ( $a['city'] ?? '' ) ),
		'' === $land || 'NL' === $land ? '' : ( $landen[ $land ] ?? $land ),
	);
	return array_values( array_filter( array_map( 'sim_factuur_platte_tekst', $regels ), 'strlen' ) );
}

function sim_factuur_gegevens( WC_Order $order, $nr ) {
	$regels = array();
	foreach ( $order->get_items() as $item ) {
		$aantal   = max( 1, (float) $item->get_quantity() );
		$regels[] = array( $aantal, sim_factuur_platte_tekst( $item->get_name() ), round( (float) $item->get_subtotal() + (float) $item->get_subtotal_tax(), 2 ) );
	}
	foreach ( $order->get_fees() as $fee ) {
		$regels[] = array( 1, sim_factuur_platte_tekst( $fee->get_name() ), round( (float) $fee->get_total() + (float) $fee->get_total_tax(), 2 ) );
	}
	$korting = round( (float) $order->get_discount_total() + (float) $order->get_discount_tax(), 2 );
	if ( $korting > 0 ) {
		$codes    = $order->get_coupon_codes();
		$regels[] = array( 1, 'Korting' . ( $codes ? ' (' . implode( ', ', $codes ) . ')' : '' ), -$korting );
	}
	$verzending = round( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), 2 );
	if ( $order->get_shipping_methods() ) {
		$regels[] = array( 1, 0.0 === (float) $verzending ? 'Verzending (gratis)' : 'Verzending', $verzending );
	}
	$totaal = round( (float) $order->get_total(), 2 );
	$rest   = round( $totaal - array_sum( array_column( $regels, 2 ) ), 2 );
	if ( abs( $rest ) >= 0.01 ) {
		$regels[] = array( 1, 'Afronding', $rest );
	}

	$btw      = round( $totaal * SIM_FACTUUR_BTW / ( 100 + SIM_FACTUUR_BTW ), 2 );
	$factuur  = sim_factuur_adres( $order->get_address( 'billing' ) );
	$bezorg   = $order->get_shipping_address_1() ? sim_factuur_adres( $order->get_address( 'shipping' ) ) : array();
	$maak_tot = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $order->get_meta( '_sim_factuur_datum' ), new DateTimeZone( 'Europe/Amsterdam' ) );

	return array(
		'nr'       => $nr,
		'datum'    => $maak_tot ? $maak_tot : sim_factuur_tijd(),
		'order'    => (string) $order->get_order_number(),
		'besteld'  => $order->get_date_created() ? sim_factuur_tijd( $order->get_date_created() ) : null,
		'betaald'  => $order->get_date_paid() ? sim_factuur_tijd( $order->get_date_paid() ) : null,
		'methode'  => trim( preg_replace( '/\s*(\|.*|\(WooPayments\))$/', '', sim_factuur_platte_tekst( $order->get_payment_method_title() ) ) ),
		'factuur'  => $factuur,
		'bezorg'   => $bezorg && $bezorg !== $factuur ? $bezorg : array(),
		'regels'   => $regels,
		'totaal'   => $totaal,
		'btw'      => $btw,
		'verkoper' => array( 'Tropical Fresh', 'Hogewoerd 71', '2311 HG  Leiden', 'info@tropicalfresh.nl', 'tropicalfresh.nl' ),
		'nummers'  => 'KvK 27371332  ·  Btw NL002422235B29',
	);
}

function sim_factuur_datumtekst( $datum ) {
	$maanden = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );
	return $datum ? $datum->format( 'j' ) . ' ' . $maanden[ (int) $datum->format( 'n' ) ] . ' ' . $datum->format( 'Y' ) : '';
}

/** De factuur zelf: een rustige A4 die ook op een zwart-witprinter goed leesbaar is. */
function sim_factuur_pdf( array $g ) {
	require_once __DIR__ . '/factuur/pdf.php';
	$p  = new Sim_Pdf( 'Factuur ' . $g['nr'] );
	$l  = 56;
	$r  = Sim_Pdf::BREED - 56;
	$gr = 0.42;

	// Logo: dezelfde blokken als assets/img/logo-tf.svg.
	foreach ( array( array( 16, 10, 8, 44 ), array( 8, 10, 34, 7 ), array( 45, 10, 6, 7 ), array( 54, 10, 3, 7 ), array( 24, 30, 18, 6 ), array( 45, 30, 5, 6 ), array( 53, 30, 2, 6 ) ) as $b ) {
		$p->vlak( $l + ( $b[0] - 8 ) * 0.8, 52 + ( $b[1] - 10 ) * 0.8, $b[2] * 0.8, $b[3] * 0.8 );
	}
	$p->tekst( $l + 52, 75, 'Tropical Fresh', 17, 'v' );
	$y = 61;
	foreach ( array_slice( $g['verkoper'], 1 ) as $regel ) {
		$p->tekst( $r, $y, $regel, 9, 'n', 'r', $gr );
		$y += 13;
	}

	$p->tekst( $l, 158, 'Factuur', 26, 'v' );

	// Links het adres, rechts de gegevens van de factuur.
	$y = 192;
	$p->tekst( $l, $y, 'Factuur voor', 8.5, 'n', 'l', $gr );
	$yl = $y + 16;
	foreach ( $g['factuur'] as $i => $regel ) {
		foreach ( $p->regels( $regel, 230, 10.5, 0 === $i ? 'v' : 'n' ) as $deel ) {
			$p->tekst( $l, $yl, $deel, 10.5, 0 === $i ? 'v' : 'n' );
			$yl += 15;
		}
	}
	if ( $g['bezorg'] ) {
		$yl += 9;
		$p->tekst( $l, $yl, 'Bezorgadres', 8.5, 'n', 'l', $gr );
		$yl += 16;
		foreach ( $g['bezorg'] as $regel ) {
			foreach ( $p->regels( $regel, 230, 10.5 ) as $deel ) {
				$p->tekst( $l, $yl, $deel, 10.5 );
				$yl += 15;
			}
		}
	}
	$yr = $y;
	foreach ( array(
		'Factuurnummer'  => $g['nr'],
		'Factuurdatum'   => sim_factuur_datumtekst( $g['datum'] ),
		'Bestelnummer'   => $g['order'],
		'Besteldatum'    => sim_factuur_datumtekst( $g['besteld'] ),
	) as $kop => $waarde ) {
		$p->tekst( 345, $yr, $kop, 9.5, 'n', 'l', $gr );
		$p->tekst( $r, $yr, $waarde, 9.5, 'Factuurnummer' === $kop ? 'v' : 'n', 'r' );
		$yr += 16;
	}

	// Regels.
	$kop = function ( $y ) use ( $p, $l, $r, $gr ) {
		$p->tekst( $l, $y, 'Aantal', 8.5, 'n', 'l', $gr );
		$p->tekst( $l + 48, $y, 'Omschrijving', 8.5, 'n', 'l', $gr );
		$p->tekst( 418, $y, 'Stukprijs excl. btw', 8.5, 'n', 'r', $gr );
		$p->tekst( 462, $y, 'Btw', 8.5, 'n', 'r', $gr );
		$p->tekst( $r, $y, 'Totaal incl. btw', 8.5, 'n', 'r', $gr );
		$p->vlak( $l, $y + 8, $r - $l, 0.9 );
		return $y + 26;
	};
	$y = $kop( max( $yl, $yr ) + 28 );
	foreach ( $g['regels'] as list( $aantal, $naam, $bedrag ) ) {
		$delen = $p->regels( $naam, 240, 10 );
		if ( $y + 14 * count( $delen ) > 770 ) {
			$p->pagina();
			$y = $kop( 70 );
		}
		$p->tekst( $l, $y, rtrim( rtrim( number_format( $aantal, 2, ',', '' ), '0' ), ',' ), 10 );
		$p->tekst( 418, $y, sim_factuur_bedrag( $bedrag / $aantal / ( 1 + SIM_FACTUUR_BTW / 100 ) ), 10, 'n', 'r' );
		$p->tekst( 462, $y, SIM_FACTUUR_BTW . '%', 10, 'n', 'r' );
		$p->tekst( $r, $y, sim_factuur_bedrag( $bedrag ), 10, 'n', 'r' );
		foreach ( $delen as $deel ) {
			$p->tekst( $l + 48, $y, $deel, 10 );
			$y += 14;
		}
		$p->vlak( $l, $y - 4, $r - $l, 0.4, 0.8 );
		$y += 13;
	}

	// Totalen en betaling bij elkaar houden.
	if ( $y > 640 ) {
		$p->pagina();
		$y = 70;
	}
	$y += 8;
	$p->tekst( 345, $y, 'Totaal excl. btw', 10, 'n', 'l', $gr );
	$p->tekst( $r, $y, sim_factuur_bedrag( $g['totaal'] - $g['btw'] ), 10, 'n', 'r' );
	$y += 17;
	$p->tekst( 345, $y, SIM_FACTUUR_BTW . '% btw', 10, 'n', 'l', $gr );
	$p->tekst( $r, $y, sim_factuur_bedrag( $g['btw'] ), 10, 'n', 'r' );
	$y += 10;
	$p->vlak( 345, $y, $r - 345, 0.9 );
	$y += 20;
	$p->tekst( 345, $y, 'Totaal incl. btw', 12, 'v' );
	$p->tekst( $r, $y, sim_factuur_bedrag( $g['totaal'] ), 12, 'v', 'r' );
	if ( $g['betaald'] ) {
		$y += 20;
		$p->tekst( $r, $y, 'Betaald op ' . sim_factuur_datumtekst( $g['betaald'] ) . ( $g['methode'] ? ' met ' . $g['methode'] : '' ), 9.5, 'n', 'r' );
	}

	$p->tekst( $l, $y + 44, 'Bedankt voor je bestelling.', 10.5, 'v' );
	$p->tekst( $l, $y + 60, 'Vragen over deze factuur? Mail naar info@tropicalfresh.nl en noem je bestelnummer.', 9.5, 'n', 'l', $gr );

	$p->vlak( $l, 786, $r - $l, 0.4, 0.8 );
	$p->tekst( $l, 801, 'Tropical Fresh  ·  Hogewoerd 71, 2311 HG Leiden', 8.5, 'n', 'l', $gr );
	$p->tekst( $r, 801, $g['nummers'], 8.5, 'n', 'r', $gr );
	return $p->maak();
}

/* ---------- mail naar onszelf ---------- */

/** Pad van de factuur, of null als het niet lukt; de fout komt in het WooCommerce-log (factuur). */
function sim_factuur_probeer( WC_Order $order ) {
	try {
		return sim_factuur_bestand( $order );
	} catch ( Throwable $e ) {
		wc_get_logger()->error( 'Bestelling ' . $order->get_id() . ': ' . $e->getMessage(), array( 'source' => 'factuur' ) );
		return null;
	}
}

/** Hoort er vanzelf een factuur bij deze bestelling? */
function sim_factuur_automatisch( $order ) {
	return $order instanceof WC_Order && 'shop_order' === $order->get_type() && $order->get_id() >= SIM_FACTUUR_VANAF && $order->is_paid();
}

/** Regel boven de besteltabel in onze eigen mail 'nieuwe bestelling'. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
	if ( ! $sent_to_admin || ! $email instanceof WC_Email || 'new_order' !== $email->id || ! $order instanceof WC_Order || $order->get_id() < SIM_FACTUUR_VANAF ) {
		return;
	}
	if ( ! $order->is_paid() ) {
		$zin = 'Nog niet betaald. De factuur komt vanzelf per mail zodra de betaling binnen is.';
	} elseif ( sim_factuur_probeer( $order ) ) {
		$zin = 'Factuur ' . sim_factuur_nr( $order ) . ' zit als PDF bij deze mail, klaar om te printen.';
	} else {
		$zin = 'Let op: de factuur kon niet gemaakt worden. We proberen het over tien minuten nog een keer.';
	}
	echo $plain_text ? esc_html( $zin ) . "\n\n" : '<p>' . esc_html( $zin ) . '</p>';
}, 5, 4 );

add_filter( 'woocommerce_email_attachments', function ( $bijlagen, $email_id = '', $order = null ) {
	if ( 'new_order' === $email_id && sim_factuur_automatisch( $order ) ) {
		$pad = sim_factuur_probeer( $order );
		if ( $pad ) {
			$bijlagen   = (array) $bijlagen;
			$bijlagen[] = $pad;
		}
	}
	return $bijlagen;
}, 20, 3 );

/** Onthoud dat de factuur gemaild is, anders neemt het vangnet het over. */
add_action( 'woocommerce_email_sent', function ( $gelukt, $email_id = '', $email = null ) {
	if ( $gelukt && 'new_order' === $email_id && $email instanceof WC_Email && sim_factuur_automatisch( $email->object ) && '' !== sim_factuur_nr( $email->object ) ) {
		$email->object->update_meta_data( '_sim_factuur_gemaild', time() );
		$email->object->save_meta_data();
	}
}, 10, 3 );

/** Losse mail met de factuur naar de adressen van 'nieuwe bestelling' (dus naar onszelf, nooit naar de klant). */
function sim_factuur_mail( WC_Order $order ) {
	$pad    = sim_factuur_probeer( $order );
	$mailer = WC()->mailer();
	$soort  = $mailer->get_emails()['WC_Email_New_Order'] ?? null;
	$naar   = $soort ? $soort->get_recipient() : '';
	$naar   = $naar ? $naar : get_option( 'admin_email' );
	$nr     = sim_factuur_nr( $order );
	$tekst  = $pad
		? '<p>De factuur van bestelling ' . esc_html( $order->get_order_number() ) . ' zit als PDF bij deze mail, klaar om te printen.</p>'
		: '<p>De factuur van bestelling ' . esc_html( $order->get_order_number() ) . ' kon niet gemaakt worden. Maak hem met de knop bij de bestelling in de winkel, of vraag Claude om te kijken.</p>';
	$onderwerp = $pad ? 'Factuur ' . $nr . ' bij bestelling ' . $order->get_order_number() : 'Factuur mislukt bij bestelling ' . $order->get_order_number();
	$gelukt    = $mailer->send( $naar, $onderwerp, $mailer->wrap_message( $pad ? 'Factuur ' . $nr : 'Factuur mislukt', $tekst ), "Content-Type: text/html\r\n", $pad ? array( $pad ) : array() );
	if ( $gelukt && $pad ) {
		$order->update_meta_data( '_sim_factuur_gemaild', time() );
		$order->save_meta_data();
	}
	return $gelukt && $pad;
}

add_action( 'woocommerce_order_status_changed', function ( $id, $van = '', $naar = '', $order = null ) {
	if ( sim_factuur_automatisch( $order ) && ! $order->get_meta( '_sim_factuur_gemaild' ) && ! wp_next_scheduled( 'sim_factuur_vangnet', array( (int) $id ) ) ) {
		wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'sim_factuur_vangnet', array( (int) $id ) );
	}
}, 50, 4 );

add_action( 'sim_factuur_vangnet', function ( $id ) {
	$order = wc_get_order( $id );
	if ( sim_factuur_automatisch( $order ) && ! $order->get_meta( '_sim_factuur_gemaild' ) ) {
		sim_factuur_mail( $order );
	}
} );

/* ---------- wp-admin ---------- */

add_action( 'woocommerce_admin_order_data_after_order_details', function ( $order ) {
	if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() || ! $order->get_id() ) {
		return;
	}
	$nr = sim_factuur_nr( $order );
	if ( '' === $nr && ! $order->is_paid() ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=sim_factuur&order=' . $order->get_id() ), 'sim_factuur_' . $order->get_id() );
	echo '<p class="form-field form-field-wide"><a class="button" target="_blank" href="' . esc_url( $url ) . '">' . esc_html( '' === $nr ? 'Factuur maken (PDF)' : 'Factuur ' . $nr . ' openen (PDF)' ) . '</a></p>';
} );

add_action( 'admin_post_sim_factuur', function () {
	$id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	check_admin_referer( 'sim_factuur_' . $id );
	$order = current_user_can( 'edit_shop_orders' ) ? wc_get_order( $id ) : null;
	$pad   = $order instanceof WC_Order ? sim_factuur_probeer( $order ) : null;
	if ( ! $pad ) {
		wp_die( 'De factuur kon niet gemaakt worden. Is de bestelling betaald?', 'Factuur', array( 'back_link' => true ) );
	}
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: inline; filename="' . basename( $pad ) . '"' );
	header( 'Content-Length: ' . filesize( $pad ) );
	readfile( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );

add_filter( 'woocommerce_order_actions', function ( $acties, $order = null ) {
	if ( $order instanceof WC_Order && 'shop_order' === $order->get_type() && $order->is_paid() ) {
		$acties['sim_factuur_mail'] = 'Factuur (PDF) naar de winkel mailen';
	}
	return $acties;
}, 10, 2 );

add_action( 'woocommerce_order_action_sim_factuur_mail', function ( $order ) {
	sim_factuur_mail( $order );
} );
