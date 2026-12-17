<?php
declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Hooks;

use MediaWiki\Linker\LinkRenderer;
use MediaWiki\Output\Hook\OutputPageBeforeHTMLHook;
use MediaWiki\Title\Title;
use WANObjectCache;

/**
 * Fills the main page's "Trending" row from the cache.
 *
 * The page keeps a fallback list inside <span class="tardis-trending-live">.
 * When the cache holds a fresh list (written by maintenance/setTrending.php),
 * this swaps it in on every request, so the parser cache never freezes it.
 */
class TrendingHooks implements OutputPageBeforeHTMLHook {

	public const CACHE_KEY_PARTS = [ 'citizen-tardis', 'trending' ];

	public function __construct(
		private readonly WANObjectCache $cache,
		private readonly LinkRenderer $linkRenderer
	) {
	}

	/**
	 * @param \MediaWiki\Output\OutputPage $out
	 * @param string &$text
	 */
	public function onOutputPageBeforeHTML( $out, &$text ): void {
		if ( !str_contains( $text, 'tardis-trending-live' ) || $out->getSkin()->getSkinName() !== 'citizen-tardis' ) {
			return;
		}
		$data = $this->cache->get( $this->cache->makeGlobalKey( ...self::CACHE_KEY_PARTS ) );
		if ( !is_array( $data ) || !is_array( $data['pages'] ?? null ) ) {
			return;
		}
		$links = [];
		foreach ( $data['pages'] as $page ) {
			$title = is_array( $page ) && is_string( $page[0] ?? null ) ? Title::newFromText( $page[0] ) : null;
			if ( $title && $title->exists() ) {
				$shown = is_string( $page[1] ?? null ) && $page[1] !== '' ? $page[1] : $title->getPrefixedText();
				$links[] = $this->linkRenderer->makeKnownLink( $title, $shown );
			}
		}
		if ( !$links ) {
			return;
		}
		$html = implode( ' · ', $links );
		$text = preg_replace_callback(
			'~(<span class="tardis-trending-live">).*?(</span>)~s',
			static fn ( array $m ) => $m[1] . $html . $m[2],
			$text,
			1
		);
	}
}
