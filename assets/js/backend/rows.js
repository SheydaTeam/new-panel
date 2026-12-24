/* Create rows from inert PHP templates. Live editors never enter a clone. */
(function () {
	'use strict';
	const hex = (s) =>
		Array.from(new TextEncoder().encode(s), (b) => b.toString(16).padStart(2, '0')).join('');
	function uuid() {
		if (crypto.randomUUID) return crypto.randomUUID();
		const bytes = crypto.getRandomValues(new Uint8Array(16));
		bytes[6] = (bytes[6] & 15) | 64;
		bytes[8] = (bytes[8] & 63) | 128;
		const s = [...bytes].map((n) => n.toString(16).padStart(2, '0')).join('');
		return [s.slice(0, 8), s.slice(8, 12), s.slice(12, 16), s.slice(16, 20), s.slice(20)].join('-');
	}
	function substitute(fragment, token, key) {
		for (const el of [
			...(fragment.nodeType === 1 ? [fragment] : []),
			...fragment.querySelectorAll('*'),
		]) {
			for (const attr of [...el.attributes]) {
				if (
					![
						'id',
						'for',
						'name',
						'aria-describedby',
						'aria-controls',
						'aria-labelledby',
						'data-token',
						'data-sheyda-component',
						'data-sheyda-editor',
						'data-name',
						'data-settings',
						'data-row',
						'data-swapy-slot',
						'data-swapy-item',
						'data-sheyda-order',
					].includes(attr.name)
				)
					continue;
				if (attr.value.includes(token) || attr.value.includes(hex(token)))
					el.setAttribute(attr.name, attr.value.split(token).join(key).split(hex(token)).join(hex(key)));
			}
			if (el.tagName === 'TEMPLATE') substitute(el.content, token, key);
		}
	}
	const boxOf = (el) => el.closest('.shp_repeater-wrap');
	const rows = (box) =>
		[...box.querySelector(':scope > [data-sheyda-rows]').children].map((slot) => slot.firstElementChild);
	function order(box) {
		box.querySelector(':scope > [data-sheyda-order]').value = JSON.stringify(
			rows(box).map((n) => n.dataset.row),
		);
	}
	function add(box, source, lifecycle) {
		const list = box.querySelector(':scope > [data-sheyda-rows]');
		const frag = box.querySelector(':scope > template').content.cloneNode(true);
		substitute(frag, box.dataset.token, uuid());
		// Each materialized descendant default row also acquires its own browser UUID.
		for (const row of frag.querySelectorAll('[data-row]')) {
			if (row.closest('.shp_repeater-wrap')) {
				const nestedBox = row.closest('.shp_repeater-wrap');
				substitute(row.parentElement, row.dataset.row, uuid());
				if (nestedBox) order(nestedBox);
			}
		}
		const slot = frag.firstElementChild;
		if (source) source.parentElement.after(slot);
		else list.append(slot);
		if (source) copyValues(source, slot.firstElementChild, lifecycle);
		order(box);
		box.__sheydaSwap?.update();
		return slot.firstElementChild;
	}
	function copyValues(oldRow, newRow, lifecycle) {
		const top = (row) =>
			[...row.querySelectorAll('[data-sheyda-component]')].filter(
				(el) => el.closest('[data-row]') === row,
			);
		const oldFields = top(oldRow);
		top(newRow).forEach((el, i) => {
			const old = oldFields[i];
			if (!old) return;
			const meta = JSON.parse(el.dataset.sheydaComponent);
			if (meta.type === 'repeater') {
				const box = el.querySelector('.shp_repeater-wrap');
				box.querySelector('[data-sheyda-rows]').replaceChildren();
				rows(old.querySelector('.shp_repeater-wrap')).forEach((row) =>
					copyValues(row, add(box, null, lifecycle), lifecycle),
				);
				order(box);
				return;
			}
			if (meta.type === 'text_editor') {
				el.querySelector('[data-sheyda-editor]').dataset.initial = lifecycle.read(
					old,
					JSON.parse(old.dataset.sheydaComponent),
				);
				return;
			}
			if (meta.type === 'multi_text') {
				const wrap = el.querySelector('.shp_multitext-wrap'),
					template = wrap.querySelector('template');
				wrap.querySelectorAll('.shp_multitext-item').forEach((item) => item.remove());
				old
					.querySelectorAll('.shp_multitext-item')
					.forEach((oldItem, index) => {
						const fragment = template.content.cloneNode(true);
						const input = fragment.querySelector('[data-sheyda-input]');
						input.type = oldItem.querySelector('[data-sheyda-input]').type;
						if (index === 0) input.id = meta.dom;
						template.before(fragment);
					});
			}
			if (meta.type === 'file_selector') {
				const target = el.querySelector('[data-sheyda-media]');
				target.replaceChildren();
				for (const src of old.querySelector('[data-sheyda-media]').children) {
					const copy = src.cloneNode(true);
					if (copy.matches('input')) copy.name = meta.name + (meta.args.multiple ? '[]' : '');
					target.append(copy);
				}
			}
			const inputs = (n) =>
				[...n.querySelectorAll('input,select,textarea')].filter(
					(c) => c.closest('[data-sheyda-component]') === n,
				);
			const originals = inputs(old);
			inputs(el).forEach((control, j) => {
				const src = originals[j];
				if (!src) return;
				control.value = src.value;
				control.checked = src.checked;
				if (control.multiple)
					[...control.options].forEach((o, k) => (o.selected = src.options[k]?.selected));
			});
		});
	}
	function init(box) {
		const list = box.querySelector(':scope > [data-sheyda-rows]');
		if (!box.__sheydaSwap && window.Swapy?.createSwapy && list.children.length) {
			const swap = window.Swapy.createSwapy(list, {
				animation: 'dynamic',
				manualSwap: typeof list.moveBefore === 'function',
			});
			if (typeof list.moveBefore === 'function')
				swap.onSwap(({ fromSlot, toSlot }) => {
					const from = [...list.children].find((slot) => slot.dataset.swapySlot === fromSlot);
					const to = [...list.children].find((slot) => slot.dataset.swapySlot === toSlot);
					const previous = to.firstElementChild;
					to.moveBefore(from.firstElementChild, null);
					if (previous) from.moveBefore(previous, null);
				});
			swap.onSwapEnd(() => {
				order(box);
				box.dispatchEvent(new Event('change', { bubbles: true }));
			});
			box.__sheydaSwap = swap;
		}
		return box.__sheydaSwap;
	}
	function action(action, button, api) {
		const box = boxOf(button),
			meta = JSON.parse(box.closest('[data-sheyda-component]').dataset.sheydaComponent);
		const row = button.closest('[data-row]'),
			all = rows(box);
		if (action === 'row-add' || action === 'row-copy') {
			if (all.length >= (meta.args.max ?? Infinity)) return;
			add(box, action === 'row-copy' ? row : null, api);
		} else if (action === 'row-remove') {
			if (all.length <= (meta.args.min || 0)) return;
			api.destroy(row);
			row.parentElement.remove();
		} else if (action === 'row-toggle') {
			const body = row.querySelector(':scope > .shp_repeater-item-body');
			body.hidden = !body.hidden;
		} else {
			const slot = row.parentElement,
				list = slot.parentElement;
			const before =
				action === 'row-up' ? slot.previousElementSibling : slot.nextElementSibling?.nextElementSibling;
			if (action === 'row-up' && !before) return;
			if (list.moveBefore) list.moveBefore(slot, before || null);
			else list.insertBefore(slot, before || null);
		}
		order(box);
		init(box)?.update();
		api.refresh();
	}
	window.SheydaPanelRows = { action, init, uuid };
})();
