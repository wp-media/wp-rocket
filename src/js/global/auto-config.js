/**
 * Auto-config test block of the dashboard.
 *
 * Posts the four admin-ajax actions and prints every answer as text. The block is inside the settings form, so it
 * never submits it: the buttons are type="button" and the fields have no name.
 */
(function () {
	'use strict';

	const root = document.querySelector('[data-wpr-ac="root"]');

	if (!root || typeof ajaxurl === 'undefined' || typeof rocket_ajax_data === 'undefined') {
		return;
	}

	const ACTIVE_STATES = ['starting', 'running', 'cancel_requested', 'cancel_failed'];

	const field = (name) => root.querySelector('[data-wpr-ac="' + name + '"]');

	const buttons = ['start', 'refresh', 'cancel'].map(field).filter(Boolean);
	const optionsField = field('options');
	const pagesField = field('pages');
	const consentField = field('consent');
	const statusArea = field('status');
	const jobIdArea = field('job-id');
	const serviceOptionsList = field('service-options');
	const pageCount = field('page-count');
	const jobsBody = field('jobs');
	const noJobs = field('no-jobs');
	const pendingStart = field('pending-start');

	let busy = false;
	let jobs = readJobsFromPage();

	/**
	 * Reads the id and state of the jobs the page was rendered with, newest first.
	 *
	 * @return {Array<{id: string, state: string}>}
	 */
	function readJobsFromPage() {
		if (!jobsBody) {
			return [];
		}

		return Array.from(jobsBody.querySelectorAll('tr')).map((row) => ({
			id: row.dataset.jobId || '',
			state: row.dataset.jobState || '',
		}));
	}

	/**
	 * Finds the job that is still running or starting.
	 *
	 * @return {{id: string, state: string}|undefined}
	 */
	function activeJob() {
		return jobs.find((job) => ACTIVE_STATES.includes(job.state));
	}

	/**
	 * Enables or disables the buttons while a call is in flight.
	 *
	 * @param {boolean} disabled Whether the buttons are disabled.
	 */
	function setBusy(disabled) {
		busy = disabled;
		buttons.forEach((button) => {
			button.disabled = disabled;
		});

		if (consentField) {
			consentField.disabled = disabled;
		}
	}

	/**
	 * Replaces the content of an element by a text.
	 *
	 * @param {Element|null} element Element.
	 * @param {string} text Text.
	 */
	function setText(element, text) {
		if (element) {
			element.textContent = text;
		}
	}

	/**
	 * Empties an element.
	 *
	 * @param {Element} element Element.
	 */
	function clear(element) {
		while (element.firstChild) {
			element.removeChild(element.firstChild);
		}
	}

	/**
	 * Adds a line of text to an element.
	 *
	 * @param {Element} parent Element.
	 * @param {string} text Text.
	 */
	function addLine(parent, text) {
		const line = document.createElement('p');

		line.textContent = text;
		parent.appendChild(line);
	}

	/**
	 * Posts an action to admin-ajax and gives the answer as an object, never a rejected promise.
	 *
	 * @param {string} action Action name, without the rocket_auto_config_ prefix.
	 * @param {Object} params Other fields to post.
	 *
	 * @return {Promise<Object>} The answer of the action, or a failure with a message.
	 */
	function post(action, params) {
		const body = new URLSearchParams();

		body.append('action', 'rocket_auto_config_' + action);
		body.append('_ajax_nonce', rocket_ajax_data.nonce);
		Object.keys(params).forEach((key) => body.append(key, params[key]));

		return fetch(ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body,
		})
			.then((response) =>
				response.text().then((text) => {
					let json = null;

					try {
						json = JSON.parse(text);
					} catch (error) {
						json = null;
					}

					if (json && typeof json.data === 'object' && json.data !== null && !Array.isArray(json.data)) {
						return json.data;
					}

					return {
						success: false,
						code: 'unexpected',
						message: 'The server gave an answer that cannot be read (HTTP ' + response.status + ').',
					};
				})
			)
			.catch(() => ({
				success: false,
				code: 'network',
				message: 'The request failed. Check the connection and try again.',
			}));
	}

	/**
	 * Prints the service's own list of options next to the field, after a wrong name.
	 *
	 * @param {Array} options Option names the service accepts.
	 */
	function renderServiceOptions(options) {
		if (!serviceOptionsList) {
			return;
		}

		clear(serviceOptionsList);

		if (!Array.isArray(options) || options.length === 0) {
			serviceOptionsList.hidden = true;
			return;
		}

		const title = document.createElement('li');

		title.textContent = 'The service did not accept:';
		serviceOptionsList.appendChild(title);

		options.forEach((name) => {
			const item = document.createElement('li');

			item.textContent = String(name);
			serviceOptionsList.appendChild(item);
		});

		serviceOptionsList.hidden = false;
	}

	/**
	 * Builds the link that opens the log of a job, or nothing when the address is not an http(s) one.
	 *
	 * @param {string} address Address given by the server.
	 *
	 * @return {HTMLAnchorElement|null}
	 */
	function logLink(address) {
		let url;

		try {
			url = new URL(address, window.location.href);
		} catch (error) {
			return null;
		}

		if (url.protocol !== 'https:' && url.protocol !== 'http:') {
			return null;
		}

		const link = document.createElement('a');

		link.href = url.href;
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		link.textContent = 'Open log';

		return link;
	}

	/**
	 * Prints the job list, newest first.
	 *
	 * @param {Array} list Jobs, oldest first, as the server keeps them.
	 */
	function renderJobs(list) {
		if (!jobsBody || !Array.isArray(list)) {
			return;
		}

		const rows = list.slice().reverse();

		jobs = rows.map((job) => ({ id: String(job.id || ''), state: String(job.state || '') }));
		clear(jobsBody);

		rows.forEach((job) => {
			const row = document.createElement('tr');

			row.dataset.jobId = String(job.id || '');
			row.dataset.jobState = String(job.state || '');

			[job.id, job.started_label, job.state_label, job.step, job.summary_text].forEach((value) => {
				const cell = document.createElement('td');

				cell.textContent = value ? String(value) : '';
				row.appendChild(cell);
			});

			const logCell = document.createElement('td');
			const link = job.log_url ? logLink(String(job.log_url)) : null;

			if (link) {
				logCell.appendChild(link);
			}

			row.appendChild(logCell);
			jobsBody.appendChild(row);
		});

		if (noJobs) {
			noJobs.hidden = rows.length > 0;
		}
	}

	/**
	 * Prints the answer of an action in the status area.
	 *
	 * @param {Object} answer Answer of the action.
	 */
	function renderAnswer(answer) {
		clear(statusArea);
		addLine(statusArea, String(answer.message || ''));

		const job = answer.job;

		if (job && typeof job === 'object') {
			const details = [job.state_label, job.step ? 'step: ' + job.step : '', job.summary_text].filter(Boolean);

			if (details.length) {
				addLine(statusArea, details.join(' - '));
			}
		}

		if (Number(answer.retry_after) > 0) {
			addLine(statusArea, 'Try again in ' + Number(answer.retry_after) + ' seconds.');
		}

		renderServiceOptions(answer.service_options);

		if (Array.isArray(answer.jobs)) {
			renderJobs(answer.jobs);
		}

		if (pendingStart) {
			pendingStart.hidden = true;
		}
	}

	/**
	 * Runs an action with the buttons disabled until the answer arrives.
	 *
	 * @param {string} action Action name.
	 * @param {Object} params Fields to post.
	 * @param {Function} [after] Called with the answer.
	 */
	function run(action, params, after) {
		if (busy) {
			return;
		}

		setBusy(true);
		setText(statusArea, 'Working...');

		post(action, params)
			.then((answer) => {
				renderAnswer(answer);

				if (after) {
					after(answer);
				}
			})
			.finally(() => setBusy(false));
	}

	/**
	 * Starts a test with the exact texts of the two fields.
	 */
	function start() {
		run(
			'start',
			{
				options: optionsField ? optionsField.value : '',
				pages: pagesField ? pagesField.value : '',
			},
			(answer) => {
				if (answer.success && answer.job && answer.job.id) {
					setText(jobIdArea, 'Job id: ' + answer.job.id);
				}
			}
		);
	}

	/**
	 * Gets the status of the active job, or else of the newest one.
	 */
	function refresh() {
		const job = activeJob() || jobs[0];

		run('status', { job_id: job ? job.id : '' }, (answer) => {
			if (answer.job && answer.job.id) {
				setText(jobIdArea, 'Job id: ' + answer.job.id);
			}
		});
	}

	/**
	 * Cancels the active job.
	 */
	function cancel() {
		const job = activeJob();

		run('cancel', { job_id: job ? job.id : '' });
	}

	/**
	 * Shows how many pages the test covers: the homepage and the distinct extra lines.
	 */
	function updatePageCount() {
		if (!pagesField || !pageCount) {
			return;
		}

		const extra = new Set(
			pagesField.value
				.split(/\r\n|\r|\n/)
				.map((line) => line.trim())
				.filter(Boolean)
		).size;

		pageCount.textContent =
			'Pages to test: ' + (extra + 1) + ' (the homepage' + (extra ? ' and ' + extra + ' extra' : '') + ')';
	}

	root.addEventListener('click', (event) => {
		const button = event.target.closest('button[data-wpr-ac]');

		if (!button || !root.contains(button)) {
			return;
		}

		event.preventDefault();

		const actions = { start, refresh, cancel };
		const handler = actions[button.dataset.wprAc];

		if (handler) {
			handler();
		}
	});

	// Enter in a field would submit the settings form through its first button.
	root.addEventListener('keydown', (event) => {
		if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
			event.preventDefault();
		}
	});

	if (consentField) {
		consentField.addEventListener('change', () => {
			const wanted = consentField.checked;

			run('consent', { consent: wanted ? '1' : '0' }, (answer) => {
				if (!answer.success) {
					consentField.checked = !wanted;
				}
			});
		});
	}

	if (pagesField) {
		pagesField.addEventListener('input', updatePageCount);
	}

	updatePageCount();
})();
