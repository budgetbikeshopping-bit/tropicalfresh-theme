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
const SIM_ACTIE_ONDERWERP = 'Ken je ons nog? 5 autoparfums voor 19,90';
const SIM_ACTIE_MELDADRES = 'tropicalfreshshop@gmail.com'; // eigen mailbox van de shop: melding als de mailing stilvalt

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
		'{{LINK2}}'        => esc_url( sim_actie_mail_link( 'knop2' ) ),
		'{{LINKBEELD}}'    => esc_url( sim_actie_mail_link( 'beeld' ) ),
		'{{BEELD}}'        => esc_url( get_template_directory_uri() . '/assets/img/actie-5-flesjes.jpg?v=1' ),
		'{{AFMELD}}'       => esc_url( $afmeld ),
	) );
}

/** Tekstversie naast de HTML. */
function sim_actie_mail_tekst( $afmeld ) {
	$prijs = number_format( sim_actie_prijs(), 2, ',', '.' );
	return "5 flesjes autoparfum voor {$prijs} euro\n\n"
		. "Een paar jaar geleden kocht je autoparfum bij Tropical Fresh. In 2026 heb ik de winkel overgenomen, en ik heb nog een flinke voorraad. Daarom krijg je nu 5 flesjes voor de prijs van 3. Normaal krijg je voor {$prijs} euro onze set met 3 flesjes.\n\n"
		. "Je krijgt 2 x Creamy Vanilla en 3 x Juicy Green Apple, sprays van 60 ml. Samen {$prijs} euro, gratis verzonden in Nederland. Geen code nodig.\n\n"
		. 'Bestellen kan t/m ' . sim_actie_einde_tekst() . ":\n" . sim_actie_mail_link( 'tekst' ) . "\n\n"
		. "Groet uit Leiden,\nYussuph, Tropical Fresh\n\n"
		. sim_actie_waarschuwing() . "\n\n"
		. "Je krijgt deze mail omdat je eerder iets kocht bij Tropical Fresh. De winkel is in 2026 overgenomen en je gegevens zijn meegegaan. Privacybeleid: https://tropicalfresh.nl/privacybeleid/\n"
		. "Liever geen mail meer? Meld je af: {$afmeld}\n"
		. "Tropical Fresh, Hogewoerd 71, 2311 HG Leiden, KvK 27371332\n";
}

/** Nooit een mail met een verkeerd bedrag: het onderwerp noemt de prijs letterlijk. */
function sim_actie_prijs_klopt() {
	return false !== strpos( SIM_ACTIE_ONDERWERP, ' ' . number_format( sim_actie_prijs(), 2, ',', '.' ) );
}

/** Een mail versturen. Ook gebruikt voor de testmail naar de eigen mailbox. */
function sim_actie_verstuur( $aan ) {
	if ( ! sim_actie_prijs_klopt() ) {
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
	$adres = array();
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
		// Alleen echt mislukt (geen vertragingsberichten), en elk adres een keer.
		if ( false !== strpos( $ruw, $onderwerp ) && preg_match( '/^Action:\s*failed/mi', $ruw ) ) {
			$wie           = preg_match( '/^Final-Recipient:[^;]*;\s*(\S+)/mi', $ruw, $m ) ? strtolower( $m[1] ) : $bestand;
			$adres[ $wie ] = true;
		}
	}
	return count( $adres );
}

function sim_actie_stop( $reden ) {
	update_option( 'sim_actie_stop', 1, false );
	sim_actie_meld( 'NOODSTOP: ' . $reden );
}

/** Loggen en een keer per dag per reden mailen naar de shop: de vorige mailing viel wekenlang stil zonder dat iemand het zag. */
function sim_actie_meld( $tekst ) {
	$sleutel = 'sim_actie_gemeld_' . md5( $tekst );
	if ( get_transient( $sleutel ) ) {
		return;
	}
	set_transient( $sleutel, 1, DAY_IN_SECONDS );
	sim_actie_log( $tekst );
	wp_mail( SIM_ACTIE_MELDADRES, 'Actiemailing Tropical Fresh staat stil', $tekst . "\n\nVerstuurd: " . (int) get_option( 'sim_actie_verzonden', 0 ) . "\nNog te gaan: " . count( (array) get_option( 'sim_actie_wachtrij', array() ) ) );
}

