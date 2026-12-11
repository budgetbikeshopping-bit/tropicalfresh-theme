<?php
/**
 * Mailing voor de voorraadactie (inc/actie.php) naar kopers van 2022. Vervangt sint-mailing.php.
 *
 * Verstuurt alleen als alles waar is: wachtrij gevuld (sim_actie_wachtrij), GO van de eigenaar
 * (sim_actie_go = 1), actie staat aan en loopt nog, en geen noodstop (sim_actie_stop).
 *
 * Geleerd van de Sinterklaas-mail: die stopte op het eerste Microsoft-adres en liet daarna 1.295 adressen
 * liggen. Hier slaan we een adres dat nog moet wachten over en gaan we door met de rest. Microsoft-adressen
 * gaan pas mee als onze eigen DKIM-handtekening werkt (inc/afzender.php).
 *
 * Grenzen (NL-tijd, 08:00-21:00): 12 per kwartier (de host staat 100 per uur toe, ook voor ordermails) en
 * een opbouw per verzenddag. Noodstop vanzelf bij 3 verzendfouten in een portie of te veel onbestelbare
 * adressen. Elk adres gaat uit de wachtrij voordat de mail vertrekt: niemand krijgt hem twee keer.
 */

defined( 'ABSPATH' ) || exit;

const SIM_ACTIE_PORTIE    = 12;
const SIM_ACTIE_OPBOUW    = array( 120, 250, 350 ); // per verzenddag; daarna blijft het de laatste waarde
const SIM_ACTIE_ONDERWERP = 'Ken je ons nog? 5 flesjes voor 19,90';

