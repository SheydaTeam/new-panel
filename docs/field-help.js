/* Shared field descriptions and documentation for the offline tools. */
window.SheydaFieldHelp = (function () {
	'use strict';
	const node = id => document.getElementById(id);
	const catalog = window.SheydaComponentCatalog;
	// The reference has the sections in its DOM. The generator uses the same HTML offline.
	const reference = window.SheydaFieldGuides ? '../docs/index.html' : '';
	const guides = document.createElement('template');
	if (reference) guides.innerHTML = window.SheydaFieldGuides;
	const guide = id => (reference ? guides.content : document).getElementById(id);
	const registrationHelp = {
		entity: 'Choose the kind of PHP registration to generate.',
		identity: 'Use a unique, stable key such as brand_color. References use this key.',
		title: 'The title or label people see in the panel.',
		option: 'The WordPress option that stores settings for automatic pages.',
		'panel-menu-title': 'Text shown in the WordPress admin menu.',
		'panel-menu-slug': 'A unique identifier for the panel in admin URLs.',
		'panel-menu-parent': 'Enter an existing menu slug to create a submenu. Leave blank for a top-level menu.',
		'panel-menu-icon': 'Choose an icon or enter an image URL. WordPress receives a Dashicon name or an embedded SVG.',
		'section-icon': 'CSS classes for the icon beside this section in the sidebar.',
		'page-icon': 'CSS classes for the icon beside this page in the sidebar.',
		'panel-menu-position': 'A lower number places the menu closer to the top.',
		'panel-menu-capability': 'The WordPress permission required to access this panel.',
		'panel-logo': 'The panel header image. Enter a trusted PHP expression, such as THE_PLUGIN_URL . "/assets/logo.jpg". The snippet uses it exactly as entered.',
		'panel-version': 'The release version of the plugin or theme using this panel.',
		'panel-schema-version': 'The version of the stored settings structure, used for migrations.',
		'panel-default-page': 'The ID of the page to open when the panel loads.',
		'panel-css-path': 'A folder relative to the panel uploads directory for generated CSS.',
		'panel-css-filename': 'The base name for generated stylesheets, without the .css extension.',
		'panel-sidebar': 'Show or hide the panel navigation sidebar.',
		'panel-admin-bar': 'Add a shortcut to this panel in the WordPress toolbar.',
		'panel-i18n': 'Override panel interface text with a JSON object of message keys and translations.',
		mode: 'Automatic pages manage settings for you. Custom pages use a PHP render callback.',
		icon: 'CSS classes for the icon beside the Page Part title.',
		subtitle: 'A short line of text under the Page Part title.',
		enabled: 'Start this Page Part switched on before a preference is saved.',
		type: 'Choose the component to configure. Its available fields appear below.',
		attributes: 'Supply extra component settings as JSON. Omit keys already set in the form.',
		'condition-relation': 'Require every rule to match (AND) or at least one rule to match (OR).',
		'condition-json': 'Preview the rules that will be saved with this component.',
		'css-json': 'Preview the CSS mappings, including responsive overrides.'
	};
	const attributeHelp = {
		name: 'Optional. Leave blank to use the component ID as the field name when submitting the form.',
		title: 'Shown as the component heading above the subtitle only when no label is supplied. The required label in this builder takes precedence, so you can leave Title blank.',
		subtitle: 'A short line of supporting text below the label.',
		description: 'Explain what to enter or how this setting affects the site.',
		tooltip: 'Help text shown on demand beside the component.',
		tooltip_icon: 'The icon class for the help tip.',
		tooltip_position: 'Choose where the help icon appears relative to the title or description.',
		default: 'The fallback used when no value has been saved or supplied.',
		value: 'Supply a value for this component instead of relying on its default.',
		classes: 'CSS classes for the control, separated by spaces.',
		wrap_classes: 'CSS classes for the container around the component.',
		disabled: 'Prevent interaction with the control and exclude it from form submission.',
		readonly: 'Let people view the value without editing it.',
		selector: 'The CSS selector for elements styled by this value, such as .site-title.',
		css_callback: 'A PHP callable that generates CSS from this setting.',
		sanitize_callback: 'A PHP callable that cleans the value before storage.',
		validation_callback: 'A PHP callable that checks whether the value is valid.',
		validation: 'Enter the validation rules for this value as JSON.',
		i18n: 'Override the component’s interface text using JSON message keys and translations.',
		lazy: 'Defer loading this component until needed.',
		exportable: 'Include this setting in exported panel data.',
		importable: 'Allow imported data to update this setting.',
		searchable: 'Include this component in panel search results.',
		input_type: 'Choose what the field accepts. The available options change with the type.',
		placeholder: 'A hint shown while the field is empty. It is never saved as the value.',
		max_length: 'The maximum number of characters allowed.',
		autocomplete: 'Tell the browser which saved information to suggest for this field.',
		unit_label: 'Text beside the price, such as USD.',
		show_icon: 'Icon for revealing the password.', hide_icon: 'Icon for hiding the password.',
		min: 'The lowest allowed value.', max: 'The highest allowed value.',
		step: 'The amount added or subtracted with each adjustment.',
		arrows: 'Show controls for increasing or decreasing the number.',
		icon: 'The icon name or CSS class to display with the control.',
		icon_position: 'Choose which side of the text displays the icon.',
		type: 'Choose the visual emphasis of the button or notice.',
		url: 'The destination the button opens when clicked.',
		state: 'Choose the initial switch position. Always on prevents switching it off.',
		style: 'Choose the button’s appearance.', loading: 'Show the button in a busy state while work is in progress.',
		multiple: 'Allow more than one selection.', orientation: 'Choose the direction in which items are arranged.',
		columns: 'Number of choices to display per row.',
		language: 'The language to use for syntax highlighting.', theme: 'Choose the visual theme for this control.',
		settings: 'Additional configuration for the underlying widget, supplied as JSON.',
		theme_mode: 'Choose the color picker’s display mode.', format: 'Choose how the selected color is represented.',
		format_toggle: 'Allow switching between color formats.', alpha: 'Allow colors with transparency.',
		min_date: 'Earliest date. Enter a Gregorian date or Unix timestamp in seconds or milliseconds (UTC).',
		max_date: 'Latest date. Enter a Gregorian date or Unix timestamp in seconds or milliseconds (UTC).',
		time_picker: 'Include a time selection alongside the date.',
		start_placeholder: 'Hint shown before a start date is chosen.', end_placeholder: 'Hint shown before an end date is chosen.',
		range_separator: 'Text between the start and end dates.',
		dropzone: 'Enable drag-and-drop file uploads.', dropzone_options: 'Additional settings for the drag-and-drop uploader.',
		max_size: 'The maximum size allowed for each file.', max_file_upload: 'The maximum number of files allowed.',
		library: 'Select one or more media types. Leave all unselected to allow any file type permitted by WordPress.', preview: 'Display a preview of the selected file.',
		file_url: 'Enter a trusted PHP expression for a local stylesheet URL or registered style handle. Leave blank to use the bundled library for your icons.', enqueue_frontend: 'Load the icon library on the public site.',
		alt: 'Describe the image for people who cannot see it.', size: 'Choose the image size to display.',
		add_button_text: 'Label for the button that adds a row.', remove_button_text: 'Label for the button that removes a row.',
		text: 'The message displayed in the notice.', close: 'Let people dismiss the notice.', close_icon: 'The icon used to dismiss the notice.',
		title_field: 'ID of the child field whose value becomes the row title.', init_empty: 'Start with no rows until someone adds one.',
		select2: 'Use Select2 for an enhanced dropdown.', select2_options: 'Extra configuration for Select2, supplied as JSON.',
		ajax: 'Load choices through an asynchronous request.', data: 'The data source that supplies the choices.', data_args: 'Arguments passed to the choice data source.',
		range: 'Allow a lower and upper value on the slider.', show_input: 'Display a number field alongside the slider.',
		resolution: 'The numeric precision of the slider.', buttons: 'Show increment and decrement buttons.',
		input_options: 'Additional settings for the spinner’s number field.', unit_type: 'The unit used with the number, such as px.',
		start_text: 'Text before the switch.', end_text: 'Text after the switch.',
		default_tab: 'The key of the tab to open first.', editor_settings: 'WordPress editor options supplied as JSON.',
		rows: 'The number of text lines visible before scrolling.'
	};
	const rowHelp = {
		Key: 'The unique value stored when this option is chosen.', Label: 'The text people see for this option.',
		'Image URL': 'The image to display for this choice.', 'Component ID': 'A stable key unique within this group.',
		'Component label': 'The visible label for this nested component.', 'Registered type': registrationHelp.type,
		'Tab key': 'A unique identifier for the tab. Use it in Default tab to open this tab first.', 'Tab label': 'Text shown on the tab.',
		'Button key': 'A unique identifier for this action.', 'Button label': 'The text displayed on the button.', 'Button URL': attributeHelp.url,
		'Item type': 'The kind of input to use for this entry.', 'Swatch color': 'A preset color to offer, such as #17605a.',
		'Attribute name': 'An allowed HTML attribute, such as data-id or aria-label.', 'Value (optional)': 'Leave blank to add the attribute without a value.',
		Component: 'Choose the field whose value this rule checks.', 'Component path': 'Enter the path to a field on the same page.',
		Operator: 'Choose how to compare the field with the expected value.', Value: 'The expected value for this comparison.',
		Values: 'Select the values to compare with the field.', 'Values (comma-separated)': 'Separate comparison values with commas.',
		'Value type': 'Interpret the comparison value as text, a number or a boolean.',
		'CSS property': 'The lowercase CSS property to set, such as font-size.', Selector: 'Override the inherited selector for this rule.',
		Format: 'Choose how to convert the source value into CSS.', Unit: 'Append a unit to the number, omit it or inherit the existing unit.',
		Source: 'Choose which part of the component value supplies this property.', Fallback: 'The value to use when the source is empty.',
		Prefix: 'Text to insert before the CSS value.', Suffix: 'Text to append after the value and unit.',
		'Media query': 'Apply this rule only when the query matches. Omit @media and braces.'
	};
	const buttonHelp = {
		'Add type': 'Add and select this media type without clearing the current selection.',
		'Clear selection': 'Remove all media type restrictions from the snippet.',
		Calendar: 'Choose a Persian date for this limit.', 'Apply date': 'Use the selected date as a Gregorian value.',
		'Advanced JSON': 'Set additional component attributes directly as JSON.',
		'Shared attributes': 'Configure help text, permissions, styling and other common settings.',
		'More settings': 'Set a fallback or add text before or after the CSS value.',
		'General conditions': 'Choose when this component is visible.',
		'Conditions to disabled': 'Choose when this component becomes disabled.',
		'Conditions to readonly': 'Choose when this value can be viewed but not edited.',
		'Custom attributes': 'Add HTML attributes such as data-* and aria-* to this control.',
		'CSS properties': 'Turn this value into CSS rules for selected elements and screen sizes.',
		'Add attribute': 'Add another HTML name and optional value.', Remove: 'Delete this attribute from the draft.',
		'Add condition': 'Check another field or add a comparison.', 'Remove condition': 'Delete this comparison from the group.',
		'Add property': 'Map another CSS property to this component.', 'Remove property': 'Delete this property and its responsive overrides.',
		'Add responsive override': 'Change this property for a specific media query.', 'Remove override': 'Delete only this media query’s settings.',
		'Add component': 'Configure another field inside this group.', 'Add option': 'Create another selectable choice.',
		'Add tab': 'Create a tab with its own fields.', 'Add button': 'Add an action to this notice.',
		'Add item': 'Add another input to the list.', 'Add swatch': 'Offer another preset color.',
		Cancel: 'Close without applying changes.', 'Save attributes': 'Apply these HTML attributes to the PHP snippet.',
		'Save conditions': 'Apply this group of rules to the component.', 'Save CSS': 'Apply these property mappings to the PHP snippet.'
	};
	const fieldDocs = node('field-docs');
	function documentation(field, section, key) {
		const target = (key && guide(`${section}-${key}`)) || guide(section);
		if (!target) return;
		const label = field.closest('label') || field.labels?.[0];
		const host = label || field;
		const name = Array.from(host.childNodes).find(child => child.nodeType === Node.TEXT_NODE).textContent.trim();
		let link = host.querySelector('.field-link');
		if (!link) {
			link = document.createElement('a');
			link.className = 'field-link';
			link.textContent = 'Docs';
			link.setAttribute('aria-label', `Documentation for ${name}`);
			link.setAttribute('aria-haspopup', 'dialog');
			if (label) {
				field.setAttribute('aria-label', name);
				if (label.contains(field) && field.type !== 'checkbox') field.before(link);
				else label.append(link);
			} else field.after(link);
		}
		link.href = reference + '#' + target.id;
		link.onclick = event => {
			if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
			event.preventDefault();
			const copy = target.closest('section').cloneNode(true);
			const heading = copy.querySelector('h2');
			node('docs-heading').textContent = `${name} — ${heading.textContent}`;
			heading.remove();
			const entry = copy.querySelector(`[id="${target.id}"]`);
			const templates = key === 'format' && copy.querySelector('[id$="-templates"]');
			entry?.classList.add('doc-match');
			for (const item of copy.querySelectorAll('[id]')) item.removeAttribute('id');
			node('docs-description').textContent = field.ariaDescription;
			const content = node('docs-content');
			if (reference) {
				node('docs-reference').href = link.href;
				for (const anchor of copy.querySelectorAll('a')) {
					if (anchor.getAttribute('href').startsWith('#')) anchor.href = reference + anchor.getAttribute('href');
					anchor.target = '_blank';
					anchor.rel = 'noopener';
				}
			}
			content.replaceChildren(...copy.childNodes);
			fieldDocs.showModal();
			content.scrollTop = templates ? templates.offsetTop - 12 : entry ? entry.offsetTop - 16 : 0;
		};
	}
	function componentGuide(type) {
		return 'guide-' + (type === 'radio' ? 'checkbox' : catalog[type].canonical);
	}
	const attributeGuides = {
		name: 'identity', default: 'values', value: 'values', i18n: 'translations', lazy: 'lazy',
		validation: 'validation', validation_callback: 'validation', sanitize_callback: 'validation',
		readonly: 'availability', disabled: 'availability', css_callback: 'mapping'
	};
	const rowGuides = {
		'Component ID': 'guide-identity', 'Component label': 'guide-common-label',
		'Tab key': 'guide-tab', 'Tab label': 'guide-tab', 'Button key': 'guide-notice',
		'Button label': 'guide-button', 'Button URL': 'guide-button', 'Item type': 'guide-multi_text',
		'Swatch color': 'guide-color', 'Attribute name': 'guide-common-custom_attrs', 'Value (optional)': 'guide-common-custom_attrs',
		Component: 'condition-paths', 'Component path': 'condition-paths', Operator: 'guide-operators',
		Values: 'guide-operators', 'Values (comma-separated)': 'guide-operators', 'Value type': 'guide-operators'
	};
	const withoutTooltip = new Set(['Remove option', 'Key', 'Label', 'Advanced JSON', 'Autocomplete', 'Placeholder']);
	function describe(field, text = buttonHelp[field.textContent], label = field.textContent) {
		field.ariaDescription = text;
		if (!reference && withoutTooltip.has(label)) return;
		const icon = document.createElement('span');
		icon.className = 'help-icon';
		icon.setAttribute('aria-hidden', 'true');
		(field.closest('label') || field.labels?.[0] || field).prepend(icon);
	}
	const rowLimits = {min: 'The fewest rows allowed.', max: 'The most rows allowed.'};
	const typeHelp = {
		button: {state: 'Choose whether the button starts enabled or disabled.'},
		input: {state: 'Optional state string for a custom input renderer. Use Disabled or Readonly to control editing.'},
		notice: {buttons: 'Enter a JSON list of button definitions to display in the notice.'},
		image: {url: 'The URL of the image to display.'},
		icon_picker: {
			select_button_text: 'Button label when no icon is selected.',
			change_button_text: 'Button label beside the selected icon.',
			remove_button_text: 'Button label for clearing the selected icon.',
			popup_title: 'Heading for the icon picker. Defaults to the component label.'
		},
		date_range: {format: 'The date format for the start and end dates.'},
		datetime_picker: {format: 'The format for the selected date and time.'},
		repeater: rowLimits, multi_text: rowLimits
	};
	function setupTooltips() {
		const tip = document.createElement('div');
		tip.className = 'builder-help';
		// Controls already expose the description, including when the visual tip is closed.
		tip.setAttribute('aria-hidden', 'true');
		function hide() {
			tip.remove();
		}
		function show(event) {
			const icon = event.type === 'focusin' && event.target.matches('.field-link')
				? (event.target.closest('label') || event.target.previousElementSibling)?.querySelector('.help-icon')
				: event.target;
			if (!icon?.matches('.help-icon')) return;
			const parent = icon.parentElement;
			const field = parent.control || parent;
			tip.textContent = field.ariaDescription;
			// A modal dialog is in the browser's top layer, above the rest of the page.
			(field.closest('dialog') || document.body).append(tip);
			const box = icon.getBoundingClientRect();
			const viewport = document.documentElement;
			const {width, height} = tip.getBoundingClientRect();
			const left = Math.min(box.left, viewport.clientWidth - width - 8);
			const top = box.top >= height + 16 ? box.top - height - 8 : box.bottom + 8;
			tip.style.left = `${Math.max(8, left)}px`;
			tip.style.top = `${Math.max(8, Math.min(top, viewport.clientHeight - height - 8))}px`;
		}
		for (const root of document.querySelectorAll('#builder, #editor, .output, dialog')) {
			root.addEventListener('mouseover', show);
			root.addEventListener('mouseout', hide);
			root.addEventListener('focusin', show);
			root.addEventListener('focusout', hide);
			root.addEventListener('close', hide);
			root.addEventListener('input', hide);
			root.addEventListener('click', hide, true);
		}
		document.addEventListener('keydown', event => {
			if (tip.isConnected && event.key === 'Escape') {
				event.preventDefault();
				hide();
			}
		});
		document.addEventListener('scroll', hide, true);
		window.addEventListener('resize', hide);
	}
	setupTooltips();
	return {registrationHelp, attributeHelp, typeHelp, rowHelp, rowGuides, attributeGuides, componentGuide, describe, documentation};
}());
