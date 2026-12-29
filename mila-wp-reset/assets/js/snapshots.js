/**
 * Snapshots tab: create, list, restore, download, compare, delete and schedule.
 */

import { apiRequest } from './api.js';
import {
	confirmDialog,
	el,
	hideProgress,
	infoDialog,
	showProgress,
	t,
	toast,
} from './ui.js';

let snapshotsConfig = null;
let snapshots = new Map();
let snapshotsLoaded = false;
let snapshotsLoading = false;

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * Escape a value for use in a CSS selector attribute.
 *
 * @param {string} value Attribute value.
 * @return {string} Escaped value.
 */
function cssEscape(value) {
	if (window.CSS && typeof window.CSS.escape === 'function') {
		return window.CSS.escape(value);
	}
	return String(value).replace(/["\\]/g, '\\$&');
}

/**
 * Build a URL-friendly file name fragment.
 *
 * @param {string} text Raw text.
 * @return {string} Slug.
 */
function slugify(text) {
	const slug = String(text || '')
		.toLowerCase()
		.normalize('NFKD')
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '');
	return slug || 'snapshot';
}

/**
 * Format a number for display.
 *
 * @param {number} value Number.
 * @return {string} Formatted number.
 */
function formatNumber(value) {
	return Number(value || 0).toLocaleString();
}

/**
 * Render a snapshot row from the template.
 *
 * @param {Object} snapshot Snapshot data.
 * @return {DocumentFragment} Row fragment.
 */
function renderSnapshot(snapshot) {
	const template = document.getElementById('mwr-tpl-snapshot');
	if (!template) {
		return null;
	}

	const fragment = template.content.cloneNode(true);
	const article = fragment.querySelector('.mwr-item');
	article.dataset.id = snapshot.id;
	article.querySelector('.mwr-item__name').textContent = snapshot.name;
	article.querySelector('.mwr-item__created').textContent = snapshot.created_ago;
	article.querySelector('.mwr-item__size').textContent = snapshot.size_human;
	article.querySelector('.mwr-item__source').textContent =
		'auto' === snapshot.source ? t('snapshot_source_auto') : t('snapshot_source_manual');
	article.querySelector('.mwr-item-select').value = snapshot.id;
	article.querySelector('.mwr-item__id').textContent = snapshot.id;
	article.querySelector('.mwr-item__wp').textContent = snapshot.wp_version || '-';
	article.querySelector('.mwr-item__rows').textContent = formatNumber(snapshot.total_rows);

	const tableList = article.querySelector('.mwr-tables-list');
	(Array.isArray(snapshot.tables) ? snapshot.tables : []).forEach((table) => {
		const item = el('li', 'mwr-tables-list__item');
		item.appendChild(el('code', '', table.name));
		item.appendChild(
			el('span', 'mwr-tables-list__rows', `${formatNumber(table.rows)} ${t('snapshot_table_rows')}`),
		);
		tableList.appendChild(item);
	});

	return fragment;
}

/**
 * Load the snapshot list.
 */
async function loadSnapshots() {
	const list = $('#mwr-snapshots-list');
	const loading = $('#mwr-snapshots-loading');
	const empty = $('#mwr-snapshots-empty');
	const notice = $('#mwr-snapshot-size-notice');
	if (!list || snapshotsLoading) {
		return;
	}

	snapshotsLoading = true;
	if (loading) {
		loading.hidden = false;
	}
	if (empty) {
		empty.hidden = true;
	}
	$$('.mwr-item', list).forEach((item) => item.remove());

	try {
		const data = await apiRequest('/snapshots');
		const entries = Array.isArray(data.snapshots) ? data.snapshots : [];
		snapshotsLoaded = true;
		snapshots = new Map(entries.map((entry) => [entry.id, entry]));

		entries.forEach((snapshot) => {
			const fragment = renderSnapshot(snapshot);
			if (fragment) {
				list.appendChild(fragment);
			}
		});

		if (empty) {
			empty.hidden = entries.length > 0;
		}
		if (notice) {
			notice.hidden = !entries.some((snapshot) => Number(snapshot.table_count) > 10);
		}

		const stat = $('#mwr-stat-snapshots');
		if (stat) {
			stat.textContent = String(entries.length);
		}
	} catch (error) {
		toast(error.message || t('unknown_error'), 'error');
	} finally {
		snapshotsLoading = false;
		if (loading) {
			loading.hidden = true;
		}
	}
}

/**
 * Create a new snapshot from the form.
 *
 * @param {Event} event Submit event.
 */
async function handleCreate(event) {
	event.preventDefault();
	const input = $('#mwr-snapshot-name');
	const name = input ? input.value.trim() : '';

	if (!name) {
		toast(t('snapshot_name_required'), 'error');
		if (input) {
			input.focus();
		}
		return;
	}

	showProgress(t('processing'));

	try {
		await apiRequest('/snapshots', { method: 'POST', body: { name } });
		hideProgress();
		toast(t('snapshot_created'), 'success');
		if (input) {
			input.value = '';
		}
		loadSnapshots();
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Download a snapshot SQL export.
 *
 * @param {Object} snapshot Snapshot entry.
 */
async function downloadSnapshot(snapshot) {
	showProgress(t('snapshot_downloading'));

	try {
		const endpoint = new URL(snapshotsConfig.downloadUrl, window.location.origin);
		endpoint.searchParams.set('action', 'mwr_download_snapshot');
		endpoint.searchParams.set('id', snapshot.id);
		endpoint.searchParams.set('_wpnonce', snapshotsConfig.downloadNonce);

		let response;
		try {
			response = await fetch(endpoint.toString(), { credentials: 'same-origin' });
		} catch (error) {
			throw new Error(t('network_error', 'Network request failed. Check your connection and try again.'));
		}

		if (!response.ok) {
			let message = t('request_failed', 'Request failed (%s).').replace('%s', String(response.status));
			try {
				const text = await response.text();
				if (text) {
					message = text.replace(/<[^>]+>/g, ' ').trim() || message;
				}
			} catch (error) {
				// Keep the default message.
			}
			throw new Error(message);
		}

		const blob = await response.blob();
		const objectUrl = URL.createObjectURL(blob);
		const anchor = document.createElement('a');
		anchor.href = objectUrl;
		anchor.download = `${slugify(snapshot.name)}-${snapshot.id}.sql`;
		document.body.appendChild(anchor);
		anchor.click();
		anchor.remove();
		URL.revokeObjectURL(objectUrl);
		hideProgress();
		toast(t('snapshot_downloaded'), 'success');
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Build the comparison dialog body.
 *
 * @param {Object} data Comparison payload.
 * @return {HTMLElement} DOM node.
 */
function buildComparison(data) {
	const wrap = el('div', 'mwr-compare');
	const currentOnly = Array.isArray(data.current_only) ? data.current_only : [];
	const snapshotOnly = Array.isArray(data.snapshot_only) ? data.snapshot_only : [];
	const identical = Array.isArray(data.identical) ? data.identical : [];
	const different = Array.isArray(data.different) ? data.different : [];

	const grid = el('div', 'mwr-compare__grid');

	const makeListCard = (title, items, emptyText, className) => {
		const card = el('section', `mwr-compare__card ${className}`);
		card.appendChild(el('h3', 'mwr-compare__heading', title));
		if (!items.length) {
			card.appendChild(el('p', 'mwr-compare__empty', emptyText));
			return card;
		}
		const list = el('ul', 'mwr-compare__list');
		items.forEach((item) => {
			const row = el('li', 'mwr-compare__row');
			row.appendChild(el('code', '', item.table));
			row.appendChild(el('span', 'mwr-compare__rows', `${formatNumber(item.rows)} ${t('compare_rows_label')}`));
			list.appendChild(row);
		});
		card.appendChild(list);
		return card;
	};

	grid.append(
		makeListCard(t('compare_only_current'), currentOnly, t('compare_no_only_current'), 'mwr-compare__card--current'),
		makeListCard(t('compare_only_snapshot'), snapshotOnly, t('compare_no_only_snapshot'), 'mwr-compare__card--snapshot'),
	);
	wrap.appendChild(grid);

	const identicalSection = el('section', 'mwr-compare__card mwr-compare__card--identical');
	identicalSection.appendChild(el('h3', 'mwr-compare__heading', `${t('compare_identical')} (${identical.length})`));
	if (!identical.length) {
		identicalSection.appendChild(el('p', 'mwr-compare__empty', t('compare_no_identical')));
	} else {
		const chips = el('div', 'mwr-compare__chips');
		identical.forEach((item) => {
			const chip = el('span', 'mwr-chip mwr-chip--success');
			chip.appendChild(el('code', '', item.table));
			chips.appendChild(chip);
		});
		identicalSection.appendChild(chips);
	}
	wrap.appendChild(identicalSection);

	const diffSection = el('section', 'mwr-compare__section');
	diffSection.appendChild(el('h3', 'mwr-compare__heading', `${t('compare_differences')} (${different.length})`));

	if (!different.length) {
		diffSection.appendChild(el('p', 'mwr-compare__empty', t('compare_no_differences')));
	}

	different.forEach((item) => {
		const card = el('article', 'mwr-compare__diff');
		const header = el('div', 'mwr-compare__diff-head');
		header.appendChild(el('code', 'mwr-compare__table', item.table));
		const badges = el('div', 'mwr-compare__badges');
		badges.appendChild(
			el(
				'span',
				`mwr-badge ${item.schema_changed ? 'mwr-badge--warning' : 'mwr-badge--muted'}`,
				item.schema_changed ? t('compare_schema_changed') : t('compare_schema_same'),
			),
		);
		badges.appendChild(
			el(
				'span',
				`mwr-badge ${item.data_changed ? 'mwr-badge--warning' : 'mwr-badge--muted'}`,
				item.data_changed ? t('compare_data_changed') : t('compare_data_same'),
			),
		);
		header.appendChild(badges);
		card.appendChild(header);

		const counts = el('div', 'mwr-compare__counts');
		counts.appendChild(el('span', '', `${t('compare_current_rows')}: ${formatNumber(item.current_rows)}`));
		counts.appendChild(el('span', '', `${t('compare_snapshot_rows')}: ${formatNumber(item.snapshot_rows)}`));
		card.appendChild(counts);

		const diffLines = (Array.isArray(item.schema_diff) ? item.schema_diff : []).filter((line) => line.type !== 'same');
		if (diffLines.length) {
			const legend = el('div', 'mwr-diff__legend');
			legend.appendChild(el('span', 'mwr-diff__legend-item mwr-diff__legend-item--removed', `− ${t('compare_legend_removed')}`));
			legend.appendChild(el('span', 'mwr-diff__legend-item mwr-diff__legend-item--added', `+ ${t('compare_legend_added')}`));
			card.appendChild(legend);

			const pre = el('pre', 'mwr-diff');
			diffLines.forEach((line) => {
				const prefix = 'added' === line.type ? '+ ' : '- ';
				pre.appendChild(el('span', `mwr-diff__line mwr-diff__line--${line.type}`, prefix + line.text));
			});
			card.appendChild(pre);
		}

		diffSection.appendChild(card);
	});

	wrap.appendChild(diffSection);

	if (!currentOnly.length && !snapshotOnly.length && !different.length) {
		wrap.prepend(el('p', 'mwr-callout mwr-callout--info', t('compare_empty')));
	}

	return wrap;
}

/**
 * Bind list actions for snapshots.
 */
function bindSnapshotListEvents() {
	const list = $('#mwr-snapshots-list');
	if (!list) {
		return;
	}

	list.addEventListener('click', async (event) => {
		const actionButton = event.target.closest('[data-action]');
		if (!actionButton) {
			return;
		}

		const article = actionButton.closest('.mwr-item');
		if (!article) {
			return;
		}

		const id = article.dataset.id;
		const snapshot = snapshots.get(id) || { id, name: id, wp_version: '' };
		const action = actionButton.dataset.action;

		if ('toggle' === action) {
			const body = $('.mwr-item__body', article);
			const isOpen = !body.hidden;
			body.hidden = isOpen;
			actionButton.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
			article.classList.toggle('is-open', !isOpen);
			return;
		}

		if ('delete' === action) {
			const confirmed = await confirmDialog({
				title: t('snapshot_delete_title'),
				message: t('snapshot_delete_confirm'),
				details: [snapshot.name],
				tone: 'danger',
				confirmLabel: t('delete'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('processing'));
			try {
				await apiRequest(`/snapshots/${encodeURIComponent(id)}`, { method: 'DELETE' });
				hideProgress();
				toast(t('snapshot_deleted'), 'success');
				loadSnapshots();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
			return;
		}

		if ('download' === action) {
			downloadSnapshot(snapshot);
			return;
		}

		if ('restore' === action) {
			const details = [];
			if (snapshot.wp_version && snapshotsConfig && snapshot.wp_version !== snapshotsConfig.wpVersion) {
				details.push(
					t('snapshot_version_warning')
						.replace('%1$s', snapshot.wp_version)
						.replace('%2$s', snapshotsConfig.wpVersion),
				);
			}
			const confirmed = await confirmDialog({
				title: t('snapshot_restore_title'),
				message: t('snapshot_restore_confirm'),
				details: [snapshot.name, ...details],
				tone: 'danger',
				confirmLabel: t('snapshot_restore_btn'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('snapshot_restoring'));
			try {
				await apiRequest(`/snapshots/${encodeURIComponent(id)}/restore`, { method: 'POST', body: {} });
				hideProgress();
				toast(t('snapshot_restore_running'), 'success');
				window.setTimeout(() => window.location.reload(), 900);
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
			return;
		}

		if ('compare' === action) {
			showProgress(t('snapshot_compare_loading'));
			try {
				const data = await apiRequest(`/snapshots/${encodeURIComponent(id)}/compare`, { method: 'POST', body: {} });
				hideProgress();
				infoDialog({
					title: `${t('snapshot_compare_title')}: ${snapshot.name}`,
					content: buildComparison(data.comparison || {}),
				});
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		}
	});

	const bulkButton = $('#mwr-snapshots-bulk-delete');
	if (bulkButton) {
		bulkButton.addEventListener('click', async () => {
			const ids = $$('.mwr-item-select:checked', list).map((checkbox) => checkbox.closest('.mwr-item').dataset.id);
			if (!ids.length) {
				toast(t('no_selection'), 'warning');
				return;
			}
			const confirmed = await confirmDialog({
				title: t('bulk_delete_title'),
				message: t('bulk_delete_confirm'),
				tone: 'danger',
				confirmLabel: t('delete'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('processing'));
			try {
				await apiRequest('/snapshots/bulk-delete', { method: 'POST', body: { ids } });
				hideProgress();
				toast(t('snapshot_deleted'), 'success');
				loadSnapshots();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		});
	}
}

/**
 * Return the checked value of a radio group.
 *
 * @param {string} name Radio group name.
 * @return {string} Checked value or empty string.
 */
function checkedRadio(name) {
	const input = document.querySelector(`input[name="${cssEscape(name)}"]:checked`);
	return input ? input.value : '';
}

/**
 * Toggle sub-settings that depend on the selected radio inside each schedule card.
 *
 * @param {HTMLElement} card Schedule card.
 */
function syncScheduleCard(card) {
	const checked = card.querySelector('input[type="radio"]:checked');
	const mode = checked ? checked.value : '';

	$$('[data-show-when]', card).forEach((node) => {
		node.hidden = node.dataset.showWhen !== mode;
	});
}

/**
 * Initialize the schedule form behavior and submission.
 */
function initScheduleForm() {
	const form = $('#mwr-schedule-form');
	if (!form) {
		return;
	}

	const toggle = $('#mwr-auto-enabled');
	const configBox = $('#mwr-auto-config');

	if (toggle && configBox) {
		toggle.addEventListener('change', () => {
			configBox.hidden = !toggle.checked;
		});
	}

	const cards = $$('.mwr-schedule-card', form);
	cards.forEach((card) => {
		syncScheduleCard(card);
		$$('input[type="radio"]', card).forEach((radio) => {
			radio.addEventListener('change', () => syncScheduleCard(card));
		});
	});

	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		const config = {
			enabled: Boolean(toggle && toggle.checked),
			hourly: {
				enabled: Boolean($('#mwr-hourly-enabled')?.checked),
				mode: checkedRadio('mwr-hourly-mode') || 'from_now',
				from: $('#mwr-hourly-from')?.value || '',
				to: $('#mwr-hourly-to')?.value || '',
			},
			daily: {
				enabled: Boolean($('#mwr-daily-enabled')?.checked),
				mode: checkedRadio('mwr-daily-mode') || 'from_now',
				time: $('#mwr-daily-time')?.value || '',
				exclude: $$('input[name="mwr-daily-exclude[]"]:checked').map((checkbox) => checkbox.value),
			},
			weekly: {
				enabled: Boolean($('#mwr-weekly-enabled')?.checked),
				mode: checkedRadio('mwr-weekly-mode') || 'from_now',
				day: $('#mwr-weekly-day')?.value || '',
			},
			monthly: {
				enabled: Boolean($('#mwr-monthly-enabled')?.checked),
				mode: checkedRadio('mwr-monthly-mode') || 'from_today',
			},
		};

		showProgress(t('processing'));

		try {
			await apiRequest('/automated-snapshots', { method: 'POST', body: { config } });
			hideProgress();
			toast(t('schedule_saved'), 'success');
		} catch (error) {
			hideProgress();
			toast(error.message || t('unknown_error'), 'error');
		}
	});
}

/**
 * Initialize the Snapshots tab.
 *
 * @param {Object} pluginConfig Plugin config.
 */
export function initSnapshots(pluginConfig) {
	snapshotsConfig = pluginConfig;

	const createForm = $('#mwr-snapshot-form');
	if (createForm) {
		createForm.addEventListener('submit', handleCreate);
	}

	bindSnapshotListEvents();
	initScheduleForm();

	window.addEventListener('mwr:tab-activated', (event) => {
		if ('snapshots' === event.detail?.tab && !snapshotsLoaded && !snapshotsLoading) {
			loadSnapshots();
		}
	});
}
