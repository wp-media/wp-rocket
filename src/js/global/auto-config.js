/**
 * Beta "Test all recommendations" block, in the dashboard Recommendations section.
 *
 * Starts the test, shows its four steps and follows them by polling the status route while the test runs. The block
 * is inside the settings form, so it never submits it: the buttons are type="button" and nothing has a name.
 */
( ( document ) => {
	'use strict';

	const POLL_INTERVAL = 20000;
	const SCREEN_RUNNING = 'running';
	const SCREEN_FINISHED = 'finished';
	const ENDED_KEY = 'wpr_ac_ended_';
	const UI_STEPS = [ 1, 2, 3, 4 ];
	const UI_STATUSES = [ 'pending', 'running', 'done', 'skipped' ];

	/**
	 * Calls the REST routes of the test.
	 */
	class AutoConfigApi {
		/**
		 * Gives the route of an action: its path and HTTP method.
		 *
		 * @param {string} action Action name: consent, start, status, cancel or save.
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
				case 'save':
					return { path: base + 'jobs' + job + '/save', method: 'POST', data: { rejected: params.rejected || [] } };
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
				launcher: this.field( 'cta' ),
				start: this.field( 'start' ),
				card: this.field( 'test' ),
				headIcon: this.field( 'head-icon' ),
				headTitle: this.field( 'head-title' ),
				log: this.field( 'log' ),
				cancel: this.field( 'cancel' ),
				cancelWrap: this.field( 'cancel-wrap' ),
				save: this.field( 'save' ),
				saveWrap: this.field( 'save-wrap' ),
				settingsBody: this.field( 'settings-body' ),
				status: this.field( 'status' ),
				serviceOptions: this.field( 'service-options' ),
				pendingStart: this.field( 'pending-start' ),
				startTip: this.field( 'start-tip' ),
				startTipText: this.field( 'start-tip-text' ),
			};
			this.settingsList = this.els.settingsBody ? this.els.settingsBody.querySelector( '.wpr-table-list' ) : null;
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
		 * Reads the data the page was rendered with.
		 *
		 * @return {{available: boolean, saved: boolean, consent: boolean, excluded: string[], comingSoon: string[], added: string[], labels: Object, durations: Object, job: (Object|null)}}
		 */
		readState() {
			let state = {};

			try {
				state = JSON.parse( this.root.dataset.state || '{}' ) || {};
			} catch ( error ) {
				state = {};
			}

			const object = ( value ) => ( value && typeof value === 'object' && ! Array.isArray( value ) ? value : {} );
			const list = ( value ) => ( Array.isArray( value ) ? value.map( String ) : [] );

			return {
				available: !! state.available,
				saved: !! state.saved,
				consent: !! state.consent,
				excluded: list( state.excluded ),
				comingSoon: list( state.comingSoon ),
				added: list( state.added ),
				labels: object( state.labels ),
				durations: object( state.durations ),
				job: state.job && typeof state.job === 'object' ? state.job : null,
			};
		}

		/**
		 * Reads the Recommendations section the block sits in: whether it is still loading, and the recommended
		 * options with their titles, in their order.
		 *
		 * @return {{loading: boolean, recommended: Array<{option: string, title: string}>}}
		 */
		readRecommendations() {
			const section = this.root.closest( '.wpr-dash-recs' );
			const recommended = [];

			if ( ! section ) {
				return { loading: false, recommended };
			}

			section.querySelectorAll( '.wpr-dash-recs__item' ).forEach( ( row ) => {
				const link = row.querySelector( '[data-recommendation]' );
				const title = row.querySelector( '.wpr-dash-recs__title' );

				if ( link && link.dataset.recommendation ) {
					recommended.push( {
						option: String( link.dataset.recommendation ),
						title: title ? title.textContent.trim() : '',
					} );
				}
			} );

			return { loading: 'loading' === section.dataset.state, recommended };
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
			const line = document.createElement( 'span' );

			line.className = 'wpr-ai-test__status-line';
			line.textContent = text;
			parent.appendChild( line );
		}

		/**
		 * Enables or disables the buttons while a call is in flight.
		 *
		 * @param {boolean} busy Whether a call is in flight.
		 * @param {boolean} available Whether the test can run on this site.
		 */
		setBusy( busy, available ) {
			if ( this.els.start ) {
				this.els.start.disabled = busy || ! available;
			}

			if ( this.els.cancel ) {
				this.els.cancel.disabled = busy;
			}

			if ( this.els.save ) {
				this.els.save.disabled = busy;
			}
		}

		/**
		 * Shows the Save button only when the server says the job can be saved.
		 *
		 * @param {Object} job Presented job.
		 */
		renderSave( job ) {
			this.toggle( this.els.saveWrap, 'finished' === job.screen_state && true === job.saveable );
		}

		/**
		 * Lists the tested settings the customer unticked, among the ones Save can write.
		 *
		 * @return {string[]}
		 */
		rejectedOptions() {
			const boxes = this.settingsList ? this.settingsList.querySelectorAll( 'input[data-option][data-toggleable]' ) : [];

			return Array.from( boxes ).filter( ( box ) => ! box.checked ).map( ( box ) => box.dataset.option );
		}

		/**
		 * Keeps the box of a YouTube preview image in step with the box of iframes: the plugin switches it off with it.
		 *
		 * @param {Element} box Box that changed.
		 */
		syncYoutube( box ) {
			if ( 'lazyload_iframes' !== box.dataset.option || ! this.settingsList ) {
				return;
			}

			const youtube = this.settingsList.querySelector( 'input[data-option="lazyload_youtube"][data-toggleable]' );

			if ( ! youtube ) {
				return;
			}

			if ( ! box.checked ) {
				youtube.dataset.prior = youtube.checked ? '1' : '';
				youtube.checked = false;
				youtube.disabled = true;
			} else {
				youtube.checked = '1' === youtube.dataset.prior;
				youtube.disabled = false;
			}
		}

		/**
		 * Shows the tooltip of Start that says why it waits, or hides it.
		 *
		 * @param {string} reason Why Start waits, empty when it can start.
		 */
		showStartTip( reason ) {
			if ( reason ) {
				this.setText( this.els.startTipText, reason );
			}

			this.toggle( this.els.startTip, !! reason );
		}

		/**
		 * Clears the message of the previous call: the disabled buttons show that a call is in flight.
		 */
		clearStatus() {
			this.setText( this.els.status, '' );
		}

		/**
		 * Shows the launcher, or the test card of a job.
		 *
		 * @param {boolean} test Whether the test card is shown.
		 */
		showScreen( test ) {
			this.root.dataset.screen = test ? 'test' : 'launcher';
			this.toggle( this.els.launcher, ! test );
			this.toggle( this.els.card, test );
		}

		/**
		 * Prints the header of the test card: its icon, its title and the link to the log.
		 *
		 * @param {Object} job Presented job.
		 */
		renderHead( job ) {
			const running = 'running' === job.screen_state;
			const cancelling = running && 'cancel_requested' === job.state;
			let title = running ? this.strings.title_running : this.strings.title_finished;

			// The test is being cancelled: its own message says so.
			if ( cancelling && job.screen_message ) {
				title = String( job.screen_message );
			}

			if ( this.els.headIcon ) {
				this.els.headIcon.classList.toggle( 'is-running', running );
				this.els.headIcon.classList.toggle( 'is-done', ! running );
			}

			this.setText( this.els.headTitle, title );

			const url = job.log_url ? this.safeUrl( String( job.log_url ) ) : '';

			if ( this.els.log ) {
				this.els.log.href = url || '#';
				this.els.log.hidden = ! url;
			}

			// Once a cancel is asked, there is nothing more to cancel.
			this.toggle( this.els.cancelWrap, running && ! cancelling );
		}

		/**
		 * Gives an http(s) address as is, or an empty string for any other address.
		 *
		 * @param {string} address Address given by the server.
		 *
		 * @return {string}
		 */
		safeUrl( address ) {
			try {
				const url = new URL( address, window.location.href );

				return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : '';
			} catch ( error ) {
				return '';
			}
		}

		/**
		 * Prints the status of each UI step.
		 *
		 * @param {Object} uiSteps UI step number => pending|running|done|skipped.
		 * @param {Object} durations UI step number => average duration.
		 */
		renderSteps( uiSteps, durations ) {
			const steps = uiSteps && typeof uiSteps === 'object' ? uiSteps : {};

			UI_STEPS.forEach( ( number ) => {
				const item = this.field( 'ui-step-' + number );

				if ( ! item ) {
					return;
				}

				const status = UI_STATUSES.includes( steps[ number ] ) ? steps[ number ] : 'pending';
				let text = '';

				if ( 'running' === status ) {
					text = durations[ number ]
						? this.format( this.strings.step_in_progress, durations[ number ] )
						: this.strings.step_in_progress_short;
				} else if ( 'skipped' === status ) {
					text = this.strings.step_skipped;
				}

				UI_STATUSES.forEach( ( name ) => item.classList.toggle( 'is-' + name, name === status ) );
				this.setText( item.querySelector( '[data-wpr-ac="ui-step-status"]' ), text || '' );
			} );
		}

		/**
		 * Prints the tested settings in step 4 with their result, read only, before the "coming soon" rows.
		 *
		 * @param {Array} settings Rows {option, status}.
		 * @param {Object} labels Option name => title.
		 * @param {boolean} visible Whether the list is shown: only once the test ended.
		 * @param {string[]} comingSoon Options listed as coming soon, below: a job row for one of them is skipped.
		 */
		renderSettings( settings, labels, visible, comingSoon ) {
			const list = this.settingsList;

			if ( ! list ) {
				return;
			}

			list.querySelectorAll( '.wpr-ai-test__setting:not(.is-coming-soon)' ).forEach( ( row ) => row.remove() );

			const rows = Array.isArray( settings ) ? settings : [];
			const before = list.querySelector( '.is-coming-soon' );

			rows.forEach( ( entry ) => {
				const option = String( entry && entry.option ? entry.option : '' );
				const status = String( entry && entry.status ? entry.status : '' ).replace( /[^a-z_]/g, '' );

				if ( comingSoon.includes( option ) ) {
					return;
				}

				list.insertBefore( this.settingRow( labels[ option ] ? String( labels[ option ] ) : option, status, option, true === entry.toggleable ), before );
			} );

			this.toggle( this.els.settingsBody, visible );
		}

		/**
		 * Builds a row of the settings list, with the markup of the table list component.
		 *
		 * A passed setting Save can write is ticked. A passed setting Save cannot write is unticked and disabled, and
		 * says it is not applied: the test put it back as it was, so it is not on.
		 *
		 * @param {string} name Name of the setting.
		 * @param {string} status enabled|enabled_unverified|disabled|could_not_verify.
		 * @param {string} option Name of the option.
		 * @param {boolean} toggleable Whether Save can write it.
		 *
		 * @return {HTMLDivElement}
		 */
		settingRow( name, status, option, toggleable ) {
			const row = document.createElement( 'div' );
			const cell = document.createElement( 'div' );
			const actions = document.createElement( 'div' );
			const check = document.createElement( 'label' );
			const box = document.createElement( 'input' );
			const label = document.createElement( 'span' );
			const chip = document.createElement( 'span' );
			const passed = 'enabled' === status || 'enabled_unverified' === status;

			row.className = 'wpr-table-list__row wpr-ai-test__setting';
			cell.className = 'wpr-table-list__cell';
			actions.className = 'wpr-table-list__actions';
			check.className = 'wpr-ai-test__check';
			box.type = 'checkbox';
			box.dataset.option = option;
			box.checked = passed && toggleable;
			box.disabled = ! toggleable;

			if ( toggleable ) {
				box.dataset.toggleable = '1';
			}

			row.classList.toggle( 'is-off', ! box.checked );
			label.className = 'wpr-ai-test__setting-name';
			label.textContent = name;
			chip.className = 'wpr-ai-test__setting-status is-' + status;
			chip.textContent = passed && ! toggleable
				? this.strings.setting_not_applied || status
				: this.strings[ 'setting_' + status ] || status;

			check.appendChild( box );
			check.appendChild( label );
			cell.appendChild( check );
			actions.appendChild( chip );
			row.appendChild( cell );
			row.appendChild( actions );

			return row;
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
		 * Prints a message in the status line.
		 *
		 * @param {string} message Message, or an empty string to clear the line.
		 */
		showMessage( message ) {
			if ( this.els.status ) {
				this.clear( this.els.status );

				if ( message ) {
					this.addLine( this.els.status, message );
				}
			}
		}

		/**
		 * Adds a message to the status line, under the ones it already has.
		 *
		 * @param {string} message Message, nothing is added when it is empty.
		 */
		addMessage( message ) {
			if ( this.els.status && message ) {
				this.addLine( this.els.status, message );
			}
		}

		/**
		 * Prints the answer of an action in the status line.
		 *
		 * @param {Object} answer Answer of the action.
		 * @param {boolean} quiet Whether a successful answer prints no message (a poll, or a start that shows its job).
		 */
		renderAnswer( answer, quiet ) {
			this.showMessage( quiet && answer.success ? '' : String( answer.message || '' ) );

			if ( this.els.status && Number( answer.retry_after ) > 0 ) {
				this.addLine( this.els.status, this.format( this.strings.retry_after, Number( answer.retry_after ) ) );
			}

			this.renderServiceOptions( answer.service_options );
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

			this.available = state.available;
			this.saved = state.saved;
			this.consent = state.consent;
			this.excluded = state.excluded;
			this.comingSoon = state.comingSoon;
			this.added = state.added;
			this.labels = state.labels;
			this.waiting = false;
			this.nothing = false;
			this.readRecommendations();
			this.durations = state.durations;
			this.job = null;
			this.busy = false;
			this.polling = false;
			this.actions = 0;
			this.timer = null;
			// A job this page was loaded with while it ran: the page reloads once when it ends (see endedWhileOpen()).
			this.openedWhileRunning = state.job && SCREEN_RUNNING === state.job.screen_state ? String( state.job.id || '' ) : '';

			this.bind();
			this.setBusy( false );

			if ( state.job ) {
				this.showJob( state.job );
			}

			this.showEndedMessage( !! state.job );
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
		 * Shows a job and polls again while it runs.
		 *
		 * A finished job stays on the test card; a failed, cancelled or untestable one gives the launcher back, with
		 * its message. A job that is over also says whether the settings are back as they were before the test.
		 * The end of a job this page was loaded with reloads the page instead, once (endedWhileOpen()).
		 *
		 * @param {Object} job Presented job.
		 */
		showJob( job ) {
			const screenState = String( job.screen_state || '' );
			const ended = this.endedWhileOpen( job );

			if ( 'reload' === ended ) {
				return;
			}

			this.job = job;

			if ( SCREEN_RUNNING !== screenState && SCREEN_FINISHED !== screenState ) {
				this.view.showScreen( false );
				this.view.showMessage( String( job.screen_message || '' ) );
				this.view.addMessage( String( job.restore_message || '' ) );
				this.addReloadNotice( ended );
				this.schedulePoll();
				return;
			}

			this.view.showScreen( true );
			this.view.renderHead( job );
			this.view.renderSteps( this.displayedSteps( job ), this.durations );
			this.view.renderSettings( job.settings, this.labels, SCREEN_FINISHED === screenState, this.comingSoon );
			this.view.renderSave( job );

			if ( SCREEN_FINISHED === screenState ) {
				this.view.addMessage( String( job.restore_message || '' ) );
			}

			this.addReloadNotice( ended );
			this.schedulePoll();
		}

		/**
		 * Handles the end of the job this page was loaded with. The settings on the page were read while the test
		 * ran, so the page reloads once to show them as stored and to draw step 4 from the server. A sessionStorage
		 * key per job stops a second reload: then, or when sessionStorage is unavailable, the page asks for a reload.
		 * The end messages are kept for the reloaded page, which may show no job (showEndedMessage()).
		 *
		 * @param {Object} job Presented job.
		 *
		 * @return {string} 'reload' when the page reloads, 'notice' when it must ask for a reload, else ''.
		 */
		endedWhileOpen( job ) {
			if ( '' === this.openedWhileRunning || String( job.id || '' ) !== this.openedWhileRunning || SCREEN_RUNNING === job.screen_state ) {
				return '';
			}

			const jobId = this.openedWhileRunning;
			const key = 'wpr_ac_reloaded_' + jobId;

			this.openedWhileRunning = '';

			try {
				if ( ! window.sessionStorage.getItem( key ) ) {
					window.sessionStorage.setItem(
						ENDED_KEY + jobId,
						JSON.stringify( { screen_message: String( job.screen_message || '' ), restore_message: String( job.restore_message || '' ) } )
					);
					window.sessionStorage.setItem( key, '1' );
					window.clearTimeout( this.timer );
					window.location.reload();

					return 'reload';
				}
			} catch ( error ) {
				// sessionStorage can be blocked: without the key, a reload could loop.
			}

			return 'notice';
		}

		/**
		 * Shows, once, the end messages kept before the automatic reload (endedWhileOpen()) when the reloaded page shows
		 * no job, as for a failed or cancelled test whose settings are back. The kept messages are dropped either way.
		 * The reloaded page does not know the job id then, so the keys are found by their prefix.
		 *
		 * @param {boolean} shown Whether the page shows a job.
		 */
		showEndedMessage( shown ) {
			let ended = null;

			try {
				for ( let index = window.sessionStorage.length - 1; index >= 0; index-- ) {
					const key = window.sessionStorage.key( index );

					if ( key && 0 === key.indexOf( ENDED_KEY ) ) {
						ended = ended || window.sessionStorage.getItem( key );
						window.sessionStorage.removeItem( key );
					}
				}

				ended = shown || ! ended ? null : JSON.parse( ended );
			} catch ( error ) {
				// sessionStorage can be blocked, or the kept value unreadable: nothing to show then.
				return;
			}

			if ( ended && 'object' === typeof ended ) {
				this.view.showMessage( String( ended.screen_message || '' ) );
				this.view.addMessage( String( ended.restore_message || '' ) );
			}
		}

		/**
		 * Asks for a reload in the status line when the automatic one already ran or cannot run.
		 *
		 * @param {string} ended What endedWhileOpen() returned.
		 */
		addReloadNotice( ended ) {
			if ( 'notice' === ended ) {
				this.view.addMessage( this.strings.reload_page || '' );
			}
		}

		/**
		 * Gives the UI steps to show. A running test that has no step started yet shows step 1 in progress: the
		 * service reports its first step only at the first status.
		 *
		 * @param {Object} job Presented job.
		 *
		 * @return {Object} UI step number => pending|running|done|skipped.
		 */
		displayedSteps( job ) {
			const steps = Object.assign( {}, job.ui_steps && typeof job.ui_steps === 'object' ? job.ui_steps : {} );
			const started = UI_STEPS.some( ( number ) => [ 'running', 'done', 'skipped' ].includes( steps[ number ] ) );

			if ( SCREEN_RUNNING === job.screen_state && 'cancel_requested' !== job.state && ! started ) {
				steps[ UI_STEPS[ 0 ] ] = 'running';
			}

			return steps;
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
		 * Gets the status of the shown job. A failed call keeps the last known state and polls again. A poll leaves
		 * the buttons alone: an action clicked meanwhile still runs.
		 */
		poll() {
			if ( ! this.isRunning ) {
				return;
			}

			if ( this.busy || this.polling ) {
				this.schedulePoll();
				return;
			}

			const jobId = this.job.id;
			const actions = this.actions;

			this.polling = true;

			AutoConfigApi.request( 'status', { job_id: jobId }, this.strings )
				.then( ( answer ) => {
					// An action ran meanwhile: its answer is newer than this one.
					if ( actions !== this.actions ) {
						this.schedulePoll();
						return;
					}

					this.view.renderAnswer( answer, true );

					if ( answer.job && answer.job.id === jobId ) {
						this.showJob( answer.job );
						return;
					}

					// The job is gone: the launcher is back, with the answer's message.
					if ( 'no_job' === answer.code ) {
						this.job = null;
						this.view.showScreen( false );
						return;
					}

					this.schedulePoll();
				} )
				.finally( () => {
					this.polling = false;
				} );
		}

		/**
		 * Runs an action with the buttons disabled until the answer arrives.
		 *
		 * @param {string} action Action name.
		 * @param {Object} params Fields to post.
		 * @param {boolean} quiet Whether a successful answer prints no message.
		 *
		 * @return {Promise<Object|null>} The answer, or null when another call is in flight.
		 */
		run( action, params, quiet ) {
			if ( this.busy ) {
				return Promise.resolve( null );
			}

			this.actions++;
			this.setBusy( true );
			this.view.clearStatus();

			return AutoConfigApi.request( action, params, this.strings )
				.then( ( answer ) => {
					this.view.renderAnswer( answer, quiet );

					return answer;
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
			this.view.setBusy( busy, this.available && ! this.saved && '' === this.startReason() );
			this.view.showStartTip( this.available && ! this.saved ? this.startReason() : '' );
		}

		/**
		 * Says why Start waits: the recommendations are loading, or none of them can be tested. Empty when it can start.
		 *
		 * @return {string}
		 */
		startReason() {
			if ( this.waiting ) {
				return this.strings.start_waiting || '';
			}

			return this.nothing ? this.strings.start_nothing || '' : '';
		}

		/**
		 * Follows the Recommendations section once it was refreshed: Start waits while it loads or when no recommended
		 * option can be tested, and the titles name the tested settings. The server chooses the options at Start.
		 */
		refreshRecommendations() {
			this.readRecommendations();
			this.setBusy( this.busy );
		}

		/**
		 * Reads the Recommendations section: whether it loads, whether a recommended option is left to test (the server
		 * builds the list itself at Start), and the titles that name the options without a setting name.
		 */
		readRecommendations() {
			const recommendations = this.view.readRecommendations();

			this.waiting = recommendations.loading;
			// Options a filter adds are tested whatever the recommendations say.
			this.nothing = ! this.waiting && 0 === this.added.length && ! recommendations.recommended.some( ( { option } ) => ! this.excluded.includes( option ) );

			if ( ! this.waiting ) {
				const labels = Object.assign( {}, this.labels );

				recommendations.recommended.forEach( ( { option, title } ) => {
					// Same rule as the server: a setting keeps its own name, a title only names an option without one.
					if ( title && ! labels[ option ] ) {
						labels[ option ] = title;
					}
				} );

				this.labels = labels;
			}
		}

		/**
		 * Starts a test of the recommended options, on the pages the plugin chooses. Clicking the button is the consent, recorded first.
		 */
		start() {
			if ( this.saved || '' !== this.startReason() ) {
				return;
			}

			const consent = this.consent
				? Promise.resolve( true )
				: this.run( 'consent', { consent: '1' }, true ).then( ( answer ) => {
					this.consent = !! ( answer && answer.success );

					return this.consent;
				} );

			consent.then( ( given ) => {
				if ( ! given ) {
					return null;
				}

				return this.run( 'start', {}, true ).then( ( answer ) => {
					if ( answer && answer.success && answer.job && answer.job.id ) {
						this.showJob( answer.job );
					}
				} );
			} );
		}

		/**
		 * Cancels the shown job.
		 */
		cancel() {
			if ( ! this.job ) {
				return;
			}

			const jobId = this.job.id;

			this.run( 'cancel', { job_id: jobId }, true ).then( ( answer ) => {
				if ( answer && answer.job && answer.job.id === jobId ) {
					this.showJob( answer.job );
				}
			} );
		}

		/**
		 * Saves the settings: the ones the customer kept ticked are turned on and the unticked ones off, then the page
		 * reloads so every screen shows the saved state.
		 */
		save() {
			if ( ! this.job || true !== this.job.saveable ) {
				return;
			}

			this.run( 'save', { job_id: this.job.id, rejected: this.view.rejectedOptions() }, true ).then( ( answer ) => {
				if ( ! answer ) {
					return;
				}

				// Saved, or already saved elsewhere: the page shows the saved state.
				if ( answer.success || 'not_saveable' === answer.code ) {
					this.view.els.save.disabled = true;
					window.location.reload();
					return;
				}

				// The answer is already printed, with its retry_after line: only a missing message is filled in.
				if ( ! answer.message ) {
					this.view.showMessage( this.strings.save_failed || '' );
				}
			} );
		}

		/**
		 * Wires the events of the block.
		 */
		bind() {
			const actions = {
				start: () => this.start(),
				cancel: () => this.cancel(),
				save: () => this.save(),
			};

			this.root.addEventListener( 'change', ( event ) => this.view.syncYoutube( event.target ) );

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

			// The Recommendations section was rendered again, with the block moved into it.
			document.addEventListener( 'wpr-dash-recs-updated', () => this.refreshRecommendations() );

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
