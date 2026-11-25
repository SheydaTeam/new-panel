(function (root) {
	'use strict';

	root.SheydaPanelNavigation = {
		activate: function (panel, pageId) {
			if (!panel) return;
			var pages = panel.querySelectorAll('.shp_page');
			Array.prototype.forEach.call(pages, function (page) {
				var active = page.getAttribute('data-page-id') === pageId;
				page.hidden = !active;
				page.setAttribute('aria-hidden', active ? 'false' : 'true');
			});
			var links = panel.querySelectorAll('[data-page-id]');
			Array.prototype.forEach.call(links, function (link) {
				if (link.classList.contains('shp_menu-item-sub-item')) {
					link.classList.toggle('selected', link.getAttribute('data-page-id') === pageId);
				}
			});
		},
		initialize: function (rootElement) {
			var panels = (rootElement || document).querySelectorAll('.sheyda-panel');
			Array.prototype.forEach.call(panels, function (panel) {
				var links = panel.querySelectorAll('.shp_menu-item-sub-item');
				Array.prototype.forEach.call(links, function (link) {
					link.addEventListener('click', function () {
						root.SheydaPanelNavigation.activate(panel, link.getAttribute('data-page-id'));
					});
				});
				var first = panel.querySelector('.shp_menu-item-sub-item');
				if (first) root.SheydaPanelNavigation.activate(panel, first.getAttribute('data-page-id'));
			});
		}
	};

	if (typeof document !== 'undefined') {
		document.addEventListener('DOMContentLoaded', function () {
			root.SheydaPanelNavigation.initialize(document);
		});
	}
}(typeof self !== 'undefined' ? self : this));
