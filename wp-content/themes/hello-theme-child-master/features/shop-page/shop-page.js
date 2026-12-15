/**
 * Pagina shop: apre una scheda del selettore dei giorni da un link (#festivita-natalizie)
 * o dall'indirizzo della pagina (/shop/#tutti-i-giorni). L'id è il "CSS ID" della scheda
 * nel widget Schede di Elementor.
 */
( function () {
	function trovaScheda( hash ) {
		const id = decodeURIComponent( hash.slice( 1 ) );
		const scheda = id ? document.getElementById( id ) : null;

		return scheda && scheda.matches( '.selettore-giorni [role="tab"]' ) ? scheda : null;
	}

	// Elementor attiva il widget in modo asincrono: finché non è pronto il click non fa
	// niente, quindi si riprova per qualche secondo.
	function apri( scheda, tentativi = 30 ) {
		if ( scheda.getAttribute( 'aria-selected' ) === 'true' ) {
			return;
		}
		scheda.click();
		if ( tentativi > 0 ) {
			setTimeout( () => apri( scheda, tentativi - 1 ), 100 );
		}
	}

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( '.selettore-giorni a[href^="#"]' );
		const scheda = link && trovaScheda( link.hash );

		if ( ! scheda ) {
			return;
		}
		event.preventDefault();
		apri( scheda );
		scheda.focus();
	} );

	const iniziale = trovaScheda( window.location.hash );
	if ( iniziale ) {
		apri( iniziale );
	}
}() );
