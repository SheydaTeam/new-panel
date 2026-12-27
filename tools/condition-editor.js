/* Shared condition dialog for the reference builder and offline generator. */
window.SheydaConditionEditor = function (options) {
	'use strict';
	const {element, control, documentation, conditionSources, update} = options;
	const node = id => document.getElementById(id);
	const {markField} = window.SheydaRegistration;
	const conditionHelp = {
		conditions: 'Show this component when the following conditions match.',
		disabled_conditions: 'Disable this component when the following conditions match.',
		readonly_conditions: 'Make this component read-only when the following conditions match.'
	};
	const unary = ['empty', 'not_empty', 'is_null', 'is_set'];
	const numeric = ['>', '>=', '<', '<='];
	function conditionRow(parent, sources, saved = {}, navigation = false) {
		const row = element(parent, 'fieldset');
		const source = control(row, 'Component', []);
		for (const [path, field] of sources) source.add(new Option(field.label, path));
		source.add(new Option('Other component path…', ''));
		if (saved.name) source.value = sources.has(saved.name) ? saved.name : '';
		const path = control(row, 'Component path');
		path.placeholder = navigation ? '@page.general.enabled' : 'enabled or @sibling.enabled';
		if (!source.value && saved.name) path.value = saved.name;
		const operator = control(row, 'Operator', ['===', '!==', '==', '!=', ...numeric, 'contains', 'not_contains', 'in', 'not_in', ...unary]);
		markField(path, true);
		markField(operator, true);
		const operand = element(row, 'div');
		const remove = element(row, 'button', 'Remove condition');
		remove.type = 'button';
		let readValue;
		function values(previous) {
			operand.replaceChildren();
			const op = operator.value;
			if (unary.includes(op)) return;
			const field = sources.get(source.value);
			const many = ['in', 'not_in'].includes(op) || (field?.type === 'array' && !op.includes('contains') && !numeric.includes(op));
			const number = numeric.includes(op) || ['number', 'integer'].includes(field?.type);
			const bool = field?.type === 'boolean';
			const choices = bool ? [{value: 'true', label: 'True'}, {value: 'false', label: 'False'}] : field?.choices;
			if (choices?.length && !numeric.includes(op)) {
				const select = control(operand, many ? 'Values' : 'Value', []);
				if (!many) documentation?.(select, 'guide-operators');
				select.multiple = many;
				markField(select, true);
				for (const choice of choices) select.add(new Option(choice.label, choice.value));
				const selected = [previous].flat().map(String);
				if (previous !== undefined) for (const item of select.options) item.selected = selected.includes(item.value);
				readValue = () => {
					const values = Array.from(select.selectedOptions, item => bool ? item.value === 'true' : item.value);
					if (!values.length) throw Error('Select at least one value.');
					return many ? values : values[0];
				};
			} else {
				const input = control(operand, many ? 'Values (comma-separated)' : 'Value');
				if (!many) documentation?.(input, 'guide-operators');
				input.value = Array.isArray(previous) ? previous.join(', ') : previous ?? '';
				if (number && !many) { input.type = 'number'; input.step = 'any'; }
				const kind = !field && !number ? control(operand, 'Value type', ['text', 'number', 'boolean']) : null;
				if (kind && previous !== undefined) kind.value = ({boolean: 'boolean', number: 'number'})[typeof [previous].flat()[0]] || 'text';
				const refresh = () => markField(input, number || Boolean(kind && kind.value !== 'text'));
				if (kind) kind.addEventListener('input', refresh);
				refresh();
				function parse(value) {
					if (number || kind?.value === 'number') {
						if (!value.trim() || !Number.isFinite(Number(value))) throw Error('Enter a number.');
						return Number(value);
					}
					if (kind?.value === 'boolean') {
						if (!['true', 'false'].includes(value)) throw Error('Enter true or false.');
						return value === 'true';
					}
					return value;
				}
				readValue = () => many ? input.value.split(',').map(item => parse(item.trim())) : parse(input.value);
			}
		}
		function choose(rule = {}) {
			path.parentElement.hidden = !!source.value;
			markField(source, Boolean(source.value));
			operator.value = rule.operator || (sources.get(source.value)?.type === 'array' ? 'contains' : '===');
			values(rule.value);
		}
		choose(saved);
		source.oninput = () => choose();
		operator.oninput = () => values();
		return {row, source, remove, read() {
			const name = source.value || path.value.trim();
			if (navigation) {
				if (!/^@page\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+(?:\.(?:[A-Za-z0-9_-]+|\*))*$/.test(name)) throw Error('Use @page.page_id.component_id for navigation.');
			} else if (!/^(?:@(?:current|sibling|parent(?:\.parent)*)\.)?(?:[A-Za-z0-9_-]+|\*)(?:\.(?:[A-Za-z0-9_-]+|\*))*$/.test(name)) throw Error('Choose a component or enter its path.');
			const rule = {name, operator: operator.value};
			if (!unary.includes(rule.operator)) rule.value = readValue();
			return rule;
		}};
	}
	function conditions(parent, key, heading, saved, onSave = update, navigation = false) {
		const label = {
			condition: 'Visibility conditions',
			disabled_condition: 'Disable tab when…',
			conditions: 'General conditions',
			disabled_conditions: 'Conditions to disabled',
			readonly_conditions: 'Conditions to readonly'
		}[key];
		const edit = element(parent, 'button', label);
		edit.type = 'button';
		edit.name = key;
		documentation?.(edit, 'guide-availability');
		edit.setAttribute('aria-haspopup', 'dialog');
		function count() {
			const size = saved?.conditions?.length ?? (saved ? 1 : 0);
			edit.lastChild.data = size ? `${label} (${size})` : label;
		}
		count();
		edit.onclick = () => {
			const popup = node('condition-editor');
			const sources = conditionSources(edit);
			const rows = node('condition-rows');
			const relation = node('condition-relation');
			const add = node('condition-add');
			const rules = new Set();
			node('condition-heading').textContent = heading || label;
			node('condition-help').textContent = navigation ? 'Control navigation visibility using @page.page_id.component_id. Hidden pages still participate in saving.' :
				(conditionHelp[key] || (key === 'disabled_condition' ? 'Disable this tab when the conditions match.' : 'Show this item when the conditions match.')) + (sources.size ? '' : ' Enter the path of another field on this page.');
			rows.replaceChildren();
			relation.value = saved?.relation || 'AND';
			function preview() {
				node('condition-match').hidden = rules.size < 2;
				node('condition-error').textContent = '';
				try {
					const items = Array.from(rules, item => item.read());
					const result = items.length > 1 ? {relation: relation.value, conditions: items} : items[0];
					node('condition-json').value = JSON.stringify(result, null, 2) || 'No conditions';
					return result;
				} catch (error) {
					node('condition-error').textContent = error.message;
					node('condition-json').value = '';
					return null;
				}
			}
			function insert(rule) {
				const item = conditionRow(rows, sources, rule, navigation);
				rules.add(item);
				item.remove.onclick = () => { rules.delete(item); item.row.remove(); add.focus(); preview(); };
				return item;
			}
			for (const rule of saved?.conditions || [saved]) insert(rule);
			add.onclick = () => { insert().source.focus(); preview(); };
			popup.oninput = preview;
			popup.onsubmit = event => {
				event.preventDefault();
				const result = preview();
				if (result === null) return;
				saved = result;
				count();
				popup.close();
				onSave(saved);
			};
			node('condition-cancel').onclick = () => popup.close();
			preview();
			popup.showModal();
		};
		return field => { if (saved) field.settings[key] = saved; };
	}
	return {conditions, conditionHelp};
};
