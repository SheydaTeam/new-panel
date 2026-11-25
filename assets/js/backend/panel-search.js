(function (root) {
	'use strict';

	root.SheydaPanelSearch = {
		indexPanel: function (panel) {
			var index = [];
			panel.querySelectorAll('[data-component-id]').forEach(function (component) {
				var label = component.querySelector('.shp_component-title');
				var subtitle = component.querySelector('.shp_component-subtitle');
				var description = component.querySelector('.shp_component-description');
				index.push({
					element: component,
					text: [label && label.textContent, subtitle && subtitle.textContent, description && description.textContent].join(' ')
				});
			});
			return index;
		},
		search: function (panel, query) {
			var normalized = (query || '').trim().toLowerCase();
			if (!normalized) return [];
			return root.SheydaPanelSearch.indexPanel(panel).filter(function (item) {
				return item.text.toLowerCase().indexOf(normalized) !== -1;
			});
		}
	};
}(typeof self !== 'undefined' ? self : this));
