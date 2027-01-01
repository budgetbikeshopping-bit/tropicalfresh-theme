<?php
/**
 * SEO-pijlerpagina /autoparfum/ (template-hierarchie: slug "autoparfum").
 * Redactioneel, feitelijk, met interne links naar de geuren en de geurwijzer.
 * Direct onder de H1 een koopstrook met de leverbare geuren en de 2+1 set,
 * met actuele prijzen uit WooCommerce (nooit hardcoded, nooit doorgestreept).
 */
defined( 'ABSPATH' ) || exit;

get_header();

$sim_slugs    = array( 'creamy-vanilla-autoparfum', 'juicy-green-apple-autoparfum' );
$sim_products = array();
foreach ( $sim_slugs as $sim_slug ) {
	$post_obj = get_page_by_path( $sim_slug, OBJECT, 'product' );
	if ( $post_obj ) {
		$p = wc_get_product( $post_obj->ID );
		if ( $p && 'publish' === $p->get_status() && $p->is_in_stock() ) {
			$sim_products[] = $p;
		}
	}
}

$sim_karakter = array(
	'creamy-vanilla-autoparfum'    => 'Warm en zoet',
	'juicy-green-apple-autoparfum' => 'Fris en fruitig',
);
$sim_kleur    = array(
	'creamy-vanilla-autoparfum'    => 'is-vanilla',
	'juicy-green-apple-autoparfum' => 'is-apple',
);

// Zelfde drempel als de verzendvoortgang in de winkelwagen; in NL sinds 11 nov altijd gratis (0).
$sim_drempel = (float) SIM_GRATIS_VERZENDING_VANAF;

// 2+1 set: alleen tonen zolang de actie loopt; prijs = de vaste setprijs (sim_duo_setprijs).
$sim_promo     = function_exists( 'sim_promo_active' ) && sim_promo_active();
$sim_duo_post  = get_page_by_path( 'tropical-fresh-duo', OBJECT, 'product' );
$sim_duo       = $sim_duo_post ? wc_get_product( $sim_duo_post->ID ) : null;
$sim_set_prijs = 0.0;
if ( $sim_promo && $sim_duo && 'publish' === $sim_duo->get_status() ) {
	$sim_set_prijs = sim_duo_setprijs( $sim_duo );
}

