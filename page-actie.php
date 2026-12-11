<?php
/**
 * Actiepagina /actie/ (inc/actie.php): 5 flesjes voor de prijs van 3. Een boodschap, een knop.
 * Alles wat kan veranderen (prijs, einddatum) komt uit de instellingen.
 */
defined( 'ABSPATH' ) || exit;
get_header();

if ( 'voorbij' === sim_actie_fase() ) :
	?>
<section class="light page-wrap"><div class="wrap narrow"><h1 class="page-title">Deze actie is afgelopen</h1>
	<div class="page-content"><p>Het pakket van 5 flesjes was te bestellen t/m <?php echo esc_html( sim_actie_einde_tekst() ); ?>. Onze set met 3 flesjes is er nog wel, voor <?php echo esc_html( sim_actie_bedrag( sim_duo_setprijs() ) ); ?>, gratis verzonden in Nederland.</p>
	<p><a class="btn btn-primary" href="<?php echo esc_url( sim_duo_url() ); ?>">Bekijk de set</a></p></div></div></section>
	<?php
	get_footer();
	return;
endif;

$sim_prijs  = sim_actie_prijs();
$sim_einde  = sim_actie_einde_tekst();
$sim_knop   = home_url( '/?sim_actie=bestel' );
$sim_per    = $sim_prijs / SIM_ACTIE_FLESJES;
$sim_set    = sim_duo_setprijs();
$sim_beeld  = get_template_directory_uri() . '/assets/img/actie-5-flesjes.jpg?v=1';
$sim_gelijk = abs( $sim_set - $sim_prijs ) < 0.005; // 'voor de prijs van 3' klopt alleen zolang de set hetzelfde kost
?>
<style>
.actie{padding:26px 0 64px}.actie .wrap{max-width:1080px}.actie-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:26px}
.actie h1{font-size:clamp(34px,8.6vw,58px);line-height:1.02;margin:0 0 12px;letter-spacing:-.02em}
.actie .prijs{display:flex;align-items:baseline;gap:6px 12px;flex-wrap:wrap;margin:0 0 18px}.actie .prijs b{font-size:38px;line-height:1}.actie .prijs span{font-size:16px;opacity:.75}
.actie .beeld{width:100%;height:auto;display:block;border-radius:10px;background:#0b100c}
.actie .btn.groot{display:flex;width:100%;min-height:58px;justify-content:center;align-items:center;text-align:center;white-space:normal;padding-left:12px;padding-right:12px;font-size:16px;letter-spacing:.02em;text-transform:none;background:#a3e635;color:#0b100c}
.actie .btn.groot:hover{background:#b5f04e}
.actie .onder{font-size:15px;line-height:1.55;margin:12px 0 0;opacity:.8}.actie h2{font-size:24px;margin:34px 0 12px}
.actie ul.in{list-style:none;margin:0;padding:0}.actie ul.in li{padding:12px 0;border-top:1px solid rgba(0,0,0,.12);font-size:17px}.actie ul.in li:last-child{border-bottom:1px solid rgba(0,0,0,.12)}
.actie p{font-size:17px;line-height:1.6;margin:16px 0 0}.actie>.wrap>.btn.groot{margin:24px 0 0;max-width:516px}.newsletter{display:none}.actie .klein{font-size:14px;line-height:1.6;opacity:.8;margin:18px 0 0}.actie .waarsch{border:1px solid rgba(0,0,0,.25);border-radius:8px;padding:12px 14px;font-size:14px;line-height:1.55;margin:26px 0 0}
@media(min-width:860px){.actie{padding:48px 0 90px}.actie-grid{grid-template-columns:1fr 1fr;gap:48px;align-items:center}.actie .beeld{order:2}}
</style>
<section class="light actie">
	<div class="wrap">
		<div class="actie-grid">
			<div>
				<h1><?php echo $sim_gelijk ? '5 flesjes voor de prijs van 3' : '5 flesjes autoparfum'; ?></h1>
				<p class="prijs"><b><?php echo esc_html( sim_actie_bedrag( $sim_prijs ) ); ?></b><span><?php echo esc_html( sim_actie_bedrag( $sim_per ) ); ?> per flesje, gratis verzonden in Nederland</span></p>
				<a class="btn groot" rel="nofollow" href="<?php echo esc_url( $sim_knop ); ?>">Bestel 5 flesjes voor <?php echo esc_html( sim_actie_bedrag( $sim_prijs ) ); ?></a>
				<p class="onder">T/m <?php echo esc_html( $sim_einde ); ?>. Betalen met iDEAL, Wero of kaart. 14 dagen retourrecht.</p>
			</div>
			<img class="beeld" src="<?php echo esc_url( $sim_beeld ); ?>" width="1200" height="800" alt="2 flesjes Creamy Vanilla en 3 flesjes Juicy Green Apple autoparfum van Tropical Fresh">
		</div>

		<h2>Dit zit in je pakket</h2>
		<ul class="in">
			<li><strong>2 &times; Creamy Vanilla</strong>, warm en zoet</li>
			<li><strong>3 &times; Juicy Green Apple</strong>, fris en fruitig</li>
			<li>Sprays van 60 ml, samen in één pakket</li>
		</ul>
		<p>Eén voor in je eigen auto, en vier om weg te geven of te bewaren.<?php if ( $sim_gelijk ) : ?> Normaal krijg je voor <?php echo esc_html( sim_actie_bedrag( $sim_set ) ); ?> onze set met 3 flesjes.<?php endif; ?></p>

		<h2>Wie zijn wij?</h2>
		<p>Tropical Fresh is autoparfum uit Nederland. In 2026 heeft de winkel een nieuwe eigenaar gekregen, in Leiden. We hebben van deze twee geuren nog veel op voorraad, en daarom deze actie.</p>
		<a class="btn groot" rel="nofollow" href="<?php echo esc_url( $sim_knop ); ?>">Bestel 5 flesjes voor <?php echo esc_html( sim_actie_bedrag( $sim_prijs ) ); ?></a>

		<p class="waarsch"><strong>Gevaar.</strong> <?php echo esc_html( substr( sim_actie_waarschuwing(), strlen( 'Gevaar. ' ) ) ); ?></p>
		<p class="klein">De actie loopt t/m <?php echo esc_html( $sim_einde ); ?>, 23:59 uur, zolang de voorraad strekt. Vaste samenstelling. Niet te combineren met een kortingscode. Verzending naar België: <?php echo esc_html( sim_actie_bedrag( SIM_VERZENDKOSTEN_BE ) ); ?>. Je hebt 14 dagen retourrecht; het terugsturen betaal je zelf. Doorgaans binnen 2 tot 4 werkdagen geleverd. Prijzen zijn inclusief btw. Vragen? Mail <a href="mailto:info@tropicalfresh.nl">info@tropicalfresh.nl</a>.</p>
	</div>
</section>
<?php get_footer(); ?>
