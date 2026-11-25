'use strict';

const fs = require('fs');
const evaluator = require('../assets/js/backend/conditions.js');
const fixtures = JSON.parse(fs.readFileSync(__dirname + '/fixtures/conditions.json', 'utf8'));

for (const fixture of fixtures) {
	const result = evaluator.evaluate(fixture.definition, fixture.values);
	if (result !== fixture.expected) {
		throw new Error('JavaScript fixture failed: ' + fixture.name);
	}
}

console.log('Phase 2 JavaScript condition fixtures passed');
