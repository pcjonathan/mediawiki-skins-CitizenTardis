/**
 * Video lightbox for small EmbedVideo embeds (e.g. the clips in infoboxes).
 *
 * EmbedVideo shows a thumbnail and only creates the player when clicked. For
 * embeds narrower than MAX_INLINE_WIDTH, the click opens the video in a large
 * dialog instead of playing it in the small box. The dialog asks for the same
 * consent EmbedVideo does (its privacy notice) before loading the player, and
 * removes the player again when closed, which stops playback.
 *
 * @param {Object} deps
 * @param {Document} deps.document
 * @return {Object}
 */
function createVideoLightbox( { document } ) {
	const MAX_INLINE_WIDTH = 400;
	let dialog = null;

	/**
	 * @param {HTMLElement} figure
	 * @return {{ src: string, ratio: number }|null}
	 */
	function readConfig( figure ) {
		try {
			const config = JSON.parse( figure.dataset.mwIframeconfig || '{}' );
			if ( !config.src || !/^https:\/\//.test( config.src ) ) {
				return null;
			}
			const ratio = config.width && config.height ? config.width / config.height : 16 / 9;
			return { src: config.src, ratio };
		} catch ( e ) {
			return null;
		}
	}

	/**
	 * @return {HTMLDialogElement}
	 */
	function getDialog() {
		if ( dialog ) {
			return dialog;
		}
		dialog = document.createElement( 'dialog' );
		dialog.className = 'citizen-tardis-video-lightbox';
		dialog.addEventListener( 'close', () => {
			dialog.querySelector( '.citizen-tardis-video-lightbox__stage' ).textContent = '';
		} );
		// Clicking the backdrop (the dialog element itself, outside its content) closes it
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
		const header = document.createElement( 'div' );
		header.className = 'citizen-tardis-video-lightbox__header';
		const title = document.createElement( 'div' );
		title.className = 'citizen-tardis-video-lightbox__title';
		const close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'citizen-tardis-video-lightbox__close';
		close.setAttribute( 'aria-label', mw.msg( 'citizen-tardis-video-lightbox-close' ) );
		close.textContent = '×';
		close.addEventListener( 'click', () => dialog.close() );
		header.append( title, close );
		const stage = document.createElement( 'div' );
		stage.className = 'citizen-tardis-video-lightbox__stage';
		dialog.append( header, stage );
		document.body.append( dialog );
		return dialog;
	}

	/**
	 * @param {HTMLElement} stage
	 * @param {string} src
	 */
	function play( stage, src ) {
		const iframe = document.createElement( 'iframe' );
		iframe.src = src;
		iframe.setAttribute( 'allow', 'autoplay; fullscreen; encrypted-media; picture-in-picture' );
		iframe.setAttribute( 'allowfullscreen', '' );
		iframe.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
		stage.textContent = '';
		stage.append( iframe );
		iframe.focus();
	}

	/**
	 * @param {HTMLElement} figure
	 * @param {{ src: string, ratio: number }} config
	 */
	function open( figure, config ) {
		const box = getDialog();
		const titleText = figure.querySelector( '.embedvideo-loader__title' );
		box.querySelector( '.citizen-tardis-video-lightbox__title' ).textContent = titleText ? titleText.textContent : '';
		box.style.setProperty( '--citizen-tardis-video-ratio', String( config.ratio ) );

		const stage = box.querySelector( '.citizen-tardis-video-lightbox__stage' );
		stage.textContent = '';
		const thumb = figure.querySelector( '.embedvideo-thumbnail__image' );
		if ( thumb ) {
			const img = document.createElement( 'img' );
			img.src = thumb.currentSrc || thumb.src;
			img.alt = '';
			img.className = 'citizen-tardis-video-lightbox__thumb';
			stage.append( img );
		}

		// Same consent as EmbedVideo: show its privacy notice and load the player on request
		const notice = figure.querySelector( '.embedvideo-privacyNotice__content' );
		const consent = document.createElement( 'div' );
		consent.className = 'citizen-tardis-video-lightbox__consent';
		if ( notice ) {
			const text = notice.cloneNode( true );
			text.className = 'citizen-tardis-video-lightbox__notice';
			consent.append( text );
		}
		const playButton = document.createElement( 'button' );
		playButton.type = 'button';
		playButton.className = 'citizen-tardis-video-lightbox__play';
		playButton.textContent = '▶ ' + mw.msg( 'citizen-tardis-video-lightbox-play' );
		playButton.addEventListener( 'click', () => play( stage, config.src ) );
		consent.append( playButton );
		stage.append( consent );

		box.showModal();
		playButton.focus();
	}

	/**
	 * @param {Event} event
	 */
	function onActivate( event ) {
		if ( event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ' ) {
			return;
		}
		const loader = event.target.closest && event.target.closest( '.embedvideo-loader, .embedvideo-thumbnail' );
		const figure = loader && loader.closest( 'figure.embedvideo' );
		if ( !figure || figure.getBoundingClientRect().width > MAX_INLINE_WIDTH ) {
			return;
		}
		const config = readConfig( figure );
		if ( !config || typeof HTMLDialogElement !== 'function' ) {
			return;
		}
		// Capture phase on the document runs before EmbedVideo's own handler on the embed
		event.preventDefault();
		event.stopPropagation();
		open( figure, config );
	}

	/**
	 * @return {void}
	 */
	function init() {
		document.addEventListener( 'click', onActivate, true );
		document.addEventListener( 'keydown', onActivate, true );
	}

	return { init };
}

module.exports = { createVideoLightbox };
