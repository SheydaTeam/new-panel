/* Convert edited definitions to reusable config or WordPress client plugins. */
window.SheydaGenerator = (function () {
	'use strict';
	const { literal, quote } = window.SheydaRegistration;
	const catalog = window.SheydaComponentCatalog;
	const picker = window.SheydaIconPicker;
	const awesomeCSS = 'assets/libs/fontawesome/css/all.min.css';
	const primary = ['name', 'value', 'classes', 'wrap_classes', 'conditions', 'disabled_conditions', 'readonly_conditions', 'custom_attrs'];
	const afterType = {
		ace_editor: ['language', 'theme'],
		button: ['type', 'style', 'icon', 'icon_position', 'url', 'loading', 'state'],
		button_set: ['options', 'multiple'],
		checkbox: ['options', 'orientation', 'columns', 'multiple'],
		color: ['alpha', 'theme', 'theme_mode', 'format', 'format_toggle'],
		date_range: ['format', 'range_separator', 'time_picker', 'min_date', 'max_date', 'start_placeholder', 'end_placeholder', 'settings'],
		datetime_picker: ['format', 'time_picker', 'min_date', 'max_date', 'placeholder', 'settings'],
		file_selector: ['library', 'multiple', 'max_size', 'max_file_upload', 'preview', 'dropzone', 'dropzone_options'],
		icon_picker: ['file_url', 'enqueue_frontend', 'library', 'select_button_text', 'change_button_text', 'remove_button_text', 'popup_title'],
		image: ['url', 'alt', 'size'],
		image_select: ['items'],
		input: ['input_type', 'default', 'placeholder', 'unit_label', 'show_icon', 'hide_icon', 'min', 'max', 'step', 'arrows', 'icon', 'max_length', 'autocomplete'],
		multi_text: ['items', 'min', 'max', 'add_button_text', 'remove_button_text'],
		notice: ['type', 'text', 'icon', 'close', 'close_icon'],
		radio: ['options', 'orientation', 'columns'],
		repeater: ['fields', 'init_empty', 'min', 'max', 'title_field', 'add_button_text', 'remove_button_text'],
		select: ['options', 'multiple', 'select2', 'select2_options', 'data', 'data_args', 'ajax'],
		slider: ['min', 'max', 'step', 'resolution', 'range', 'show_input'],
		spinner: ['min', 'max', 'step', 'buttons', 'unit_type', 'input_options'],
		tab: ['tabs', 'default_tab', 'orientation'],
		text_editor: ['editor_settings'],
		textarea: ['placeholder', 'rows']
	};
	const autocompleteTokens = [
		'on', 'off', 'username', 'current-password', 'new-password', 'one-time-code',
		'name', 'honorific-prefix', 'given-name', 'additional-name', 'family-name', 'honorific-suffix', 'nickname',
		'email', 'url', 'tel', 'tel-country-code', 'tel-national', 'tel-area-code', 'tel-local',
		'tel-local-prefix', 'tel-local-suffix', 'tel-extension', 'impp', 'organization', 'organization-title',
		'street-address', 'address-line1', 'address-line2', 'address-line3', 'address-level4', 'address-level3',
		'address-level2', 'address-level1', 'country', 'country-name', 'postal-code',
		'cc-name', 'cc-given-name', 'cc-additional-name', 'cc-family-name', 'cc-number', 'cc-exp',
		'cc-exp-month', 'cc-exp-year', 'cc-csc', 'cc-type', 'transaction-currency', 'transaction-amount',
		'language', 'bday', 'bday-day', 'bday-month', 'bday-year', 'sex', 'photo'
	];
	function inputOptions(type) {
		type ||= catalog.input.defaults.input_type;
		const text = ['text', 'tel', 'email', 'url', 'search', 'password'];
		const number = ['number', 'numeric', 'price'];
		const temporal = ['date', 'time', 'datetime-local', 'month', 'week'];
		const numeric = number.includes(type);
		const bounds = numeric || type === 'range';
		return {
			unit_label: type === 'price',
			show_icon: type === 'password',
			hide_icon: type === 'password',
			// The registered min/max schema only accepts numbers, not date strings.
			min: bounds, max: bounds, step: bounds || temporal.includes(type),
			arrows: numeric,
			icon: type !== 'hidden',
			placeholder: text.includes(type) || numeric,
			max_length: text.includes(type),
			autocomplete: !['hidden', 'range', 'color'].includes(type)
		};
	}
	// Display-only components use the shared wrapper but have no input or stored value.
	const wrapperKeys = ['id', 'label', 'subtitle', 'description', 'tooltip', 'tooltip_icon', 'tooltip_position',
		'wrap_classes', 'conditions', 'i18n', 'searchable'];
	function dependentField(type) {
		if (type === 'checkbox' || type === 'radio') return {key: 'columns', source: 'orientation', value: 'horizontal'};
		if (catalog[type].canonical === 'notice') return {key: 'close_icon', source: 'close', value: true};
	}
	function builderSchema(type) {
		const {canonical, schema} = catalog[type];
		if (!['divider', 'notice'].includes(canonical)) return schema;
		return Object.fromEntries(Object.entries(schema).filter(([key]) =>
			!Object.hasOwn(catalog.divider.schema, key) || wrapperKeys.includes(key)));
	}
	const reserved = new Set(['_page_parts', '__page_present', '__sheyda_panel_order', '__sheyda_panel_meta']);
	function identify(node, scope) {
		if (!/^[A-Za-z0-9_-]+$/.test(node.id) || reserved.has(node.id)) {
			throw Error(`${node.label || node.kind}: use a non-reserved ID containing letters, digits, underscores or hyphens.`);
		}
		if (['Panel', 'Meta Box'].includes(node.kind) && node.id.length > 150) throw Error('Shorten the ID so the plugin filename and storage key fit.');
		if (!node.label.trim() || Array.from(node.label).some(c => c.charCodeAt(0) < 32)) throw Error(`Enter a single-line label for ${node.id}.`);
		if (scope.has(node.id)) throw Error(`Duplicate ${node.kind} ID “${node.id}”. Choose a unique ID in this scope.`);
		scope.add(node.id);
	}
	function callbackName(raw, key) {
		const name = raw.trim();
		if (!/^\\?[a-zA-Z_]\w*(?:\\[a-zA-Z_]\w*)*(?:::[a-zA-Z_]\w*)?$/.test(name)) {
			throw Error(`Enter a PHP function or Class::method for ${key}.`);
		}
		return name;
	}
	function jsonObject(raw, label) {
		let value = raw;
		if (typeof raw === 'string') {
			try { value = JSON.parse(raw); } catch { throw Error(`Enter valid JSON for ${label}.`); }
		}
		if (!value || typeof value !== 'object' || Array.isArray(value)) throw Error(`${label} needs a JSON object.`);
		return value;
	}
	function fieldConfig(field, ids) {
		identify(field, ids);
		const args = {id: field.id, label: field.label};
		const type = field.type;
		const schema = catalog[type].schema;
		const dependency = dependentField(type);
		const visible = type === 'input' ? inputOptions(field.settings.input_type) : {};
		for (const [key, raw] of Object.entries(field.settings)) {
			if (visible[key] === false || (type === 'button' && key === 'default')) continue;
			if (key === dependency?.key && field.settings[dependency.source] !== dependency.value) continue;
			const rule = schema[key];
			const typed = key === 'default' || key === 'value';
			const expected = typed ? valueType(field) : rule;
			if (typed && type === 'tab' && expected === 'none') continue;
			let value = raw;
			if (['classes', 'selectors'].includes(rule) && typeof raw === 'string' && /^\s*\[\s*"/.test(raw)) {
				try { value = JSON.parse(raw); } catch { throw Error(`${field.label}: enter valid JSON for ${key}.`); }
				if (!window.SheydaRegistration.accepts(rule, value)) throw Error(`${field.label}: ${key} needs a list of strings.`);
			}
			if (key === 'default_tab' && typeof raw === 'string' && raw.trim().startsWith('[')) {
				try { value = JSON.parse(raw); } catch { throw Error(`${field.label}: enter a tab ID or JSON list of IDs.`); }
				if (!Array.isArray(value) || value.some(id => typeof id !== 'string')) throw Error(`${field.label}: enter a list of tab IDs.`);
			}
			if (rule === 'callable' && typeof raw === 'string') {
				if (!raw.trim()) continue;
				value = callbackName(raw, key);
			}
			if (type === 'select' && key === 'data') {
				if (field.customProvider) value = field.providerId?.trim();
				else if (!value) continue;
				if (!value || !/^[A-Za-z0-9_-]+$/.test(value)) throw Error(`${field.label}: enter a valid provider ID.`);
			}
			if (key === 'file_url' && typeof raw === 'string' && !raw.trim()) continue;
			if ((key === 'dropzone' || key === 'autocomplete') && raw === '') continue;
			if (rule === 'array' && typeof raw === 'string') {
				if (!raw.trim()) continue;
				try { value = JSON.parse(raw); } catch { throw Error(`${field.label}: enter valid JSON for ${key}.`); }
				if (!value || typeof value !== 'object') throw Error(`${field.label}: ${key} needs a JSON list or object.`);
				if (key === 'ajax' && (typeof value.action !== 'string' || !value.action.trim())) throw Error(`${field.label}: Ajax requires an action.`);
			}
			if (type === 'file_selector' && key === 'library' && !value.length) continue;
			if (type === 'image' && key === 'size') {
				value = {};
				for (const [dimension, size] of Object.entries(raw)) {
					if (size === '') continue;
					if (!Number.isSafeInteger(Number(size)) || Number(size) <= 0) throw Error(`${field.label}: enter a positive whole ${dimension}.`);
					value[dimension] = Number(size);
				}
				if (!Object.keys(value).length) continue;
			}
			if (key === 'min_date' || key === 'max_date') {
				const text = String(raw).trim();
				if (!text) continue;
				value = /^-?\d+$/.test(text) ? Number(text) : text;
				if (typeof value === 'number' ? !Number.isSafeInteger(value) : !/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/.test(text)) {
					throw Error(`${field.label}: enter a Gregorian date or Unix timestamp for ${key}.`);
				}
			}
			if (expected === 'number' || expected === 'integer') {
				value = Number(raw);
				if (String(raw).trim() === '' || !Number.isFinite(value) || (expected === 'integer' && !Number.isSafeInteger(value))) throw Error(`${field.label}: enter a valid ${expected} for ${key}.`);
			}
			if (typed && expected === 'boolean') value = raw === true || raw === 'true';
			if (typed && ['array', 'object'].includes(expected)) {
				try { value = typeof raw === 'string' ? JSON.parse(raw) : raw; } catch { throw Error(`${field.label}: enter valid JSON for the ${key}.`); }
				if (!value || typeof value !== 'object') throw Error(`${field.label}: the ${key} needs a list or object.`);
			}
			if (key === 'name' && (!/^[A-Za-z0-9_-]+(?:\[[A-Za-z0-9_-]+\])*$/.test(value) || reserved.has(value.split('[')[0]) || value.split('[')[0] === 'sheyda_panel_submission')) throw Error(`${field.label}: enter a relative HTML name.`);
			args[key] = value;
		}
		for (const key of ['step', 'columns', 'rows']) if (args[key] <= 0) throw Error(`${field.label}: ${key} must be positive.`);
		if (args.min > args.max) throw Error(`${field.label}: minimum exceeds maximum.`);
		for (const key of ['min', 'max', 'max_size', 'max_file_upload']) if (args[key] < 0 && (key.startsWith('max_') || ['repeater', 'multi_text'].includes(type))) throw Error(`${field.label}: ${key} cannot be negative.`);
		const entries = [...field.choices];
		if (type === 'icon_picker') {
			// The runtime accepts only keys present in the configured library.
			for (const value of [args.default, args.value]) {
				const icon = picker.lookup(value);
				if (icon && !entries.some(choice => choice.value === value)) entries.push({value, label: icon.label});
			}
		}
		if (entries.length && !(type === 'select' && args.data)) {
			const values = new Set();
			const choices = entries.map(choice => {
				if (!choice.value.trim() || !choice.label.trim() || values.has(choice.value)) throw Error(`${field.label}: give each choice a unique value and a caption.`);
				values.add(choice.value);
				const {extra, ...base} = choice;
				if (!extra?.trim()) return base;
				const options = jsonObject(extra, 'Choice settings');
				if (base.icon && Object.hasOwn(options, 'icon')) throw Error('Set the choice icon in the field or JSON only once.');
				if (['value', 'label', 'url', 'options'].some(key => Object.hasOwn(options, key))) throw Error('Use the choice fields for values, labels and URLs.');
				return {...base, ...options};
			});
			if (type === 'icon_picker') {
				const groups = choices.map(c => picker.lookup(c.value)?.group);
				args.file_url ??= groups.includes('fontawesome') ? awesomeCSS : groups.includes('sheyda') ? 'assets/css/iconly.min.css' : 'dashicons';
				args.library = [{label: field.label, icons: Object.fromEntries(choices.map(c => [c.value, c.label]))}];
			} else {
				args[type === 'image_select' ? 'items' : 'options'] = choices;
			}
		}
		if (field.buttons?.length) args.buttons = field.buttons.map(button => fieldConfig(button, ids).args);
		const children = nodes => nodes.map(node => {
			const child = fieldConfig(node, ids);
			const {type: subtype, ...common} = child.args;
			return subtype === undefined ? {type: child.type, ...common} : {type: child.type, ...common, args: {type: subtype}};
		});
		if (type === 'repeater') {
			for (const key of ['default', 'value']) {
				if (args[key] && Object.values(args[key]).some(row => !row || typeof row !== 'object')) {
					throw Error(`${field.label}: each ${key} Repeater row must contain field values.`);
				}
			}
			args.fields = children(field.children);
		}
		if (type === 'tab') {
			const tabIds = new Set();
			args.tabs = Object.fromEntries(field.children.map(tab => {
				identify(tab, tabIds);
				return [tab.id, {label: tab.label, ...tab.settings, fields: children(tab.children)}];
			}));
		}
		return {type, args};
	}
	function valueType(field) {
		if (field.type === 'tab' && field.children?.some(tab => tab.children.some(child => valueType(child) !== 'none'))) return 'array';
		if (field.type === 'input' && ['price', 'numeric', 'number'].includes(field.settings.input_type)) return 'number';
		if (['checkbox', 'select', 'button_set'].includes(field.type)) return (field.settings.multiple ?? catalog[field.type].defaults.multiple) ? 'array' : 'string';
		if (field.type === 'file_selector') return field.settings.multiple ? 'array' : 'integer';
		if (field.type === 'slider' && field.settings.range) return 'array';
		if (field.type === 'spinner') return Number.isInteger(Number(field.settings.step ?? 1)) ? 'integer' : 'number';
		return catalog[field.type].value;
	}
	function pluginHeader(kind, id) {
		return `<?php
/**
 * Plugin Name: Sheyda ${kind} (${id})
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: sheyda-panel
 */

use Sheyda\\Panel\\Core\\Application;

defined( 'ABSPATH' ) || exit;

`;
	}
	function panelArguments(root) {
		const settings = root.settings || {};
		const args = {
			name: root.id,
			menu_title: settings.menu_title || root.label,
			page_title: settings.page_title || root.label,
			options_name: settings.options_name || 'sheyda_panel_' + root.id,
		};
		for (const key of ['menu_parent', 'menu_slug', 'menu_icon', 'logo', 'menu_capability', 'version', 'css_path', 'css_filename', 'default_page']) {
			if (settings[key] !== undefined && settings[key] !== '') args[key] = settings[key];
		}
		if (args.menu_icon) args.menu_icon = picker.menuValue(args.menu_icon);
		if (settings.menu_position !== undefined && settings.menu_position !== '') {
			const position = Number(settings.menu_position);
			if (!Number.isFinite(position)) throw Error('Enter a finite number for Panel menu_position.');
			args.menu_position = position;
		}
		if (settings.schema_version !== undefined && settings.schema_version !== '') args.schema_version = Number(settings.schema_version);
		if (settings.admin_bar) args.admin_bar = true;
		if (settings.sidebar === false || settings.sidebar === 'false') args.sidebar = false;
		if (settings.sidebar === 'custom') args.sidebar = jsonObject(settings.sidebarSettings ?? '{"enabled":true}', 'Panel sidebar');
		if (settings.i18n !== undefined && String(settings.i18n).trim()) {
			const i18n = jsonObject(settings.i18n, 'Panel i18n overrides');
			if (Object.keys(i18n).length) args.i18n = i18n;
		}
		return window.SheydaRegistration.validatePanelArgs(args);
	}
	function branchArgs(node, args) {
		const settings = node.settings || {};
		for (const key of ['icon', 'classes', 'condition', 'label']) {
			if (settings[key]) args[key] = settings[key];
		}
		if (node.kind === 'Page Part') {
			if (!args.icon?.trim()) throw Error(`${node.label}: enter a Page Part icon.`);
			args.subtitle = settings.subtitle || '';
			args.toggle = settings.toggle?.trim() ? jsonObject(settings.toggle, 'Page Part toggle') : true;
			args.default_enabled = settings.default_enabled ?? true;
		}
		return args;
	}
	function customRenderer(page) {
		const render = field => `$panel->render_component( $page->get_component_definition( ${quote(field.id)} ) )`;
		const content = page.children.map(field => `            $html .= ${render(field)};`);
		return new window.SheydaRegistration.PhpExpression(`static function ( $panel, $page, $context ): string {
            // Supply current field values here.
            $html = '';
${content.join('\n')}
            return $html;
        }`);
	}
	// WordPress admin provides Dashicons. Panels also load Iconly, while a
	// generated Meta Box must request its own styles when the box renders.
	function usesIcons(args, group) {
		return Object.entries(args).some(([key, value]) => value && typeof value === 'object' ? usesIcons(value, group) :
			picker.isField(key) && picker.lookup(value)?.group === group);
	}
	function iconAssets(args, indent, metaBox = false) {
		const assets = [];
		if (usesIcons(args, 'fontawesome')) assets.push(`'sheyda-panel-fontawesome', '${awesomeCSS}', 'style', '6.7.2'`);
		if (metaBox && usesIcons(args, 'sheyda')) assets.push("'sheyda-panel-icons', 'assets/css/iconly.min.css', 'style', SHEYDA_PANEL_VERSION");
		if (!assets.length) return '';
		return `\n${indent}\\Sheyda\\Panel\\Core\\Application::instance()->assets()->collect( array(\n` +
			assets.map(asset => `${indent}    \\Sheyda\\Panel\\Panel\\Assets\\Libraries::asset( ${asset} ),\n`).join('') + `${indent}) );`;
	}
	function panelIconStyle(args, indent = '') {
		const styles = iconAssets(args, indent + '    ');
		return styles ? `\n${indent}add_action( 'sheyda/panel/' . $panel->get_name() . '/before_render', static function () {${styles}\n${indent}} );` : '';
	}
	function panelSource(root) {
		identify(root, new Set());
		if (!root.children.length) throw Error('Add a Section to the Panel.');
		const sections = new Set(), pages = new Set();
		const body = [];
		const registrations = [];
		function argumentsPHP(args) {
			registrations.push(args);
			return literal(args, '    ');
		}
		const panelArgs = panelArguments(root);
		if (panelArgs.logo?.trim()) panelArgs.logo = new window.SheydaRegistration.PhpExpression(panelArgs.logo);
		else delete panelArgs.logo;
		body.push(`    $title = esc_html( ${quote(root.label)} );
    $panel = new \\Sheyda\\Panel\\Panel\\Panel( ${literal(panelArgs, '    ')} );
    if ( is_wp_error( Application::instance()->panel_manager()->register( $panel ) ) ) {
        return;
    }`);
		for (const section of root.children) {
			identify(section, sections);
			if (!section.children.length) throw Error(`Add a Page to ${section.label}.`);
			body.push('', '    $section = $panel->add_section( ' + argumentsPHP(branchArgs(section, {id: section.id, label: section.label})) + ' );');
			for (const page of section.children) {
				identify(page, pages);
				const pageArgs = branchArgs(page, {id: page.id, title: page.label, type: page.type ?? 'automatic'});
				const childKind = pageArgs.type === 'custom' ? 'Component' : 'Page Part';
				if (page.children.some(item => item.kind !== childKind)) throw Error(`${page.label}: only ${childKind}s can be added directly to this page.`);
				if (pageArgs.type === 'custom') {
					for (const key of ['render_callback', 'save_callback']) {
						if (page.settings?.[key]?.trim()) pageArgs[key] = callbackName(page.settings[key], key);
					}
					pageArgs.render_callback ??= customRenderer(page);
				}
				body.push('    $page = $section->add_page( ' + argumentsPHP(pageArgs) + ' );');
				const ids = new Set(), parts = new Set();
				function register(field, owner) {
					const {type, args} = fieldConfig(field, ids);
					body.push(`    ${owner}->add_component( ` + quote(type) + ', ' + argumentsPHP(args) + ' );');
				}
				for (const item of page.children) {
					if (item.kind !== 'Page Part') register(item, '$page');
					else {
						identify(item, parts);
						const args = branchArgs(item, {id: item.id, title: item.label});
						body.push('    $part = $page->add_part( ' + argumentsPHP(args) + ' );');
						for (const field of item.children) register(field, '$part');
					}
				}
			}
		}
		if (root.settings?.default_page && !pages.has(root.settings.default_page)) throw Error('Choose a default Page ID that exists in this Panel.');
		return pluginHeader('Panel', root.id) + `add_action( 'init', static function () {
    if ( ! defined( 'SHEYDA_PANEL_FILE' ) ) {
        return;
    }
${body.join('\n')}${panelIconStyle(registrations, '    ')}
} );
`;
	}
	function metaSource(root) {
		identify(root, new Set());
		if (!/^[a-z0-9_-]{1,20}$/.test(root.postType)) throw Error('Enter a registered post type key (up to 20 lowercase letters, digits, hyphens or underscores).');
		if (!root.children.length) throw Error('Add a Component to the Meta Box.');
		const ids = new Set();
		const group = 'sheyda_box_' + root.id;
		const registrations = [];
		const fields = root.children.map(field => {
			const {type, args} = fieldConfig(field, ids);
			registrations.push(args);
			args.name = group + '[' + field.id + ']';
			if (type === 'select') args.select2 = false;
			return '        $form->fields()->register( ' + quote(type) + ', ' + literal(args, '        ') + ' );';
		});
		return pluginHeader('Meta Box', root.id) + `$box = new class {
    private const GROUP = ${quote(group)};
    private const META = ${quote('_' + group)};
    private const NONCE = ${quote(group + '_nonce')};

    private function form( $post_id ) {
        $form = Application::instance()->form( self::GROUP . '-' . $post_id );
${fields.join('\n')}
        return $form;
    }

    private function values( $post_id ): array {
        $stored = get_post_meta( $post_id, self::META, true );
        return is_array( $stored ) ? $stored : array();
    }

    public function register(): void {
        add_meta_box( self::GROUP, esc_html( ${quote(root.label)} ), array( $this, 'render' ), ${quote(root.postType)} );
    }

    private function error_key( $post_id ): string {
        return 'sheyda_box_error_' . md5( self::GROUP . ':' . $post_id . ':' . get_current_user_id() );
    }

    public function render( $post ): void {${iconAssets(registrations, '        ', true)}
        $key = $this->error_key( $post->ID );
        if ( get_transient( $key ) ) {
            delete_transient( $key );
            echo '<p role="alert">' . esc_html__( 'Check the fields in this box and save again. Your previous values were kept.', 'sheyda-panel' ) . '</p>';
        }
        echo $this->form( $post->ID )->render( $this->values( $post->ID ) );
        wp_nonce_field( self::GROUP . '-' . $post->ID, self::NONCE, false );
    }

    public function save( $post_id ): void {
        $nonce = $_POST[ self::NONCE ] ?? null;
        if ( ! is_string( $nonce ) || ! current_user_can( 'edit_post', $post_id ) ||
            ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ||
            wp_is_post_autosave( $post_id ) || ! wp_verify_nonce( wp_unslash( $nonce ), self::GROUP . '-' . $post_id ) ) {
            return;
        }
        $raw = $_POST[ self::GROUP ] ?? array();
        if ( ! is_array( $raw ) ) {
            return;
        }
        $input = $raw ? array( self::GROUP => wp_unslash( $raw ) ) : array();
        $previous = $this->values( $post_id );
        $result = $this->form( $post_id )->process( $input, $previous );
        $key = $this->error_key( $post_id );
        if ( is_wp_error( $result ) ) {
            set_transient( $key, true, 5 * MINUTE_IN_SECONDS );
            return;
        }
        delete_transient( $key );
        if ( $result !== $previous ) {
            update_post_meta( $post_id, self::META, wp_slash( $result ) );
        }
    }
};
add_action( 'init', static function () use ( $box ) {
    if ( defined( 'SHEYDA_PANEL_FILE' ) ) {
        add_action( ${quote('add_meta_boxes_' + root.postType)}, array( $box, 'register' ) );
        add_action( ${quote('save_post_' + root.postType)}, array( $box, 'save' ) );
    }
} );
`;
	}
	function build(mode, root) {
		if (mode === 'standalone') {
			const config = fieldConfig(root, new Set());
			const php = '// Inside your settings page render callback, after WordPress init.\n$component = ' + literal(config) + ';\n\necho \\Sheyda\\Panel\\Core\\Application::instance()->component_engine()->render(\n    $component[\'type\'],\n    $component[\'args\']\n);\n';
			return {php, json: JSON.stringify(config, null, 2) + '\n', file: root.id};
		}
		return {php: mode === 'panel' ? panelSource(root) : metaSource(root), file: `sheyda-${mode}-${root.id.toLowerCase()}`};
	}
	// A plugin needs one UTF-8 PHP file. Store that entry uncompressed in a standard ZIP.
	function pluginZip(slug, php) {
		const encoder = new TextEncoder(), path = encoder.encode(`${slug}/${slug}.php`), content = encoder.encode(php);
		let crc = 0xffffffff;
		for (const byte of content) {
			crc ^= byte;
			for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
		}
		crc = (crc ^ 0xffffffff) >>> 0;
		function record(length, sig, shorts, longs) {
			const view = new DataView(new ArrayBuffer(length));
			view.setUint32(0, sig, true);
			for (const [offset, value] of shorts) view.setUint16(offset, value, true);
			for (const [offset, value] of longs) view.setUint32(offset, value, true);
			return view.buffer;
		}
		const size = content.length, localSize = 30 + path.length + size, centralSize = 46 + path.length;
		const local = record(30, 0x04034b50, [[4, 20], [12, 33], [26, path.length]], [[14, crc], [18, size], [22, size]]);
		const central = record(46, 0x02014b50, [[4, 20], [6, 20], [14, 33], [28, path.length]], [[16, crc], [20, size], [24, size]]);
		const end = record(22, 0x06054b50, [[8, 1], [10, 1]], [[12, centralSize], [16, localSize]]);
		return new Blob([local, path, content, central, path, end], {type: 'application/zip'});
	}
	return {build, pluginZip, valueType, fieldConfig, builderSchema, dependentField, afterType, primary, autocompleteTokens, inputOptions, panelIconStyle};
})();
