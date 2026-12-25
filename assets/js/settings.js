/* Settings → Disable Comments: saves through POST /performant-disable-comments/v1/settings. */
( () => {
	const config = window.perfdcSettings;
	const form = document.getElementById( 'perfdc-form' );
	if ( ! config || ! form || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	const result = document.getElementById( 'perfdc-result' );
	const productOn = document.getElementById( 'perfdc-product-on' );
	const removed = document.getElementById( 'perfdc-removed' );
	const leaveProduct = form.elements.leave_product;
	const keepData = form.elements.keep_data;
	const base = '/performant-disable-comments/v1/';

	const call = ( path, method, data ) =>
		window.wp.apiFetch( {
			path: base + path,
			method,
			data,
			headers: { 'X-WP-Nonce': config.nonce },
		} );

	const scope = () =>
		form.querySelector( 'input[name="scope"]:checked' ).value;

	const types = () =>
		Array.from(
			form.querySelectorAll( 'input[name="types[]"]:checked' )
		).map( ( box ) => box.value );

	const showProduct = () => {
		if ( ! productOn ) {
			return;
		}
		const on =
			scope() === 'all'
				? !! ( leaveProduct && leaveProduct.checked )
				: ! types().includes( config.product );
		productOn.hidden = ! on;
	};

	const notice = ( kind, text ) => {
		result.textContent = '';
		const box = document.createElement( 'div' );
		box.className = 'notice notice-' + kind;
		const p = document.createElement( 'p' );
		p.textContent = text;
		box.appendChild( p );
		result.appendChild( box );
	};

	form.addEventListener( 'change', showProduct );

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		const data = {};
		if ( keepData ) {
			data.keep_data = !! keepData.checked;
		}
		if ( config.status === 'following' ) {
			// The scope fields show the network value; don't copy it into this site.
		} else if ( scope() === 'all' ) {
			data.scope = 'all';
			if ( leaveProduct ) {
				data.left_on = leaveProduct.checked ? [ config.product ] : [];
			}
		} else {
			data.scope = types();
		}
		notice( 'info', config.saving );
		call( config.network ? 'network' : 'settings', 'POST', data )
			.then( ( saved ) => {
				if ( removed ) {
					removed.hidden =
						saved.scope !== 'all' && saved.scope.length === 0;
				}
				notice( 'success', config.saved );
			} )
			.catch( ( error ) => {
				const why = error && error.message ? ' ' + error.message : '';
				notice( 'error', config.failed + why );
			} );
	} );

	const copy = document.getElementById( 'perfdc-copy' );
	const area = document.getElementById( 'perfdc-diagnostics' );
	const copied = document.getElementById( 'perfdc-copied' );
	if ( copy && area && window.navigator.clipboard ) {
		// Without JavaScript or the clipboard API the button stays hidden; select all in the textarea works.
		copy.hidden = false;
		copy.addEventListener( 'click', () => {
			window.navigator.clipboard
				.writeText( area.value )
				.then( () => {
					copied.textContent = config.copied;
				} )
				.catch( () => {
					area.select();
				} );
		} );
	}

	const stop = document.getElementById( 'perfdc-stop' );
	if ( stop ) {
		stop.addEventListener( 'click', () => {
			call( 'network', 'DELETE' )
				.then( () => notice( 'success', config.cleared ) )
				.catch( () => notice( 'error', config.failed ) );
		} );
	}

	const own = document.getElementById( 'perfdc-own' );
	if ( own ) {
		own.addEventListener( 'click', () => {
			call( 'settings', 'POST', { own: own.dataset.own === '1' } )
				.then( () => window.location.reload() )
				.catch( () => notice( 'error', config.failed ) );
		} );
	}
} )();
