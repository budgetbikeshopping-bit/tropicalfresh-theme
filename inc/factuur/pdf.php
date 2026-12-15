<?php
/**
 * Kleine PDF-schrijver voor de factuur: A4, twee lettertypes (Instrument Sans), tekst, vlakken en lijnen.
 *
 * Geen plugin of externe bibliotheek nodig. Het lettertype gaat als TrueType mee in het bestand, zodat ook
 * namen als Şahin, Gökçe en Łukasz goed geprint worden. Maten in punten, (0,0) is linksboven.
 */

defined( 'ABSPATH' ) || exit;

class Sim_Pdf {

	const BREED = 595.28;
	const HOOG  = 841.89;

	/** @var string[] Tekenopdrachten per pagina. */
	private $paginas = array();

	/** @var array Maten en glyphtabellen per lettertype: n (normaal) en v (vet). */
	private $letters = array();

	private $titel;

	public function __construct( $titel ) {
		$this->titel   = $titel;
		$this->letters = array(
			'n' => array( 'naam' => 'InstrumentSans-Regular' ) + require __DIR__ . '/InstrumentSans-Regular.php',
			'v' => array( 'naam' => 'InstrumentSans-Bold' ) + require __DIR__ . '/InstrumentSans-Bold.php',
		);
		$this->pagina();
	}

	public function pagina() {
		$this->paginas[] = '';
	}

	public function aantal_paginas() {
		return count( $this->paginas );
	}

	/** Tekst naar glyphnummers; een teken dat het lettertype niet kent, wordt de kale letter of een vraagteken. */
	private function glyphs( $tekst, $stijl ) {
		$kaart = $this->letters[ $stijl ]['glyph'];
		$uit   = array();
		foreach ( mb_str_split( $tekst, 1, 'UTF-8' ) as $t ) {
			if ( isset( $kaart[ mb_ord( $t, 'UTF-8' ) ] ) ) {
				$uit[] = $kaart[ mb_ord( $t, 'UTF-8' ) ];
				continue;
			}
			$kaal = function_exists( 'remove_accents' ) ? remove_accents( $t ) : '?';
			foreach ( str_split( '' !== $kaal && preg_match( '/^[\x20-\x7E]+$/', $kaal ) ? $kaal : '?' ) as $k ) {
				$uit[] = $kaart[ ord( $k ) ];
			}
		}
		return $uit;
	}

	public function breedte( $tekst, $maat, $stijl = 'n' ) {
		$som = 0;
		foreach ( $this->glyphs( $tekst, $stijl ) as $g ) {
			$som += $this->letters[ $stijl ]['breedte'][ $g ];
		}
		return $som * $maat / 1000;
	}

	/** $y is de basislijn. Uitlijnen: l (links op $x) of r (rechts tegen $x). */
	public function tekst( $x, $y, $tekst, $maat = 10, $stijl = 'n', $uitlijnen = 'l', $grijs = 0.08 ) {
		$tekst = (string) $tekst;
		if ( '' === $tekst ) {
			return;
		}
		if ( 'r' === $uitlijnen ) {
			$x -= $this->breedte( $tekst, $maat, $stijl );
		}
		$hex = '';
		foreach ( $this->glyphs( $tekst, $stijl ) as $g ) {
			$hex .= sprintf( '%04X', $g );
		}
		$this->schrijf( sprintf( 'BT %s g /%s %s Tf %s %s Td <%s> Tj ET', $this->n( $grijs ), 'n' === $stijl ? 'F1' : 'F2', $this->n( $maat ), $this->n( $x ), $this->n( self::HOOG - $y ), $hex ) );
	}

	/** Breek tekst af op woorden; een woord dat te lang is, wordt in stukken geknipt. */
	public function regels( $tekst, $breed, $maat = 10, $stijl = 'n' ) {
		$regels = array();
		$regel  = '';
		foreach ( preg_split( '/\s+/u', trim( $tekst ) ) as $woord ) {
			$proef = '' === $regel ? $woord : $regel . ' ' . $woord;
			if ( $this->breedte( $proef, $maat, $stijl ) <= $breed ) {
				$regel = $proef;
				continue;
			}
			if ( '' !== $regel ) {
				$regels[] = $regel;
			}
			$regel = '';
			foreach ( mb_str_split( $woord, 1, 'UTF-8' ) as $t ) {
				if ( '' !== $regel && $this->breedte( $regel . $t, $maat, $stijl ) > $breed ) {
					$regels[] = $regel;
					$regel    = '';
				}
				$regel .= $t;
			}
		}
		if ( '' !== $regel ) {
			$regels[] = $regel;
		}
		return $regels ? $regels : array( '' );
	}

	public function vlak( $x, $y, $b, $h, $grijs = 0.08 ) {
		$this->schrijf( sprintf( '%s g %s %s %s %s re f', $this->n( $grijs ), $this->n( $x ), $this->n( self::HOOG - $y - $h ), $this->n( $b ), $this->n( $h ) ) );
	}

