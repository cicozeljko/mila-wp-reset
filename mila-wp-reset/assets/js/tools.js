/**
 * Tools tab: live counts and execution of partial-reset tools.
 */

import { apiRequest } from './api.js';
import { confirmDialog, hideProgress, showProgress, t, toast } from './ui.js';

let toolsConfig = null;
let currentKeepTheme = true;
let toolsLoaded = false;
let toolsLoading = false;
let toolsStale = false;

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * Return the checkbox controlling whether the active theme is kept.
 *
 * @return {HTMLInputElement|null} Checkbox element.
 */
function keepThemeCheckbox() {
	return $('#mwr-keep-active-theme');
}

/**
 * Apply counts to tool rows.
 *
 * @param {Object<string, number>} counts Map of task => count.
 */
function applyCounts(counts) {
	Object.entries(counts || {}).forEach(([task, count]) => {
		const row = $(`.mwr-tool[data-task="${task}"]`);
		if (!row) {
			return;
		}

		const spinner = $(`[data-count-spinner="${task}"]`, row);
		const countEl = $(`[data-count-for="${task}"]`, row);
		const button = $('.mwr-tool-run', row);
		const empty = $(`[data-empty-for="${task}"]`, row);

		if (spinner) {
			spinner.hidden = true;
		}

		if (countEl) {
			countEl.hidden = false;
			countEl.textContent = String(count);
		}

		const nothing = Number(count) === 0;
		if (button) {
			button.hidden = nothing;
		}
		if (empty) {
			empty.hidden = !nothing;
		}
	});

	$$('.mwr-tool__spinner').forEach((spinner) => {
		spinner.hidden = true;
	});
}

/**
 * Load counts for every countable tool.
 *
 * @param {boolean} keepTheme Whether the active theme is kept.
 */
async function loadCounts(keepTheme) {
	if (toolsLoading) {
		return;
	}

	toolsLoading = true;
	currentKeepTheme = Boolean(keepTheme);

	try {
		const data = await apiRequest('/tools/counts', {
			method: 'POST',
			body: { keep_active_theme: currentKeepTheme },
		});
		toolsLoaded = true;
		toolsStale = false;
		applyCounts(data.counts || {});
	} catch (error) {
		$$('.mwr-tool__spinner').forEach((spinner) => {
			spinner.hidden = true;
		});
		toast(error.message || t('unknown_error'), 'error');
	} finally {
		toolsLoading = false;
	}
}

/**
 * Refresh the themes count after toggling "Keep active theme".
 */
async function refreshThemeCount() {
	const checkbox = keepThemeCheckbox();
	if (!checkbox) {
		return;
	}

	currentKeepTheme = checkbox.checked;

	try {
		const data = await apiRequest('/tools/count', {
			method: 'POST',
			body: {
				task: 'themes-files',
				keep_active_theme: currentKeepTheme,
			},
		});
		applyCounts({ 'themes-files': data.count });
	} catch (error) {
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Run a tool after confirmation.
 *
 * @param {HTMLButtonElement} button Clicked run button.
 */
async function runTool(button) {
	const task = button.dataset.task;
	const definition = toolsConfig && toolsConfig.tools ? toolsConfig.tools[task] : null;
	const title = button.dataset.taskTitle || (definition ? definition.title : task);
	const action = definition ? definition.action : 'clean';

	if ('local-storage' === task) {
		const confirmed = await confirmDialog({
			title: t('tool_confirm_title'),
			message: `${t('tool_confirm')} ${title}`,
			details: [t('tool_local_storage_note')],
			confirmLabel: t('run'),
		});
		if (!confirmed) {
			return;
		}
		try {
			window.localStorage.clear();
			toast(`${t('tool_done')} ${title}`, 'success');
		} catch (error) {
			toast(error.message || t('unknown_error'), 'error');
		}
		return;
	}

	const details = [];
	if ('themes-files' === task) {
		const checkbox = keepThemeCheckbox();
		details.push(checkbox && checkbox.checked ? t('tool_skip_current_theme') : t('tool_include_current_theme'));
	}

	const confirmed = await confirmDialog({
		title: t('tool_confirm_title'),
		message: `${t('tool_confirm')} ${title}`,
		details,
		tone: 'delete' === action ? 'danger' : 'primary',
		confirmLabel: t('run'),
	});

	if (!confirmed) {
		return;
	}

	const checkbox = keepThemeCheckbox();
	const keepTheme = checkbox ? checkbox.checked : true;

	showProgress(t('tool_running'));

	try {
		const result = await apiRequest('/tools/run', {
			method: 'POST',
			body: {
				task,
				keep_active_theme: keepTheme,
			},
		});
		hideProgress();
		toast(`${t('tool_done')} ${title}`, 'success');

		if ('reload' === result.action) {
			window.setTimeout(() => window.location.reload(), 800);
			return;
		}

		loadCounts(keepTheme);
	} catch (error) {
		hideProgress();
		toast(error.message || t('unknown_error'), 'error');
	}
}

/**
 * Initialize the Tools tab.
 *
 * @param {Object} pluginConfig Plugin config.
 */
export function initTools(pluginConfig) {
	toolsConfig = pluginConfig;

	const checkbox = keepThemeCheckbox();
	if (checkbox) {
		checkbox.addEventListener('change', refreshThemeCount);
		currentKeepTheme = checkbox.checked;
	}

	document.addEventListener('click', (event) => {
		const button = event.target.closest('.mwr-tool-run');
		if (!button) {
			return;
		}
		event.preventDefault();
		runTool(button);
	});

	window.addEventListener('mwr:tab-activated', (event) => {
		if ('tools' === event.detail?.tab && (!toolsLoaded || toolsStale) && !toolsLoading) {
			const current = keepThemeCheckbox();
			loadCounts(current ? current.checked : currentKeepTheme);
		}
	});

	window.addEventListener('mwr:counts-refresh', () => {
		if (!toolsLoaded) {
			toolsStale = true;
			return;
		}

		const current = keepThemeCheckbox();
		loadCounts(current ? current.checked : currentKeepTheme);
	});
}