add_filter( 'cron_schedules', function ( $s ) {
	$s['sim_kwartier'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Elk kwartier' );
	return $s;
} );

add_action( 'init', function () {
	if ( get_option( 'sim_actie_go' ) && ! wp_next_scheduled( 'sim_actie_portie' ) && false !== get_option( 'sim_actie_wachtrij', false ) ) {
		wp_schedule_event( time() + 60, 'sim_kwartier', 'sim_actie_portie' );
	}
} );

function sim_actie_nu() {
	return new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Amsterdam' ) );
}

function sim_actie_log( $regel ) {
	$log   = (array) get_option( 'sim_actie_log', array() );
	$log[] = sim_actie_nu()->format( 'Y-m-d H:i' ) . ' ' . $regel;
	update_option( 'sim_actie_log', array_slice( $log, -300 ), false );
}

function sim_actie_is_microsoft( $adres ) {
	return (bool) preg_match( '/@(hotmail|live|outlook|msn)\./i', (string) $adres );
}

function sim_actie_afmeldlink( $adres ) {
	return home_url( '/?sim_afmelden=' . rawurlencode( base64_encode( $adres ) ) . '&k=' . sim_afmeld_hash( $adres ) );
}

function sim_actie_mail_link( $plek ) {
	return home_url( '/actie/?utm_source=email&utm_medium=email&utm_campaign=voorraad-dec26&utm_content=' . $plek );
}

/** HTML van de mail; prijs, einddatum en waarschuwing komen uit inc/actie.php. */
function sim_actie_mail_html( $afmeld ) {
	$sjabloon = (string) file_get_contents( get_template_directory() . '/assets/mail/actie-dec26.html' );
	return strtr( $sjabloon, array(
		'{{PRIJS}}'        => esc_html( sim_actie_bedrag( sim_actie_prijs() ) ),
		'{{PERFLES}}'      => esc_html( sim_actie_bedrag( sim_actie_prijs() / SIM_ACTIE_FLESJES ) ),
		'{{EINDE}}'        => esc_html( sim_actie_einde_tekst() ),
		'{{WAARSCHUWING}}' => esc_html( substr( sim_actie_waarschuwing(), strlen( 'Gevaar. ' ) ) ), // 'Gevaar.' staat vet in het sjabloon
		'{{LINK}}'         => esc_url( sim_actie_mail_link( 'knop' ) ),
		'{{LINKBEELD}}'    => esc_url( sim_actie_mail_link( 'beeld' ) ),
		'{{BEELD}}'        => esc_url( get_template_directory_uri() . '/assets/img/actie-5-flesjes.jpg?v=1' ),
		'{{AFMELD}}'       => esc_url( $afmeld ),
	) );
}

/** Tekstversie naast de HTML. */
function sim_actie_mail_tekst( $afmeld ) {
	$prijs = number_format( sim_actie_prijs(), 2, ',', '.' );
	return "5 flesjes autoparfum voor {$prijs} euro\n\n"
		. "In 2022 kocht je autoparfum bij Tropical Fresh. In 2026 heb ik de winkel overgenomen, en ik heb nog een flinke voorraad. Daarom krijg je nu 5 flesjes voor de prijs van 3.\n\n"
		. "Je krijgt 2 x Creamy Vanilla en 3 x Juicy Green Apple, sprays van 60 ml. Samen {$prijs} euro, gratis verzonden in Nederland. Geen code nodig.\n\n"
		. 'Bestellen kan t/m ' . sim_actie_einde_tekst() . ":\n" . sim_actie_mail_link( 'tekst' ) . "\n\n"
		. "Groet uit Leiden,\nYussuph, Tropical Fresh\n\n"
		. sim_actie_waarschuwing() . "\n\n"
		. "Je krijgt deze mail omdat je in 2022 iets kocht bij Tropical Fresh. De winkel is in 2026 overgenomen. Privacybeleid: https://tropicalfresh.nl/privacybeleid/\n"
		. "Liever geen mail meer? Meld je af: {$afmeld}\n"
		. "Tropical Fresh, Hogewoerd 71, 2311 HG Leiden, KvK 27371332\n";
}

/** Een mail versturen. Ook gebruikt voor de testmail naar de eigen mailbox. */
function sim_actie_verstuur( $aan ) {
	// Nooit een mail met een verkeerd bedrag: onderwerp en kop noemen 19,90.
	if ( false === strpos( SIM_ACTIE_ONDERWERP, number_format( sim_actie_prijs(), 2, ',', '.' ) ) ) {
		sim_actie_log( 'niet verstuurd: de prijs van het actieproduct past niet bij de mail' );
		return false;
	}
	$afmeld  = sim_actie_afmeldlink( $aan );
	$tekst   = sim_actie_mail_tekst( $afmeld );
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Tropical Fresh <info@tropicalfresh.nl>',
		'Reply-To: Tropical Fresh <tropicalfreshshop@gmail.com>',
		'List-Unsubscribe: <' . $afmeld . '>',
		'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
	);
	$alt = function ( $mailer ) use ( $tekst ) {
		$mailer->AltBody = $tekst;
	};
	add_action( 'phpmailer_init', $alt );
	$ok = wp_mail( $aan, SIM_ACTIE_ONDERWERP, sim_actie_mail_html( $afmeld ), $headers );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

/** Teruggestuurde actiemails sinds de start (de host levert ze in ~/mail/new, soms gecomprimeerd). */
function sim_actie_onbestelbaar( $onderwerp = SIM_ACTIE_ONDERWERP, $sinds = null ) {
	$sinds = null === $sinds ? (int) get_option( 'sim_actie_gestart', 0 ) : (int) $sinds;
	$n     = 0;
	if ( ! $sinds ) {
		return 0;
	}
	foreach ( (array) glob( dirname( untrailingslashit( ABSPATH ) ) . '/mail/{new,cur}/*', GLOB_BRACE ) as $bestand ) {
		if ( ! is_file( $bestand ) || filemtime( $bestand ) < $sinds || filesize( $bestand ) > 500000 ) {
			continue;
		}
		$ruw = (string) file_get_contents( $bestand );
		if ( "\x1f\x8b" === substr( $ruw, 0, 2 ) ) {
			$ruw = (string) @gzdecode( $ruw ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		if ( false !== strpos( $ruw, $onderwerp ) && preg_match( '/^(Diagnostic-Code|Final-Recipient|Action:\s*failed)/mi', $ruw ) ) {
			++$n;
		}
	}
	return $n;
}

function sim_actie_stop( $reden ) {
	update_option( 'sim_actie_stop', 1, false );
	sim_actie_log( 'NOODSTOP: ' . $reden );
}

add_action( 'sim_actie_portie', function () {
	if ( false === get_option( 'sim_actie_wachtrij', false ) || ! get_option( 'sim_actie_go' ) ) {
		wp_clear_scheduled_hook( 'sim_actie_portie' );
		return;
	}
	$nu = sim_actie_nu();
	// Op de laatste dag na 12:00 niets meer versturen: te kort om nog te bestellen.
	if ( $nu > sim_actie_einde()->modify( '-12 hours' ) ) {
		sim_actie_log( 'einde actie: wachtrij met ' . count( (array) get_option( 'sim_actie_wachtrij', array() ) ) . ' adressen gewist' );
		delete_option( 'sim_actie_wachtrij' );
		wp_clear_scheduled_hook( 'sim_actie_portie' );
		return;
	}
	$uur = (int) $nu->format( 'G' );
	if ( get_option( 'sim_actie_stop' ) || ! get_option( 'sim_actie_aan' ) || ! sim_actie_open() || $uur < 8 || $uur >= 21 ) {
		return;
	}
	// Slot: add_option is een atomaire INSERT. Een slot ouder dan 10 minuten is van een vastgelopen run.
	$slot = (int) get_option( 'sim_actie_slot', 0 );
	if ( $slot && time() - $slot > 10 * MINUTE_IN_SECONDS ) {
		delete_option( 'sim_actie_slot' );
	}
	if ( ! add_option( 'sim_actie_slot', time(), '', 'no' ) ) {
		return;
	}
	if ( ! get_option( 'sim_actie_gestart' ) ) {
		update_option( 'sim_actie_gestart', time(), false );
	}

	$verzonden = (int) get_option( 'sim_actie_verzonden', 0 );
	$terug     = sim_actie_onbestelbaar();
	if ( $terug >= 8 && $terug > 0.05 * $verzonden ) {
		sim_actie_stop( "{$terug} onbestelbaar op {$verzonden} verstuurd (meer dan 5 procent)" );
		delete_option( 'sim_actie_slot' );
		return;
	}

	$dag    = $nu->format( 'Ymd' );
	$dagen  = (array) get_option( 'sim_actie_dagen', array() );
	$eerder = count( array_diff( array_keys( $dagen ), array( (int) $dag, $dag ) ) );
	$max    = SIM_ACTIE_OPBOUW[ min( $eerder, count( SIM_ACTIE_OPBOUW ) - 1 ) ];
	$dkim   = sim_dkim_klaar();
	$af     = array_map( 'strtolower', (array) get_option( 'sim_afmeldingen', array() ) );
	$n      = 0;
	$fouten = 0;
	while ( $n < SIM_ACTIE_PORTIE && (int) ( $dagen[ $dag ] ?? 0 ) < $max ) {
		$rij = array_values( (array) get_option( 'sim_actie_wachtrij', array() ) );
		$i   = null;
		foreach ( $rij as $k => $adres ) {
			if ( $dkim || ! sim_actie_is_microsoft( $adres ) ) {
				$i = $k;
				break;
			}
		}
		if ( null === $i ) {
			break; // leeg, of alleen nog adressen die op de handtekening wachten
		}
		$aan = strtolower( trim( (string) $rij[ $i ] ) );
		array_splice( $rij, $i, 1 );
		update_option( 'sim_actie_wachtrij', $rij, false ); // eerst uit de wachtrij, dan pas versturen
		if ( ! is_email( $aan ) || in_array( $aan, $af, true ) ) {
			continue;
		}
		++$n;
		if ( sim_actie_verstuur( $aan ) ) {
			$dagen[ $dag ] = (int) ( $dagen[ $dag ] ?? 0 ) + 1;
			update_option( 'sim_actie_dagen', $dagen, false );
			update_option( 'sim_actie_verzonden', ++$verzonden, false );
		} else {
			++$fouten;
			update_option( 'sim_actie_mislukt', array_merge( (array) get_option( 'sim_actie_mislukt', array() ), array( $aan ) ), false );
		}
		usleep( 1500000 );
	}
	$rest   = (array) get_option( 'sim_actie_wachtrij', array() );
	$wacht  = $dkim ? 0 : count( array_filter( $rest, 'sim_actie_is_microsoft' ) );
	$status = sprintf( 'portie %d verstuurd, fouten %d, vandaag %d van %d, resterend %d%s, onbestelbaar %d', $n - $fouten, $fouten, (int) ( $dagen[ $dag ] ?? 0 ), $max, count( $rest ), $wacht ? " (waarvan {$wacht} wachten op DKIM)" : '', $terug );
	set_transient( 'sim_actie_status', $status, DAY_IN_SECONDS );
	if ( $n > 0 ) {
		sim_actie_log( $status ); // lege porties niet loggen: die verstopten vorige keer het zicht op de storing
	}
	if ( $fouten >= 3 ) {
		sim_actie_stop( '3 of meer verzendfouten in een portie' );
	}
	if ( ! $rest ) {
		sim_actie_log( 'klaar: wachtrij leeg' );
		delete_option( 'sim_actie_wachtrij' );
		wp_clear_scheduled_hook( 'sim_actie_portie' );
	}
	delete_option( 'sim_actie_slot' );
} );
