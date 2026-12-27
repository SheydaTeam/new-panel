/* Bind the generator's controls to the same field guides as the snippet builder. */
window.SheydaGeneratorHelp = (function () {
	'use strict';
	const {registrationHelp, attributeHelp, typeHelp, rowHelp, rowGuides, attributeGuides,
		componentGuide, describe, documentation} = window.SheydaFieldHelp;
	const formGuide = 'a-form-of-related-controls';
	const guides = {Panel: 'panel-settings', Section: 'guide-section', Page: 'guide-page',
		'Page Part': 'guide-part', Tab: 'guide-tab', Component: 'guide-common', 'Meta Box': formGuide};
	const identity = {
		Panel: ['name', 'Use a stable, unique panel name. It also sets the default menu slug and option name.'],
		Section: ['id', 'A stable key for this group of pages, unique within the panel.'],
		Page: ['id', 'A unique key across all sections. Use it in the default page setting and navigation conditions.'],
		'Page Part': ['id', 'A unique key for this group and its toggle within the page.'],
		Component: ['id', 'A stable key for the field. Keep it unique across the page, including nested fields.'],
		Tab: ['tabs', rowHelp['Tab key']],
		'Meta Box': ['id', 'A stable key used in the box ID, field names and post metadata key.']
	};
	const titles = {
		Panel: ['page_title', 'The default page and menu title. You can override each below.'],
		Section: ['label', 'The heading for this group of pages in the sidebar.'],
		Page: ['title', 'The page heading, also used in the sidebar unless you supply a sidebar label.'],
		'Page Part': ['title', 'The heading above this group of fields.'],
		Component: ['label', 'The text shown with this component.'],
		Tab: ['label', rowHelp['Tab label']],
		'Meta Box': ['title', 'The heading shown above the fields in the post editor.']
	};
	const options = {
		'panel-options-name': registrationHelp.option,
		'panel-page-title': 'The title shown in the panel header and browser tab.',
		'panel-sidebar-settings': 'Use a JSON object such as {"enabled":false} to hide the sidebar.',
		'section-icon': 'CSS classes for the icon beside this section in the sidebar.',
		'section-classes': 'Space-separated CSS classes for this section’s navigation container.',
		'page-type': registrationHelp.mode,
		'page-label': 'Use a shorter name for this page in the sidebar.',
		'page-icon': 'CSS classes for the icon beside this page in the sidebar.',
		'page-render-callback': 'A PHP callable that returns the page’s inner HTML. Leave blank to generate an example.',
		'page-save-callback': 'A PHP callable that validates and saves this page’s data. Without one, edits are not saved.',
		'part-icon': registrationHelp.icon, 'part-subtitle': registrationHelp.subtitle,
		'part-toggle': 'Customize the toggle with JSON, for example {"label":"Enable colors"}. Leave blank for the standard toggle.',
		'part-default-enabled': registrationHelp.enabled,
		'part-classes': 'Space-separated CSS classes for this group of fields.',
		'tab-icon': 'CSS classes for the icon next to the tab label.',
		'tab-icon-align': 'Place the icon before or after the tab label.',
		'tab-disabled': 'Prevent selection of this tab and editing of its fields.',
		'post-type': 'The WordPress post type key where this box appears, such as post or page.'
	};
	const extraAttributes = {
		css: 'Map CSS properties to the field value with JSON, for example {"color":{"format":"color"}}.',
		custom_attrs: 'Extra HTML attributes as JSON, for example {"aria-label":"Site name"}.',
		items: 'Enter a JSON list of input definitions for the rows.',
		swatches: 'Offer preset colors as a JSON list, for example ["#17605a", "#ffffff"].',
		width: 'Image width in pixels. Leave blank to omit the width.',
		height: 'Image height in pixels. Leave blank to omit the height.'
	};
	function attributeDescription(type, key, mode) {
		if (key === 'file_url' && mode === 'standalone') return 'Enter a local stylesheet URL or registered style handle as plain text.';
		if (key === 'name') return 'Use a relative form name such as profile[title]. Remove this attribute to use the component ID.';
		return typeHelp[type]?.[key] || extraAttributes[key] || attributeHelp[key];
	}
	function attach(field, text, section, key) {
		describe(field, text);
		documentation(field, section, key);
	}
	function editor(host, {kind, type}, mode, conditionHelp) {
		const section = guides[kind];
		const choiceGuide = type === 'image_select' ? 'items' : type === 'icon_picker' ? 'library' : 'options';
		for (const field of host.querySelectorAll('input, select, textarea')) {
			const id = field.id;
			if (id === 'node-id' || id === 'node-label') {
				const [key, text] = (id === 'node-id' ? identity : titles)[kind];
				attach(field, text, section, key);
			} else if (id === 'field-type' || id === 'new-attribute') {
				const add = id === 'new-attribute';
				attach(field, add ? 'Choose an optional attribute to add to this component.' : registrationHelp.type, componentGuide(type));
				if (add) for (const option of field.options) {
					if (option.value) option.title = attributeDescription(type, option.value, mode);
				}
			} else if (id.startsWith('attr-')) {
				const key = id.slice(5);
				const shared = Object.hasOwn(window.SheydaComponentCatalog.divider.schema, key);
				const target = key === 'css' || key === 'selector' ? 'css-output' :
					shared ? 'guide-' + (attributeGuides[key] || 'common') : componentGuide(type);
				const entry = ['width', 'height'].includes(key) ? 'size' : key === 'title' ? 'label' : key;
				attach(field, attributeDescription(type, key, mode), target, entry);
			} else if (id.startsWith('choice-')) {
				const text = {value: type === 'icon_picker' ? 'The CSS classes saved for this icon, such as dashicons dashicons-admin-home.' : rowHelp.Key,
					label: rowHelp.Label, url: rowHelp['Image URL'], extra: 'Optional settings for this choice, such as {"disabled":true}.'};
				attach(field, text[id.split('-').at(-1)], componentGuide(type), choiceGuide);
			} else if (id === 'custom-provider-id') {
				attach(field, 'Enter the exact ID registered by your PHP data provider.', 'custom-provider-id');
			} else if (id === 'custom-type') {
				attach(field, 'Enter another media category or MIME type, such as image/webp.', 'guide-file_selector', 'library');
			} else {
				const key = id === 'panel-sidebar-settings' ? 'sidebar' : id.slice(id.indexOf('-') + 1).replaceAll('-', '_');
				attach(field, options[id] || registrationHelp[id], section, key);
			}
		}
		for (const button of host.querySelectorAll('button[name]')) {
			const key = button.name;
			if (kind === 'Component') attach(button, conditionHelp[key], 'guide-availability');
			else {
				const text = key === 'disabled_condition' ? 'Choose when this tab is disabled.' :
					['Page', 'Section'].includes(kind) ? 'Show this navigation item when a field on any page matches. Saving is unaffected.' :
					`Choose when this ${kind.toLowerCase()} is visible.`;
				attach(button, text, section, key);
			}
		}
		for (const button of host.querySelectorAll('button:not([name]), summary')) {
			const name = button.textContent;
			if (button.classList.contains('add-sibling')) {
				attach(button, `Insert another ${kind.toLowerCase()} immediately after this one, at the same level.`, section);
			} else if (name === 'Add Repeater field') attach(button, 'Add a field inside each row of this repeater.', 'guide-repeater', 'fields');
			else if (name === 'Add choice') attach(button, 'Add a selectable value and its label.', componentGuide(type), choiceGuide);
			else if (name === 'Add Tab') attach(button, 'Create a tab with its own fields.', 'guide-tab', 'tabs');
			else if (name === 'Add Component') {
				const target = type === 'repeater' ? 'guide-repeater' : kind === 'Tab' ? 'guide-tab' : kind === 'Meta Box' ? formGuide : 'guide-hierarchy';
				attach(button, 'Add a field to this group and configure its attributes.', target, 'fields');
			} else if (name.startsWith('Add ') && guides[name.slice(4)]) {
				attach(button, `Add a new ${name.slice(4).toLowerCase()} to this ${kind.toLowerCase()}.`, guides[name.slice(4)]);
			} else if (name.startsWith('Remove ')) describe(button, `Remove this ${name.slice(7).toLowerCase()} from the component.`);
			else if (name.startsWith('Move ')) describe(button, 'Change the registration order within this group.');
			else if (name === 'Choice settings') describe(button, 'Configure extra properties for this choice.');
			else describe(button);
		}
	}
	function condition(field, label, navigation) {
		const path = label === 'Component path' && navigation;
		attach(field, path ? 'Enter a cross-page path such as @page.general.enabled.' : rowHelp[label], rowGuides[label] || 'guide-operators');
	}
	for (const id of ['condition-relation', 'condition-json']) {
		attach(document.getElementById(id), id === 'condition-json' ? 'Preview the rules before saving them.' : registrationHelp[id], 'condition-groups');
	}
	for (const button of document.querySelectorAll('#condition-editor button, #date-editor button')) describe(button);
	attach(document.getElementById('format'), 'Preview and copy a PHP render example or the component’s JSON configuration.', 'standalone-field');
	return {editor, condition};
}());
