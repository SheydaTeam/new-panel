/* Shared PHP literal formatting and schema checks for the offline builders. */
window.SheydaRegistration = (function () {
	'use strict';
	const quote = (value) => "'" + value.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
	function literal(value, indent = '') {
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
	return { quote, literal, accepts };
}());
