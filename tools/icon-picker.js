/* Shared offline icon browser for the reference and generator. */
window.SheydaIconPicker = (function () {
	'use strict';
	const groups = {sheyda: 'Sheyda icons', fontawesome: 'FontAwesome icons', dashicons: 'Dashicons'};
	const catalog = window.SheydaIconCatalog;
	const byValue = new Map();
	for (const [group, icons] of Object.entries(catalog || {})) {
		for (const icon of icons) {
			icon.group = group;
			if (icon.value === 'dashicons dashicons-admin-home') icon.label = 'Home';
			icon.label ||= icon.name.replaceAll('-', ' ').replace(/\b\w/g, c => c.toUpperCase());
			icon.search = [icon.name, icon.label, icon.value, ...(icon.aliases || [])].join(' ').toLowerCase();
			byValue.set(icon.value, icon);
		}
	}
	function isField(key, type) {
		return key === 'icon' || key.endsWith('_icon') || (type === 'icon_picker' && ['default', 'value'].includes(key));
	}
	function lookup(value) {
		if (typeof value !== 'string') return;
		return byValue.get(value) || byValue.get('dashicons ' + value);
	}
	function menuValue(value) {
		const icon = lookup(value);
		if (!icon) return value; // Keep user-supplied URLs and custom names intact.
		if (icon.group === 'dashicons') return 'dashicons-' + icon.name;
		// WordPress recolors fill attributes in base64 SVG menu icons.
		const credit = icon.style ? '<!-- Font Awesome Free 6.7.2 by Fonticons, Inc. https://fontawesome.com/license/free CC BY 4.0 -->' : '';
		const svg = icon.svg.replace('<svg ', '<svg fill="#a7aaad" ').replace('<path ', credit + '<path ');
		return 'data:image/svg+xml;base64,' + btoa(svg);
	}
	function image(icon) {
		const img = document.createElement('img');
		img.alt = '';
		img.src = icon.group === 'sheyda' ? `../assets/icons/${icon.name}.svg` : 'data:image/svg+xml,' + encodeURIComponent(icon.svg);
		return img;
	}
	const dialog = document.createElement('dialog');
	dialog.id = 'icon-picker';
	dialog.setAttribute('aria-labelledby', 'icon-heading');
	dialog.innerHTML = `
		<div class="icon-heading"><h2 id="icon-heading">Choose icon</h2><button type="button" id="icon-close">Close</button></div>
		<div id="icon-categories" role="group" aria-label="Icon library"></div>
		<input id="icon-search" aria-label="Search icons" autocomplete="off" spellcheck="false" placeholder="Search by name or class" autofocus>
		<div id="icon-results" role="group" aria-label="Icons"></div>
		<div class="icon-footer"><span id="icon-count" role="status"></span>
			<button type="button" id="icon-previous">Previous</button><button type="button" id="icon-next">Next</button>
		</div>`;
	const search = dialog.querySelector('#icon-search');
	const categories = dialog.querySelector('#icon-categories');
	const results = dialog.querySelector('#icon-results');
	const count = dialog.querySelector('#icon-count');
	const previous = dialog.querySelector('#icon-previous');
	const next = dialog.querySelector('#icon-next');
	const pageSize = 48;
	let group, selected, start, choose;
	function render(offset = 0) {
		start = offset;
		for (const button of categories.children) button.setAttribute('aria-pressed', String(button.value === group));
		const terms = search.value.trim().toLowerCase().split(/\s+/);
		const matches = catalog[group].filter(icon => terms.every(term => icon.search.includes(term)));
		results.replaceChildren();
		for (const icon of matches.slice(start, start + pageSize)) {
			const tile = document.createElement('button');
			tile.type = 'button';
			tile.title = tile.value = icon.value;
			tile.setAttribute('aria-pressed', String(icon === selected));
			tile.append(image(icon), icon.label);
			if (icon.style) {
				const style = document.createElement('small');
				style.textContent = icon.style;
				tile.append(style);
			}
			tile.onclick = () => { dialog.close(); choose(icon); };
			results.append(tile);
		}
		results.scrollTop = 0;
		const end = start + results.childElementCount;
		previous.disabled = start === 0;
		next.disabled = end >= matches.length;
		count.textContent = matches.length ? `${start + 1}–${end} of ${matches.length}` : 'No icons found';
		if (!matches.length) results.textContent = 'Try another name or library.';
	}
	for (const [key, label] of Object.entries(groups)) {
		const button = document.createElement('button');
		button.type = 'button';
		button.value = key;
		button.textContent = label;
		button.onclick = () => { group = key; render(); };
		categories.append(button);
	}
	search.oninput = () => render();
	search.onkeydown = event => {
		if (event.key === 'ArrowDown') results.firstElementChild?.focus();
	};
	results.onkeydown = event => {
		if (!event.target.matches('button')) return;
		const tiles = [...results.children];
		const columns = getComputedStyle(results).gridTemplateColumns.split(' ').length;
		const index = tiles.indexOf(event.target);
		const target = {ArrowLeft: index - 1, ArrowRight: index + 1, ArrowUp: index - columns,
			ArrowDown: index + columns, Home: 0, End: tiles.length - 1}[event.key];
		if (target === undefined) return;
		event.preventDefault();
		if (target < 0 && event.key === 'ArrowUp') search.focus();
		else tiles[target]?.focus();
	};
	function page(step) {
		render(start + step * pageSize);
		results.firstElementChild.focus();
	}
	previous.onclick = () => page(-1);
	next.onclick = () => page(1);
	dialog.querySelector('#icon-close').onclick = () => dialog.close();
	dialog.onclose = () => {
		if (!dialog.open) {
			choose = null;
			results.replaceChildren();
		}
	};
	function attach(input, caption, choiceLabel) {
		if (!catalog) return;
		const row = document.createElement('div');
		row.className = 'icon-field';
		const field = input.closest('label') || input;
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'icon-open';
		button.setAttribute('aria-haspopup', 'dialog');
		button.setAttribute('aria-label', `Choose icon for ${caption}`);
		button.ariaDescription = 'Browse the three icon libraries or type a custom value in the field.';
		input.spellcheck = false;
		field.before(row);
		row.append(field, button);
		function preview() {
			const icon = lookup(input.value);
			button.replaceChildren('Choose');
			if (icon) button.prepend(image(icon));
			button.title = icon ? `Change icon: ${icon.label}` : 'Choose icon';
		}
		input.addEventListener('input', preview);
		preview();
		button.onclick = () => {
			if (input.disabled || input.readOnly) return;
			selected = lookup(input.value);
			group = selected?.group || 'sheyda';
			search.value = '';
			choose = icon => {
				if (choiceLabel && (!choiceLabel.value.trim() || choiceLabel.value === selected?.label)) {
					choiceLabel.value = icon.label;
					choiceLabel.dispatchEvent(new Event('input', {bubbles: true}));
				}
				input.value = input.id === 'panel-menu-icon' ? icon.value.replace(/^dashicons /, '') : icon.value;
				input.dispatchEvent(new Event('input', {bubbles: true}));
			};
			if (!dialog.isConnected) document.body.append(dialog);
			render(selected ? Math.floor(catalog[group].indexOf(selected) / pageSize) * pageSize : 0);
			button.focus({preventScroll: true});
			dialog.showModal();
			results.querySelector('[aria-pressed=true]')?.scrollIntoView({block: 'nearest'});
		};
	}
	return {attach, isField, menuValue, lookup};
}());
