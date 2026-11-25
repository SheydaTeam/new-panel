(function (root) {
	'use strict';

	root.SheydaPanelConditions = {
		strictEqual: function (a, b) { return typeof a === typeof b && JSON.stringify(a) === JSON.stringify(b); },
		normalizedEqual: function (a, b) {
			if (typeof a === 'boolean' || typeof b === 'boolean') return typeof a === 'boolean' && typeof b === 'boolean' && a === b;
			if (typeof a === 'number' || typeof b === 'number' || (/^-?(?:\d+|\d*\.\d+)$/.test(String(a)) && /^-?(?:\d+|\d*\.\d+)$/.test(String(b)))) return Number(a) === Number(b);
			return typeof a === 'string' && typeof b === 'string' && a === b;
		},
		evaluateLeaf: function (leaf, exists, value) {
			var operator = leaf.operator;
			if (operator === 'is_set') return exists;
			if (!exists) return false;
			if (operator === 'is_null') return value === null;
			if (operator === 'empty') return value === null || value === '' || (typeof value === 'string' && value.trim() === '') || (Array.isArray(value) && value.length === 0);
			if (operator === 'not_empty') return !(value === null || value === '' || (typeof value === 'string' && value.trim() === '') || (Array.isArray(value) && value.length === 0));
			var expected = leaf.value;
			if (operator === '==' || operator === '!=') { var equal = this.normalizedEqual(value, expected); return operator === '!=' ? !equal : equal; }
			if (operator === '===' || operator === '!==') { var strict = this.strictEqual(value, expected); return operator === '!==' ? !strict : strict; }
			if (operator === '>' || operator === '>=' || operator === '<' || operator === '<=') {
				if (typeof value !== 'number' && isNaN(Number(value))) return false;
				if (typeof expected !== 'number' && isNaN(Number(expected))) return false;
				value = Number(value); expected = Number(expected);
				if (operator === '>') return value > expected;
				if (operator === '>=') return value >= expected;
				if (operator === '<') return value < expected;
				return value <= expected;
			}
			if (operator === 'contains' || operator === 'not_contains') {
				var contains = Array.isArray(value) ? value.indexOf(expected) !== -1 : (typeof value === 'string' && typeof expected === 'string' && value.indexOf(expected) !== -1);
				return operator === 'not_contains' ? !contains : contains;
			}
			if (operator === 'in' || operator === 'not_in') {
				if (!Array.isArray(expected)) return false;
				var included = expected.some(function (item) { return this.strictEqual(value, item); }.bind(this));
				return operator === 'not_in' ? !included : included;
			}
			return false;
		},
		evaluate: function (definition, values) {
			if (!definition) return false;
			if (definition.relation) {
				var results = definition.conditions.map(function (condition) { return this.evaluate(condition, values); }.bind(this));
				return definition.relation === 'AND' ? results.indexOf(false) === -1 : results.indexOf(true) !== -1;
			}
			var exists = Object.prototype.hasOwnProperty.call(values, definition.name);
			return this.evaluateLeaf(definition, exists, exists ? values[definition.name] : null);
		},
		registerComponent: function (element, definition) {
			if (!element || !definition) return;
			element.setAttribute('data-sheyda-condition', 'true');
			element.__sheydaCondition = definition;
		},
		initialize: function (root) {
			var components = (root || document).querySelectorAll('[data-sheyda-condition="true"]');
			Array.prototype.forEach.call(components, function (element) {
				var definition = element.__sheydaCondition;
				if (!definition) return;
				if (definition.conditions) {
					element.hidden = !this.evaluate(definition.conditions, window.SHEYDA_PANEL_VALUES || {});
				}
				if (definition.disabled_conditions) {
					element.querySelectorAll('input,select,textarea,button').forEach(function (control) {
						control.disabled = this.evaluate(definition.disabled_conditions, window.SHEYDA_PANEL_VALUES || {}) || !!definition.disabled;
					}.bind(this));
				}
				if (definition.readonly_conditions) {
					element.querySelectorAll('input,select,textarea').forEach(function (control) {
						control.readOnly = this.evaluate(definition.readonly_conditions, window.SHEYDA_PANEL_VALUES || {}) || !!definition.readonly;
					}.bind(this));
				}
			}.bind(this));
		}
	};
	if (typeof module === 'object' && module.exports) {
		module.exports = root.SheydaPanelConditions;
	}
}(typeof self !== 'undefined' ? self : this));
