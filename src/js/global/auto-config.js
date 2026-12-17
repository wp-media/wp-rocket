/**
 * Auto-config test block of the dashboard.
 *
 * Calls the REST routes of the test and prints every answer as text. The block is inside the settings form, so it
 * never submits it: the buttons are type="button" and the fields have no name.
 */
( ( document ) => {
	'use strict';

	const ACTIVE_STATES = [ 'starting', 'running', 'cancel_requested', 'cancel_failed' ];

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
				consent: this.field( 'consent' ),
				options: this.field( 'options' ),
				status: this.field( 'status' ),
				jobId: this.field( 'job-id' ),
				serviceOptions: this.field( 'service-options' ),
				jobs: this.field( 'jobs' ),
				noJobs: this.field( 'no-jobs' ),
				pendingStart: this.field( 'pending-start' ),
			};
			this.buttons = [ 'start', 'refresh', 'cancel' ].map( ( name ) => this.field( name ) ).filter( Boolean );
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
		 * Reads the id and state of the jobs the page was rendered with, newest first.
		 *
		 * @return {Array<{id: string, state: string}>}
		 */
		readJobs() {
			if ( ! this.els.jobs ) {
				return [];
			}

			return Array.from( this.els.jobs.querySelectorAll( 'tr' ) ).map( ( row ) => ( {
				id: row.dataset.jobId || '',
				state: row.dataset.jobState || '',
			} ) );
		}

		/**
		 * Reads the exact text of the options field.
		 *
		 * @return {{options: string}}
		 */
		readFields() {
			return {
				options: this.els.options ? this.els.options.value : '',
			};
		}

		/**
		 * Enables or disables the buttons and the consent field.
		 *
		 * @param {boolean} disabled Whether they are disabled.
		 */
		setBusy( disabled ) {
			this.buttons.forEach( ( button ) => {
				button.disabled = disabled;
			} );

			if ( this.els.consent ) {
				this.els.consent.disabled = disabled;
			}
		}

		/**
		 * Tells the user that a call is in flight.
		 */
		showWorking() {
			this.setText( this.els.status, this.strings.working );
		}

		/**
		 * Prints the id of a job.
		 *
		 * @param {string} id Job id.
		 */
		showJobId( id ) {
			this.setText( this.els.jobId, this.format( this.strings.job_id, id ) );
		}

		/**
		 * Prints the service's own list of options next to the field, after a wrong name.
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
		 *
		 * @return {Array<{id: string, state: string}>|null} The jobs as printed, or null when nothing was printed.
		 */
		renderJobs( list ) {
			if ( ! this.els.jobs || ! Array.isArray( list ) ) {
				return null;
			}

			const rows = list.slice().reverse();

			this.clear( this.els.jobs );

			rows.forEach( ( job ) => {
				const row = document.createElement( 'tr' );

				row.dataset.jobId = String( job.id || '' );
				row.dataset.jobState = String( job.state || '' );

				[ job.id, job.started_label, job.state_label ].forEach( ( value ) => {
					row.appendChild( this.textCell( value ) );
				} );

				row.appendChild( this.pagesCell( job.targets ) );

				[ job.step, job.summary_text ].forEach( ( value ) => {
					row.appendChild( this.textCell( value ) );
				} );

				const logCell = document.createElement( 'td' );
				const link = job.log_url ? this.logLink( String( job.log_url ) ) : null;

				if ( link ) {
					logCell.appendChild( link );
				}

				row.appendChild( logCell );
				this.els.jobs.appendChild( row );
			} );

			if ( this.els.noJobs ) {
				this.els.noJobs.hidden = rows.length > 0;
			}

			return rows.map( ( job ) => ( { id: String( job.id || '' ), state: String( job.state || '' ) } ) );
		}

		/**
		 * Builds a table cell holding a text.
		 *
		 * @param {*} value Text of the cell.
		 *
		 * @return {Element}
		 */
		textCell( value ) {
			const cell = document.createElement( 'td' );

			cell.textContent = value ? String( value ) : '';

			return cell;
		}

		/**
		 * Builds the cell of the pages a job covers, one line per address.
		 *
		 * @param {Array} targets Pages of the job, each one {id, url}.
		 *
		 * @return {Element}
		 */
		pagesCell( targets ) {
			const cell = document.createElement( 'td' );

			cell.dataset.wprAc = 'job-pages';

			( Array.isArray( targets ) ? targets : [] ).forEach( ( target ) => {
				const line = document.createElement( 'div' );

				line.textContent = target && target.url ? String( target.url ) : '';
				cell.appendChild( line );
			} );

			return cell;
		}

		/**
		 * Prints the answer of an action in the status area.
		 *
		 * @param {Object} answer Answer of the action.
		 *
		 * @return {Array<{id: string, state: string}>|null} The jobs as printed when the answer has a list, else null.
		 */
		renderAnswer( answer ) {
			const status = this.els.status;
			let jobs = null;

			if ( status ) {
				this.clear( status );
				this.addLine( status, String( answer.message || '' ) );

				const job = answer.job;

				if ( job && typeof job === 'object' ) {
					const details = [
						job.state_label,
						job.step ? this.format( this.strings.step, job.step ) : '',
						job.summary_text,
					].filter( Boolean );

					if ( details.length ) {
						this.addLine( status, details.join( ' - ' ) );
					}
				}

				if ( Number( answer.retry_after ) > 0 ) {
					this.addLine( status, this.format( this.strings.retry_after, Number( answer.retry_after ) ) );
				}
			}

			this.renderServiceOptions( answer.service_options );

			if ( Array.isArray( answer.jobs ) ) {
				jobs = this.renderJobs( answer.jobs );
			}

			if ( this.els.pendingStart ) {
				this.els.pendingStart.hidden = true;
			}

			return jobs;
		}
	}

	/**
	 * Keeps the state of the test, runs its actions and wires the events of the block.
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
			this.jobs = this.view.readJobs();
			this.busy = false;

			this.bind();
		}

		/**
		 * The job that is still running or starting.
		 *
		 * @return {{id: string, state: string}|undefined}
		 */
		get activeJob() {
			return this.jobs.find( ( job ) => ACTIVE_STATES.includes( job.state ) );
		}

		/**
		 * Runs an action with the buttons disabled until the answer arrives.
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
					const jobs = this.view.renderAnswer( answer );

					if ( jobs ) {
						this.jobs = jobs;
					}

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
		 * Starts a test with the exact texts of the two fields.
		 */
		start() {
			this.run( 'start', this.view.readFields(), ( answer ) => {
				if ( answer.success && answer.job && answer.job.id ) {
					this.view.showJobId( answer.job.id );
				}
			} );
		}

		/**
		 * Gets the status of the active job, or else of the newest one.
		 */
		refresh() {
			const job = this.activeJob || this.jobs[ 0 ];

			this.run( 'status', { job_id: job ? job.id : '' }, ( answer ) => {
				if ( answer.job && answer.job.id ) {
					this.view.showJobId( answer.job.id );
				}
			} );
		}

		/**
		 * Cancels the active job.
		 */
		cancel() {
			const job = this.activeJob;

			this.run( 'cancel', { job_id: job ? job.id : '' } );
		}

		/**
		 * Wires the events of the block.
		 */
		bind() {
			const { consent } = this.view.els;
			const actions = {
				start: () => this.start(),
				refresh: () => this.refresh(),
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
