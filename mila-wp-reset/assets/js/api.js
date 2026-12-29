/**
 * Thin REST client for the Mila WP Reset namespace.
 */

import { t } from './ui.js';

let restUrl = '';
let nonce = '';

/**
 * Configure the client with data printed by the server.
 *
 * @param {{restUrl: string, nonce: string}} config Plugin config.
 */
export function configureApi(config) {
	restUrl = String(config.restUrl || '').replace(/\/$/, '');
	nonce = String(config.nonce || '');
}

/**
 * Parse the JSON body of a response when present.
 *
 * @param {Response} response Fetch response.
 * @return {Promise<any>} Parsed body or null.
 */
async function parseJson(response) {
	const contentType = response.headers.get('content-type') || '';
	if (!contentType.includes('application/json')) {
		return null;
	}

	try {
		return await response.json();
	} catch (error) {
		return null;
	}
}

/**
 * Perform a JSON REST request.
 *
 * @param {string} path Relative route, e.g. "/snapshots".
 * @param {{method?: string, body?: any}} options Request options.
 * @return {Promise<any>} Parsed response data.
 */
export async function apiRequest(path, options = {}) {
	const method = options.method || 'GET';
	const headers = {
		Accept: 'application/json',
		'X-WP-Nonce': nonce,
	};
	const fetchOptions = {
		method,
		credentials: 'same-origin',
		headers,
	};

	if (undefined !== options.body) {
		headers['Content-Type'] = 'application/json';
		fetchOptions.body = JSON.stringify(options.body);
	}

	let response;
	try {
		response = await fetch(restUrl + path, fetchOptions);
	} catch (error) {
		throw new Error(t('network_error', 'Network request failed. Check your connection and try again.'));
	}

	const data = await parseJson(response);

	if (!response.ok) {
		const fallback = t('request_failed', 'Request failed (%s).').replace('%s', String(response.status));
		const message = data && data.message ? data.message : fallback;
		throw new Error(message);
	}

	return data;
}
