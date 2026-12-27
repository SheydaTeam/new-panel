/* Native and local widget adapters. One instance per Component wrapper. */
(function ($) {
	'use strict';
	const own = (el, selector) =>
		[...el.querySelectorAll(selector)].filter((n) => n.closest('[data-sheyda-component]') === el);
	const machine = (stamp, time) => {
		const d = new Date(stamp),
			pad = (n) => String(n).padStart(2, '0');
		return (
			d.getFullYear() +
			'-' +
			pad(d.getMonth() + 1) +
			'-' +
			pad(d.getDate()) +
			(time ? ' ' + [d.getHours(), d.getMinutes(), d.getSeconds()].map(pad).join(':') : '')
		);
	};
	function editorBinding(el, id, textarea) {
		let locked = false,
			active;
		function changed() {
			$(el).trigger('change');
		}
		function applyLock() {
			if (active?.initialized && active.getBody() && active.getBody().isContentEditable === locked)
				active.setMode(locked ? 'readonly' : 'design');
		}
		function attach(editor) {
			if (editor?.id !== id || editor === active) return;
			active = editor;
			editor.on('change input keyup', changed);
			editor.on('init', applyLock);
			applyLock();
		}
		const added = (e) => attach(e.editor);
		window.tinymce?.on('AddEditor', added);
		attach(window.tinymce?.get(id));
		return {
			instance: active || window.QTags?.getInstance(id) || textarea,
			lock: (flag) => {
				locked = flag;
				applyLock();
			},
			destroy: () => {
				window.tinymce?.off('AddEditor', added);
				active?.off('change input keyup', changed);
				window.wp?.editor?.remove(id);
			},
		};
	}
	function initialize(el, meta) {
		const a = meta.args,
			input = own(el, '[data-sheyda-input]')[0];
		// A custom Select can register its own type while inheriting the Panel control.
		const widget = input?.matches('select.sheyda-select') ? 'select' : meta.type;
		switch (widget) {
			case 'select': {
				if (!a.select2 || !$.fn.select2) return;
				const options = { ...a.select2_options };
				delete options.ajax;
				if (a.ajax)
					options.ajax = {
						url: window.ajaxurl,
						data: (params) => ({ ...a.ajax, term: params.term || '', page: params.page || 1 }),
					};
				$(input).select2(options);
				return { instance: $(input).data('select2'), destroy: () => $(input).select2('destroy') };
			}
			case 'color': {
				if (!window.Coloris) return;
				const selector = '#' + input.id;
				const options = {
					el: selector,
					theme: a.theme,
					themeMode: a.theme_mode,
					format: a.format,
					formatToggle: a.format_toggle,
					alpha: a.alpha !== false,
					swatches: a.swatches || [],
				};
				window.Coloris.setInstance(selector, options);
				input.setAttribute('data-coloris', '');
				window.Coloris.wrap(input);
				const picker = {
					library: window.Coloris,
					input,
					options,
					open: () => input.click(),
					close: () => window.Coloris.close(),
				};
				return { instance: picker, destroy: () => window.Coloris.removeInstance(selector) };
			}
			case 'datetime_picker':
			case 'date_range': {
				if (!$.fn.pDatepicker) return;
				const instances = own(el, '.shp_datepicker-input').map((visible) => {
					const alt = visible.nextElementSibling;
					const settings = {
						...a.settings,
						format: a.format,
						initialValue: false,
						autoClose: true,
						timePicker: { ...(a.settings?.timePicker || {}), enabled: !!a.time_picker },
						altField: '#' + alt.id,
						altFieldFormatter: (stamp) => machine(stamp, a.time_picker),
						onSelect: () => setTimeout(() => $(alt).trigger('change'), 0),
					};
					// Parse the same calendar fields locally that machine() writes back.
					for (const key of ['minDate', 'maxDate']) {
						if (visible.dataset[key]) settings[key] = Date.parse(visible.dataset[key]);
					}
					const picker = $(visible).pDatepicker(settings);
					if (alt.value) {
						const initial = alt.value;
						picker.setDate(
							new Date(initial.replace(' ', 'T') + (initial.length === 10 ? 'T00:00:00' : '')).getTime(),
						);
						alt.value = initial;
					}
					return picker;
				});
				return {
					instance: meta.type === 'date_range' ? instances : instances[0],
					destroy: () => instances.forEach((p) => p.destroy?.()),
				};
			}
			case 'ace_editor': {
				if (!window.ace) return;
				const editor = window.ace.edit(own(el, '.shp_ace_editor')[0]);
				editor.setValue(input.value, -1);
				editor.setOptions(a.settings || {});
				const token = /^[a-zA-Z0-9_-]+$/;
				if (token.test(a.language)) editor.session.setMode('ace/mode/' + a.language);
				if (token.test(a.theme)) editor.setTheme('ace/theme/' + a.theme);
				input.hidden = true;
				editor.session.on('change', () => {
					input.value = editor.getValue();
					$(input).trigger('change');
				});
				return {
					instance: editor,
					destroy: () => editor.destroy(),
					lock: (flag) => editor.setReadOnly(flag),
				};
			}
			case 'text_editor': {
				const holder = own(el, '[data-sheyda-editor]')[0];
				if (!holder) return editorBinding(el, meta.dom, document.getElementById(meta.dom));
				if (!window.wp?.editor?.initialize) return;
				const config = JSON.parse(holder.dataset.settings);
				const textarea = holder.querySelector('textarea') || document.createElement('textarea');
				textarea.id = holder.dataset.sheydaEditor;
				textarea.name = holder.dataset.name;
				if (!textarea.parentNode) textarea.value = holder.dataset.initial;
				textarea.rows = config.textarea_rows || 10;
				textarea.className = 'wp-editor-area ' + (config.editor_class || '');
				if (config.tabindex !== undefined) textarea.tabIndex = config.tabindex;
				if (Number.isFinite(config.editor_height)) textarea.style.height = config.editor_height + 'px';
				textarea.dataset.sheydaInput = '';
				holder.append(textarea);
				const settings = {
					tinymce: config.tinymce ?? true,
					quicktags: config.quicktags ?? true,
					mediaButtons: config.media_buttons ?? true,
				};
				if (config.teeny && settings.tinymce === true)
					settings.tinymce = { toolbar1: 'bold,italic,bullist,numlist,link,unlink,undo,redo' };
				wp.editor.initialize(textarea.id, settings);
				return editorBinding(el, textarea.id, textarea);
			}
			case 'slider': {
				if (!$.fn.slider) return;
				const inputs = own(el, '[data-sheyda-input]'),
					slider = $(own(el, '.shp_slider')[0]);
				const resolution = [1, 0.1, 0.01, 0.001, 0.0001, 0.00001].includes(a.resolution)
					? a.resolution
					: 1;
				const settings = {
					min: a.min ?? 0,
					max: a.max ?? 100,
					step: a.step || resolution,
					range: a.range,
					slide: (_, ui) => {
						(ui.values || [ui.value]).forEach((v, i) => {
							inputs[i].value = v;
						});
						$(inputs[0]).trigger('change');
					},
				};
				if (a.range) settings.values = inputs.map((n) => Number(n.value));
				else settings.value = Number(input.value);
				slider.slider(settings);
				$(inputs).on('change.sheydaSlider', () =>
					a.range
						? slider.slider(
								'values',
								inputs.map((n) => Number(n.value)),
							)
						: slider.slider('value', Number(input.value)),
				);
				return {
					instance: slider.slider('instance'),
					destroy: () => {
						$(inputs).off('.sheydaSlider');
						slider.slider('destroy');
					},
					lock: (flag) => slider.slider('option', 'disabled', flag),
				};
			}
			case 'file_selector': {
				if (!window.wp?.media) return;
				const target = own(el, '[data-sheyda-media]')[0];
				const frame = wp.media({
					multiple: !!a.multiple,
					library: a.library ? { type: a.library } : {},
				});
				function select(files) {
					target.replaceChildren();
					files.forEach((file) => {
						const n = document.createElement('input');
						n.type = 'hidden';
						n.name = meta.name + (a.multiple ? '[]' : '');
						n.value = file.id;
						n.dataset.sheydaInput = '';
						target.append(n);
						if (a.preview) {
							const label = document.createElement('span');
							label.textContent = [file.filename, file.filesizeHumanReadable].filter(Boolean).join(' ');
							target.append(label);
							const img = document.createElement('img');
							img.alt = '';
							img.src = file.sizes?.thumbnail?.url || file.icon || '';
							if (img.getAttribute('src')) target.append(img);
						}
					});
					$(el).trigger('change');
				}
				frame.on('select', () => select(frame.state().get('selection').toJSON()));
				let zone;
				if (a.dropzone && window.Dropzone && window._wpPluploadSettings) {
					const params = window._wpPluploadSettings.defaults.multipart_params;
					zone = new window.Dropzone(target, {
						...a.dropzone_options,
						url: window._wpPluploadSettings.defaults.url,
						params,
						paramName: 'async-upload',
						clickable: false,
						maxFiles: a.max_file_upload || (a.multiple ? null : 1),
						maxFilesize: (a.max_size || wp.media.view.settings.maxUploadSize) / 1048576,
					});
					zone.on('success', (_, response) => {
						const result = typeof response === 'string' ? JSON.parse(response) : response;
						if (result.success && result.data?.id) {
							const prior = a.multiple
								? own(el, 'input[data-sheyda-input]').map((n) => ({ id: n.value }))
								: [];
							select([...prior, result.data]);
						}
					});
				}
				if (zone) $(el).data('sheydaPanelDropzone', zone);
				return {
					instance: frame,
					open: () => frame.open(),
					destroy: () => {
						zone?.destroy();
						$(el).removeData('sheydaPanelDropzone');
						frame.remove();
					},
				};
			}
		}
	}
	window.SheydaPanelWidgets = { initialize };
})(jQuery);
