/**
 * Settings tab: plugin preferences.
 */

import { apiRequest } from './api.js';
import { hideProgress, showProgress, t, toast } from './ui.js';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

/**
 * Initialize the Settings tab.
 *
 * @param {Object} config Plugin config (mutated with saved settings).
 */
export function initSettings(config) {
	const form = $('#mwr-settings-form');
	if (!form) {
		return;
	}

	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		const showHelp = $('#mwr-setting-show-help');
		const rememberTab = $('#mwr-setting-remember-tab');
		const payload = {
			show_help: Boolean(showHelp && showHelp.checked),
			remember_tab: Boolean(rememberTab && rememberTab.checked),
		};

		showProgress(t('processing'));

		try {
			const data = await apiRequest('/settings', { method: 'POST', body: payload });
			hideProgress();

			if (data.settings) {
				config.settings = data.settings;
			}

			const dismissed = config.prefs && Array.isArray(config.prefs.dismissed_hints) ? config.prefs.dismissed_hints : [];
			$$('.mwr-hint').forEach((hint) => {
				const key = hint.dataset.hint;
				if (payload.show_help && !dismissed.includes(key)) {
					hint.hidden = false;
				} else {
					hint.hidden = true;
				}
			});

			toast(t('settings_saved'), 'success');
		} catch (error) {
			hideProgress();
			toast(error.message || t('unknown_error'), 'error');
		}
	});
}
