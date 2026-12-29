/**
 * Tabs, accordions, help hints and per-user preference persistence.
 */

import { apiRequest } from './api.js';

let config = null;

/**
 * Persist UI preferences for the current user.
 *
 * @param {Object} changes Partial preferences.
 */
function savePrefs(changes) {
	if (!config) {
		return;
	}

	const payload = { ...changes };

	if (!config.settings || !config.settings.remember_tab) {
		delete payload.active_tab;
	}

	if (Object.keys(payload).length === 0) {
		return;
	}

	apiRequest('/preferences', { method: 'POST', body: payload }).catch(() => {
		// Preference persistence is best-effort; navigation still works.
	});
}

/**
 * Activate a tab by key.
 *
 * @param {string}  key     Tab key.
 * @param {boolean} persist Whether to persist the choice.
 */
function activateTab(key, persist = true) {
	const tabs = Array.from(document.querySelectorAll('.mwr-tab'));
	const panels = Array.from(document.querySelectorAll('.mwr-panel'));
	const mobileSelect = document.getElementById('mwr-tab-select');
	const target = tabs.some((tab) => tab.dataset.tab === key) ? key : 'reset';

	tabs.forEach((tab) => {
		const active = tab.dataset.tab === target;
		tab.classList.toggle('is-active', active);
		tab.setAttribute('aria-selected', active ? 'true' : 'false');
		tab.tabIndex = active ? 0 : -1;
	});

	panels.forEach((panel) => {
		panel.hidden = panel.dataset.panel !== target;
	});

	if (mobileSelect && mobileSelect.value !== target) {
		mobileSelect.value = target;
	}

	if (persist) {
		if (config) {
			config.activeTab = target;
		}
		savePrefs({ active_tab: target });
	}

	window.dispatchEvent(new CustomEvent('mwr:tab-activated', { detail: { tab: target } }));
}

/**
 * Initialize tabs, accordions and hint dismissal.
 *
 * @param {Object} pluginConfig Plugin config object.
 */
export function initNavigation(pluginConfig) {
	config = pluginConfig;

	const app = document.getElementById('mwr-app');
	if (app) {
		app.classList.add('mwr-has-js');
	}

	const mobileSelect = document.getElementById('mwr-tab-select');
	if (mobileSelect) {
		mobileSelect.addEventListener('change', () => activateTab(mobileSelect.value));
	}

	const tabButtons = Array.from(document.querySelectorAll('.mwr-tab'));
	if (tabButtons.length) {
		const current = pluginConfig.activeTab || 'reset';
		activateTab(current, false);

		tabButtons.forEach((tab, index) => {
			tab.addEventListener('click', () => activateTab(tab.dataset.tab));

			tab.addEventListener('keydown', (event) => {
				let nextIndex = null;

				if (event.key === 'ArrowRight') {
					nextIndex = (index + 1) % tabButtons.length;
				} else if (event.key === 'ArrowLeft') {
					nextIndex = (index - 1 + tabButtons.length) % tabButtons.length;
				} else if (event.key === 'Home') {
					nextIndex = 0;
				} else if (event.key === 'End') {
					nextIndex = tabButtons.length - 1;
				}

				if (null !== nextIndex) {
					event.preventDefault();
					const nextTab = tabButtons[nextIndex];
					nextTab.focus();
					activateTab(nextTab.dataset.tab);
				}
			});
		});
	}

	document.querySelectorAll('[data-goto-tab]').forEach((button) => {
		button.addEventListener('click', () => {
			const key = button.dataset.gotoTab;
			activateTab(key);
			const app = document.getElementById('mwr-app');
			if (app) {
				app.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		});
	});

	const accordions = Array.from(document.querySelectorAll('details[data-accordion]'));
	if (accordions.length) {
		let timer = null;

		const saveCollapsed = () => {
			const collapsed = accordions.filter((item) => !item.open).map((item) => item.dataset.accordion);
			window.clearTimeout(timer);
			timer = window.setTimeout(() => savePrefs({ collapsed }), 250);
		};

		accordions.forEach((item) => item.addEventListener('toggle', saveCollapsed));
	}

	document.querySelectorAll('[data-dismiss-hint]').forEach((button) => {
		button.addEventListener('click', () => {
			const key = button.dataset.dismissHint;
			const hint = button.closest('.mwr-hint');
			if (hint) {
				hint.remove();
			}

			const dismissed = Array.isArray(pluginConfig.prefs.dismissed_hints) ? pluginConfig.prefs.dismissed_hints.slice() : [];
			if (!dismissed.includes(key)) {
				dismissed.push(key);
			}
			pluginConfig.prefs.dismissed_hints = dismissed;
			savePrefs({ dismissed_hints: dismissed });
		});
	});
}
