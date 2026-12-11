<?php
/**
 * Eigen DKIM-ondertekening van alle mail van de shop (orderbevestigingen en mailings).
 *
 * Waarom: de host ondertekent met s691.lon1.mysecurecloudhost.com, en die sleutel bestaat niet in de DNS.
 * Microsoft (hotmail, live, outlook) gaf daardoor dkim=fail, dmarc=fail, compauth=fail, en Yahoo weigerde
 * de mail. Een envelope-afzender op tropicalfresh.nl helpt niet: die mail verdwijnt bij de host zonder
 * melding (getest 11 nov en 11 dec 2026, drie adressen). Met een eigen handtekening op tropicalfresh.nl
 * klopt DMARC wel, zonder iets aan de host te veranderen.
 *
 * De prive-sleutel staat buiten de webmap (~/.tf-dkim/tf1.private) en nooit in de repo. De ondertekening
 * gaat vanzelf aan zodra het TXT-record tf1._domainkey.tropicalfresh.nl onze publieke sleutel bevat.
 */

defined( 'ABSPATH' ) || exit;

const SIM_DKIM_SELECTOR = 'tf1';
const SIM_DKIM_DOMEIN   = 'tropicalfresh.nl';

function sim_dkim_pad( $soort = 'private' ) {
	return dirname( untrailingslashit( ABSPATH ) ) . '/.tf-dkim/' . SIM_DKIM_SELECTOR . '.' . $soort;
}

/** TXT-records als tekst, of null als de opvraging zelf mislukte (storing is geen 'ok'). */
function sim_dns_txt( $naam ) {
	$r = @dns_get_record( $naam, DNS_TXT ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! is_array( $r ) ) {
		return null;
	}
	return implode( ' ', array_map( function ( $x ) {
		return isset( $x['entries'] ) ? implode( '', (array) $x['entries'] ) : (string) ( $x['txt'] ?? '' );
	}, $r ) );
}

/** Staat onze publieke sleutel live in de DNS? (uur onthouden; 'nee' vijf minuten) */
function sim_dkim_klaar() {
	$staat = get_transient( 'sim_dkim_staat' );
	if ( false === $staat ) {
		$pub   = is_readable( sim_dkim_pad( 'public' ) ) ? trim( (string) file_get_contents( sim_dkim_pad( 'public' ) ) ) : '';
		$txt   = '' !== $pub && is_readable( sim_dkim_pad() ) ? sim_dns_txt( SIM_DKIM_SELECTOR . '._domainkey.' . SIM_DKIM_DOMEIN ) : '';
		$ok    = '' !== $pub && is_string( $txt ) && false !== strpos( preg_replace( '/\s+/', '', $txt ), 'p=' . $pub );
		$staat = $ok ? 'ja' : 'nee';
		set_transient( 'sim_dkim_staat', $staat, $ok ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	}
	return 'ja' === $staat;
}

add_action( 'phpmailer_init', function ( $mailer ) {
	$van = strtolower( (string) $mailer->From );
	if ( substr( $van, -strlen( '@' . SIM_DKIM_DOMEIN ) ) !== '@' . SIM_DKIM_DOMEIN || ! apply_filters( 'sim_dkim_aan', sim_dkim_klaar() ) ) {
		$mailer->DKIM_domain = '';
		return;
	}
	$mailer->DKIM_domain           = SIM_DKIM_DOMEIN;
	$mailer->DKIM_selector         = SIM_DKIM_SELECTOR;
	$mailer->DKIM_private          = sim_dkim_pad();
	$mailer->DKIM_identity         = $mailer->From;
	$mailer->DKIM_copyHeaderFields = false;
	$mailer->DKIM_extraHeaders     = array( 'List-Unsubscribe', 'List-Unsubscribe-Post' );
	// Alleen 7-bits tekens op de lijn: zet een tussenserver 8-bits om, dan klopt de handtekening niet meer.
	$mailer->Encoding = 'quoted-printable';
}, 60 );
