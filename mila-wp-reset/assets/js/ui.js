/**
 * Toast notifications, modal dialogs and progress overlay.
 */

let strings = {};
let dialogEl = null;
let dialogTitleEl = null;
let dialogBodyEl = null;
let dialogFootEl = null;
let progressEl = null;
let progressTextEl = null;
let activeDialogResolve = null;
let dialogBound = false;

/**
 * Configure translatable strings.
 *
 * @param {{strings: Object}} config Plugin config.
 */
export function configureUi(config) {
	strings = config.strings || {};
}

/**
 * Translate a key with an English fallback.
 *
 * @param {string} key      String key.
 * @param {string} fallback Fallback text.
 * @return {string} Translated string.
 */
export function t(key, fallback = '') {
	return Object.prototype.hasOwnProperty.call(strings, key) ? strings[key] : fallback || key;
}

/**
 * Create an element with class and text.
 *
 * @param {string} tag       Tag name.
 * @param {string} className CSS class.
 * @param {string} text      Optional text content.
 * @return {HTMLElement} Element.
 */
export function el(tag, className = '', text = undefined) {
	const node = document.createElement(tag);
	if (className) {
		node.className = className;
	}
	if (undefined !== text) {
		node.textContent = text;
	}
	return node;
}

/**
 * Remove all children of a node.
 *
 * @param {HTMLElement} node Parent element.
 */
function clearNode(node) {
	while (node.firstChild) {
		node.removeChild(node.firstChild);
	}
}

/**
 * Show a toast notification.
 *
 * @param {string} message Message text.
 * @param {string} type    success|error|info|warning.
 */
export function toast(message, type = 'success') {
	const container = document.getElementById('mwr-toasts');
	if (!container) {
		return;
	}

	const item = el('div', `mwr-toast mwr-toast--${type}`);
	item.setAttribute('role', type === 'error' ? 'alert' : 'status');

	const text = el('span', 'mwr-toast__text', String(message));
	const close = el('button', 'mwr-toast__close', '×');
	close.type = 'button';
	close.setAttribute('aria-label', t('close', 'Close'));
	close.addEventListener('click', () => item.remove());

	item.append(text, close);
	container.appendChild(item);

	window.setTimeout(() => {
		item.classList.add('is-leaving');
		window.setTimeout(() => item.remove(), 220);
	}, 5200);
}

/**
 * Lazily resolve dialog elements and bind global events once.
 */
function ensureDialog() {
	if (dialogBound) {
		return;
	}

	dialogEl = document.getElementById('mwr-dialog');
	dialogTitleEl = document.getElementById('mwr-dialog-title');
	dialogBodyEl = document.getElementById('mwr-dialog-body');
	dialogFootEl = document.getElementById('mwr-dialog-foot');

	if (!dialogEl) {
		return;
	}

	dialogBound = true;

	dialogEl.addEventListener('cancel', (event) => {
		event.preventDefault();
		finishDialog(null);
	});

	dialogEl.addEventListener('click', (event) => {
		if (event.target === dialogEl) {
			finishDialog(null);
		}
	});

	const closeBtn = document.getElementById('mwr-dialog-close');
	if (closeBtn) {
		closeBtn.addEventListener('click', () => finishDialog(null));
	}
}

/**
 * Resolve the active dialog and close it.
 *
 * @param {any} value Resolved value.
 */
function finishDialog(value) {
	const resolve = activeDialogResolve;
	activeDialogResolve = null;
	if (dialogEl && dialogEl.open) {
		dialogEl.close();
	}
	if (resolve) {
		resolve(value);
	}
}

/**
 * Open the shared dialog.
 *
 * @param {{title: string, content: Node, buttons: Array}} options Dialog options.
 * @return {Promise<any>} Resolves with the clicked button value or null.
 */
function openDialog(options) {
	ensureDialog();

	return new Promise((resolve) => {
		if (!dialogEl) {
			resolve(null);
			return;
		}

		activeDialogResolve = resolve;
		dialogTitleEl.textContent = options.title || '';
		clearNode(dialogBodyEl);
		clearNode(dialogFootEl);

		if (options.content) {
			dialogBodyEl.appendChild(options.content);
		}

		(options.buttons || []).forEach((buttonConfig) => {
			const button = el('button', `mwr-btn ${buttonConfig.variant || 'mwr-btn--ghost'}`, buttonConfig.label);
			button.type = 'button';
			button.addEventListener('click', () => finishDialog(buttonConfig.value));
			dialogFootEl.appendChild(button);
		});

		if (!dialogEl.open) {
			dialogEl.showModal();
		}

		const focusable = dialogFootEl.querySelector('.mwr-btn--primary, .mwr-btn--danger, .mwr-btn--success') || dialogBodyEl.querySelector('input, select, textarea');
		if (focusable) {
			focusable.focus();
		}
	});
}

