/**
 * Auto-config test block of the dashboard: the Beta "Test all recommendations" screen.
 *
 * Starts the test, shows its four steps and follows them by polling the status route while the test runs. The block
 * is inside the settings form, so it never submits it: the buttons are type="button" and the fields have no name.
 */
( ( document ) => {
	'use strict';

	const POLL_INTERVAL = 20000;
	const SCREEN_RUNNING = 'running';
	const UI_STEPS = [ 1, 2, 3, 4 ];
	const UI_STATUSES = [ 'pending', 'running', 'done', 'skipped' ];

	/**
	 * Calls the REST routes of the test.
	 */
	class AutoConfigApi {
		/**
		 * Gives the route of an action: its path and HTTP method.
		 *
		 * @param {string} action Action name: consent, start, status or cancel.
		 * @param {Object} params Fields of the action.
		 *
		 * @return {{path: string, method: string, data: (Object|undefined)}}
		 */
		static routeOf( action, params ) {
			const base = '/wp-rocket/v1/auto-config/';
			const job = params.job_id ? '/' + encodeURIComponent( params.job_id ) : '';

			switch ( action ) {
				case 'consent':
					return { path: base + 'consent', method: 'POST', data: params };
				case 'start':
					return { path: base + 'jobs', method: 'POST', data: params };
				case 'cancel':
					return { path: base + 'jobs' + job + '/cancel', method: 'POST', data: undefined };
				default:
					return { path: base + 'jobs' + job, method: 'GET', data: undefined };
			}
		}

		/**
		 * Tells if a value has the shape of an answer of the REST routes: an object with a boolean success.
		 *
		 * @param {*} value Value.
		 *
		 * @return {boolean}
		 */
		static isAnswer( value ) {
			return value !== null && typeof value === 'object' && ! Array.isArray( value ) && typeof value.success === 'boolean';
		}

		/**
		 * Calls a REST route and gives the answer as an object, never a rejected promise.
		 *
		 * A failure the route answers (HTTP 4xx/5xx) has the same body as a success, which apiFetch rejects with. Any
		 * other failure (not logged in, not allowed, network) becomes a failed answer with a message.
		 *
		 * @param {string} action Action name: consent, start, status or cancel.
		 * @param {Object} params Fields of the action.
		 * @param {{unexpected_answer: string, request_failed: string}} strings Messages of the failures.
		 *
		 * @return {Promise<Object>} The answer of the action, or a failure with a message.
		 */
		static request( action, params, strings ) {
			return window.wp.apiFetch( AutoConfigApi.routeOf( action, params ) )
				.then( ( response ) => AutoConfigApi.isAnswer( response )
					? response
					: {
						success: false,
						code: 'unexpected',
						message: strings.unexpected_answer,
					}
				)
				.catch( ( error ) => AutoConfigApi.isAnswer( error )
					? error
					: {
						success: false,
						code: error && error.code ? String( error.code ) : 'network',
						message: error && error.message ? String( error.message ) : strings.request_failed,
					}
				);
		}
	}

	/**
	 * Renders the block: holds the elements and prints texts in them. No request, no state.
	 */
	class AutoConfigView {
		/**
		 * @param {Element} root Root element of the block.
		 * @param {Object} strings Translated texts.
		 */
		constructor( root, strings ) {
			this.root = root;
			this.strings = strings;
			this.els = {
				cta: this.field( 'cta' ),
				consent: this.field( 'consent' ),
				start: this.field( 'start' ),
				test: this.field( 'test' ),
				message: this.field( 'message' ),
				reload: this.field( 'reload' ),
				cancel: this.field( 'cancel' ),
				cancelWrap: this.field( 'cancel-wrap' ),
				settings: this.field( 'settings' ),
				status: this.field( 'status' ),
				serviceOptions: this.field( 'service-options' ),
				jobs: this.field( 'jobs' ),
				noJobs: this.field( 'no-jobs' ),
				pendingStart: this.field( 'pending-start' ),
			};
		}

		/**
		 * Finds an element of the block.
		 *
		 * @param {string} name Value of its data-wpr-ac attribute.
		 *
		 * @return {Element|null}
		 */
		field( name ) {
			return this.root.querySelector( '[data-wpr-ac="' + name + '"]' );
		}

		/**
		 * Reads the data the page was rendered with: the options to test, their titles and the job to show.
		 *
		 * @return {{options: string[], labels: Object, job: (Object|null)}}
		 */
		readState() {
			let state = {};

			try {
				state = JSON.parse( this.root.dataset.state || '{}' ) || {};
			} catch ( error ) {
				state = {};
			}

			return {
				options: Array.isArray( state.options ) ? state.options.map( String ) : [],
				labels: state.labels && typeof state.labels === 'object' ? state.labels : {},
				job: state.job && typeof state.job === 'object' ? state.job : null,
			};
		}

		/**
		 * Fills a text with values: %s and %d in order, or %1$s and %2$d by position.
		 *
		 * @param {string} template Text with placeholders.
		 * @param {...*} values Values.
		 *
		 * @return {string}
		 */
		format( template, ...values ) {
			let next = 0;

			return String( template ).replace( /%(?:(\d+)\$)?[sd]/g, ( match, position ) => {
				const index = position ? Number( position ) - 1 : next++;

				return String( values[ index ] );
			} );
		}

		/**
		 * Replaces the content of an element by a text, when the element exists.
		 *
		 * @param {Element|null} element Element.
		 * @param {string} text Text.
		 */
		setText( element, text ) {
			if ( element ) {
				element.textContent = text;
			}
		}

		/**
		 * Shows or hides an element, when it exists.
		 *
		 * @param {Element|null} element Element.
		 * @param {boolean} visible Whether it is shown.
		 */
		toggle( element, visible ) {
			if ( element ) {
				element.hidden = ! visible;
			}
		}

		/**
		 * Empties an element.
		 *
		 * @param {Element} element Element.
		 */
		clear( element ) {
			while ( element.firstChild ) {
				element.removeChild( element.firstChild );
			}
		}

		/**
		 * Adds a line of text to an element.
		 *
		 * @param {Element} parent Element.
		 * @param {string} text Text.
		 */
		addLine( parent, text ) {
			const line = document.createElement( 'p' );

			line.textContent = text;
			parent.appendChild( line );
		}

		/**
		 * Enables or disables the controls. Start also needs the consent.
		 *
		 * @param {boolean} busy Whether a call is in flight.
		 */
		setBusy( busy ) {
			const { consent, start, cancel } = this.els;

			if ( consent ) {
				consent.disabled = busy;
			}

			if ( start ) {
				start.disabled = busy || ! ( consent && consent.checked );
			}

			if ( cancel ) {
				cancel.disabled = busy;
			}
		}

		/**
		 * Tells the user that a call is in flight.
		 */
		showWorking() {
			this.setText( this.els.status, this.strings.working );
		}

		/**
		 * Prints the status of each UI step.
		 *
		 * @param {Object} uiSteps UI step number => pending|running|done|skipped.
		 */
		renderSteps( uiSteps ) {
			const steps = uiSteps && typeof uiSteps === 'object' ? uiSteps : {};

			UI_STEPS.forEach( ( number ) => {
				const item = this.field( 'ui-step-' + number );

				if ( ! item ) {
					return;
				}

				const status = UI_STATUSES.includes( steps[ number ] ) ? steps[ number ] : 'pending';

				UI_STATUSES.forEach( ( name ) => item.classList.toggle( 'is-' + name, name === status ) );
				this.setText( item.querySelector( '[data-wpr-ac="ui-step-status"]' ), this.strings[ 'step_' + status ] || '' );
			} );
		}

		/**
		 * Shows the test screen in a state: the message, Cancel while it runs, and the Start area once it ended.
		 *
		 * @param {string} screenState running|finished|failed|cancelled|could_not_test.
		 * @param {string} message Message of the state.
		 */
		renderScreen( screenState, message ) {
			const running = SCREEN_RUNNING === screenState;

			this.toggle( this.els.test, true );
			this.toggle( this.els.cta, ! running );
			this.toggle( this.els.cancelWrap, running );
			this.setText( this.els.message, String( message || '' ) );

			if ( this.els.test ) {
				this.els.test.dataset.screenState = screenState;
			}
		}

		/**
		 * Prints the tested settings in step 4 with their result, read only.
		 *
		 * @param {Array} settings Rows {option, status}.
		 * @param {Object} labels Option name => title.
		 * @param {boolean} visible Whether the list is shown: only once the test ended.
		 */
		renderSettings( settings, labels, visible ) {
			const list = this.els.settings;

			if ( ! list ) {
				return;
			}

			this.clear( list );

			const rows = Array.isArray( settings ) ? settings : [];

			if ( ! visible || rows.length === 0 ) {
				list.hidden = true;
				return;
			}

			rows.forEach( ( row ) => {
				const option = String( row && row.option ? row.option : '' );
				const status = String( row && row.status ? row.status : '' );
				const item = document.createElement( 'li' );
				const name = document.createElement( 'span' );
				const chip = document.createElement( 'span' );

				name.className = 'wpr-auto-config__setting-name';
				name.textContent = labels[ option ] ? String( labels[ option ] ) : option;

				chip.className = 'wpr-auto-config__setting-status is-' + status.replace( /[^a-z_]/g, '' );
				chip.textContent = this.strings[ 'setting_' + status ] || status;

				item.className = 'wpr-auto-config__setting';
				item.appendChild( name );
				item.appendChild( chip );
				list.appendChild( item );
			} );

			list.hidden = false;
		}

		/**
		 * Asks to reload the page: the test changed the options the settings form still holds.
		 */
		showReloadNotice() {
			this.setText( this.els.reload, this.strings.reload_notice );
			this.toggle( this.els.reload, true );
		}

		/**
		 * Prints the service's own list of options, after a wrong name.
		 *
		 * @param {Array} options Option names the service accepts.
		 */
		renderServiceOptions( options ) {
			const list = this.els.serviceOptions;

			if ( ! list ) {
				return;
			}

			this.clear( list );

			if ( ! Array.isArray( options ) || options.length === 0 ) {
				list.hidden = true;
				return;
			}

			const title = document.createElement( 'li' );

			title.textContent = this.strings.service_not_accepted;
			list.appendChild( title );

			options.forEach( ( name ) => {
				const item = document.createElement( 'li' );

				item.textContent = String( name );
				list.appendChild( item );
			} );

			list.hidden = false;
		}

		/**
		 * Builds the link that opens the log of a job, or nothing when the address is not an http(s) one.
		 *
		 * @param {string} address Address given by the server.
		 *
		 * @return {HTMLAnchorElement|null}
		 */
		logLink( address ) {
			let url;

			try {
				url = new URL( address, window.location.href );
			} catch ( error ) {
				return null;
			}

			if ( url.protocol !== 'https:' && url.protocol !== 'http:' ) {
				return null;
			}

			const link = document.createElement( 'a' );

			link.href = url.href;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = this.strings.open_log;

			return link;
		}

		/**
		 * Prints the job list, newest first.
		 *
		 * @param {Array} list Jobs, oldest first, as the server keeps them.
		 */
		renderJobs( list ) {
			if ( ! this.els.jobs || ! Array.isArray( list ) ) {
				return;
			}

			const rows = list.slice().reverse();

			this.clear( this.els.jobs );

			rows.forEach( ( job ) => {
				const row = document.createElement( 'tr' );

				row.dataset.jobId = String( job.id || '' );
				row.dataset.jobState = String( job.state || '' );

				[ job.id, job.started_label, job.state_label, job.step, job.summary_text ].forEach( ( value ) => {
					const cell = document.createElement( 'td' );

					cell.textContent = value ? String( value ) : '';
					row.appendChild( cell );
				} );

				const logCell = document.createElement( 'td' );
				const link = job.log_url ? this.logLink( String( job.log_url ) ) : null;

				if ( link ) {
					logCell.appendChild( link );
				}

				row.appendChild( logCell );
				this.els.jobs.appendChild( row );
			} );

			this.toggle( this.els.noJobs, rows.length === 0 );
		}

		/**
		 * Prints the answer of an action: its message in the status area, and the job list.
		 *
		 * @param {Object} answer Answer of the action.
		 * @param {boolean} quiet Whether a successful answer prints no message (a poll).
		 */
		renderAnswer( answer, quiet ) {
			const status = this.els.status;

			if ( status ) {
				this.clear( status );

				if ( ! ( quiet && answer.success ) ) {
					this.addLine( status, String( answer.message || '' ) );
				}

				if ( Number( answer.retry_after ) > 0 ) {
					this.addLine( status, this.format( this.strings.retry_after, Number( answer.retry_after ) ) );
				}
			}

			this.renderServiceOptions( answer.service_options );
			this.renderJobs( answer.jobs );
			this.toggle( this.els.pendingStart, false );
		}
	}

	/**
	 * Keeps the state of the test, runs its actions, polls while it runs and wires the events of the block.
	 */
	class AutoConfigTest {
		/**
		 * @param {Element} root Root element of the block.
		 * @param {Object} strings Translated texts.
		 */
		constructor( root, strings ) {
			this.root = root;
			this.strings = strings;
			this.view = new AutoConfigView( root, strings );

			const state = this.view.readState();

			this.options = state.options;
			this.labels = state.labels;
			this.job = null;
			this.busy = false;
			this.timer = null;

			this.bind();
			this.view.setBusy( false );

			if ( state.job ) {
				this.showJob( state.job, false );
			}
		}

		/**
		 * Whether the shown job is still running.
		 *
		 * @return {boolean}
		 */
		get isRunning() {
			return !! this.job && SCREEN_RUNNING === this.job.screen_state;
		}

		/**
		 * Shows a job on the screen and polls again while it runs.
		 *
		 * @param {Object} job Presented job.
		 * @param {boolean} live Whether it comes from an answer, not from the page: a test ending then needs a reload.
		 */
		showJob( job, live ) {
			const wasRunning = this.isRunning && this.job.id === job.id;
			const screenState = String( job.screen_state || '' );

			this.job = job;
			this.view.renderSteps( job.ui_steps );
			this.view.renderScreen( screenState, job.screen_message );
			this.view.renderSettings( job.settings, this.labels, SCREEN_RUNNING !== screenState );

			if ( live && wasRunning && ! this.isRunning ) {
				this.view.showReloadNotice();
			}

			this.schedulePoll();
		}

		/**
		 * Plans the next poll while the job runs and the page is visible.
		 */
		schedulePoll() {
			window.clearTimeout( this.timer );
			this.timer = null;

			if ( this.isRunning && ! document.hidden ) {
				this.timer = window.setTimeout( () => this.poll(), POLL_INTERVAL );
			}
		}

		/**
		 * Gets the status of the shown job. A failed call keeps the last known state and polls again.
		 */
		poll() {
			if ( ! this.isRunning ) {
				return;
			}

			if ( this.busy ) {
				this.schedulePoll();
				return;
			}

			const jobId = this.job.id;

			this.busy = true;

			AutoConfigApi.request( 'status', { job_id: jobId }, this.strings )
				.then( ( answer ) => {
					this.view.renderAnswer( answer, true );

					if ( answer.job && answer.job.id === jobId ) {
						this.showJob( answer.job, true );
						return;
					}

					if ( 'no_job' !== answer.code ) {
						this.schedulePoll();
					}
				} )
				.finally( () => {
					this.busy = false;
				} );
		}

		/**
		 * Runs an action with the controls disabled until the answer arrives.
		 *
		 * @param {string} action Action name.
		 * @param {Object} params Fields to post.
		 * @param {Function} [after] Called with the answer.
		 */
		run( action, params, after ) {
			if ( this.busy ) {
				return;
			}

			this.setBusy( true );
			this.view.showWorking();

			AutoConfigApi.request( action, params, this.strings )
				.then( ( answer ) => {
					this.view.renderAnswer( answer, false );

					if ( after ) {
						after( answer );
					}
				} )
				.finally( () => this.setBusy( false ) );
		}

		/**
		 * Sets the busy state, in the state and in the view.
		 *
		 * @param {boolean} busy Whether a call is in flight.
		 */
		setBusy( busy ) {
			this.busy = busy;
			this.view.setBusy( busy );
		}

		/**
		 * Starts a test of the recommended options, on the homepage.
		 */
		start() {
			this.run( 'start', { options: this.options.join( '\n' ), pages: '' }, ( answer ) => {
				if ( answer.success && answer.job && answer.job.id ) {
					this.showJob( answer.job, true );
				}
			} );
		}

		/**
		 * Cancels the shown job.
		 */
		cancel() {
			if ( ! this.job ) {
				return;
			}

			this.run( 'cancel', { job_id: this.job.id }, ( answer ) => {
				if ( answer.job && answer.job.id === this.job.id ) {
					this.showJob( answer.job, true );
				}
			} );
		}

		/**
		 * Wires the events of the block.
		 */
		bind() {
			const { consent } = this.view.els;
			const actions = {
				start: () => this.start(),
				cancel: () => this.cancel(),
			};

			this.root.addEventListener( 'click', ( event ) => {
				const button = event.target.closest( 'button[data-wpr-ac]' );

				if ( ! button || ! this.root.contains( button ) ) {
					return;
				}

				event.preventDefault();

				const handler = actions[ button.dataset.wprAc ];

				if ( handler ) {
					handler();
				}
			} );

			// Enter in a field would submit the settings form through its first button.
			this.root.addEventListener( 'keydown', ( event ) => {
				if ( event.key === 'Enter' && event.target.tagName === 'INPUT' ) {
					event.preventDefault();
				}
			} );

			if ( consent ) {
				consent.addEventListener( 'change', () => {
					const wanted = consent.checked;

					this.run( 'consent', { consent: wanted ? '1' : '0' }, ( answer ) => {
						if ( ! answer.success ) {
							consent.checked = ! wanted;
						}
					} );
				} );
			}

			// No poll while the tab is hidden; one right away when it shows again.
			document.addEventListener( 'visibilitychange', () => {
				if ( document.hidden ) {
					window.clearTimeout( this.timer );
					this.timer = null;
				} else if ( this.isRunning ) {
					this.poll();
				}
			} );
		}

		/**
		 * Starts the block when it is on the page and the REST client is loaded.
		 */
		static run() {
			const root = document.querySelector( '[data-wpr-ac="root"]' );

			if ( root && window.wp && window.wp.apiFetch ) {
				const data = window.rocket_ajax_data || {};

				new AutoConfigTest( root, data.auto_config || {} );
			}
		}
	}

	AutoConfigTest.run();
} )( document );
