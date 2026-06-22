<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap prc-admin">
	<h1><?php esc_html_e( 'Návod k použití', 'product-reservation-calendar' ); ?></h1>

	<div class="prc-help-content">
		<div class="prc-card">
			<h2><?php esc_html_e( '1. Instalace', 'product-reservation-calendar' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Plugin: Rezervační kalendář pro produkty | Autor: Ondřej Hak | KKCODE.CZ', 'product-reservation-calendar' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'Nahrajte složku pluginu do wp-content/plugins/', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Aktivujte plugin v menu Pluginy', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Přejděte do Rezervace → Nastavení a nastavte rezervace od/do a e-mail', 'product-reservation-calendar' ); ?></li>
			</ol>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( '2. Více kalendářů na jedné stránce', 'product-reservation-calendar' ); ?></h2>
			<p><?php esc_html_e( 'Vložte shortcody s konkrétním ID – kalendář se automaticky vytvoří, pokud ještě neexistuje:', 'product-reservation-calendar' ); ?></p>
			<div class="prc-code-block">
				<code>[prc_calendar id="1"]</code><br>
				<code>[prc_calendar id="2"]</code>
			</div>
			<p><?php esc_html_e( 'Stejnou URL lze použít pro více kalendářů. V adminu lze také ručně vytvořit kalendář se stejnou URL.', 'product-reservation-calendar' ); ?></p>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( '3. Vložení kalendáře na produkt', 'product-reservation-calendar' ); ?></h2>
			<p><?php esc_html_e( 'Otevřete stránku produktu (nebo příspěvek) v editoru a vložte tento shortcode:', 'product-reservation-calendar' ); ?></p>
			<div class="prc-code-block">
				<code>[prc_calendar]</code>
			</div>
			<p><?php esc_html_e( 'Alternativně můžete použít:', 'product-reservation-calendar' ); ?></p>
			<div class="prc-code-block">
				<code>[rezervacni_kalendar]</code>
			</div>
			<p><strong><?php esc_html_e( 'Co se stane:', 'product-reservation-calendar' ); ?></strong></p>
			<ul>
				<li><?php esc_html_e( 'První produkt → automaticky vytvoří Kalendář #1 a přiřadí ho k této stránce', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Druhý produkt → vytvoří Kalendář #2', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Každý produkt má vlastní nezávislý kalendář rezervací', 'product-reservation-calendar' ); ?></li>
			</ul>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( '4. WooCommerce', 'product-reservation-calendar' ); ?></h2>
			<p><?php esc_html_e( 'V editoru produktu vložte shortcode do popisu produktu nebo do vlastního bloku. Plugin automaticky rozpozná ID produktu a vytvoří/přiřadí kalendář.', 'product-reservation-calendar' ); ?></p>
			<p><?php esc_html_e( 'Můžete také použít blok Shortcode v Gutenberg editoru.', 'product-reservation-calendar' ); ?></p>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( '5. Správa kalendářů', 'product-reservation-calendar' ); ?></h2>
			<p><?php esc_html_e( 'V menu Rezervace → Kalendáře uvidíte všechny vytvořené kalendáře s embed kódy. Každý kalendář můžete:', 'product-reservation-calendar' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Změnit časové rozmezí rezervací (od / do)', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Změnit délku termínů', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Přiřadit vlastní Google Calendar ID', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Při smazání kalendáře se embed kód automaticky odstraní ze stránky produktu', 'product-reservation-calendar' ); ?></li>
			</ul>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( '6. Google Calendar', 'product-reservation-calendar' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Jděte na console.cloud.google.com', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Vytvořte projekt a povolte Google Calendar API', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Vytvořte OAuth 2.0 Client ID (typ: Web application)', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Jako Redirect URI zadejte:', 'product-reservation-calendar' ); ?> <code><?php echo esc_html( PRC_Google_Calendar::get_redirect_uri() ); ?></code></li>
				<li><?php esc_html_e( 'Client ID a Secret vložte do Nastavení a klikněte Připojit Google účet', 'product-reservation-calendar' ); ?></li>
				<li><?php esc_html_e( 'Zrušíte-li událost v Google Kalendáři, plugin ji automaticky zruší i v přehledu rezervací', 'product-reservation-calendar' ); ?></li>
			</ol>
		</div>

		<div class="prc-card">
			<h2><?php esc_html_e( 'Shortcody', 'product-reservation-calendar' ); ?></h2>
			<table class="widefat">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'product-reservation-calendar' ); ?></th>
						<th><?php esc_html_e( 'Popis', 'product-reservation-calendar' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>[prc_calendar]</code></td>
						<td><?php esc_html_e( 'Automaticky vytvoří/přiřadí kalendář k aktuální stránce', 'product-reservation-calendar' ); ?></td>
					</tr>
					<tr>
						<td><code>[prc_calendar id="1"]</code></td>
						<td><?php esc_html_e( 'Zobrazí kalendář podle čísla; pokud neexistuje, automaticky ho vytvoří', 'product-reservation-calendar' ); ?></td>
					</tr>
					<tr>
						<td><code>[rezervacni_kalendar]</code></td>
						<td><?php esc_html_e( 'Alias pro [prc_calendar]', 'product-reservation-calendar' ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>
