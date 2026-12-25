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
		const data = { keep_data: !! keepData.checked };
		if ( scope() === 'all' ) {
			data.scope = 'all';
			if ( leaveProduct ) {
				data.left_on = leaveProduct.checked ? [ config.product ] : [];
			}
		} else {
			data.scope = types();
		}
		notice( 'info', config.saving );
		window.wp
			.apiFetch( {
				path: '/performant-disable-comments/v1/settings',
				method: 'POST',
				data,
				headers: { 'X-WP-Nonce': config.nonce },
			} )
			.then( ( saved ) => {
				removed.hidden =
					saved.scope !== 'all' && saved.scope.length === 0;
				notice( 'success', config.saved );
			} )
			.catch( ( error ) => {
				const why = error && error.message ? ' ' + error.message : '';
				notice( 'error', config.failed + why );
			} );
	} );
} )();
