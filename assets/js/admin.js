( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var el = event.target.closest( '[data-hgwtn-confirm]' );
		if ( el && ! window.confirm( el.getAttribute( 'data-hgwtn-confirm' ) ) ) {
			event.preventDefault();
		}
	} );
}() );