	private function schrijf( $opdracht ) {
		$this->paginas[ count( $this->paginas ) - 1 ] .= $opdracht . "\n";
	}

	/** Getal met een punt, los van de taalinstelling van de server. */
	private function n( $getal ) {
		return rtrim( rtrim( number_format( (float) $getal, 3, '.', '' ), '0' ), '.' );
	}

	private function stroom( $inhoud, $extra = '' ) {
		$z = gzcompress( $inhoud, 9 );
		return '<< /Length ' . strlen( $z ) . ' /Filter /FlateDecode' . $extra . " >>\nstream\n" . $z . "\nendstream";
	}

	private function tekenreeks( $tekst ) {
		return '<FEFF' . strtoupper( bin2hex( mb_convert_encoding( $tekst, 'UTF-16BE', 'UTF-8' ) ) ) . '>';
	}

	/** Glyph terug naar teken, zodat je uit de PDF kunt kopieren en zoeken. */
	private function naar_unicode( $glyph ) {
		$regels = array();
		foreach ( array_flip( $glyph ) as $g => $teken ) {
			$regels[] = sprintf( '<%04X> <%04X>', $g, $teken );
		}
		$uit = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
		foreach ( array_chunk( $regels, 100 ) as $deel ) {
			$uit .= count( $deel ) . " beginbfchar\n" . implode( "\n", $deel ) . "\nendbfchar\n";
		}
		return $uit . "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
	}

	public function maak() {
		$obj = array(
			1 => '<< /Type /Catalog /Pages 2 0 R /Lang (nl-NL) /ViewerPreferences << /DisplayDocTitle true >> >>',
			3 => '<< /Title ' . $this->tekenreeks( $this->titel ) . ' /Author ' . $this->tekenreeks( 'Tropical Fresh' ) . ' /CreationDate (D:' . gmdate( 'YmdHis' ) . 'Z) >>',
		);
		$nr  = 4;
		$f   = array();
		foreach ( $this->letters as $stijl => $l ) {
			$ttf = file_get_contents( __DIR__ . '/' . $l['naam'] . '.ttf' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $ttf ) {
				throw new RuntimeException( 'Lettertype ontbreekt: ' . $l['naam'] );
			}
			$f[ $stijl ]   = $nr;
			$obj[ $nr ]     = '<< /Type /Font /Subtype /Type0 /BaseFont /' . $l['naam'] . ' /Encoding /Identity-H /DescendantFonts [' . ( $nr + 1 ) . ' 0 R] /ToUnicode ' . ( $nr + 4 ) . ' 0 R >>';
			$obj[ $nr + 1 ] = '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $l['naam'] . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor ' . ( $nr + 2 ) . ' 0 R /CIDToGIDMap /Identity /W [0 [' . implode( ' ', $l['breedte'] ) . ']] >>';
			$obj[ $nr + 2 ] = '<< /Type /FontDescriptor /FontName /' . $l['naam'] . ' /Flags 32 /FontBBox [' . implode( ' ', $l['bbox'] ) . '] /ItalicAngle 0 /Ascent ' . $l['asc'] . ' /Descent ' . $l['desc'] . ' /CapHeight ' . $l['cap'] . ' /StemV ' . ( 'v' === $stijl ? 140 : 80 ) . ' /FontFile2 ' . ( $nr + 3 ) . ' 0 R >>';
			$obj[ $nr + 3 ] = $this->stroom( $ttf, ' /Length1 ' . strlen( $ttf ) );
			$obj[ $nr + 4 ] = $this->stroom( $this->naar_unicode( $l['glyph'] ) );
			$nr            += 5;
		}
		$kinderen = array();
		foreach ( $this->paginas as $inhoud ) {
			$kinderen[]     = $nr . ' 0 R';
			$obj[ $nr ]     = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::BREED . ' ' . self::HOOG . '] /Resources << /Font << /F1 ' . $f['n'] . ' 0 R /F2 ' . $f['v'] . ' 0 R >> >> /Contents ' . ( $nr + 1 ) . ' 0 R >>';
			$obj[ $nr + 1 ] = $this->stroom( $inhoud );
			$nr            += 2;
		}
		$obj[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kinderen ) . '] /Count ' . count( $kinderen ) . ' >>';
		ksort( $obj );

		$uit   = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
		$plek  = array();
		foreach ( $obj as $i => $inhoud ) {
			$plek[ $i ] = strlen( $uit );
			$uit       .= $i . " 0 obj\n" . $inhoud . "\nendobj\n";
		}
		$begin = strlen( $uit );
		$uit  .= "xref\n0 " . ( count( $obj ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $plek as $p ) {
			$uit .= sprintf( "%010d 00000 n \n", $p );
		}
		return $uit . 'trailer << /Size ' . ( count( $obj ) + 1 ) . " /Root 1 0 R /Info 3 0 R >>\nstartxref\n" . $begin . "\n%%EOF\n";
	}
}
