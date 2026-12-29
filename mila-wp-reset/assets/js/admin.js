/**
 * Mila WP Reset admin application entry point.
 */

import { configureApi, apiRequest } from './api.js';
import { configureUi, el, infoDialog, showProgress, hideProgress, t, toast } from './ui.js';
import { initNavigation } from './navigation.js';
import { initResets } from './resets.js';
import { initSnapshots } from './snapshots.js';
import { initTools } from './tools.js';
import { initCollections } from './collections.js';
import { initSettings } from './settings.js';

/**
 * Build the system information modal content.
 *
 * @param {Array} groups System info groups.
 * @return {HTMLElement} DOM node.
 */
function buildSystemInfo(groups) {
	const wrap = el('div', 'mwr-system-info');

	(Array.isArray(groups) ? groups : []).forEach((group) => {
		const section = el('section', 'mwr-system-group');
		section.appendChild(el('h3', 'mwr-system-group__title', group.title || ''));

		const table = el('table', 'mwr-system-table');
		const tbody = document.createElement('tbody');

		(Array.isArray(group.rows) ? group.rows : []).forEach((row) => {
			const tr = document.createElement('tr');
			const th = document.createElement('th');
			th.scope = 'row';
			th.textContent = row.label || '';
			const td = document.createElement('td');

			if (Array.isArray(row.value)) {
				if (row.value.length) {
					const list = el('ul', 'mwr-system-list');
					row.value.forEach((item) => list.appendChild(el('li', '', String(item))));
					td.appendChild(list);
				} else {
					td.textContent = '-';
				}
			} else {
				td.textContent = null === row.value || undefined === row.value ? '-' : String(row.value);
			}

			tr.append(th, td);
			tbody.appendChild(tr);
		});

		table.appendChild(tbody);
		section.appendChild(table);
		wrap.appendChild(section);
	});

	return wrap;
}

/**
 * Open the system information dialog.
 */
async function openSystemInfo() {
	showProgress(t('system_loading'));

	try {
		const data = await apiRequest('/system');
		hideProgress();
		infoDialog({
			title: t('system_title'),
			content: buildSystemInfo(data.groups),
		});
	} catch (error) {
		hideProgress();
		toast(error.message || t('system_error'), 'error');
	}
}

/**
 * Boot the admin application.
 */
function boot() {
	const configEl = document.getElementById('mwr-config');
	if (!configEl || !document.getElementById('mwr-app')) {
		return;
	}

	let config = {};
	try {
		config = JSON.parse(configEl.textContent || '{}');
	} catch (error) {
		return;
	}

	configureApi(config);
	configureUi(config);

	initResets();
	initSnapshots(config);
	initTools(config);
	initCollections();
	initSettings(config);

	initNavigation(config);

	const systemButton = document.getElementById('mwr-system-info-btn');
	if (systemButton) {
		systemButton.addEventListener('click', openSystemInfo);
	}

	// Ensure a closed progress dialog never traps keyboard focus.
	const progressDialog = document.getElementById('mwr-progress-dialog');
	if (progressDialog) {
		progressDialog.addEventListener('cancel', (event) => event.preventDefault());
	}
}

if ('loading' === document.readyState) {
	document.addEventListener('DOMContentLoaded', boot);
} else {
	boot();
}
