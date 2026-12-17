document.addEventListener( 'DOMContentLoaded', function () {
	const openBtn  = document.getElementById( 'cod-opc-open-popup-btn' );
	const modal    = document.getElementById( 'cod-opc-popup-modal' );
	const closeBtn = document.getElementById( 'cod-opc-close-popup-btn' );

	if ( ! openBtn || ! modal ) {
		return;
	}

	function openModal() {
		modal.hidden = false;
		document.documentElement.style.overflow = 'hidden';
	}

	function closeModal() {
		modal.hidden = true;
		document.documentElement.style.overflow = '';
	}

	openBtn.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		openModal();
	} );

	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', function () {
			closeModal();
		} );
	}

	modal.addEventListener( 'click', function ( e ) {
		if ( e.target === modal ) {
			closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! modal.hidden ) {
			closeModal();
		}
	} );
} );