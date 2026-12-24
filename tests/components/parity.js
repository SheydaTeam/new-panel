'use strict';
const assert = require('node:assert/strict');
const conditions = require('../../assets/js/backend/conditions.js');
const fixtures = require('./conditions.json');
for (const test of fixtures) {
	let actual;
	try {
		actual = conditions.evaluate(test.definition, test.values, test.context);
	} catch (error) {
		actual = error.reason || error.message;
	}
	assert.deepEqual(actual, test.expect, test.case);
}
console.log(fixtures.length + ' JavaScript Condition fixtures passed');

for (const test of require('./states.json')) {
	const state = conditions.state(test.args, test.values, test.context);
	assert.deepEqual(
		['visible', 'disabled', 'readonly', 'editable', 'protected'].map((k) => state[k]),
		test.result,
	);
}
const graph = new Map([
	['later', ['early']],
	['early', []],
	['x', ['y']],
	['y', ['x']],
	['bad', ['missing']],
]);
const analysis = conditions.analyze(graph);
assert.deepEqual(analysis.order, ['early', 'later']);
assert.deepEqual(analysis.errors.get('x').cycles, [['x', 'y', 'x']]);
assert.equal(analysis.errors.get('bad').reason, 'unknown_component_path');
console.log('4 shared state fixtures and 3 JavaScript graph assertions passed');
