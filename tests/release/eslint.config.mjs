import recommended from '@eslint/js';
import globals from 'globals';

export default [
	{ files: ['**/*.js', '**/*.mjs'], rules: recommended.configs.recommended.rules },
	{ files: ['assets/js/**/*.js', 'docs/builders.js', 'tools/*.js', 'tests/components/browser.js'],
		languageOptions: { globals: { ...globals.browser, jQuery: 'readonly', wp: 'readonly', module: 'readonly' } } },
	{ files: ['**/*.mjs', 'tests/components/parity.js'],
		languageOptions: { globals: { ...globals.node, ...globals.browser } } },
];
