(function () {
	'use strict';

	function uuidv4() {
		if (window.crypto && window.crypto.randomUUID) return window.crypto.randomUUID();
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (character) {
			var random = Math.random() * 16 | 0;
			var value = character === 'x' ? random : (random & 0x3 | 0x8);
			return value.toString(16);
		});
	}

	window.SheydaPanelRepeater = {
		uuidv4: uuidv4,
		addRow: function (container, rowHtml) {
			var uuid = uuidv4();
			var row = document.createElement('div');
			row.className = 'shp_repeater-item';
			row.setAttribute('data-row-uuid', uuid);
			row.innerHTML = '<input type="hidden" name="' + container.dataset.name + '_ordered[]" value="' + uuid + '">';
			if (rowHtml) row.insertAdjacentHTML('beforeend', rowHtml);
			container.appendChild(row);
			return row;
		},
		duplicateRow: function (row) {
			if (!row || !row.parentNode) return null;
			var duplicate = row.cloneNode(true);
			duplicate.setAttribute('data-row-uuid', uuidv4());
			duplicate.querySelectorAll('[data-row-uuid]').forEach(function (nested) {
				nested.setAttribute('data-row-uuid', uuidv4());
			});
			row.parentNode.insertBefore(duplicate, row.nextSibling);
			return duplicate;
		},
		removeRow: function (row) {
			if (row && row.parentNode) row.parentNode.removeChild(row);
		},
		getOrderedUuids: function (container) {
			return Array.prototype.map.call(container.querySelectorAll(':scope > .shp_repeater-item'), function (row) {
				return row.getAttribute('data-row-uuid');
			}).filter(function (uuid) { return !!uuid; });
		}
	};
}());
