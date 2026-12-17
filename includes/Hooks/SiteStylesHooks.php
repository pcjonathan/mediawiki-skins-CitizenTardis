<?php

namespace MediaWiki\Skins\CitizenTardis\Hooks;

use MediaWiki\ResourceLoader\Hook\ResourceLoaderSiteStylesModulePagesHook;

/**
 * Keeps the shared on-wiki stylesheet out of this skin.
 *
 * MediaWiki:Common.css loads for every skin and carries rules written for
 * the older themes. This skin styles content itself, so only the
 * skin-specific page (MediaWiki:Citizen-tardis.css) is kept as an admin override.
 */
class SiteStylesHooks implements ResourceLoaderSiteStylesModulePagesHook {

	/**
	 * @param string $skin
	 * @param array &$pages
	 */
	public function onResourceLoaderSiteStylesModulePages( $skin, &$pages ): void {
		if ( $skin === 'citizen-tardis' ) {
			unset( $pages['MediaWiki:Common.css'] );
		}
	}
}
