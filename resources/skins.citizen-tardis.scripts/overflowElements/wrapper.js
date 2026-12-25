/**
 * Creates the DOM wrapper structure for an overflow element.
 * Handles inherited class migration (floatleft, floatright, etc.),
 * detected-float modifiers, and optional navigation buttons for
 * pointer devices.
 *
 * @param {Object} params
 * @param {Document} params.document
 * @param {Object} params.mw
 * @param {HTMLElement} params.element
 * @param {boolean} params.isPointerDevice
 * @param {string[]} params.inheritedClasses
 * @param {string|null} params.floatDirection
 * @param {boolean} [params.inScrollContainer] Whether a scroll container
 *  sits between the element and the root
 * @return {{wrapper: HTMLElement, content: HTMLElement, nav: HTMLElement|null}|null}
 */
function createOverflowWrapper( {
	document, mw, element, isPointerDevice, inheritedClasses, floatDirection,
	inScrollContainer = false
} ) {
	if ( !element || !element.parentNode ) {
		mw.log.error(
			'[CitizenTardis] Element or element.parentNode is null or undefined.'
		);
		return null;
	}

	try {
		const fragment = document.createDocumentFragment();

		const wrapper = document.createElement( 'div' );
		wrapper.className = 'citizen-tardis-overflow-wrapper';
		fragment.appendChild( wrapper );

		// Migrate inherited classes from element to wrapper
		if ( inheritedClasses ) {
			inheritedClasses.forEach( ( cls ) => {
				if ( element.classList.contains( cls ) ) {
					wrapper.classList.add( cls );
					element.classList.remove( cls );
				}
			} );
		}

		// Re-express a detected float (inline style or unknown wiki class)
		// as the skin-standard float treatment on the wrapper
		if ( floatDirection ) {
			wrapper.classList.add( `citizen-tardis-overflow-wrapper--float${ floatDirection }` );
		}

		if ( inScrollContainer ) {
			wrapper.classList.add( 'citizen-tardis-overflow-wrapper--in-scroll-container' );
		}

		let nav = null;
		if ( isPointerDevice ) {
			const createButton = ( type ) => {
				const button = document.createElement( 'button' );
				// Must not be a submit button: it would become the default
				// button of any surrounding <form> (e.g. the WikiEditor
				// realtime preview pane), so Enter pressed in another field
				// would scroll the table instead of submitting the form.
				button.type = 'button';
				button.className = `citizen-tardis-overflow-navButton citizen-tardis-overflow-navButton-${ type } citizen-tardis-ui-icon mw-ui-icon-wikimedia-collapse`;
				button.setAttribute( 'aria-hidden', 'true' );
				button.setAttribute( 'tabindex', '-1' );
				return button;
			};

			nav = document.createElement( 'div' );
			nav.className = 'citizen-tardis-overflow-nav';
			nav.appendChild( createButton( 'left' ) );
			nav.appendChild( createButton( 'right' ) );
			wrapper.appendChild( nav );
		}

		const content = document.createElement( 'div' );
		content.className = 'citizen-tardis-overflow-content';
		wrapper.appendChild( content );

		const parentNode = element.parentNode;
		parentNode.insertBefore( fragment, element );
		content.appendChild( element );

		return { wrapper, content, nav };
	} catch ( error ) {
		mw.log.error(
			`[CitizenTardis] Error occurred while wrapping element: ${ error.message }`
		);
		return null;
	}
}

module.exports = { createOverflowWrapper };
