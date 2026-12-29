/**
 * Collections tab: builder, saved lists, runs and bulk deletion.
 */

import { apiRequest } from './api.js';
import { confirmDialog, el, hideProgress, showProgress, t, toast } from './ui.js';

let collections = new Map();
let collectionsLoaded = false;
let collectionsLoading = false;

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * Render a collection row from the template.
 *
 * @param {Object} collection Collection data.
 * @return {DocumentFragment} Row fragment.
 */
function renderCollection(collection) {
	const template = document.getElementById('mwr-tpl-collection');
	if (!template) {
		return null;
	}

	const fragment = template.content.cloneNode(true);
	const article = fragment.querySelector('.mwr-item');
	article.dataset.id = collection.id;
	article.querySelector('.mwr-item__name').textContent = collection.name;
	article.querySelector('.mwr-item__created').textContent = collection.created_ago;
	article.querySelector('.mwr-item__schedule').textContent = collection.schedule_label;
	article.querySelector('.mwr-item-select').value = collection.id;

	const toolsList = article.querySelector('.mwr-item__tool-list');
	(Array.isArray(collection.tasks_names) ? collection.tasks_names : []).forEach((name) => {
		toolsList.appendChild(el('li', '', String(name)));
	});

	return fragment;
}

/**
 * Load saved collections.
 */
async function loadCollections() {
	const list = $('#mwr-collections-list');
	const loading = $('#mwr-collections-loading');
	const empty = $('#mwr-collections-empty');
	if (!list || collectionsLoading) {
		return;
	}

	collectionsLoading = true;
	if (loading) {
		loading.hidden = false;
	}
	if (empty) {
		empty.hidden = true;
	}
	$$('.mwr-item', list).forEach((item) => item.remove());

	try {
		const data = await apiRequest('/collections');
		const entries = Array.isArray(data.collections) ? data.collections : [];
		collectionsLoaded = true;
		collections = new Map(entries.map((entry) => [entry.id, entry]));

		entries.forEach((collection) => {
			const fragment = renderCollection(collection);
			if (fragment) {
				list.appendChild(fragment);
			}
		});

		if (empty) {
			empty.hidden = entries.length > 0;
		}

		const stat = $('#mwr-stat-collections');
		if (stat) {
			stat.textContent = String(entries.length);
		}
	} catch (error) {
		toast(error.message || t('unknown_error'), 'error');
	} finally {
		collectionsLoading = false;
		if (loading) {
			loading.hidden = true;
		}
	}
}

/**
 * Collect builder form values.
 *
 * @return {{name: string, tasks: string[], periodicity: string}} Builder payload.
 */
function collectBuilder() {
	const nameInput = $('#mwr-collection-name');
	const periodicityInput = document.querySelector('input[name="mwr-collection-periodicity"]:checked');

	return {
		name: nameInput ? nameInput.value.trim() : '',
		tasks: $$('.mwr-collection-task:checked').map((checkbox) => checkbox.value),
		periodicity: periodicityInput ? periodicityInput.value : 'on-demand',
	};
}

/**
 * Save the builder form, optionally running the new collection immediately.
 *
 * @param {boolean} runAfter Whether to run the collection after saving.
 */
async function saveCollection(runAfter) {
	const payload = collectBuilder();
	const nameInput = $('#mwr-collection-name');

	if (!payload.name) {
		toast(t('collection_name_required'), 'error');
		if (nameInput) {
			nameInput.focus();
		}
		return;
	}

	if (!payload.tasks.length) {
		toast(t('collection_tasks_required'), 'error');
		return;
	}

	showProgress(t('processing'));
	let created = null;

	try {
		const data = await apiRequest('/collections', { method: 'POST', body: payload });
		created = data.collection || null;

		let action = 'keep';
		if (runAfter && created && created.id) {
			showProgress(t('collection_running'));
			const runData = await apiRequest(`/collections/${encodeURIComponent(created.id)}/run`, {
				method: 'POST',
				body: {},
			});
			action = runData.action || 'keep';
		}

		hideProgress();
		toast(runAfter ? t('collection_done') : t('collection_saved'), 'success');

		const form = $('#mwr-collection-form');
		if (form) {
			form.reset();
		}

		if (runAfter && 'reload' === action) {
			window.setTimeout(() => window.location.reload(), 800);
			return;
		}

		await loadCollections();
		window.dispatchEvent(new CustomEvent('mwr:counts-refresh'));
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');

		if (created) {
			loadCollections();
			window.dispatchEvent(new CustomEvent('mwr:counts-refresh'));
		}
	}
}

/**
 * Bind list actions.
 */
function bindListEvents() {
	const list = $('#mwr-collections-list');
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
		const entry = collections.get(id);
		const name = entry ? entry.name : id;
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
				title: t('collection_delete_title'),
				message: t('collection_delete_confirm'),
				details: [name],
				tone: 'danger',
				confirmLabel: t('delete'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('processing'));
			try {
				await apiRequest(`/collections/${encodeURIComponent(id)}`, { method: 'DELETE' });
				hideProgress();
				toast(t('collection_deleted'), 'success');
				loadCollections();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
			return;
		}

		if ('run' === action) {
			const confirmed = await confirmDialog({
				title: t('collection_run_title'),
				message: t('collection_run_confirm'),
				details: [name],
				tone: 'danger',
				confirmLabel: t('run'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('collection_running'));
			try {
				const result = await apiRequest(`/collections/${encodeURIComponent(id)}/run`, {
					method: 'POST',
					body: {},
				});
				hideProgress();
				toast(t('collection_done'), 'success');

				if ('reload' === result.action) {
					window.setTimeout(() => window.location.reload(), 800);
					return;
				}

				await loadCollections();
				window.dispatchEvent(new CustomEvent('mwr:counts-refresh'));
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		}
	});

	const bulkButton = $('#mwr-collections-bulk-delete');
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
				await apiRequest('/collections/bulk-delete', { method: 'POST', body: { ids } });
				hideProgress();
				toast(t('collection_deleted'), 'success');
				loadCollections();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		});
	}
}

/**
 * Initialize the Collections tab.
 */
export function initCollections() {
	const form = $('#mwr-collection-form');

	if (form) {
		form.addEventListener('submit', (event) => {
			event.preventDefault();
			saveCollection(false);
		});
	}

	const saveRun = $('#mwr-collection-save-run');
	if (saveRun) {
		saveRun.addEventListener('click', () => saveCollection(true));
	}

	bindListEvents();

	window.addEventListener('mwr:tab-activated', (event) => {
		if ('collections' === event.detail?.tab && !collectionsLoaded && !collectionsLoading) {
			loadCollections();
		}
	});
}
