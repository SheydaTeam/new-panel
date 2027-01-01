/* Build local browser distributions from the exact packages in package-lock.json. */
import { copyFile, mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const modules = path.join(root, 'node_modules');
const output = process.argv[2] ? path.resolve(process.argv[2]) : root;

async function install(directory, pkg, sources) {
	const destination = path.join(output, directory);
	await mkdir(destination, { recursive: true });
	for (const source of sources) {
		await copyFile(path.join(modules, pkg, source), path.join(destination, path.basename(source)));
	}
}

const ace = 'src-min-noconflict';
const scripts = (await readdir(path.join(modules, 'ace-builds', ace))).filter((name) =>
	/^(ace|ext-modelist|(?:mode|theme|worker)-[\w-]+)\.js$/.test(name),
);
await install('ace', 'ace-builds', ['LICENSE', ...scripts.map((name) => path.join(ace, name))]);
await install('coloris', '@melloware/coloris', [
	'dist/umd/coloris.min.js',
	'dist/coloris.min.css',
	'LICENSE',
]);
await install('dropzone', 'dropzone', ['dist/dropzone-min.js', 'dist/dropzone.css', 'LICENSE']);
await install('persian-date', 'persian-date', ['dist/persian-date.min.js', 'LICENSE']);
await install('persian-datepicker', 'persian-datepicker', ['dist/css/persian-datepicker.min.css']);
await install('select2', 'select2', [
	'dist/js/select2.min.js',
	'dist/css/select2.min.css',
	'LICENSE.md',
]);
await install('swapy', 'swapy', ['LICENSE']);

// A file:// page cannot fetch SVG text or enumerate a directory. Keep the local
// artwork available to the builders, including for WordPress SVG menu data URLs.
const awesome = '@fortawesome/fontawesome-free';
await install('fontawesome', awesome, ['LICENSE.txt']);
await install('fontawesome/css', awesome, ['css/all.min.css']);
await install('fontawesome/webfonts', awesome, (await readdir(path.join(modules, awesome, 'webfonts')))
	.map(name => 'webfonts/' + name));
await install('icons', '@iconify-json/dashicons', ['info.json']);
const icons = {sheyda: [], fontawesome: [], dashicons: []};
const directory = path.join(root, '../icons');
for (const file of (await readdir(directory)).sort()) {
	if (!file.endsWith('.svg')) continue;
	const name = path.basename(file, '.svg');
	// The bundled Iconly font calls close.svg "cross".
	const value = 'sheyda-icon-' + (name === 'close' ? 'cross' : name);
	icons.sheyda.push({value, name, svg: (await readFile(path.join(directory, file), 'utf8')).trim()});
}
const families = JSON.parse(await readFile(path.join(modules, awesome, 'metadata/icon-families.json'), 'utf8'));
for (const [name, icon] of Object.entries(families)) {
	for (const {style} of icon.familyStylesByLicense.free) {
		icons.fontawesome.push({value: `fa-${style} fa-${name}`, name, label: icon.label, style,
			aliases: icon.aliases?.names, svg: icon.svgs.classic[style].raw});
	}
}
const dash = JSON.parse(await readFile(path.join(modules, '@iconify-json/dashicons/icons.json'), 'utf8'));
for (const [name, icon] of Object.entries(dash.icons)) {
	if (!icon.hidden) icons.dashicons.push({name, value: `dashicons dashicons-${name}`,
		svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${dash.width} ${dash.height}">${icon.body}</svg>`});
}
await writeFile(path.join(output, 'icons/catalog.js'),
	'/* Generated from assets/icons, Font Awesome Free (Fonticons, Inc., CC BY 4.0; see ../fontawesome/LICENSE.txt) ' +
	'and WordPress Dashicons (GPL-2.0-or-later; see info.json). */\nwindow.SheydaIconCatalog = ' + JSON.stringify(icons) + ';\n');

// This npm release declares MIT but omits its license file from the archive.
await copyFile(
	path.join(root, 'licenses/persian-datepicker.txt'),
	path.join(output, 'persian-datepicker/LICENSE'),
);
const picker = await readFile(
	path.join(modules, 'persian-datepicker/dist/js/persian-datepicker.min.js'),
	'utf8',
);
await writeFile(
	path.join(output, 'persian-datepicker/persian-datepicker.min.js'),
	'/* WordPress noConflict adapter. Upstream distribution follows unchanged. */\n(function ($) {\n' +
		picker +
		'\n}).call(window, window.jQuery);\n',
);

let swapy = await readFile(path.join(modules, 'swapy/dist/swapy.min.js'), 'utf8');
for (const [name, selector, occurrences] of [
	['slot', ':scope > [data-swapy-slot]', 2],
	['item', ':scope > [data-swapy-slot] > [data-swapy-item]', 3],
]) {
	const original = 'querySelectorAll("[data-swapy-' + name + ']")';
	if (swapy.split(original).length !== occurrences + 1)
		throw Error('Unexpected Swapy selector count');
	swapy = swapy.replaceAll(original, 'querySelectorAll("' + selector + '")');
}
await writeFile(
	path.join(output, 'swapy/swapy.min.js'),
	'/* Sheyda: scope slot/item discovery to the current Repeater. Upstream Swapy 1.0.5. */\n' +
		swapy,
);
