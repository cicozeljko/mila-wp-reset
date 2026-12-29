/**
 * Reset tab: Site, Full and Custom resets plus saved custom configurations.
 */

import { apiRequest } from './api.js';
import {
	confirmDialog,
	el,
	hideProgress,
	promptDialog,
	showProgress,
	t,
	toast,
} from './ui.js';

let customResets = new Map();
let resetsLoaded = false;
let resetsLoading = false;

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * Toggle dependent blocks for custom reset keep switches.
 */
function syncConfigBlocks() {
	$$('[data-config-toggle]').forEach((toggle) => {
		const block = document.getElementById(toggle.dataset.configToggle);
		if (!block) {
			return;
		}

		block.hidden = toggle.checked;

		$$('input, select, textarea', block).forEach((field) => {
			if (field.dataset.locked === '1') {
				field.disabled = true;
				return;
			}
			field.disabled = toggle.checked;
		});
	});
}

/**
 * Collect the current custom reset form values.
 *
 * @return {Object} Custom reset config.
 */
function collectCustomConfig() {
	return {
		keep_themes: Boolean($('#mwr-keep-themes')?.checked),
		themes: $$('.mwr-theme-radio:checked').map((radio) => ({
			stylesheet: radio.dataset.stylesheet,
			action: radio.dataset.action,
		})),
		keep_plugins: Boolean($('#mwr-keep-plugins')?.checked),
		plugins: $$('.mwr-plugin-radio:checked').map((radio) => ({
			filename: radio.dataset.filename,
			action: radio.dataset.action,
		})),
		keep_users: Boolean($('#mwr-keep-users')?.checked),
		users: $$('.mwr-user-keep:checked').map((checkbox) => ({
			userlogin: checkbox.value,
		})),
		keep_blog_info: Boolean($('#mwr-keep-blog-info')?.checked),
		blog_info: {
			name: $('#mwr-blog-name')?.value || '',
			description: $('#mwr-blog-description')?.value || '',
			url: $('#mwr-blog-url')?.value || '',
			admin_email: $('#mwr-blog-email')?.value || '',
		},
		keep_plugin_configuration: Boolean($('#mwr-keep-plugin-config')?.checked),
		plugin_config: {
			snapshots: Boolean($('#mwr-keep-data-snapshots')?.checked),
			custom_resets: Boolean($('#mwr-keep-data-custom-resets')?.checked),
			collections: Boolean($('#mwr-keep-data-collections')?.checked),
			visibility_settings: Boolean($('#mwr-keep-data-visibility')?.checked),
		},
	};
}

/**
 * Run a reset (site, full or custom).
 *
 * @param {HTMLFormElement} form Reset form.
 */
