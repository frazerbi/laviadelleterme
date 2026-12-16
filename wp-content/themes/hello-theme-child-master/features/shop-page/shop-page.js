/**
 * Pagina shop: apre una scheda del selettore dei giorni da un link (#festivita-natalizie)
 * o dall'indirizzo della pagina (/shop/#tutti-i-giorni). L'id è il "CSS ID" della scheda
 * nel widget Schede di Elementor.
 * La scheda scelta finisce nell'indirizzo, così chi apre un prodotto e torna indietro la ritrova.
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

	// replaceState e non location.hash: niente salto della pagina e nessun passo in più nel
	// tasto Indietro.
	function ricorda( event ) {
		const scheda = event.target.closest( '.selettore-giorni [role="tab"]' );

		if ( scheda && scheda.id ) {
			history.replaceState( history.state, '', '#' + scheda.id );
		}
	}

	// In cattura, così vale anche se Elementor ferma l'evento. Da tastiera Elementor apre la
	// scheda senza un click, quindi Invio e Spazio si ascoltano a parte.
	document.addEventListener( 'click', ricorda, true );
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Enter' || event.key === ' ' ) {
			ricorda( event );
		}
	}, true );

	const iniziale = trovaScheda( window.location.hash );
	if ( iniziale ) {
		apri( iniziale );
	}
}() );
