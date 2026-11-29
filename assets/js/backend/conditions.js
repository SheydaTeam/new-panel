/* Shared Condition contract, TDD §11. Operates exclusively on caller-supplied data. */
(function (root, factory) {
	'use strict';
	const api = factory();
	if (typeof module === 'object' && module.exports) module.exports = api;
	else root.SheydaPanelConditions = api;
})(typeof window === 'undefined' ? globalThis : window, function () {
	'use strict';
	const unary = ['empty', 'not_empty', 'is_set', 'is_null'];
	const binary = [
		'==',
		'===',
		'!=',
		'!==',
		'>',
		'>=',
		'<',
		'<=',
		'contains',
		'not_contains',
		'in',
		'not_in',
	];
	const own = (object, key) => object != null && Object.prototype.hasOwnProperty.call(object, key);
	const collection = (value) => value !== null && typeof value === 'object';
	const numeric = (value) =>
		typeof value === 'number'
			? Number.isFinite(value)
			: typeof value === 'string' &&
				/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/.test(value.trim());

	function error(reason, context, leaf = {}) {
		const result = new Error(reason);
		result.reason = reason;
		for (const key of ['page_id', 'component_id', 'component_path', 'condition_channel']) {
			if (own(context, key)) result[key] = context[key];
		}
		if (typeof leaf.name === 'string') result.referenced_path = leaf.name;
		if (typeof leaf.operator === 'string') result.operator = leaf.operator;
		throw result;
	}

	function validate(d, ctx = {}) {
		if (!collection(d)) error('invalid_definition', ctx);
		if (own(d, 'relation') || own(d, 'conditions')) {
			if (
				!['AND', 'OR'].includes(d.relation) ||
				!Array.isArray(d.conditions) ||
				!d.conditions.length ||
				own(d, 'operator') ||
				own(d, 'name')
			)
				error('invalid_group', ctx);
			d.conditions.forEach((child) => validate(child, ctx));
			return true;
		}
		if (
			typeof d.name !== 'string' ||
			!/^(?:(?:@(?:current|sibling|parent)(?:\.parent)*|@page\.[A-Za-z0-9_-]+)\.)?(?:[A-Za-z0-9_-]+|\*)(?:\.(?:[A-Za-z0-9_-]+|\*))*(?![\s\S])/.test(
				d.name,
			)
		)
			error('invalid_path', ctx, d);
		if (!['any', 'all'].includes(d.quantifier ?? 'any')) error('invalid_quantifier', ctx, d);
		if (unary.includes(d.operator)) return true;
		if (!binary.includes(d.operator)) error('invalid_operator', ctx, d);
		if (
			!own(d, 'value') ||
			(['in', 'not_in'].includes(d.operator) && !collection(d.value)) ||
			(['>', '>=', '<', '<='].includes(d.operator) && !numeric(d.value))
		)
			error('invalid_operand', ctx, d);
		return true;
	}

	function segments(name, ctx, leaf = {}) {
		const parts = name.split('.');
		if (name[0] !== '@') return parts;
		const scope = parts.shift();
		if (scope === '@page') {
			if (!ctx.navigation) error('invalid_scope', ctx, leaf);
			return ['pages', ...parts];
		}
		let row = ctx.repeater;
		if (scope === '@parent') {
			const ancestors = [...(ctx.parent_repeaters || [])];
			row = ancestors.pop();
			while (parts[0] === 'parent') {
				parts.shift();
				row = ancestors.pop();
			}
		}
		if (!row || !Array.isArray(row.path)) error('invalid_scope', ctx, leaf);
		return [...row.path, row.uuid, ...parts];
	}

	function matches(values, path) {
		let current = [values];
		for (const key of path) {
			current = current.flatMap((v) =>
				!collection(v) ? [] : key === '*' ? Object.values(v) : own(v, key) ? [v[key]] : [],
			);
		}
		return current;
	}

	function equal(a, b, strict) {
		if (collection(a) && collection(b)) {
			const keys = Object.keys(a),
				other = Object.keys(b);
			return keys.length === other.length && keys.every((k) => own(b, k) && equal(a[k], b[k], strict));
		}
		if (!strict && numeric(a) && numeric(b)) return Number(a) === Number(b);
		return a === b;
	}

	function compare(a, d, ctx) {
		const op = d.operator,
			b = d.value;
		const empty =
			a === null ||
			(typeof a === 'string' && a.trim() === '') ||
			(collection(a) && Object.keys(a).length === 0);
		switch (op) {
			case 'empty':
				return empty;
			case 'not_empty':
				return !empty;
			case 'is_null':
				return a === null;
			case 'is_set':
				return true;
			case '==':
			case '===':
				return equal(a, b, op.length === 3);
			case '!=':
			case '!==':
				return !equal(a, b, op.length === 3);
			case 'in':
			case 'not_in':
				return Object.values(b).some((v) => equal(a, v, true)) === (op === 'in');
			case 'contains':
			case 'not_contains': {
				let found;
				if (collection(a)) found = Object.values(a).some((v) => equal(v, b, true));
				else if (typeof a === 'string' && typeof b === 'string') found = a.includes(b);
				else error('invalid_operand', ctx, d);
				return found === (op === 'contains');
			}
		}
		if (!numeric(a) || !numeric(b)) error('invalid_operand', ctx, d);
		const n = Number(a),
			m = Number(b);
		switch (op) {
			case '>':
				return n > m;
			case '>=':
				return n >= m;
			case '<':
				return n < m;
			case '<=':
				return n <= m;
		}
	}

	function evaluate(d, values, ctx = {}) {
		validate(d, ctx);
		if (d.relation) {
			const results = d.conditions.map((child) => evaluate(child, values, ctx));
			return d.relation === 'AND' ? results.every(Boolean) : results.some(Boolean);
		}
		let path = segments(d.name, ctx, d);
		if (
			ctx.repeater &&
			!ctx.page_value_tree &&
			!own(values, ctx.repeater.path[0]) &&
			/^@(current|sibling)\./.test(d.name)
		)
			path = d.name.split('.').slice(1);
		const results = matches(values, path).map((a) => compare(a, d, ctx));
		return (
			results.length > 0 && (d.quantifier === 'all' ? results.every(Boolean) : results.some(Boolean))
		);
	}

	function state(args, values, ctx = {}) {
		const inherited = ctx.inherited_state || {};
		function channel(key, name, fallback) {
			return own(args, key)
				? evaluate(args[key], values, { ...ctx, condition_channel: name })
				: fallback;
		}
		const show = channel('conditions', 'visibility', true);
		const disable = channel('disabled_conditions', 'disabled', false);
		const lock = channel('readonly_conditions', 'readonly', false);
		const visible = show && inherited.visible !== false;
		const disabled = !!(disable || args.disabled || inherited.disabled);
		const readonly = !!(lock || args.readonly || inherited.readonly);
		const editable = visible && !disabled && !readonly;
		return { visible, disabled, readonly, editable, protected: !editable };
	}

	function dependencies(d, ctx = {}) {
		validate(d, ctx);
		return d.relation
			? [...new Set(d.conditions.flatMap((child) => dependencies(child, ctx)))]
			: [segments(d.name, ctx, d).join('.')];
	}
	// Analyze registered definitions, including empty Repeater prototypes. Navigation is independent.
	function analyze(nodes) {
		const errors = new Map(),
			order = [],
			finished = new Set(),
			active = new Map();
		function visit(path) {
			if (active.has(path)) {
				const cycle = [...active.keys()].slice(active.get(path)).concat(path);
				const problem = Object.assign(new Error('Circular Component condition: ' + cycle.join(' → ')), {
					reason: 'circular_condition_dependency',
					cycles: [cycle],
				});
				cycle.forEach((key) => errors.set(key, problem));
				return;
			}
			if (finished.has(path)) return;
			active.set(path, active.size);
			for (const name of nodes.get(path)) {
				const segments = name.split('.');
				const ref = nodes.has(name)
					? name
					: [...nodes.keys()].find((key) => {
							const parts = key.split('.');
							return (
								parts.length === segments.length && parts.every((v, i) => v === '*' || v === segments[i])
							);
						}) || name;
				if (!nodes.has(ref)) {
					errors.set(
						path,
						Object.assign(new Error('Unknown Component path: ' + ref), {
							reason: 'unknown_component_path',
							referenced_path: ref,
						}),
					);
					continue;
				}
				visit(ref);
				if (errors.has(ref) && !errors.has(path)) errors.set(path, errors.get(ref));
			}
			active.delete(path);
			finished.add(path);
			if (!errors.has(path)) order.push(path);
		}
		for (const path of nodes.keys()) visit(path);
		return { errors, order };
	}
	return { evaluate, state, validate, dependencies, matches, analyze };
});