async function handleResetSubmit(form) {
	const type = form.dataset.type || 'default';
	const input = $(`#mwr-reset-confirm-${type}`);
	const typed = input ? input.value.trim().toLowerCase() : '';

	if ('reset' !== typed) {
		toast(t('type_reset_error'), 'error');
		if (input) {
			input.focus();
		}
		return;
	}

	const payload = 'custom' === type ? collectCustomConfig() : {};
	const messages = {
		default: t('reset_confirm_default'),
		full: t('reset_confirm_full'),
		custom: t('reset_confirm_custom'),
	};

	const confirmed = await confirmDialog({
		title: t('confirm_title'),
		message: messages[type] || messages.default,
		tone: 'danger',
		confirmLabel: t('reset_now'),
	});

	if (!confirmed) {
		return;
	}

	if (input) {
		input.value = '';
	}

	showProgress(t('reset_running'));

	try {
		await apiRequest('/reset/run', {
			method: 'POST',
			body: { type, payload },
		});
		hideProgress();
		toast(t('reset_done'), 'success');
		window.setTimeout(() => window.location.reload(), 900);
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Build a summary DOM list for a saved custom reset.
 *
 * @param {Object} config Saved configuration.
 * @return {HTMLElement} Summary list.
 */
function buildConfigSummary(config) {
	const list = el('ul', 'mwr-summary-list');
	const addItem = (label, lines = []) => {
		const item = el('li', 'mwr-summary-item');
		item.appendChild(el('strong', '', label));
		if (lines.length) {
			const sub = el('ul', 'mwr-summary-sublist');
			lines.forEach((line) => sub.appendChild(el('li', '', line)));
			item.appendChild(sub);
		}
		list.appendChild(item);
	};

	if (config.keep_themes) {
		addItem(t('summary_keep_themes'));
	} else if (Array.isArray(config.themes) && config.themes.length) {
		addItem(
			t('summary_themes'),
			config.themes.map((theme) => `${t(`action_${theme.action}`, theme.action)} - ${theme.stylesheet}`),
		);
	}

	if (config.keep_plugins) {
		addItem(t('summary_keep_plugins'));
	} else if (Array.isArray(config.plugins) && config.plugins.length) {
		addItem(
			t('summary_plugins'),
			config.plugins.map((plugin) => `${t(`action_${plugin.action}`, plugin.action)} - ${plugin.filename}`),
		);
	}

	if (config.keep_users) {
		addItem(t('summary_keep_users'));
	} else if (Array.isArray(config.users) && config.users.length) {
		addItem(
			t('summary_users'),
			config.users.map((login) => String(login)),
		);
	}

	if (config.keep_blog_info) {
		addItem(t('summary_keep_blog'));
	} else if (config.blog_info) {
		addItem(t('summary_blog'), [
			`${t('summary_blog_name')}: ${config.blog_info.name || ''}`,
			`${t('summary_blog_desc')}: ${config.blog_info.description || ''}`,
			`${t('summary_blog_url')}: ${config.blog_info.url || ''}`,
			`${t('summary_blog_email')}: ${config.blog_info.admin_email || ''}`,
		]);
	}

	if (config.keep_plugin_configuration) {
		addItem(t('summary_keep_plugin_data'));
	} else if (config.plugin_config) {
		const enabled = [];
		if (config.plugin_config.snapshots) {
			enabled.push(t('summary_snapshots'));
		}
		if (config.plugin_config.custom_resets) {
			enabled.push(t('summary_custom_resets'));
		}
		if (config.plugin_config.collections) {
			enabled.push(t('summary_collections'));
		}
		if (config.plugin_config.visibility_settings) {
			enabled.push(t('summary_visibility'));
		}
		if (enabled.length) {
			addItem(t('summary_plugin_data'), enabled);
		}
	}

	return list;
}

/**
 * Render a saved custom reset row.
 *
 * @param {Object} entry Reset entry from REST.
 * @return {HTMLElement} Row element.
 */
function renderCustomReset(entry) {
	const template = document.getElementById('mwr-tpl-custom-reset');
	if (!template) {
		return null;
	}

	const fragment = template.content.cloneNode(true);
	const article = fragment.querySelector('.mwr-item');
	article.dataset.id = entry.id;
	article.querySelector('.mwr-item__name').textContent = entry.name;
	article.querySelector('.mwr-item__created').textContent = entry.created_ago;
	article.querySelector('.mwr-item-select').value = entry.id;

	const body = article.querySelector('.mwr-item__body');
	body.appendChild(buildConfigSummary(entry.config || {}));

	return fragment;
}

/**
 * Load saved custom resets from the REST API.
 */
async function loadCustomResets() {
	const list = $('#mwr-custom-resets-list');
	const loading = $('#mwr-custom-resets-loading');
	const empty = $('#mwr-custom-resets-empty');
	if (!list || resetsLoading) {
		return;
	}

	resetsLoading = true;
	if (loading) {
		loading.hidden = false;
	}
	if (empty) {
		empty.hidden = true;
	}

	$$('.mwr-item', list).forEach((item) => item.remove());

	try {
		const data = await apiRequest('/custom-resets');
		const entries = Array.isArray(data.resets) ? data.resets : [];
		resetsLoaded = true;
		customResets = new Map(entries.map((entry) => [entry.id, entry]));

		entries.forEach((entry) => {
			const fragment = renderCustomReset(entry);
			if (fragment) {
				list.appendChild(fragment);
			}
		});

		if (empty) {
			empty.hidden = entries.length > 0;
		}

		const stat = $('#mwr-stat-custom');
		if (stat) {
			stat.textContent = String(entries.length);
		}
	} catch (error) {
		toast(error.message || t('unknown_error'), 'error');
	} finally {
		resetsLoading = false;
		if (loading) {
			loading.hidden = true;
		}
	}
}

/**
 * Save the current custom reset configuration under a name.
 */
async function saveCustomReset() {
	const name = await promptDialog({
		title: t('save_custom_title'),
		label: t('save_custom_label'),
		placeholder: t('save_custom_placeholder'),
		confirmLabel: t('save_custom_confirm'),
	});

	if (null === name) {
		return;
	}

	if (!name) {
		toast(t('name_required'), 'error');
		return;
	}

	showProgress(t('processing'));

	try {
		await apiRequest('/custom-resets', {
			method: 'POST',
			body: {
				name,
				config: collectCustomConfig(),
			},
		});
		hideProgress();
		toast(t('custom_saved'), 'success');
		loadCustomResets();
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Run, delete, toggle or bulk delete saved custom resets.
 */
function bindCustomResetEvents() {
	const list = $('#mwr-custom-resets-list');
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
		const entry = customResets.get(id);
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
				title: t('custom_delete_title'),
				message: t('custom_delete_confirm'),
				details: [name],
				tone: 'danger',
				confirmLabel: t('delete'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('processing'));
			try {
				await apiRequest(`/custom-resets/${encodeURIComponent(id)}`, { method: 'DELETE' });
				hideProgress();
				toast(t('custom_deleted'), 'success');
				loadCustomResets();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
			return;
		}

		if ('run' === action) {
			const confirmed = await confirmDialog({
				title: t('confirm_title'),
				message: t('reset_confirm_custom'),
				details: [name],
				tone: 'danger',
				confirmLabel: t('reset_now'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('custom_running'));
			try {
				await apiRequest(`/custom-resets/${encodeURIComponent(id)}/run`, { method: 'POST', body: {} });
				hideProgress();
				toast(t('reset_done'), 'success');
				window.setTimeout(() => window.location.reload(), 900);
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		}
	});

	const bulkButton = $('#mwr-custom-resets-bulk-delete');
	if (bulkButton) {
		bulkButton.addEventListener('click', async () => {
			const ids = $$('.mwr-item-select:checked', list).map((checkbox) => checkbox.closest('.mwr-item').dataset.id);
			if (!ids.length) {
				toast(t('no_selection'), 'warning');
				return;
			}
			const confirmed = await confirmDialog({
				title: t('custom_delete_title'),
				message: t('bulk_delete_confirm'),
				tone: 'danger',
				confirmLabel: t('delete'),
			});
			if (!confirmed) {
				return;
			}
			showProgress(t('processing'));
			try {
				await apiRequest('/custom-resets/bulk-delete', { method: 'POST', body: { ids } });
				hideProgress();
				toast(t('custom_deleted'), 'success');
				loadCustomResets();
			} catch (error) {
				hideProgress();
				toast(error.message || t('unknown_error'), 'error');
			}
		});
	}
}

/**
 * Initialize the Reset tab.
 *
 * @param {Object} pluginConfig Plugin config.
 */
export function initResets() {
	$$('[data-config-toggle]').forEach((toggle) => toggle.addEventListener('change', syncConfigBlocks));
	syncConfigBlocks();

	$$('.mwr-reset-form').forEach((form) => {
		form.addEventListener('submit', (event) => {
			event.preventDefault();
			handleResetSubmit(form);
		});
	});

	const saveButton = $('#mwr-save-custom-reset');
	if (saveButton) {
		saveButton.addEventListener('click', saveCustomReset);
	}

	bindCustomResetEvents();

	window.addEventListener('mwr:tab-activated', (event) => {
		if ('reset' === event.detail?.tab && !resetsLoaded && !resetsLoading) {
			loadCustomResets();
		}
	});
}