// Losse prijzen voor de koopstrook en de prijsvraag in de FAQ.
$sim_prijzen = array();
foreach ( $sim_products as $p ) {
	$sim_prijzen[ $p->get_slug() ] = (float) wc_get_price_to_display( $p );
}
?>
<section class="light page-wrap">
	<div class="wrap narrow">
		<nav class="crumbs" aria-label="Kruimelpad" style="padding-bottom: 18px;">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> &nbsp;/&nbsp; Autoparfum
		</nav>
		<span class="mono-label">Autoparfum</span>
		<h1 style="margin: 16px 0 18px;">Autoparfum voor een frisse auto</h1>

		<?php if ( $sim_products ) : ?>
		<div class="koopstrook" role="group" aria-label="Onze geuren en prijzen">
			<?php foreach ( $sim_products as $p ) : ?>
			<a class="ks-item <?php echo esc_attr( $sim_kleur[ $p->get_slug() ] ?? '' ); ?>" href="<?php echo esc_url( $p->get_permalink() ); ?>">
				<span class="ks-stip" aria-hidden="true"></span>
				<span class="ks-naam"><b><?php echo esc_html( sim_short_name( $p ) ); ?></b><span><?php echo esc_html( $sim_karakter[ $p->get_slug() ] ?? '' ); ?> &middot; 60 ml</span></span>
				<span class="ks-prijs"><?php echo wp_kses_post( wc_price( $sim_prijzen[ $p->get_slug() ] ) ); ?></span>
				<span class="ks-pijl" aria-hidden="true">&rarr;</span>
			</a>
			<?php endforeach; ?>
			<?php if ( $sim_set_prijs > 0 ) : ?>
			<a class="ks-item is-set" href="<?php echo esc_url( $sim_duo->get_permalink() ); ?>">
				<span class="ks-stip" aria-hidden="true"></span>
				<span class="ks-naam"><b>2+1 set</b><span>3 flesjes: beide geuren plus een extra Juicy Green Apple gratis<?php echo round( $sim_set_prijs, 2 ) >= $sim_drempel ? ', met gratis verzending in Nederland' : ''; ?></span></span>
				<span class="ks-prijs"><?php echo wp_kses_post( wc_price( $sim_set_prijs ) ); ?></span>
				<span class="ks-pijl" aria-hidden="true">&rarr;</span>
			</a>
			<?php endif; ?>
			<p class="ks-noot">Gratis verzending in heel Nederland &middot; 14 dagen retourrecht</p>
		</div>
		<?php endif; ?>

		<div class="page-content">
			<p>Autoparfum is een geurspray voor het interieur van je auto: je spuit hem op de matten, de stoelen of kunststof. Anders dan bij een geurhanger bepaal jij zelf hoe sterk het ruikt; begin met twee tot drie sprays.</p>
			<p>Mensen noemen het ook een auto luchtje, autogeur of auto geurtje, en in webshops kom je het Engelse car parfum tegen. Het gaat steeds om hetzelfde: een geur voor in de auto die jij zelf aanbrengt, in plaats van een boompje dat aan de spiegel hangt.</p>

			<h2>Spray of geurhanger?</h2>
			<p>Een geurhanger werkt passief: hij hangt aan je spiegel en geeft continu geur af tot hij op is. Een autoparfum-spray werkt actief: je doseert zelf wanneer en hoeveel, en er bungelt niets in je zicht. Onze sprays zijn vlekvrij getest op leer, stof en kunststof.</p>

			<h2>Zo gebruik je autoparfum</h2>
			<ol>
				<li>Spray twee tot drie keer in het interieur, bijvoorbeeld op de matten of onder de stoel.</li>
				<li>Laat de geur zich verdelen terwijl je rijdt; de auto hoeft er niet voor dicht of open.</li>
				<li>Je hebt tot twee dagen geur per spraybeurt. Wil je het sterker, spray dan vaker; te sterk is met &eacute;&eacute;n spray minder zo opgelost.</li>
			</ol>

			<h2>Eerst fris, dan geur</h2>
			<?php
			$sim_vent = wp_get_attachment_image(
				102,
				'medium',
				false,
				array(
					'alt'     => 'Rond ventilatierooster in een donker autodashboard',
					'loading' => 'lazy',
					'sizes'   => '(max-width: 400px) 100vw, 360px',
				)
			);
			if ( $sim_vent ) {
				echo '<figure class="art-beeld">' . $sim_vent . '</figure>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<p>Autoparfum komt het best tot zijn recht in een auto die al schoon en droog is. Ruikt je auto muf, naar rook of naar je hond, dan maskeert een geur dat hooguit even. Pak daarom eerst de bron aan en voeg pas daarna een nieuwe geur toe.</p>
			<ul>
				<li><strong>Muffe lucht of beslagen ruiten:</strong> bijna altijd vocht. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/condens-vocht-auto/' ) ); ?>">vocht en condens uit de auto haalt</a>.</li>
				<li><strong>Muffe lucht uit de roosters zodra de ventilator aangaat:</strong> dan zit het in het ventilatiesysteem. Lees waarom je <a href="<?php echo esc_url( home_url( '/autoparfum/airco-stinkt-muffe-geur-auto/' ) ); ?>">airco stinkt en hoe je dat oplost</a>. Is het filter ouder dan een jaar, lees dan hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/interieurfilter-vervangen-muffe-geur/' ) ); ?>">het interieurfilter zelf vervangt</a>.</li>
				<li><strong>Beslagen ruiten en een klamme auto in de winter:</strong> de airco haalt ook dan vocht uit de lucht. Lees wanneer je <a href="<?php echo esc_url( home_url( '/autoparfum/airco-in-de-winter-gebruiken/' ) ); ?>">de airco in de winter aanzet</a> en waar de grenzen liggen.</li>
				<li><strong>Rooklucht:</strong> die zit in bekleding, hemel en interieurfilter. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/rooklucht-uit-de-auto/' ) ); ?>">rooklucht uit de auto haalt</a>.</li>
				<li><strong>Zoete vapelucht en een vettige film:</strong> damp van een e-sigaret zet zich als laagje op ruiten, dashboard en hemel. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/vapelucht-auto-e-sigaret-geur/' ) ); ?>">vapelucht uit de auto haalt</a>.</li>
				<li><strong>Een andere hardnekkige vieze geur:</strong> volg het <a href="<?php echo esc_url( home_url( '/autoparfum/vieze-geur-auto-verwijderen/' ) ); ?>">stappenplan om vieze geur te verwijderen</a>.</li>
				<li><strong>Zuiveringszout, azijn of koffiebonen proberen:</strong> lees eerst <a href="<?php echo esc_url( home_url( '/autoparfum/huismiddeltjes-geur-auto-zuiveringszout-azijn/' ) ); ?>">welke huismiddeltjes tegen geur in de auto iets doen</a> en welke je beter overslaat.</li>
				<li><strong>Hondengeur:</strong> grondig zuigen, reinigen en dekens goed laten drogen. Alles staat in <a href="<?php echo esc_url( home_url( '/autoparfum/hondengeur-uit-de-auto/' ) ); ?>">hondengeur uit de auto halen</a>.</li>
				<li><strong>Net een gebruikte auto gekocht:</strong> eerst het interieurfilter vervangen en per materiaal reinigen. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/tweedehands-auto-geur-verwijderen/' ) ); ?>">de geur van een tweedehands auto verwijdert</a>.</li>
				<li><strong>Je auto verkopen:</strong> een neutrale, droge cabine overtuigt een koper meer dan een parfumwolk. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/auto-verkopen-geur-interieur/' ) ); ?>">het interieur fris krijgt voor de bezichtiging</a>.</li>
				<li><strong>Auto die weken stilstaat:</strong> vocht blijft in de gesloten cabine hangen en ruikt bij de eerste rit muf. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/auto-lang-stilstaan-muffe-geur-voorkomen/' ) ); ?>">een muffe geur na lang stilstaan voorkomt</a>.</li>
				<li><strong>Etenslucht na een snelle hap onderweg:</strong> vet en kruimels zitten in de stof en de naden. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/eetgeur-fastfood-uit-auto-halen/' ) ); ?>">eetgeur en fastfoodlucht uit de auto haalt</a>.</li>
				<li><strong>Frituurlucht na de oliebollen:</strong> vetdamp slaat neer op stof, hemel en ruiten, en poedersuiker kruipt in elke naad. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/oliebollen-frituurlucht-auto-geur/' ) ); ?>">frituurlucht en vetvlekken uit de auto haalt</a>.</li>
				<li><strong>Gemorste jus of soep na het kerstdiner:</strong> vet en vocht trekken in de vloerbedekking en gaan in een warme, dichte auto ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/kerstdiner-eten-vervoeren-auto-geur/' ) ); ?>">eten vervoert zonder morsen en etenslucht daarna kwijtraakt</a>.</li>
				<li><strong>Rode wijn of bier in de bekleding:</strong> wijn laat een vlek achter, bier een zurige gistlucht. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/wijn-bier-gemorst-auto-vlek-geur/' ) ); ?>">gemorste wijn en bier uit stoel en kofferbak haalt</a> en flessen voortaan veilig vervoert.</li>
				<li><strong>Zweetlucht na het sporten:</strong> natte sportkleding, schoenen en een dichte tas trekken in matten en kofferbak. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/zweetlucht-sportgeur-auto/' ) ); ?>">zweetlucht en sportgeur uit de auto haalt</a>.</li>
				<li><strong>Zure lucht na gemorste melk of drank:</strong> eiwit en suiker zakken in de vulling van stoel of mat en gaan daar gisten. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/zure-geur-gemorste-melk-auto/' ) ); ?>">een zure melklucht uit de auto haalt</a>.</li>
				<li><strong>Muffe lucht uit de kofferbak:</strong> natte spullen en vocht onder de vloerplaat blijven in een dichte laadruimte hangen. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/kofferbak-stinkt-geur-verwijderen/' ) ); ?>">een stinkende kofferbak weer fris krijgt</a>.</li>
				<li><strong>Muffe lucht na een rit naar de milieustraat:</strong> tuinafval, grofvuil en lekkende zakken laten vocht en geur achter in de laadruimte. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/milieustraat-tuinafval-grofvuil-auto-geur/' ) ); ?>">tuinafval en grofvuil vervoert zonder geur in de auto</a>.</li>
				<li><strong>Stoelen die zelf stinken:</strong> zweet, gemorste drank en vocht trekken in de zitting en komen bij warm weer terug. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/autostoelen-geur-verwijderen/' ) ); ?>">geur uit autostoelen van stof en leer haalt</a>.</li>
				<li><strong>Stoelhoezen die muf ruiken:</strong> een hoes vangt zweet, vocht en kruimels op en wordt zelden zo vaak gewassen als een jas. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/stoelhoezen-auto-wassen-geur/' ) ); ?>">stoelhoezen wast en volledig droogt</a>.</li>
				<li><strong>Braaklucht na wagenziekte:</strong> maagzuur en voedselresten trekken in stof en vulling en worden na een dag juist sterker. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/braaksel-uit-auto-halen/' ) ); ?>">braaklucht uit de auto haalt</a>.</li>
				<li><strong>Water in de auto na regen of een lek:</strong> natte matten en vloerbedekking drogen in een gesloten cabine traag en gaan muf ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/natte-auto-lekkage-drogen-geur/' ) ); ?>">een lekkage opspoort en het interieur droogt</a>.</li>
				<li><strong>Muffe vloermatten:</strong> zand, regenwater en kruimels blijven in de matten hangen en gaan muf ruiken, ook als de rest van het interieur schoon is. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/autovloermatten-schoonmaken-geur/' ) ); ?>">rubberen en stoffen autovloermatten schoonmaakt</a>.</li>
				<li><strong>Kinderzitje dat zuur ruikt:</strong> melk, kruimels en zweet zakken in de hoes en het schuim van het zitje en gaan daar na een paar warme dagen zuur ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/kinderzitje-schoonmaken-geur/' ) ); ?>">een kinderzitje schoonmaakt en fris houdt</a>.</li>
				<li><strong>Benzinelucht na tanken of een jerrycan:</strong> gemorste brandstof trekt in het tapijt en de kofferbak, maar een sterke, aanhoudende lucht kan ook op een lek wijzen. Lees wanneer je <a href="<?php echo esc_url( home_url( '/autoparfum/benzinegeur-in-auto-oorzaken-verwijderen/' ) ); ?>">benzinegeur in de auto</a> zelf oplost en wanneer je naar de garage gaat.</li>
				<li><strong>Verwarming die naar stof of muf ruikt:</strong> de eerste koude ochtend brandt het zomerstof op de warmtewisselaar op en een vochtig filter geeft een bedompte lucht. Lees waarom je <a href="<?php echo esc_url( home_url( '/autoparfum/verwarming-stinkt-herfst-auto-geur/' ) ); ?>">verwarming stinkt in de herfst</a> en wanneer het onschuldig is.</li>
				<li><strong>Schimmel op rubbers, bekleding of onder de matten:</strong> een aardse lucht die na het drogen terugkomt, wijst op vocht dat ergens blijft staan. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/schimmel-in-auto-verwijderen-voorkomen/' ) ); ?>">schimmel in de auto herkent en kleine plekken aanpakt</a>.</li>
				<li><strong>Afval en rommel die blijven liggen:</strong> een lege fles in de deurzak, kruimels onder de stoel en een kleverige bekerhouder gaan bij warmte snel ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/afval-rommel-auto-opruimen-geur/' ) ); ?>">afval en rommel in de auto opruimt en de geur voorkomt</a>.</li>
				<li><strong>Hemelbekleding die rook en vocht vasthoudt:</strong> warme lucht stijgt op en het schuim in het dak werkt als een spons. Lees hoe je de <a href="<?php echo esc_url( home_url( '/autoparfum/hemelbekleding-schoonmaken-geur/' ) ); ?>">hemelbekleding schoonmaakt zonder dat de lijm loslaat</a>.</li>
				<li><strong>Natte jassen, sneeuw en strooizout in de winter:</strong> vocht dat via schoenen en kleding binnenkomt blijft bij gesloten ramen in matten en stof zitten, en zout houdt het vast. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/winter-auto-strooizout-natte-kleding-geur/' ) ); ?>">zoutvlekken weghaalt en de auto in de winter fris houdt</a>.</li>
				<li><strong>Scherpe of zoete lucht na een schoonmaakbeurt:</strong> reinigerresten en vocht in stof, hemel en roosters dampen bij warmte opnieuw uit. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/auto-ruikt-chemisch-na-schoonmaken/' ) ); ?>">reinigerslucht na het schoonmaken</a> kwijtraakt.</li>
				<li><strong>Zure lucht uit de gordels:</strong> zweet en huidvet trekken in de geweven band en rollen mee de automaat in, waar het warm en donker is. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/autogordels-schoonmaken-geur/' ) ); ?>">autogordels veilig schoonmaakt</a> zonder het weefsel te verzwakken.</li>
				<li><strong>Make-up op stoel of gordel:</strong> foundation en lippenstift bevatten vet en kleurstof, en met water alleen smeer je de vlek uit. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/make-up-vlekken-auto-verwijderen/' ) ); ?>">make-up vlekken uit de auto verwijdert</a> op stof, leer en gordel.</li>
				<li><strong>Lucht van rotte eieren:</strong> soms komt die uit de techniek, zoals de katalysator of de accu, soms van iets bedorvens onder een stoel of van stilstaand water. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/rotte-eieren-lucht-auto-zwavelgeur/' ) ); ?>">de bron van een zwavelgeur opspoort</a> en wanneer de garage aan zet is.</li>
				<li><strong>Brandlucht of schroeilucht:</strong> verbrand stof op de verwarming is onschuldig, een hete koppeling, rem of stekker niet altijd. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/brandlucht-in-auto-schroeilucht-oorzaken/' ) ); ?>">de soorten brandlucht uit elkaar houdt</a> en wanneer je direct stopt.</li>
				<li><strong>Rubberlucht van nieuwe matten of banden:</strong> meestal onschuldig en met luchten en afwassen te verhelpen. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/rubbergeur-auto-nieuwe-matten-banden/' ) ); ?>">rubbergeur in de auto herkent en sneller kwijtraakt</a>.</li>
				<li><strong>Zoete, stroopachtige lucht:</strong> vaak is het koelvloeistof die via de verwarming de cabine in komt, soms gewoon gemorste frisdrank onder een stoel. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/zoete-geur-in-auto-koelvloeistof/' ) ); ?>">een koelvloeistoflek herkent</a> en wanneer je de auto laat staan.</li>
				<li><strong>Scherpe urinelucht of rottingsgeur:</strong> in de herfst en winter zoeken muizen een droge plek, vaak bij het interieurfilter of onder de motorkap. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/muizen-in-auto-geur-dode-muis/' ) ); ?>">een nest of dode muis veilig opruimt</a> en de lucht daarna uit het interieur haalt.</li>
				<li><strong>Plasongelukje van kind of huisdier:</strong> de plek droogt op, maar de lucht komt bij vochtig weer terug. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/urinegeur-uit-auto-halen/' ) ); ?>">urinegeur uit stoel, mat en bekleding haalt</a> met het juiste middel en goed drogen.</li>
				<li><strong>Vette waas op de ruiten:</strong> de film op de binnenkant van het glas bestaat uit rookresten, uitdamping en vet, dezelfde stoffen die je ruikt. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/autoruiten-binnenkant-schoonmaken-waas/' ) ); ?>">de binnenkant van je autoruiten streeploos schoonmaakt</a> en waarom het glas daarna minder snel beslaat.</li>
				<li><strong>IJs aan de binnenkant van de ruit:</strong> dat is bevroren condens, dus te veel vocht in de cabine. Lees <a href="<?php echo esc_url( home_url( '/autoparfum/ijs-binnenkant-autoruit/' ) ); ?>">waar het vocht vandaan komt en hoe je het ijs veilig verwijdert</a>.</li>
				<li><strong>Elke ochtend klamme lucht en beslagen glas:</strong> is de auto al droog en komt er geen water binnen, dan helpt een vochtvreter bij het laatste restje. Lees <a href="<?php echo esc_url( home_url( '/autoparfum/vochtvreter-auto-gebruiken/' ) ); ?>">welke soort in de auto past en waar je hem veilig neerlegt</a>.</li>
				<li><strong>Dof of plakkerig dashboard:</strong> stof en een oude laag cockpitspray houden geur vast en dampen uit zodra de zon erop staat. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/dashboard-schoonmaken-plakkerig-kunststof/' ) ); ?>">het dashboard en plakkerig kunststof schoonmaakt</a> zonder de toplaag te beschadigen.</li>
				<li><strong>Stof en een kleverige laag in de roosters:</strong> die blaas je bij elke rit de cabine in. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/ventilatieroosters-auto-schoonmaken/' ) ); ?>">de ventilatieroosters schoonmaakt</a> met een kwast, een stofzuiger en een licht vochtige doek.</li>
				<li><strong>Vislucht na gelekte vis of aas:</strong> visvocht zakt diep in de mat en ruikt bij warmte steeds opnieuw. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/vislucht-in-auto-verwijderen/' ) ); ?>">vislucht uit bekleding en kofferbak haalt</a> en waarom goed drogen de belangrijkste stap is.</li>
				<li><strong>Bedompte lucht of beslagen ruiten:</strong> wie vergeet de recirculatieknop uit te zetten, blaast steeds dezelfde vochtige lucht rond. Lees <a href="<?php echo esc_url( home_url( '/autoparfum/recirculatie-auto-ventilatie-geur/' ) ); ?>">wanneer je recirculatie gebruikt en wanneer niet</a>, en waarom buitenlucht de standaard is.</li>
				<li><strong>Vettige lucht rond de bestuurdersplek:</strong> huidvet, zweet en handcrème hopen zich op in de stuurrand en de pook en ruiken zodra het interieur warm wordt. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/stuur-schoonmaken-leer-geur/' ) ); ?>">een leren, kunststof of alcantara stuur schoonmaakt</a>, inclusief pook en hendels.</li>
				<li><strong>Zoetzure lucht naast je stoel:</strong> opgedroogde koffie in de bekerhouder, kruimels in de naden en een vergeten flesje in het armsteunvak gaan gisten zodra het warm wordt. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/middenconsole-bekerhouders-schoonmaken-geur/' ) ); ?>">middenconsole en bekerhouders schoonmaakt</a>, inclusief deurvakken en plakkerige resten.</li>
				<li><strong>Naalden en muffe lucht na de kerstboom:</strong> een echte boom laat naalden, hars en een natte stam achter in de kofferbak, en dat vocht ruikt een week later muf. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/kerstboom-vervoeren-auto-naalden-hars/' ) ); ?>">een kerstboom vervoert zonder naalden en hars in je auto</a>, en hoe je daarna alles weer droog en schoon krijgt.</li>
				<li><strong>Bedompte lucht na de wintersport:</strong> natte skikleding en klamme skischoenen staan uren in een warme, gesloten auto, en thuis ruik je dat in matten en bekleding. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/wintersport-auto-skikleding-geur/' ) ); ?>">natte skispullen slim vervoert en de auto na de wintersport weer droog krijgt</a>.</li>
				<li><strong>Muffe walm uit de dakkoffer:</strong> smeltwater, zand en natte spullen blijven in een dichte koffer hangen en de lucht trekt in je bagage. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/dakkoffer-schoonmaken-muffe-geur/' ) ); ?>">een dakkoffer schoonmaakt en goed laat drogen</a> voordat je hem opbergt.</li>
				<li><strong>Werkbus die muf of naar kit ruikt:</strong> natte werkkleding, open verpakkingen en een vochtige laadvloer geven samen geur af, ook als de cabine schoon is. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/werkbus-bestelbus-schoonmaken-geur/' ) ); ?>">de laadruimte en cabine van een bestelbus schoonmaakt</a> en daarna fris houdt.</li>
				<li><strong>Camper of caravan die muf uit de stalling komt:</strong> vochtige kussens, een klein lek of een opgedroogde sifon geven elk een andere lucht. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/muffe-geur-camper-caravan-winterstalling/' ) ); ?>">de muffe geur uit je camper of caravan haalt</a> en hem in de winter droog houdt.</li>
				<li><strong>Muffe lucht in een cabrio:</strong> een dak dat nat is opgevouwen of een verstopte afvoer bij de kap houdt vocht vast. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/cabrio-softtop-schoonmaken-muffe-geur/' ) ); ?>">de softtop schoonmaakt en de auto droog stalt</a>.</li>
				<li><strong>Modder van schoenen, sport of hond:</strong> nat wrijven duwt de klei dieper in de stof, en vocht onder het tapijt gaat na een paar dagen muf ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/modder-auto-verwijderen/' ) ); ?>">modder uit stoel, vloer en kofferbak haalt</a>.</li>
				<li><strong>Vastgevroren portier en een vochtige vloer:</strong> een vieze of versleten deurrubber laat bij elke bui wat water binnen, en dat ruik je later in de matten. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/deurrubbers-auto-onderhouden-geur/' ) ); ?>">deurrubbers schoonmaakt en onderhoudt, zodat je auto droog en fris blijft</a>.</li>
				<li><strong>Slootlucht zodra je de voorruit sproeit:</strong> oud water in het reservoir van de ruitensproeier gaat stinken, en de luchtinlaat zuigt die lucht zo de cabine in. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/ruitensproeier-stinkt-geur-auto/' ) ); ?>">het reservoir schoonmaakt en voorkomt dat de lucht terugkomt</a>.</li>
				<li><strong>Uitlaatlucht in de cabine:</strong> dat is geen geur om te overstemmen, want uitlaatgassen bevatten onder meer koolmonoxide. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/uitlaatgaslucht-in-auto-oorzaken/' ) ); ?>">herkent of de lucht van het verkeer of van je eigen auto komt en wat je direct doet</a>.</li>
				<li><strong>Muffe lucht na het stomen:</strong> stoom maakt vuil en geur los uit stof, maar vocht dat achterblijft gaat binnen een paar dagen muf ruiken. Lees <a href="<?php echo esc_url( home_url( '/autoparfum/auto-interieur-stomen-stoomreiniger/' ) ); ?>">waar stoom wel en niet geschikt voor is en hoe je goed laat drogen</a>.</li>
				<li><strong>Zand en kruimels onder de stoelen:</strong> wat de stofzuiger laat liggen, neemt vocht op uit natte schoenen en jassen en gaat op den duur muf ruiken. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/auto-stofzuigen-interieur-grondig/' ) ); ?>">de auto in een vaste volgorde stofzuigt, ook onder de stoelrails en in de naden</a>.</li>
				<li><strong>Muffe lucht uit de ventilatie na de herfst:</strong> bladeren verstoppen de afvoer onder de voorruit, het water blijft staan en gaat rotten, en de luchtinlaat zuigt die lucht zo de cabine in. Lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/waterafvoer-voorruit-bladeren-schoonmaken/' ) ); ?>">de waterafvoer onder de voorruit vrijmaakt en test met water</a>.</li>
				<li><strong>Zure lucht na gemorste koffie:</strong> koffie met melk of suiker verzuurt in de bekleding en ruikt pas na een paar dagen. Begin koud, dep en spoel, en laat alles goed drogen. Zo haal je <a href="<?php echo esc_url( home_url( '/autoparfum/koffie-gemorst-auto-vlek-geur/' ) ); ?>">een koffievlek en de geur uit stoel en vloer</a>.</li>
				<li><strong>Leaseauto of huurauto inleveren:</strong> een rook-, honden- of vochtgeur valt bij de inspectie direct op, en snel overspuiten wekt eerder argwaan. Begin een week van tevoren en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/leaseauto-inleveren-interieur-geur/' ) ); ?>">het interieur schoon en geurvrij oplevert</a>.</li>
				<li><strong>Hondenharen en kattenharen in de bekleding:</strong> haren haken zich vast in de stof en houden huidvet en vocht vast, en daar komt een muffe dierengeur vandaan. Maak ze eerst los met een rubberen handschoen en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/huisdierharen-auto-verwijderen/' ) ); ?>">huisdierharen uit stoel en kofferbak haalt</a>.</li>
				<li><strong>Doffe, glimmende leren stoelen:</strong> huidvet en zweet blijven op het leer liggen en geven na een tijd een zurige lucht in de naden. Reinig met weinig vocht, laat goed drogen en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/leren-autostoelen-onderhouden/' ) ); ?>">leren autostoelen reinigt en voedt</a>.</li>
				<li><strong>Stallucht na de manege of boerderij:</strong> mest, modder en hooi komen mee met laarzen en rijspullen en nestelen zich in tapijt en matten. Laat mest eerst opdrogen, borstel en zuig het weg en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/stallucht-mest-auto-geur-verwijderen/' ) ); ?>">stallucht uit de auto haalt</a>.</li>
				<li><strong>Kruitlucht na oud en nieuw:</strong> vuurwerkrook hecht zich aan jassen, matten en stoelbekleding, en as en snippers komen mee met je schoenen. Lucht de auto, zuig as eerst droog weg en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/vuurwerk-kruitlucht-auto/' ) ); ?>">vuurwerklucht uit de auto haalt</a>.</li>
				<li><strong>Kauwgom en gesmolten snoep:</strong> plakresten trekken stof en haren aan en geven bij warm weer een zoetzure lucht. Maak kauwgom eerst hard met ijs, los suiker op met lauw water en lees hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/kauwgom-snoep-auto-verwijderen/' ) ); ?>">kauwgom en snoep uit de bekleding haalt</a>.</li>
			</ul>
			<p>Is de auto fris, dan doen een paar sprays op de matten of onder de stoel de rest.</p>

			<h2>Welke geur kies je?</h2>
			<p>Onze collectie is bewust klein. <a href="<?php echo esc_url( home_url( '/product/creamy-vanilla-autoparfum/' ) ); ?>">Creamy Vanilla</a> is warm en zoet, fijn op koude dagen en rustige ritten. <a href="<?php echo esc_url( home_url( '/product/juicy-green-apple-autoparfum/' ) ); ?>">Juicy Green Apple</a> is fris en fruitig. Twijfel je? De <a href="<?php echo esc_url( home_url( '/geurwijzer/' ) ); ?>">geurwijzer</a> helpt je in &eacute;&eacute;n vraag kiezen. Wil je het per situatie bekijken, gebruik dan het keuzeschema in <a href="<?php echo esc_url( home_url( '/autoparfum/welke-geur-voor-in-de-auto/' ) ); ?>">welke geur voor in de auto</a>.
			<?php if ( $sim_set_prijs > 0 ) : ?>
				Of neem ze allebei met de <a href="<?php echo esc_url( $sim_duo->get_permalink() ); ?>">2+1 set</a>: je krijgt er dan automatisch een extra Juicy Green Apple gratis bij.
			<?php endif; ?>
			</p>
			<h3>Wisselen per seizoen</h3>
			<p>In de herfst en winter, als de ramen dicht blijven en de verwarming aan staat, voelt een warme geur als Creamy Vanilla vertrouwd. In het voorjaar en de zomer, of na een grondige schoonmaakbeurt, past een frisse groene geur als Juicy Green Apple vaak beter. Met twee flesjes in het handschoenenkastje wissel je per seizoen of per stemming. Wat je per seizoen verder anders doet met vocht, hitte en doseren, lees je in <a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-per-seizoen/' ) ); ?>">autoparfum per seizoen</a>. Zit de oude geur nog in de matten, lees dan eerst hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/autogeur-wisselen-nieuwe-geur/' ) ); ?>">van autogeur wisselt zonder geurmix</a>.</p>
			<p>Wil je weten welke vorm bij jouw ritten past, lees dan hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/beste-autoparfum-kiezen/' ) ); ?>">de beste autoparfum kiest</a>. Zoek je een geur voor iemand anders, dan helpen onze tips voor <a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-cadeau/' ) ); ?>">autoparfum als cadeau</a>.</p>

			<h2>Veelgestelde vragen over autoparfum</h2>
			<h3>Hoe lang blijft autoparfum ruiken?</h3>
			<p>Tot twee dagen per spraybeurt, afhankelijk van je auto, ventilatie en hoeveel je sprayt. Wat de duur precies bepaalt, lees je in <a href="<?php echo esc_url( home_url( '/autoparfum/hoe-lang-blijft-autoparfum-hangen/' ) ); ?>">hoe lang blijft autoparfum hangen</a>. Ga je uren achter elkaar rijden, lees dan hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/lange-autorit-auto-fris-houden/' ) ); ?>">de auto op een lange autorit fris houdt</a>.</p>
			<h3>Is autoparfum veilig voor mijn interieur?</h3>
			<p>Onze sprays zijn vlekvrij getest op leer, stof en kunststof. Spray niet direct op schermen of glas; dat is niet nodig voor de werking. Wat je per materiaal wel en niet doet, lees je in <a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-veilig-leer-stof-kunststof/' ) ); ?>">autoparfum veilig gebruiken op leer, stof en kunststof</a>.</p>
			<h3>Wat is het verschil met een luchtverfrisser?</h3>
			<p>Een klassieke luchtverfrisser of geurhanger geeft continu geur af, of je dat nu wilt of niet. Autoparfum doseer je zelf, net als een parfum: jij bepaalt hoeveel en waar je sprayt.</p>
			<h3>Is een auto luchtje hetzelfde als autoparfum?</h3>
			<p>In de praktijk gebruiken mensen auto luchtje, autogeur en auto geurtje voor elke geur in de auto, van een boompje aan de spiegel tot een spray. Autoparfum is de sprayvorm: je spuit hem zelf op de matten of onder de stoel, doseert hoeveel je wilt en er hangt niets in je zicht.</p>
			<h3>Waar spray je autoparfum het beste?</h3>
			<p>Op de matten, onder de stoelen of op stoffen bekleding. Daar verdeelt de geur zich rustig door de auto terwijl je rijdt. Schermen en glas sla je over. Hoeveel sprays genoeg zijn en wanneer je het best spuit, lees je in <a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-spuiten-waar-en-hoeveel/' ) ); ?>">autoparfum spuiten: waar, hoeveel en wanneer</a>.</p>
			<h3>Helpt autoparfum tegen een muffe lucht?</h3>
			<p>Alleen als afwerking. Een muffe lucht komt vrijwel altijd door vocht, dus droog de auto eerst. Anders komt de muffe lucht terug zodra de geur is uitgewerkt.</p>
			<h3>Welke auto geurtjes passen bij een auto waar vaak anderen in zitten?</h3>
			<p>Lichte, frisse auto geurtjes vallen bij de meeste mensen goed. Een warme geur zoals Creamy Vanilla kan ook, zolang je zuinig spuit: een of twee sprays op de matten, een kwartier voordat je iemand ophaalt. Rijd je met klanten, collega's of in een poolauto, lees dan hoe je <a href="<?php echo esc_url( home_url( '/autoparfum/zakelijke-auto-geur-passagiers/' ) ); ?>">een zakelijke auto fris houdt voor passagiers</a>. Twijfel je over de geur zelf, dan helpt de <a href="<?php echo esc_url( home_url( '/geurwijzer/' ) ); ?>">geurwijzer</a>.</p>
			<h3>Hoeveel kost autoparfum?</h3>
			<p>
			<?php if ( $sim_prijzen && 1 === count( array_unique( $sim_prijzen ) ) ) : ?>
				Bij Tropical Fresh kost een flesje van 60 ml <?php echo wp_kses_post( wc_price( reset( $sim_prijzen ) ) ); ?>.
			<?php elseif ( $sim_prijzen ) : ?>
				<?php
				$sim_delen = array();
				foreach ( $sim_products as $p ) {
					$sim_delen[] = esc_html( sim_short_name( $p ) ) . ' kost ' . wc_price( $sim_prijzen[ $p->get_slug() ] );
				}
				echo wp_kses_post( implode( ' en ', $sim_delen ) ) . ', per flesje van 60 ml.';
				?>
			<?php else : ?>
				De actuele prijzen vind je bij <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">de geuren</a>.
			<?php endif; ?>
			<?php if ( $sim_set_prijs > 0 ) : ?>
				De <a href="<?php echo esc_url( $sim_duo->get_permalink() ); ?>">2+1 set</a> met drie flesjes kost <?php echo wp_kses_post( wc_price( $sim_set_prijs ) ); ?>.
			<?php endif; ?>
				De verzending is in Nederland altijd gratis.
			</p>

			<h2>Verder lezen</h2>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/vieze-geur-auto-verwijderen/' ) ); ?>">Vieze geur in je auto verwijderen: het stappenplan</a>. Van rooklucht tot hondengeur, eerst de bron weg.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/beste-autoparfum-kiezen/' ) ); ?>">Beste autoparfum kiezen</a>. Spray, geurhanger en ventilatieclip eerlijk vergeleken.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/nieuwe-auto-geur/' ) ); ?>">De nieuwe-autogeur terughalen</a>. Waar die showroomlucht vandaan komt en hoe je hem terugbrengt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-cadeau/' ) ); ?>">Autoparfum als cadeau</a>. Voor wie het past en hoe je een geur kiest voor iemand anders.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/hondengeur-uit-de-auto/' ) ); ?>">Hondengeur uit de auto halen</a>. Grondig schoonmaken, drogen en fris houden als je hond meerijdt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/condens-vocht-auto/' ) ); ?>">Vocht en condens in de auto</a>. Waar het vocht zit, hoe je de auto droogt en de muffe lucht voorkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/hoe-lang-blijft-autoparfum-hangen/' ) ); ?>">Hoe lang blijft autoparfum hangen?</a> Wat warmte, ventilatie en geurgewenning met je autogeur doen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/rooklucht-uit-de-auto/' ) ); ?>">Rooklucht uit de auto halen</a>. Reinigen, interieurfilter vervangen en de restgeur laten absorberen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/interieur-schoonmaken-checklist/' ) ); ?>">Interieur van je auto schoonmaken: de checklist</a>. Zone voor zone van boven naar beneden, en pas daarna een geur.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-per-seizoen/' ) ); ?>">Autoparfum per seizoen</a>. Lente, zomer, herfst en winter: wat je per seizoen anders doet voor een frisse auto.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-spuiten-waar-en-hoeveel/' ) ); ?>">Autoparfum spuiten: waar, hoeveel en wanneer</a>. De beste plekken, het juiste aantal sprays en het goede moment.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/tweedehands-auto-geur-verwijderen/' ) ); ?>">Tweedehands auto geur verwijderen</a>. Van de geur van de vorige eigenaar naar een neutrale, frisse auto in zes stappen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/airco-stinkt-muffe-geur-auto/' ) ); ?>">Airco stinkt: muffe geur uit de ventilatie halen</a>. Interieurfilter, verdamper en afvoer: zo komt er weer schone lucht uit de roosters.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/eetgeur-fastfood-uit-auto-halen/' ) ); ?>">Eetgeur en fastfoodlucht uit de auto halen</a>. De bron vinden, per materiaal reinigen, de restgeur neutraliseren en pas daarna een geur.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/zweetlucht-sportgeur-auto/' ) ); ?>">Zweetlucht en sportgeur uit de auto halen</a>. Vochtige sportspullen eruit, per materiaal reinigen, de restgeur absorberen en pas daarna een frisse spray.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/zure-geur-gemorste-melk-auto/' ) ); ?>">Zure melklucht en gemorste drank uit de auto halen</a>. Direct deppen met koud water, per materiaal reinigen, zuiveringszout of enzymreiniger en pas na het drogen een spray.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/kofferbak-stinkt-geur-verwijderen/' ) ); ?>">Kofferbak stinkt: muffe geur uit de kofferbak halen</a>. Leegmaken, de bron onder de vloerplaat vinden, drogen, neutraliseren en pas daarna een spray.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autostoelen-geur-verwijderen/' ) ); ?>">Geur uit autostoelen verwijderen: stof en leer</a>. Bron zoeken, stofzuigen, per materiaal deppen, volledig drogen en pas daarna een frisse afwerking.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-veilig-leer-stof-kunststof/' ) ); ?>">Autoparfum veilig gebruiken op leer, stof en kunststof</a>. Afstand houden, klein beginnen, een testplek kiezen en per materiaal weten wat je wel en niet doet.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/lange-autorit-auto-fris-houden/' ) ); ?>">Lange autorit: zo houd je de auto onderweg fris</a>. Opruimen en op tijd spuiten voor vertrek, luchten bij elke stop en de auto resetten na aankomst.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/auto-verkopen-geur-interieur/' ) ); ?>">Auto verkopen: zo ruikt je interieur fris tijdens de bezichtiging</a>. Eerst de bron weg, interieurfilter vervangen, goed luchten en pas als laatste een lichte spraybeurt op de matten.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/auto-lang-stilstaan-muffe-geur-voorkomen/' ) ); ?>">Auto lang stilstaan: zo voorkom je een muffe geur</a>. Droog en leeg stallen met een vochtvreter erin, af en toe luchten, en na de stilstand eerst ventileren en drogen voordat je een geur toevoegt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/braaksel-uit-auto-halen/' ) ); ?>">Braaksel in de auto: zo haal je de geur eruit</a>. Direct scheppen en deppen, per materiaal reinigen, zuiveringszout of enzymreiniger, volledig drogen en pas daarna een lichte spraybeurt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/natte-auto-lekkage-drogen-geur/' ) ); ?>">Natte auto na regen of lekkage: zo droog je het interieur</a>. Lek opsporen bij rubbers en afvoergaten, matten eruit, stap voor stap drogen met luchtstroom en een vochtvreter, en pas daarna een lichte geur.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autovloermatten-schoonmaken-geur/' ) ); ?>">Autovloermatten schoonmaken: muffe geur uit je matten halen</a>. Rubber uitkloppen, afspoelen en schrobben, stof grondig stofzuigen en deppen, de vloer eronder controleren en pas op droge matten een paar sprays.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/zakelijke-auto-geur-passagiers/' ) ); ?>">Zakelijke auto: zo ruikt je auto fris voor klanten en collega's</a>. Afval elke dag eruit, bewust eten onderweg, afspraken in een poolauto en een kwartier voor het ophalen een of twee sprays op de matten.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/kinderzitje-schoonmaken-geur/' ) ); ?>">Kinderzitje schoonmaken: zure geur en gemorste drank verwijderen</a>. Eerst de handleiding van de fabrikant, hoes wassen, schuim deppen, alles echt laten drogen en nooit op het zitje of de gordels spuiten.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoparfum-te-sterk-geur-verzachten/' ) ); ?>">Autoparfum te sterk: zo verzacht je een overheersende autogeur</a>. Portieren open en doorluchten, natte plek deppen, matten buiten leggen, zuiveringszout op stof, en de volgende keer opbouwen met twee sprays op de voormatten.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/benzinegeur-in-auto-oorzaken-verwijderen/' ) ); ?>">Benzinegeur in de auto: oorzaken, veiligheid en geur verwijderen</a>. Eerst de veiligheid: bij een sterke, aanhoudende lucht naar de garage; is de bron onschuldig of weg, dan ventileren, deppen, zuiveringszout en pas daarna een lichte spray.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/verwarming-stinkt-herfst-auto-geur/' ) ); ?>">Verwarming stinkt in de herfst: stoflucht en muffe geur uit de auto halen</a>. Korte stoflucht is normaal, muf wijst op filter of vocht, brandlucht is voor de garage; interieurfilter vervangen, roosters zuigen en de verwarming laten doorlopen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/geurgewenning-auto-neus-went/' ) ); ?>">Geurgewenning in de auto: waarom je je eigen autogeur niet meer ruikt</a>. Je neus dempt elke constante geur; met de portiertest of een tweede neus weet je wat passagiers ruiken en voorkom je dat je te veel spuit.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/schimmel-in-auto-verwijderen-voorkomen/' ) ); ?>">Schimmel in de auto: herkennen, verwijderen en voorkomen</a>. Eerst de vochtbron zoeken, kleine plekken droog zuigen en mild reinigen, grondig nadrogen en bij grote of terugkerende plekken naar de garage.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/elektrische-auto-geur-interieur/' ) ); ?>">Elektrische auto: geur in een stille cabine fris houden</a>. Zonder motorgeluid en uitlaatlucht valt elke lucht op; vocht door korte ritten, een vol interieurfilter en snacks bij het laden zijn de vaakste bronnen, dus luchten, filter checken en spaarzaam spuiten.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/afval-rommel-auto-opruimen-geur/' ) ); ?>">Afval en rommel in de auto: opruimen en geur voorkomen</a>. Waar rommel zich verstopt, hoe je de auto in een kwartier leeg en schoon krijgt en welke gewoontes voorkomen dat het weer vol raakt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/hemelbekleding-schoonmaken-geur/' ) ); ?>">Hemelbekleding schoonmaken: geur en vlekken uit het dak van je auto</a>. Droog stofzuigen, vlekken deppen met een uitgewrongen doek, nooit schrobben of stomen en het dak volledig laten drogen voordat je de auto sluit.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/winter-auto-strooizout-natte-kleding-geur/' ) ); ?>">Winter in de auto: strooizout, natte jassen en muffe geur voorkomen</a>. Waarom de auto in de winter sneller gaat ruiken, hoe je zoutvlekken uit matten dept, slim ventileert zonder kou en met een routine van tien minuten per week de cabine droog houdt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/ozonbehandeling-auto-geur/' ) ); ?>">Ozonbehandeling voor de auto: wat het doet, wanneer het zinvol is en wat je daarna doet</a>. Ozon breekt ingesleten rook- en schimmelgeur af, maar alleen in een auto die al schoon en droog is; daarna luchten, het interieurfilter vervangen en pas na een paar dagen een lichte geur.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/interieurfilter-vervangen-muffe-geur/' ) ); ?>">Interieurfilter vervangen: zelf doen tegen muffe geur uit de ventilatie</a>. Waar het filter zit, hoe je een verzadigd filter herkent, in vijf stappen zelf wisselen, hoe vaak het moet en wat een nieuw filter niet oplost.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/auto-ruikt-chemisch-na-schoonmaken/' ) ); ?>">Auto ruikt chemisch na schoonmaken: zo verdwijnt de reinigerslucht</a>. Waar de scherpe of zoete lucht vandaan komt, residu naspoelen, alles drogen, de ventilatie doorblazen en pas daarna een lichte spray.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autogordels-schoonmaken-geur/' ) ); ?>">Autogordels schoonmaken: geur en vuil uit veiligheidsgordels halen</a>. Waarom de band gaat ruiken, wat je nooit mag gebruiken, reinigen met een mild sopje, naspoelen, volledig laten drogen en de automaat schoon laten oprollen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/rotte-eieren-lucht-auto-zwavelgeur/' ) ); ?>">Rotte eierenlucht in de auto: oorzaken van zwavelgeur en wat je doet</a>. Techniek of interieur onderscheiden, katalysator en accu naar de garage, bedorven resten en stilstaand water opsporen, reinigen, drogen en ventileren.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/brandlucht-in-auto-schroeilucht-oorzaken/' ) ); ?>">Brandlucht in de auto: oorzaken van schroeilucht en wat je doet</a>. Wanneer je direct stopt, zes soorten schroeilucht herkennen, de bron opsporen en de geur daarna uit textiel, hemelbekleding en ventilatie halen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/zoete-geur-in-auto-koelvloeistof/' ) ); ?>">Zoete geur in de auto: koelvloeistof herkennen en wat je doet</a>. Vijf signalen van een lek, wanneer je direct stopt, wat je zelf controleert en hoe je de waas en de lucht daarna uit de cabine haalt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/muizen-in-auto-geur-dode-muis/' ) ); ?>">Muizen in de auto: geur van een nest of dode muis verwijderen</a>. Sporen herkennen, de plekken waar ze zitten, hygiënisch opruimen, urinelucht uit textiel en ventilatie halen, knaagschade controleren en nieuwe muizen voorkomen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/urinegeur-uit-auto-halen/' ) ); ?>">Urinegeur in de auto: plas van kind of huisdier uit stoel en bekleding halen</a>. Waarom de lucht terugkomt, vocht opnemen, het juiste middel kiezen, werken per materiaal, grondig drogen en oude plekken opsporen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autoruiten-binnenkant-schoonmaken-waas/' ) ); ?>">Autoruiten binnenkant schoonmaken: vette waas en aanslag van het glas halen</a>. Waar de film vandaan komt, wat je nodig hebt, streeploos werken in zeven stappen, de onderrand van de voorruit, de achterruit met verwarmingsdraden en getinte folie.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/dashboard-schoonmaken-plakkerig-kunststof/' ) ); ?>">Dashboard schoonmaken: plakkerig kunststof, stof en geur aanpakken</a>. Waarom kunststof dof en kleverig wordt, wat je nodig hebt, het stappenplan, roosters, scherm, stuur en bekerhouders, en wat je doet met plakkerige knoppen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/vislucht-in-auto-verwijderen/' ) ); ?>">Vislucht in de auto verwijderen: bekleding en kofferbak</a>. Waarom vislucht blijft hangen, wat je in de eerste tien minuten doet, het stappenplan met enzymreiniger en drogen, wat je beter niet doet en hoe je het voorkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/recirculatie-auto-ventilatie-geur/' ) ); ?>">Recirculatie in de auto: wanneer gebruik je het en wat doet het met geur</a>. Wat de recirculatiestand doet, wanneer hij handig is en wanneer niet, de link met een muffe airco, de automatische stand en praktische vuistregels.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/stuur-schoonmaken-leer-geur/' ) ); ?>">Stuur schoonmaken: vettige laag en geur van leer, kunststof en alcantara halen</a>. Waarom een stuur zo snel vies wordt, welk materiaal je hebt, het stappenplan, pook en hendels, en hoe het stuur langer schoon blijft.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/middenconsole-bekerhouders-schoonmaken-geur/' ) ); ?>">Middenconsole en bekerhouders schoonmaken: plakkerige resten en geur verwijderen</a>. Waarom de console gaat ruiken, wat je nodig hebt, het stappenplan in zeven stappen, vaste bekerhouders, pook, deurvakken en hoe je het netjes houdt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/kerstboom-vervoeren-auto-naalden-hars/' ) ); ?>">Kerstboom in de auto vervoeren: naalden en hars voorkomen</a>. Waarom een boom je interieur vies maakt, hoe je de auto voorbereidt, binnen of op het dak, en hoe je naalden, hars en vocht na afloop verwijdert.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/wintersport-auto-skikleding-geur/' ) ); ?>">Wintersport met de auto: skikleding en geur voorkomen</a>. Waarom natte skispullen zo ruiken, de auto klaarmaken voor vertrek, ventileren onderweg, skischoenen en kleding inpakken voor de terugweg en wat je thuis direct doet.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/deurrubbers-auto-onderhouden-geur/' ) ); ?>">Deurrubbers onderhouden: vastvriezen en muffe geur voorkomen</a>. Hoe rubbers geur veroorzaken, slechte rubbers herkennen, schoonmaken en verzorgen stap voor stap, de winter en wanneer je ze vervangt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/ruitensproeier-stinkt-geur-auto/' ) ); ?>">Ruitensproeier stinkt: muffe geur uit het reservoir halen</a>. Waarom je de sproeier binnen ruikt, drie geuren en hun oorzaak, het reservoir schoonmaken stap voor stap, wat je beter niet doet en minder geur tijdens het sproeien.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/uitlaatgaslucht-in-auto-oorzaken/' ) ); ?>">Uitlaatgaslucht in de auto: oorzaken en wat je doet</a>. Eerst de veiligheid, van buiten of van je eigen auto, veelvoorkomende oorzaken, uitlaatlucht van het verkeer voor je en de restgeur uit het interieur halen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/auto-interieur-stomen-stoomreiniger/' ) ); ?>">Auto-interieur stomen: wanneer het helpt en waar je oppast</a>. Wat stoom doet, waar het goed werkt, waar je voorzichtig bent (leer, hemelbekleding, elektronica, gordels), een stappenplan en muffe geur voorkomen na het stomen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/auto-stofzuigen-interieur-grondig/' ) ); ?>">Auto stofzuigen: zo zuig je het interieur grondig, ook op lastige plekken</a>. Waarom stofzuigen ook om geur draait, wat je nodig hebt, de vaste volgorde van matten tot kofferbak, huisdierharen, strooizout en roosters, en hoe vaak je het doet.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/waterafvoer-voorruit-bladeren-schoonmaken/' ) ); ?>">Bladeren onder de voorruit: waterafvoer schoonmaken tegen muffe geur</a>. Waarom bladeren voor geur zorgen, een verstopte afvoer herkennen, schoonmaken in vijf stappen, de geur daarna uit de cabine halen en de afvoer vrij houden.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/koffie-gemorst-auto-vlek-geur/' ) ); ?>">Koffie gemorst in de auto: vlek en geur uit stoel en vloer halen</a>. Waarom koffie later gaat stinken, de eerste vijf minuten na het morsen, de vlek per materiaal verwijderen en morsen voorkomen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/leaseauto-inleveren-interieur-geur/' ) ); ?>">Leaseauto of huurauto inleveren: interieur schoon en geurvrij opleveren</a>. Waarom geur meetelt bij het inleveren, een planning vanaf een week van tevoren, veelvoorkomende geurproblemen en een checklist voor de inleverdag.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/huisdierharen-auto-verwijderen/' ) ); ?>">Huisdierharen in de auto: hond- en kattenharen uit stoel en kofferbak halen</a>. Waarom haren zo vast blijven zitten, losmaken voor het zuigen, de aanpak per materiaal en haren voorkomen na elke rit.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/leren-autostoelen-onderhouden/' ) ); ?>">Leren autostoelen onderhouden: reinigen en voeden zonder uitdrogen</a>. Waarom leer onderhoud nodig heeft, stap voor stap stofzuigen, reinigen, drogen en voeden, hoe vaak je dat doet en welke fouten je vermijdt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/stallucht-mest-auto-geur-verwijderen/' ) ); ?>">Stallucht in de auto: mest, modder en paardengeur verwijderen</a>. Waar stallucht vandaan komt, mest en modder uit matten en bekleding halen, lastige plekken als kofferbak en ventilatie, en voorkomen na elk bezoek.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/vuurwerk-kruitlucht-auto/' ) ); ?>">Vuurwerk en kruitlucht in de auto: geur na oud en nieuw verwijderen</a>. Waar de kruitlucht vandaan komt, in vier stappen van luchten tot interieurfilter, en hoe je het bij de volgende jaarwisseling voorkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/kauwgom-snoep-auto-verwijderen/' ) ); ?>">Kauwgom en snoep in de auto: plakresten uit stoel, mat en bekleding halen</a>. Waarom je kauwgom eerst hard maakt, hoe je suikerresten oplost, de aanpak per materiaal en wat je beter niet doet.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/stoelhoezen-auto-wassen-geur/' ) ); ?>">Stoelhoezen wassen en drogen: muffe geur voorkomen</a>. Waarom hoezen gaan ruiken, de aanpak per type hoes, wassen in vier stappen, terugplaatsen zonder nieuwe geur en hoe vaak wassen nodig is.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/ijs-binnenkant-autoruit/' ) ); ?>">IJs aan de binnenkant van de autoruit: oorzaak, oplossing en muffe geur</a>. Waarom de ruit van binnen bevriest, de meest voorkomende vochtbronnen, het ijs veilig verwijderen en hoe je het voorkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/vapelucht-auto-e-sigaret-geur/' ) ); ?>">Vapelucht in de auto verwijderen: waas en zoete geur weg</a>. Waarom damp van een e-sigaret anders is dan rooklucht, waar de film zich vastzet, de aanpak in stappen en hoe je voorkomt dat de geur terugkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/oliebollen-frituurlucht-auto-geur/' ) ); ?>">Oliebollen en frituurlucht in de auto: vet en poedersuiker weg</a>. Waarom frituurlucht blijft hangen, de aanpak in stappen, vetvlekken per materiaal en hoe je het bij de volgende jaarwisseling voorkomt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/autogeur-wisselen-nieuwe-geur/' ) ); ?>">Van autogeur wisselen: zo stap je schoon over op een nieuwe geur</a>. Waarom twee geuren door elkaar tegenvallen, het stappenplan met een korte pauze, wat je doet als je niet wilt wachten en wanneer wisselen een goed idee is.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/ventilatieroosters-auto-schoonmaken/' ) ); ?>">Ventilatieroosters in de auto schoonmaken: stof en plakkerige lamellen weg</a>. Wat je nodig hebt, het stappenplan per lamel, lastige roosters bij de voorruit en met chroomrand, en wanneer de geur dieper in het systeem zit.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/huismiddeltjes-geur-auto-zuiveringszout-azijn/' ) ); ?>">Huismiddeltjes tegen geur in de auto: zuiveringszout, azijn en koffie</a>. Wat elk middel doet, hoe je het gebruikt, welke je beter overslaat en welk middel bij welke geur past.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/rubbergeur-auto-nieuwe-matten-banden/' ) ); ?>">Rubbergeur in de auto: nieuwe matten en banden in de kofferbak</a>. Onschuldig of technisch herkennen, matten laten uitluchten, banden vervoeren zonder lucht en wat je doet als de geur al in het interieur zit.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/milieustraat-tuinafval-grofvuil-auto-geur/' ) ); ?>">Naar de milieustraat: tuinafval en grofvuil vervoeren zonder geur</a>. De auto beschermen met een zeil, verpakken wat kan lekken, nalopen na het lossen en wat je doet als er toch iets is gelekt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/kerstdiner-eten-vervoeren-auto-geur/' ) ); ?>">Kerstdiner vervoeren in de auto: gemorste jus, soep en etensgeur voorkomen</a>. De stabielste plek voor pannen en schalen, alles vastzetten, wat je direct doet als er toch iets morst en hoe je de etenslucht na afloop wegkrijgt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/airco-in-de-winter-gebruiken/' ) ); ?>">Airco in de winter gebruiken: ontwasemen, vocht afvoeren en muffe geur voorkomen</a>. Wat de airco in de koude maanden doet, wanneer je hem aanzet, waarom hij bij vorst soms niets lijkt te doen en hoe je de ventilatie instelt op een natte dag.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/wijn-bier-gemorst-auto-vlek-geur/' ) ); ?>">Wijn of bier gemorst in de auto: vlek en gistlucht uit stoel en kofferbak halen</a>. Wat je direct na het morsen doet, de aanpak per materiaal, welke bekende trucs je beter overslaat en hoe je flessen en kratten veilig vervoert.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/make-up-vlekken-auto-verwijderen/' ) ); ?>">Make-up vlekken in de auto: foundation, lippenstift en nagellak verwijderen</a>. De aanpak per soort make-up en per materiaal, waarom je oppast met nagellakremover en wat je doet als er een parfumflesje is gelekt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/welke-geur-voor-in-de-auto/' ) ); ?>">Welke geur voor in de auto? Keuzeschema per rit, weer en passagier</a>. Warm, fris of eerst even niets: een schema per situatie, waar je op let met kinderen, hond of klanten en hoe je een geur in je eigen auto test.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/dakkoffer-schoonmaken-muffe-geur/' ) ); ?>">Dakkoffer schoonmaken: muffe geur en vocht uit je skibox halen</a>. Waar de lucht vandaan komt, schoonmaken in zes stappen, waarom drogen belangrijker is dan soppen en hoe je de koffer fris inpakt en opbergt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/werkbus-bestelbus-schoonmaken-geur/' ) ); ?>">Werkbus schoonmaken: geur uit laadruimte en cabine halen</a>. Per geur de bron zoeken, de laadruimte in zes stappen schoonmaken, materiaal opbergen zonder lucht en een vaste routine voor elke dag en week.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/muffe-geur-camper-caravan-winterstalling/' ) ); ?>">Muffe geur in camper of caravan: oorzaak, aanpak en winterstalling</a>. Per geur de bron zoeken, textiel en kasten drogen in zes stappen, lekkage en rioollucht nalopen en de stalling droog doorkomen.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/vochtvreter-auto-gebruiken/' ) ); ?>">Vochtvreter in de auto: welke soort kies je en waar leg je hem neer?</a>. Silica, zoutkorrels of rijst vergeleken, een veilige plek in de auto, de zak weer droog krijgen en wanneer je een lek moet zoeken.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/cabrio-softtop-schoonmaken-muffe-geur/' ) ); ?>">Cabrio ruikt muf: softtop schoonmaken, drogen en winterklaar maken</a>. Per plek de oorzaak zoeken, de stoffen kap in zes stappen reinigen, wanneer impregneren nodig is en hoe je de auto droog de winter door krijgt.</li>
				<li><a href="<?php echo esc_url( home_url( '/autoparfum/modder-auto-verwijderen/' ) ); ?>">Modder in de auto: vlekken uit stoel, vloer en kofferbak verwijderen</a>. Waarom je modder eerst laat drogen, een aanpak per plek, een stoffen stoel in zeven stappen en zo voorkom je kringen en een muffe lucht.</li>
			</ul>
		</div>
	</div>
</section>

<?php if ( $sim_products ) : ?>
<section class="light collection" style="padding-top: 0;">
	<div class="wrap">
		<div class="section-head">
			<span class="mono-label">De collectie</span>
			<h2>Kies je geur.</h2>
		</div>
		<div class="cards">
			<?php
			$sim_kaarten = $sim_products;
			if ( $sim_set_prijs > 0 ) {
				$sim_kaarten[] = $sim_duo;
			}
			foreach ( $sim_kaarten as $p ) {
				$sim_post_obj = get_post( $p->get_id() );
				setup_postdata( $GLOBALS['post'] =& $sim_post_obj ); // phpcs:ignore
				wc_get_template_part( 'content', 'product' );
			}
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php get_footer(); ?>
