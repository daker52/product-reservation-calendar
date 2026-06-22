<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap prc-admin">
	<h1><?php esc_html_e( 'O pluginu', 'product-reservation-calendar' ); ?></h1>

	<div class="prc-help-content">
		<div class="prc-card">
			<h2><?php esc_html_e( 'Embed Reservation Calendar Pro', 'product-reservation-calendar' ); ?></h2>
			<p><span class="prc-pro-badge">PRO</span></p>
			<p><strong><?php esc_html_e( 'Verze:', 'product-reservation-calendar' ); ?></strong> <?php echo esc_html( PRC_VERSION ); ?></p>
			<p><strong><?php esc_html_e( 'Autor:', 'product-reservation-calendar' ); ?></strong> <a href="https://kkcode.cz" target="_blank" rel="noopener">Ondřej Hak | KKCODE.CZ</a></p>
			<p><?php esc_html_e( 'Univerzální WordPress plugin pro online rezervace termínů u produktů a služeb. Bez platební brány – zákazník vyplní formulář a vybere volný termín.', 'product-reservation-calendar' ); ?></p>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( 'Co plugin umí', 'product-reservation-calendar' ); ?></h2>
			<ul>
				<li><?php esc_html_e( 'Automatické vytváření kalendářů – každý produkt se shortcodem dostane vlastní kalendář (#1, #2, #3…)', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Interaktivní kalendář s volnými termíny v nastaveném časovém rozmezí', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Rezervační formulář (jméno, e-mail, telefon, poznámka)', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'E-mailové notifikace pro admina i zákazníka', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Synchronizace rezervací do Google Kalendáře', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Obousměrná sync – zrušení v Google Kalendáři = zrušení ve WordPressu', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Vlastní časové rozmezí rezervací (od / do) pro každý kalendář', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Přehled a správa všech rezervací v administraci', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Kompatibilita s WooCommerce, stránkami i příspěvky', 'product-reservation-calendar' ); ?></li>
			</ul>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( 'E-maily a SMTP', 'product-reservation-calendar' ); ?></h2>
			<p><?php esc_html_e( 'Plugin odesílá e-maily přes standardní WordPress funkci wp_mail(). To znamená:', 'product-reservation-calendar' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Pokud máte ve WordPressu nainstalovaný SMTP plugin (WP Mail SMTP, FluentSMTP, Post SMTP apod.), e-maily odcházejí přes vámi nastavený SMTP server a odesílatele.', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Pokud SMTP plugin nemáte, WordPress použije výchozí PHP mail() server hostingu.', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Adresa příjemce admina se nastavuje zde v pluginu (Rezervace → Nastavení). Adresa odesílatele (From) se řídí nastavením WordPressu / SMTP pluginu.', 'product-reservation-calendar' ); ?></li>
			</ul>
			<p><em><?php esc_html_e( 'Tento plugin sám o sobě SMTP nenastavuje – spoléhá na vaši WordPress konfiguraci.', 'product-reservation-calendar' ); ?></em></p>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( 'Rychlý start', 'product-reservation-calendar' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Rezervace → Nastavení – nastavte rezervace od/do a e-mail pro notifikace', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Vložte shortcode [prc_calendar] na stránku produktu', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Kalendář se automaticky vytvoří a přiřadí k produktu', 'product-reservation-calendar' ); ?></li>
			</ol>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-help' ) ); ?>" class="button"><?php esc_html_e( 'Kompletní návod →', 'product-reservation-calendar' ); ?></a></p>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( 'Podpora', 'product-reservation-calendar' ); ?></h2>
			<p>
				<a href="https://kkcode.cz" target="_blank" rel="noopener">https://kkcode.cz</a>
			</p>
		</div>
	</div>
</div>
