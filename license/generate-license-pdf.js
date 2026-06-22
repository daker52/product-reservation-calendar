const fs = require('fs');
const path = require('path');

async function main() {
	const PDFDocument = require('pdfkit');
	const outPath = path.join(__dirname, 'Embed-Reservation-Calendar-PRO-Licence.pdf');

	const doc = new PDFDocument({
		size: 'A4',
		margins: { top: 55, bottom: 55, left: 60, right: 60 },
		info: {
			Title: 'Embed Reservation Calendar PRO - Doživotní licence',
			Author: 'Ondřej Hak | KKCODE.CZ',
			Subject: 'Doživotní PRO licence',
		},
	});

	const stream = fs.createWriteStream(outPath);
	doc.pipe(stream);

	const blue = '#1d4ed8';
	const dark = '#111827';
	const muted = '#4b5563';
	const pageWidth = doc.page.width - doc.page.margins.left - doc.page.margins.right;

	function heading(text, size = 20) {
		doc.fillColor(blue).font('Helvetica-Bold').fontSize(size).text(text, { align: 'center' });
		doc.moveDown(0.4);
	}

	function subheading(text) {
		doc.fillColor(dark).font('Helvetica-Bold').fontSize(11).text(text);
		doc.moveDown(0.25);
	}

	function paragraph(text) {
		doc.fillColor(dark).font('Helvetica').fontSize(10.5).text(text, {
			align: 'justify',
			lineGap: 3,
			width: pageWidth,
		});
		doc.moveDown(0.55);
	}

	function bullet(text) {
		doc.fillColor(dark).font('Helvetica').fontSize(10.5).text('• ' + text, {
			align: 'left',
			lineGap: 2,
			width: pageWidth,
			indent: 12,
		});
		doc.moveDown(0.25);
	}

	doc.rect(0, 0, doc.page.width, 8).fill(blue);

	doc.moveDown(0.6);
	heading('DOŽIVOTNÍ PRO LICENCE', 22);
	doc.fillColor(muted).font('Helvetica').fontSize(11).text('Embed Reservation Calendar PRO', { align: 'center' });
	doc.moveDown(0.15);
	doc.fillColor(muted).font('Helvetica').fontSize(9.5).text('WordPress / WooCommerce rezervační plugin', { align: 'center' });
	doc.moveDown(1.1);

	doc.strokeColor('#e5e7eb').lineWidth(1).moveTo(doc.page.margins.left, doc.y).lineTo(doc.page.width - doc.page.margins.right, doc.y).stroke();
	doc.moveDown(0.8);

	subheading('1. Smluvní strany');
	paragraph(
		'Poskytovatel licence (dále jen „Poskytovatel“): Ondřej Hak, fyzická osoba podnikující dle živnostenského zákona, provozovatel značky K&K Code | KKCODE.CZ, IČO: 24376850, se sídlem: Sněhová 339/12, 466 04 Jablonec nad Nisou, e-mail: admin@kkcode.cz, web: https://kkcode.cz.'
	);
	paragraph(
		'Držitel licence (dále jen „Držitel“): fyzická nebo právnická osoba, které byla tato licence řádně předána nebo která ji nabyde oprávněným způsobem. Tato licence není vázána na konkrétní jméno ani subjekt v okamžiku vydání; práva z ní vyplývají tomu, kdo licenci legálně vlastní.'
	);
	doc.moveDown(0.2);

	subheading('2. Předmět licence');
	paragraph(
		'Poskytovatel tímto uděluje Držiteli nevýhradní, nepřenositelnou pouze v rozsahu níže uvedeném, jinak však doživotní licenci k používání softwaru Embed Reservation Calendar PRO (dále jen „Software“) v rozsahu funkcí označených jako PRO.'
	);
	paragraph(
		'Platnost licence počíná dnem 22. 6. 2026 a není časově omezena. Držitel má nárok na doživotní přístup k PRO verzi Software v rozsahu platných licenčních podmínek v době používání.'
	);
	doc.moveDown(0.2);

	subheading('3. Rozsah oprávnění');
	bullet('instalace a používání Software na webových projektech Držitele v rozsahu PRO funkcí;');
	bullet('přijímání aktualizací Software v rámci PRO licence po dobu existence produktu;');
	bullet('technická podpora v rozsahu nabízeném Poskytovatelem pro držitele PRO licence;');
	bullet('použití Software pro komerční i nekomerční účely v souladu s touto licencí.');
	doc.moveDown(0.35);

	subheading('4. Omezení');
	bullet('Držitel nesmí Software dále prodávat, sublicencovat, pronajímat ani jinak komerčně šířit jako samostatný produkt bez písemného souhlasu Poskytovatele;');
	bullet('Držitel nesmí odstraňovat označení autora, copyright ani licenční informace;');
	bullet('Držitel nesmí Software zpětně analyzovat, dekompilovat ani upravovat se záměrem vytvořit konkurenční produkt, pokud to není výslovně povoleno zákonem;');
	bullet('jedna licence opravňuje k použití v rozsahu dohodnutém při předání; při převodu licence musí být předán i tento licenční dokument.');
	doc.moveDown(0.35);

	subheading('5. Aktualizace a podpora');
	paragraph(
		'Držitel má po dobu existence produktu nárok na aktualizace PRO verze. Poskytovatel si vyhrazuje právo měnit rozsah funkcí, pokud nedojde ke zhoršení podstatných PRO vlastností. Technická podpora je poskytována v běžném rozsahu dle aktuálních obchodních podmínek KKCODE.CZ.'
	);

	subheading('6. Autorská práva');
	paragraph(
		'Software je autorským dílem Poskytovatele Ondřeje Haka. Tato licence nepředstavuje převod autorských práv, nýbrž pouze udělení oprávnění k užití v definovaném rozsahu. Všechna práva, která nejsou výslovně udělena, si Poskytovatel vyhrazuje.'
	);

	subheading('7. Odpovědnost');
	paragraph(
		'Software je poskytován „tak, jak je“. Poskytovatel neodpovídá za škody způsobené nesprávným použitím, nekompatibilitou s jiným softwarem, hostingem nebo zásahem třetích stran, pokud zákon nestanoví jinak.'
	);

	subheading('8. Ukončení licence');
	paragraph(
		'Licence zaniká porušením podmínek Držitelem, neoprávněným šířením Software nebo podvodným nabytím licence. V takovém případě je Držitel povinen přestat Software používat a odstranit jej ze svých systémů.'
	);

	subheading('9. Závěrečná ustanovení');
	paragraph(
		'Tato licence představuje úplnou dohodu mezi Poskytovatelem a Držitelem ohledně užití Software v rozsahu PRO. Právní vztahy se řídí právním řádem České republiky. Případné spory budou řešeny přednostně smírnou cestou; nedojde-li k dohodě, rozhodují příslušné soudy České republiky.'
	);

	doc.moveDown(0.6);
	doc.strokeColor('#e5e7eb').lineWidth(1).moveTo(doc.page.margins.left, doc.y).lineTo(doc.page.width - doc.page.margins.right, doc.y).stroke();
	doc.moveDown(0.9);

	const sigY = doc.y;
	const colWidth = (pageWidth - 30) / 2;

	doc.fillColor(muted).font('Helvetica').fontSize(9).text('Vydáno dne: 22. 6. 2026', doc.page.margins.left, sigY);
	doc.text('Číslo licence: PRO-LIFE-2026-0001', doc.page.margins.left, sigY + 14);
	doc.moveDown(2.2);

	const signY = doc.y + 10;

	doc.fillColor(dark).font('Helvetica-Bold').fontSize(10).text('Za Poskytovatele:', doc.page.margins.left, signY);
	doc.fillColor(dark).font('Helvetica-Bold').fontSize(10).text('Za Držitele:', doc.page.margins.left + colWidth + 30, signY);

	doc.strokeColor('#9ca3af').lineWidth(0.8);
	doc.moveTo(doc.page.margins.left, signY + 55).lineTo(doc.page.margins.left + colWidth, signY + 55).stroke();
	doc.moveTo(doc.page.margins.left + colWidth + 30, signY + 55).lineTo(doc.page.margins.left + pageWidth, signY + 55).stroke();

	doc.fillColor(dark).font('Helvetica').fontSize(10).text('Ondřej Hak', doc.page.margins.left, signY + 62);
	doc.fillColor(muted).font('Helvetica').fontSize(9).text('Autor | KKCODE.CZ', doc.page.margins.left, signY + 76);
	doc.fillColor(muted).font('Helvetica').fontSize(9).text('podpis / razítko', doc.page.margins.left, signY + 40);

	doc.fillColor(muted).font('Helvetica').fontSize(9).text('jméno a podpis Držitele', doc.page.margins.left + colWidth + 30, signY + 40);
	doc.fillColor(muted).font('Helvetica').fontSize(9).text('datum převzetí: _______________', doc.page.margins.left + colWidth + 30, signY + 62);

	doc.moveDown(4);
	doc.fillColor(muted).font('Helvetica').fontSize(8).text(
		'Embed Reservation Calendar PRO | Doživotní PRO licence | © 2026 Ondřej Hak | KKCODE.CZ',
		doc.page.margins.left,
		doc.page.height - 45,
		{ align: 'center', width: pageWidth }
	);

	doc.end();

	await new Promise((resolve, reject) => {
		stream.on('finish', resolve);
		stream.on('error', reject);
	});

	console.log('PDF created:', outPath);
}

main().catch((err) => {
	console.error(err);
	process.exit(1);
});