/**
 * Confirmation dialog.
 *
 * @param {{title?: string, message: string, details?: string[], confirmLabel?: string, cancelLabel?: string, tone?: string}} options Options.
 * @return {Promise<boolean>} True when confirmed.
 */
export async function confirmDialog(options) {
	const content = el('div', 'mwr-dialog__content');
	content.appendChild(el('p', 'mwr-dialog__message', options.message || ''));

	if (Array.isArray(options.details) && options.details.length) {
		const list = el('ul', 'mwr-dialog__details');
		options.details.forEach((line) => {
			list.appendChild(el('li', '', line));
		});
		content.appendChild(list);
	}

	const result = await openDialog({
		title: options.title || t('confirm_title', 'Please confirm'),
		content,
		buttons: [
			{ label: options.cancelLabel || t('cancel', 'Cancel'), variant: 'mwr-btn--ghost', value: false },
			{
				label: options.confirmLabel || t('confirm', 'Confirm'),
				variant: options.tone === 'danger' ? 'mwr-btn--danger' : 'mwr-btn--primary',
				value: true,
			},
		],
	});

	return result === true;
}

/**
 * Prompt dialog with a single text input.
 *
 * @param {{title: string, label: string, placeholder?: string, value?: string, confirmLabel?: string}} options Options.
 * @return {Promise<string|null>} Entered value or null.
 */
export function promptDialog(options) {
	const content = el('div', 'mwr-dialog__content');
	const field = el('label', 'mwr-field');
	field.appendChild(el('span', '', options.label || ''));
	const input = el('input', 'mwr-input');
	input.type = 'text';
	input.value = options.value || '';
	input.placeholder = options.placeholder || '';
	input.maxLength = 200;
	input.autocomplete = 'off';
	field.appendChild(input);
	content.appendChild(field);

	return new Promise((resolve) => {
		ensureDialog();
		if (!dialogEl) {
			resolve(null);
			return;
		}

		activeDialogResolve = resolve;
		dialogTitleEl.textContent = options.title || '';
		clearNode(dialogBodyEl);
		clearNode(dialogFootEl);
		dialogBodyEl.appendChild(content);

		const cancel = el('button', 'mwr-btn mwr-btn--ghost', t('cancel', 'Cancel'));
		cancel.type = 'button';
		cancel.addEventListener('click', () => finishDialog(null));

		const confirm = el('button', 'mwr-btn mwr-btn--primary', options.confirmLabel || t('confirm', 'Confirm'));
		confirm.type = 'button';
		confirm.addEventListener('click', () => finishDialog(input.value.trim()));

		input.addEventListener('keydown', (event) => {
			if (event.key === 'Enter') {
				event.preventDefault();
				finishDialog(input.value.trim());
			}
		});

		dialogFootEl.append(cancel, confirm);

		if (!dialogEl.open) {
			dialogEl.showModal();
		}
		input.focus();
		input.select();
	});
}

/**
 * Informational dialog with arbitrary DOM content.
 *
 * @param {{title: string, content: Node}} options Options.
 * @return {Promise<void>} Resolves when closed.
 */
export function infoDialog(options) {
	return openDialog({
		title: options.title || '',
		content: options.content,
		buttons: [{ label: t('close', 'Close'), variant: 'mwr-btn--primary', value: true }],
	});
}

/**
 * Show the blocking progress dialog.
 *
 * @param {string} text Progress message.
 */
export function showProgress(text) {
	progressEl = progressEl || document.getElementById('mwr-progress-dialog');
	progressTextEl = progressTextEl || document.getElementById('mwr-progress-text');

	if (progressTextEl) {
		progressTextEl.textContent = text || t('processing', 'Processing…');
	}

	if (progressEl && !progressEl.open) {
		progressEl.showModal();
	}
}

/**
 * Hide the progress dialog.
 */
export function hideProgress() {
	progressEl = progressEl || document.getElementById('mwr-progress-dialog');
	if (progressEl && progressEl.open) {
		progressEl.close();
	}
}
