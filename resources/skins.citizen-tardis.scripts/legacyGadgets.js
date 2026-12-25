/*
 * ===========================================================================
 *  LEGACY GADGET COMPATIBILITY  --  delete this file when the old gadgets are
 *  retired or rewritten for this skin.
 * ===========================================================================
 *
 * Behaviour that on-wiki gadgets provided on the old skins and that has no
 * replacement in this skin. Remove together with:
 *   - the require() and the call in skin.js marked "LEGACY GADGET COMPATIBILITY"
 *   - the "legacyGadgets.js" entry in skin.json
 *   - resources/skins.citizen-tardis.wiki/legacy-gadgets.css
 *
 * Contents:
 *   1. moveHatnoteAboveInfobox: port of the mobile hatnote mover that lived in
 *      MediaWiki:Citizen.js (which is not loaded by this skin).
 *   2. scaleImageMaps: keeps image map links lined up with images that are
 *      shown smaller than their set size (the main page Transmat buttons).
 */

/**
 * @param {Object} deps
 * @param {Document} deps.document
 * @param {Window} deps.window
 * @param {HTMLElement} deps.bodyContent
 * @return {Object}
 */
function createLegacyGadgets( { document, window, bodyContent } ) {
	/** Matches the skin's mobile/tablet layout (below @min-width-breakpoint-desktop). */
	const MOBILE_QUERY = '(max-width: 1119.98px)';

	/**
	 * On mobile and tablet the infobox stops floating and fills the column, so a
	 * disambiguation hatnote ({{Dablink}}, .dabtag) placed after it in the lead
	 * ends up a full screen below the title. Move the hatnote to the top of the
	 * lead on narrow screens and back on wide ones.
	 *
	 * @return {void}
	 */
	function moveHatnoteAboveInfobox() {
		if ( !window || typeof window.matchMedia !== 'function' ) {
			return;
		}
		// The lead is the skin's section 0, or MobileFrontend's when it serves the mobile view.
		const lead = bodyContent.querySelector( '#citizen-tardis-section-0' ) ||
			bodyContent.querySelector( '.mf-section-0' ) ||
			bodyContent.querySelector( '.mw-parser-output' );
		const infobox = lead && lead.querySelector( ':scope > .portable-infobox' );
		const hatnote = infobox && lead.querySelector( ':scope > .portable-infobox ~ .dabtag' );
		if ( !hatnote ) {
			return;
		}
		const marker = document.createComment( 'citizen-tardis: dabtag' );
		hatnote.before( marker );

		// MobileFrontend also hoists the first paragraph above the infobox,
		// so aim for whichever of the two comes first.
		const firstParagraph = lead.querySelector( ':scope > p:not(.mw-empty-elt)' );
		const target = firstParagraph &&
			// eslint-disable-next-line no-bitwise
			( firstParagraph.compareDocumentPosition( infobox ) & document.DOCUMENT_POSITION_FOLLOWING ) ?
			firstParagraph : infobox;

		const mql = window.matchMedia( MOBILE_QUERY );
		const apply = () => {
			if ( mql.matches ) {
				target.before( hatnote );
			} else {
				marker.after( hatnote );
			}
		};
		apply();
		mql.addEventListener( 'change', apply );
	}

	/**
	 * Image map coordinates are fixed pixels for the image's set width. Rescale
	 * them whenever the image is displayed at another width.
	 *
	 * @return {void}
	 */
	function scaleImageMaps() {
		if ( !window || typeof window.ResizeObserver !== 'function' ) {
			return;
		}
		bodyContent.querySelectorAll( 'img[usemap]' ).forEach( ( img ) => {
			const name = img.getAttribute( 'usemap' ).replace( /^#/, '' );
			const map = Array.from( bodyContent.querySelectorAll( 'map' ) )
				.find( ( element ) => element.name === name );
			const setWidth = Number( img.getAttribute( 'width' ) );
			if ( !map || !setWidth ) {
				return;
			}
			const areas = Array.from( map.querySelectorAll( 'area[coords]' ) )
				.map( ( area ) => ( { area, coords: area.coords.split( ',' ).map( Number ) } ) );
			new window.ResizeObserver( () => {
				if ( !img.clientWidth ) {
					return;
				}
				const ratio = img.clientWidth / setWidth;
				areas.forEach( ( { area, coords } ) => {
					area.coords = coords.map( ( value ) => Math.round( value * ratio ) ).join( ',' );
				} );
			} ).observe( img );
		} );
	}

	/**
	 * @return {void}
	 */
	function init() {
		moveHatnoteAboveInfobox();
		scaleImageMaps();
	}

	return { init };
}

module.exports = { createLegacyGadgets };
