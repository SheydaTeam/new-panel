/* Shared PHP literal formatting and schema checks for the offline builders. */
window.SheydaRegistration = (function () {
	'use strict';
	const panelArguments = ['name', 'page_title', 'menu_title', 'menu_parent', 'menu_slug', 'menu_icon', 'menu_position', 'logo', 'menu_capability', 'options_name', 'version', 'schema_version', 'admin_bar', 'css_path', 'css_filename', 'default_page', 'sidebar', 'i18n'];
	const forbiddenPanelArguments = ['mode', 'page_query_arg', 'direction'];
	const quote = (value) => "'" + value.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
	// Only explicitly marked PHP fields bypass quoting, including in nested arrays.
	class PhpExpression {
		constructor(source) { this.source = source; }
	}
	function literal(value, indent = '') {
		if (value instanceof PhpExpression) return value.source;
		if (value === null) return 'null';
		if (typeof value === 'string') return quote(value);
		if (typeof value === 'number' && !Number.isFinite(value)) throw Error('Enter a finite number.');
		if (typeof value !== 'object') return String(value);
		const entries = Object.entries(value);
		if (!entries.length) return 'array()';
		const deeper = indent + '    ';
		const items = entries.map(([key, item]) => deeper + (Array.isArray(value) ? '' : quote(key) + ' => ') + literal(item, deeper));
		return 'array(\n' + items.join(',\n') + ',\n' + indent + ')';
	}
	function accepts(rule, value) {
		if (Array.isArray(rule)) return rule.includes(value);
		switch (rule) {
			case 'any': return true;
			case 'number': return Number.isFinite(value);
			case 'integer': return Number.isSafeInteger(value);
			case 'array': return value !== null && typeof value === 'object';
			case 'selectors': case 'classes':
				return typeof value === 'string' || (Array.isArray(value) && value.every((v) => typeof v === 'string'));
			case 'callable': return typeof value === 'string' || (Array.isArray(value) && value.length === 2 && value.every((v) => typeof v === 'string'));
			default: return typeof value === rule;
		}
	}
	function validatePanelArgs(args) {
		if (args === null || typeof args !== 'object' || Array.isArray(args)) throw Error('Panel arguments must be an object.');
		for (const [key, value] of Object.entries(args)) {
			if (forbiddenPanelArguments.includes(key)) throw Error('Panel argument cannot be configured: ' + key + '.');
			if (!panelArguments.includes(key)) throw Error('Unknown Panel argument: ' + key + '.');
			if (key === 'name') {
				if (typeof value !== 'string' || !/^[A-Za-z0-9_-]+$/.test(value)) throw Error('Choose a path-safe Panel name.');
			} else if (['page_title', 'menu_title', 'menu_capability'].includes(key)) {
				if (typeof value !== 'string' || value.trim() === '') throw Error('Enter a nonempty string for Panel argument: ' + key + '.');
			} else if (key === 'menu_slug') {
				if (typeof value !== 'string' || !/^[a-z0-9_-]+$/.test(value)) throw Error('Use lowercase letters, digits, underscores or hyphens for menu_slug.');
			} else if (key === 'options_name') {
				if (typeof value !== 'string' || value.trim() === '') throw Error('Enter a WordPress Option name.');
			} else if (['menu_parent', 'menu_icon', 'logo', 'version', 'default_page'].includes(key)) {
				if (typeof value !== 'string') throw Error('Expected a string for Panel argument: ' + key + '.');
			} else if (key === 'menu_position') {
				if (value !== null && (typeof value !== 'number' || !Number.isFinite(value))) throw Error('Enter a finite number or null for menu_position.');
			} else if (key === 'schema_version') {
				if (!Number.isSafeInteger(value) || value < 0) throw Error('Enter a non-negative integer for schema_version.');
			} else if (key === 'admin_bar') {
				if (typeof value !== 'boolean') throw Error('Expected true or false for admin_bar.');
			} else if (key === 'css_path') {
				if (typeof value !== 'string' || (value !== '' && !/^[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*$/.test(value))) throw Error('Use a relative CSS output directory with path-safe segments.');
			} else if (key === 'css_filename') {
				if (typeof value !== 'string' || !/^[A-Za-z0-9_-]+$/.test(value)) throw Error('Use a path-safe CSS filename base.');
			} else if (key === 'sidebar') {
				if (typeof value !== 'boolean' && (value === null || typeof value !== 'object' || Array.isArray(value) ||
					(Object.hasOwn(value, 'enabled') && typeof value.enabled !== 'boolean'))) {
					throw Error('Expected true, false or an object with a boolean enabled value for sidebar.');
				}
			} else if (key === 'i18n') {
				if (value === null || typeof value !== 'object' || Array.isArray(value)) throw Error('Panel i18n must be a JSON object keyed by locale.');
				for (const [locale, strings] of Object.entries(value)) {
					if (!/^[A-Za-z0-9_-]+$/.test(locale)) throw Error('Use path-safe locale keys for Panel i18n.');
					if (strings === null || typeof strings !== 'object' || Array.isArray(strings) || Object.values(strings).some((item) => typeof item !== 'string')) {
						throw Error('Panel i18n entries must map template keys to strings.');
					}
				}
			}
		}
		if (!Object.hasOwn(args, 'name')) throw Error('Choose a path-safe Panel name.');
		return args;
	}
	function markField(input, required, label = input.closest('label') || input.labels[0]) {
		if (input.readOnly) return;
		let marker = label.querySelector('.field-status');
		if (!marker) {
			marker = document.createElement('span');
			marker.className = 'field-status';
			const text = Array.from(label.childNodes).find(child => child.nodeType === Node.TEXT_NODE && child.textContent.trim());
			text.after(marker);
		}
		marker.textContent = required ? ' *' : ' (optional)';
		marker.classList.toggle('required', required);
		marker.setAttribute('aria-hidden', 'true');
		// Dialog forms use their own validation and error messages.
		if (input.closest('dialog')) input.setAttribute('aria-required', String(required));
		else input.required = required;
	}
	return { quote, literal, PhpExpression, accepts, validatePanelArgs, markField };
}());
