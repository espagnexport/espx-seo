( () => {
	'use strict';
	const conf = window.espxSeo || {};
	const text = conf.text || {};

	/* Completa las marcas {nombre} de un texto traducido. */
	const fill = ( message, values ) =>
		message.replace( /{(\w+)}/g, ( mark, name ) => values[ name ] ?? mark );

	const post = ( data ) =>
		fetch( conf.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			body: new URLSearchParams( { _ajax_nonce: conf.nonce, ...data } ),
		} )
			.then( ( r ) => r.json() )
			.then( ( r ) =>
				r.success ? r.data : Promise.reject( new Error( text.invalid ) )
			);

	/* Contadores de longitud y vista previa. Con el campo vacío se cuenta lo que saldrá de la plantilla. */
	const panel = document.querySelector( '.espx-panel[data-auto-title]' );
	const count = ( field ) => {
		const out =
			field.parentElement.querySelector( '.espx-count' ) &&
			field.nextElementSibling;
		const max = Number( field.dataset.max );
		if ( out && out.classList.contains( 'espx-count' ) ) {
			const own = [ ...field.value ].length;
			out.textContent = own ? `${ own } / ${ max }` : text.template;
			out.classList.toggle( 'is-over', own > max );
		}
		if ( ! panel || ! panel.contains( field ) ) {
			return;
		}
		const name = field.id === 'espx-title' ? 'title' : 'desc';
		const line = panel.querySelector( `.espx-serp-${ name }` );
		if ( line ) {
			line.textContent =
				field.value ||
				panel.dataset[ name === 'title' ? 'autoTitle' : 'autoDesc' ];
		}
	};
	document.querySelectorAll( '[data-max]' ).forEach( ( field ) => {
		count( field );
		field.addEventListener( 'input', () => count( field ) );
	} );

	/* Filas repetibles. */
	document.addEventListener( 'click', ( event ) => {
		const add = event.target.closest( '.espx-add' );
		const remove = event.target.closest( '.espx-remove' );
		if ( add ) {
			const box = add.closest( '.espx-rows' );
			const next = Number( box.dataset.next );
			const body = box.querySelector( '.espx-rows-body' );
			body.insertAdjacentHTML(
				'beforeend',
				box
					.querySelector( 'template' )
					.innerHTML.replaceAll( '__i__', next )
			);
			box.dataset.next = next + 1;
			body.lastElementChild
				.querySelector( 'input, textarea, select' )
				.focus();
		} else if ( remove ) {
			const box = remove.closest( '.espx-rows' );
			remove.closest( '.espx-row' ).remove();
			box.querySelector( '.espx-add' ).focus();
		}
	} );

	/* Análisis por lotes. */
	const scan = document.getElementById( 'espx-scan' );
	if ( scan ) {
		const out = document.getElementById( 'espx-scan-out' );
		const step = ( offset ) =>
			post( { action: 'espx_scan', offset } ).then( ( data ) => {
				out.textContent = fill( text.progress, {
					done: data.next,
					total: data.total,
				} );
				return data.done ? null : step( data.next );
			} );
		scan.addEventListener( 'click', () => {
			scan.disabled = true;
			out.textContent = text.preparing;
			step( 0 )
				.then( () =>
					window.location.assign( 'admin.php?page=espx-seo-audit' )
				)
				.catch( ( error ) => {
					out.textContent = fill( text.scanFailed, {
						error: error.message,
					} );
					scan.disabled = false;
				} );
		} );
	}

	const inspect = document.getElementById( 'espx-inspect' );
	if ( inspect ) {
		const out = document.getElementById( 'espx-inspect-out' );
		inspect.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			out.textContent = text.downloading;
			post( {
				action: 'espx_inspect',
				url: document.getElementById( 'espx-url' ).value,
			} )
				.then( ( html ) => {
					out.innerHTML = html;
				} )
				.catch( ( error ) => {
					out.textContent = fill( text.inspectFailed, {
						error: error.message,
					} );
				} );
		} );
	}

	/* Lo que lee un asistente. */
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.espx-read' );
		if ( ! button ) {
			return;
		}
		const out = button.nextElementSibling;
		const typed = document.getElementById( 'espx-url' );
		out.textContent = text.downloading;
		post( {
			action: 'espx_read',
			url: button.dataset.url || ( typed ? typed.value : '' ),
		} )
			.then( ( html ) => {
				out.innerHTML = html;
			} )
			.catch( ( error ) => {
				out.textContent = fill( text.inspectFailed, {
					error: error.message,
				} );
			} );
	} );

	/* Prueba de acceso de los bots. */
	const access = document.getElementById( 'espx-access' );
	if ( access ) {
		access.addEventListener( 'click', async () => {
			const out = document.getElementById( 'espx-access-out' );
			const steps = access.dataset.steps.split( ',' );
			access.disabled = true;
			try {
				for ( const [ i, step ] of steps.entries() ) {
					out.textContent = fill( text.progress, {
						done: i + 1,
						total: steps.length,
					} );
					await post( { action: 'espx_access', step } );
				}
				window.location.reload();
			} catch ( error ) {
				out.textContent = fill( text.checkFailed, {
					error: error.message,
				} );
				access.disabled = false;
			}
		} );
	}

	/* Checklist. */
	const items = [ ...document.querySelectorAll( '.espx-item' ) ];
	if ( items.length ) {
		const buttons = [ ...document.querySelectorAll( '[data-filter]' ) ];
		const phase = document.getElementById( 'espx-phase' );
		let filter = '';
		const apply = () => {
			let shown = 0;
			items.forEach( ( item ) => {
				item.hidden = Boolean(
					( filter && item.dataset.status !== filter ) ||
					( phase.value && item.dataset.phase !== phase.value )
				);
				shown += item.hidden ? 0 : 1;
			} );
			document.querySelectorAll( '.espx-area' ).forEach( ( area ) => {
				area.hidden = ! area.querySelector(
					'.espx-item:not([hidden])'
				);
			} );
			document.getElementById( 'espx-empty' ).hidden = shown > 0;
			buttons.forEach( ( button ) => {
				const key = button.dataset.filter;
				button.setAttribute( 'aria-pressed', String( key === filter ) );
				button.querySelector( 'span' ).textContent = items.filter(
					( item ) =>
						( ! key || item.dataset.status === key ) &&
						( ! phase.value || item.dataset.phase === phase.value )
				).length;
			} );
		};
		buttons.forEach( ( button ) =>
			button.addEventListener( 'click', () => {
				filter = button.dataset.filter;
				apply();
			} )
		);
		phase.addEventListener( 'change', apply );
		apply();

		const reveal = () => {
			const item = document.getElementById(
				window.location.hash.slice( 1 )
			);
			if ( item && item.classList.contains( 'espx-item' ) ) {
				item.open = true;
				item.scrollIntoView( { block: 'center' } );
			}
		};
		window.addEventListener( 'hashchange', reveal );
		reveal();

		const save = ( item, mark ) => {
			const out = item.querySelector( '.espx-saved' );
			out.textContent = text.saving;
			post( {
				action: 'espx_check_save',
				id: item.id,
				state: item.querySelector( 'input:checked' ).value,
				note: item.querySelector( 'textarea' ).value,
				mark: mark ? 1 : '',
			} )
				.then( ( data ) => {
					const pill = item.querySelector( '.espx-pill' );
					item.dataset.status = data.status;
					pill.className = `espx-pill espx-is-${ data.status }`;
					pill.textContent = data.label;
					item.querySelector( '.espx-item-text' ).textContent =
						data.text;
					item.querySelector( '.espx-item-date' ).textContent =
						data.date;
					out.textContent = text.saved;
					buttons.forEach( ( button ) => {
						const key = button.dataset.filter;
						button.querySelector( 'span' ).textContent =
							items.filter(
								( other ) =>
									( ! key || other.dataset.status === key ) &&
									( ! phase.value ||
										other.dataset.phase === phase.value )
							).length;
					} );
				} )
				.catch( () => {
					out.textContent = text.saveFailed;
				} );
		};
		items.forEach( ( item ) => {
			item.addEventListener( 'change', ( event ) =>
				save( item, event.target.type === 'radio' )
			);
			// Volver a pulsar «Hecha» cuenta como repaso y renueva la fecha.
			item.querySelector( 'input[value="done"]' ).addEventListener(
				'click',
				() => {
					if ( item.dataset.status === 'review' ) {
						save( item, true );
					}
				}
			);
		} );

		const verify = document.getElementById( 'espx-verify' );
		verify.addEventListener( 'click', async () => {
			const out = document.getElementById( 'espx-verify-out' );
			const steps = verify.dataset.steps.split( ',' );
			verify.disabled = true;
			try {
				for ( const [ i, step ] of steps.entries() ) {
					out.textContent = fill( text.page, {
						done: i + 1,
						total: steps.length,
					} );
					await post( { action: 'espx_check_site', step } );
				}
				window.location.reload();
			} catch ( error ) {
				out.textContent = fill( text.checkFailed, {
					error: error.message,
				} );
				verify.disabled = false;
			}
		} );
	}
} )();