/** Optie rechtstreeks uit de database, voorbij de cache van dit proces (GO en noodstop werken dan ook halverwege een portie). */
function sim_actie_vers( $optie ) {
	global $wpdb;
	return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $optie ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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
	if ( get_option( 'sim_actie_stop' ) || $uur < 8 || $uur >= 21 ) {
		return;
	}
	if ( ! get_option( 'sim_actie_aan' ) || ! sim_actie_open() ) {
		sim_actie_meld( 'De mailing wacht: de actie staat niet aan, of een van de twee geuren staat op uitverkocht.' );
		return;
	}
	if ( ! sim_actie_prijs_klopt() ) {
		sim_actie_meld( 'De mailing wacht: de prijs van het actiepakket is anders dan de prijs in de mail.' );
		return;
	}
	// Wachtstand (11 dec): tot sim_actie_wacht_dkim_tot gaat er niets weg zonder onze handtekening, ook niet naar
	// Gmail. Zonder handtekening toont Gmail "via s691..." en verbergt het de afbeeldingen. Daarna gaat de rest toch.
	$wacht_tot = (int) get_option( 'sim_actie_wacht_dkim_tot', 0 );
	if ( $wacht_tot && time() < $wacht_tot && ! sim_dkim_klaar() ) {
		set_transient( 'sim_actie_status', 'wacht op DNS-record tf1._domainkey tot ' . wp_date( 'j-n H:i', $wacht_tot ), DAY_IN_SECONDS );
		return;
	}
	// Slot: INSERT IGNORE is atomair (add_option niet helemaal). Een slot ouder dan 10 minuten is van een vastgelopen run.
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = 'sim_actie_slot' AND CAST(option_value AS UNSIGNED) < %d", time() - 10 * MINUTE_IN_SECONDS ) );
	if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES ('sim_actie_slot', %s, 'no')", time() ) ) ) {
		return;
	}
	// phpcs:enable
	if ( ! get_option( 'sim_actie_gestart' ) ) {
		update_option( 'sim_actie_gestart', time(), false );
	}

	$verzonden = (int) get_option( 'sim_actie_verzonden', 0 );
	$terug     = sim_actie_onbestelbaar();
	if ( $terug >= 8 && $terug > 0.05 * $verzonden ) {
		sim_actie_stop( "{$terug} onbestelbaar op {$verzonden} verstuurd (meer dan 5 procent)" );
		sim_actie_slot_weg();
		return;
	}

	// Opbouw per verzenddag, en voor Microsoft apart: komt de handtekening later, dan begint die groep ook rustig.
	$dag      = $nu->format( 'Ymd' );
	$dagen    = (array) get_option( 'sim_actie_dagen', array() );
	$dagen_ms = (array) get_option( 'sim_actie_dagen_ms', array() );
	$max      = sim_actie_dagmax( $dagen, $dag );
	$max_ms   = sim_actie_dagmax( $dagen_ms, $dag );
	$dkim   = sim_dkim_klaar();
	$af     = array_map( 'strtolower', (array) get_option( 'sim_afmeldingen', array() ) );
	$n      = 0;
	$fouten = 0;
	while ( $n < SIM_ACTIE_PORTIE && $fouten < 3 && (int) ( $dagen[ $dag ] ?? 0 ) < $max ) {
		if ( ! sim_actie_vers( 'sim_actie_go' ) || sim_actie_vers( 'sim_actie_stop' ) ) {
			break;
		}
		$ms_mag = $dkim && (int) ( $dagen_ms[ $dag ] ?? 0 ) < $max_ms;
		$rij = array_values( (array) get_option( 'sim_actie_wachtrij', array() ) );
		$i   = null;
		foreach ( $rij as $k => $adres ) {
			if ( $ms_mag || ! sim_actie_is_microsoft( $adres ) ) {
				$i = $k;
				break;
			}
		}
		if ( null === $i ) {
			break; // leeg, of alleen nog adressen die op de handtekening wachten
		}
		$aan = strtolower( trim( (string) $rij[ $i ] ) );
		array_splice( $rij, $i, 1 );
		// Eerst uit de wachtrij, dan pas versturen. Lukt dat niet, dan stoppen: anders krijgt hetzelfde adres hem opnieuw.
		if ( ! update_option( 'sim_actie_wachtrij', $rij, false ) ) {
			sim_actie_stop( 'de wachtrij is niet bij te werken' );
			break;
		}
		if ( ! is_email( $aan ) || in_array( $aan, $af, true ) ) {
			continue;
		}
		++$n;
		if ( sim_actie_verstuur( $aan ) ) {
			$dagen[ $dag ] = (int) ( $dagen[ $dag ] ?? 0 ) + 1;
			update_option( 'sim_actie_dagen', $dagen, false );
			if ( sim_actie_is_microsoft( $aan ) ) {
				$dagen_ms[ $dag ] = (int) ( $dagen_ms[ $dag ] ?? 0 ) + 1;
				update_option( 'sim_actie_dagen_ms', $dagen_ms, false );
			}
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
		sim_actie_stop( '3 verzendfouten in een portie' );
	}
	if ( $wacht && count( $rest ) === $wacht ) {
		sim_actie_meld( "Alle andere adressen zijn klaar. Er wachten nog {$wacht} Hotmail-, Live- en Outlook-adressen op het DNS-record tf1._domainkey." );
	}
	if ( ! $rest ) {
		sim_actie_log( 'klaar: wachtrij leeg' );
		delete_option( 'sim_actie_wachtrij' );
		wp_clear_scheduled_hook( 'sim_actie_portie' );
	}
	sim_actie_slot_weg();
} );

/** Hoeveel mag er vandaag weg, gezien het aantal eerdere verzenddagen? */
function sim_actie_dagmax( $dagen, $dag ) {
	$eerder = count( array_diff( array_map( 'strval', array_keys( $dagen ) ), array( (string) $dag ) ) );
	return SIM_ACTIE_OPBOUW[ min( $eerder, count( SIM_ACTIE_OPBOUW ) - 1 ) ];
}

function sim_actie_slot_weg() {
	global $wpdb;
	$wpdb->delete( $wpdb->options, array( 'option_name' => 'sim_actie_slot' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
