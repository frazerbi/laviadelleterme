/**
 * Header: barra che segue la direzione dello scroll e menu su telefono e tablet.
 *
 * Scendendo la barra esce dall'alto, risalendo ricompare.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var barra = document.querySelector( '.intestazione' );

	if ( ! barra || document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	var radice = document.documentElement;
	var SOGLIA = 8; // px nella stessa direzione: ignora i tremolii del dito
	var ultimo = window.scrollY;

	function nascondi( si ) {
		radice.classList.toggle( 'intestazione-nascosta', si );
	}

	// Con un pannello aperto o il focus da tastiera nell'header la barra resta al suo posto.
	function inUso() {
		return radice.classList.contains( 'menu-aperto' )
			|| !! barra.querySelector( '.elementor-menu-cart--shown, .elementor-menu-cart__toggle_button[aria-expanded="true"], :focus-visible' );
	}

	window.addEventListener( 'scroll', function () {
		// Su iOS il rimbalzo porta lo scroll oltre i due estremi della pagina.
		var fine = radice.scrollHeight - window.innerHeight;
		var y = Math.min( Math.max( window.scrollY, 0 ), Math.max( fine, 0 ) );

		if ( y <= barra.offsetHeight ) {
			nascondi( false );
			ultimo = y;
			return;
		}

		if ( Math.abs( y - ultimo ) < SOGLIA ) {
			return;
		}

		nascondi( y > ultimo && ! inUso() );
		ultimo = y;
	}, { passive: true } );

	barra.addEventListener( 'focusin', function () {
		nascondi( false );
	} );
} );

/**
 * Pannello del menu su telefono e tablet.
 * Il pulsante "Menu" apre il contenitore .intestazione__pannello sotto la barra, che
 * resta visibile con la X al posto dell'hamburger.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var barra = document.querySelector( '.intestazione' );
	var pulsante = barra && barra.querySelector( '.intestazione__apri-menu .elementor-button' );
	var pannello = barra && barra.querySelector( '.intestazione__pannello' );

	if ( ! pulsante || ! pannello || document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	var radice = document.documentElement;
	var desktop = window.matchMedia( '(min-width: 1025px)' ); // dopo "tablet" di Elementor

	pannello.id = pannello.id || 'intestazione-pannello';
	pulsante.setAttribute( 'role', 'button' );
	pulsante.setAttribute( 'aria-controls', pannello.id );

	// Elementor considera questi menu sempre chiusi e li toglie dalla tastiera: qui a
	// nasconderli è già il pannello.
	function liberaMenu() {
		pannello.querySelectorAll( 'nav[aria-hidden]' ).forEach( function ( nav ) {
			nav.removeAttribute( 'aria-hidden' );
		} );
		pannello.querySelectorAll( 'a[tabindex="-1"]' ).forEach( function ( link ) {
			link.removeAttribute( 'tabindex' );
		} );
	}

	function aperto() {
		return radice.classList.contains( 'menu-aperto' );
	}

	function imposta( apri ) {
		if ( apri ) {
			liberaMenu();
			// Il pannello parte da dove finisce la barra, più in basso se c'è quella di amministrazione.
			radice.style.setProperty( '--intestazione-fondo', Math.max( 0, barra.getBoundingClientRect().bottom ) + 'px' );
		}

		radice.classList.toggle( 'menu-aperto', apri );
		pulsante.setAttribute( 'aria-expanded', apri ? 'true' : 'false' );
	}

	imposta( false );

	pulsante.addEventListener( 'click', function ( event ) {
		event.preventDefault();
		event.stopPropagation(); // altrimenti Elementor cerca l'ancora "#"
		imposta( ! aperto() );
	} );

	// È un link con il ruolo di pulsante: la barra spaziatrice va aggiunta a mano.
	pulsante.addEventListener( 'keydown', function ( event ) {
		if ( event.key === ' ' ) {
			event.preventDefault();
			imposta( ! aperto() );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' && aperto() ) {
			imposta( false );
			pulsante.focus();
		}
	} );

	// Chi esce dall'header con Tab non deve finire nella pagina coperta dal pannello.
	barra.addEventListener( 'focusout', function ( event ) {
		if ( aperto() && event.relatedTarget && ! barra.contains( event.relatedTarget ) ) {
			imposta( false );
		}
	} );

	// Il carrello si apre sopra la pagina: prima si chiude il menu.
	barra.addEventListener( 'click', function ( event ) {
		if ( aperto() && event.target.closest( '.elementor-menu-cart__toggle_button' ) ) {
			imposta( false );
		}
	} );

	desktop.addEventListener( 'change', function () {
		imposta( false );
	} );

	// Tornando indietro il browser può riproporre la pagina con il menu ancora aperto.
	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			imposta( false );
		}
	} );
} );
