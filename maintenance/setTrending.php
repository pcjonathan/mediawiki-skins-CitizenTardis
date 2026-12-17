<?php
/**
 * Stores the list of trending articles shown on the main page.
 *
 * Reads a JSON list of [ "Page title", "Shown text" ] pairs from standard input and
 * keeps it in the main cache for a few days. If nothing refreshes it, the main page
 * quietly falls back to the list written on the wiki.
 *
 * Usage: php maintenance/run.php skins/Citizen-Tardis/maintenance/setTrending.php [--ttl SECONDS] [--clear]
 */

use MediaWiki\Maintenance\Maintenance;
use MediaWiki\Skins\CitizenTardis\Hooks\TrendingHooks;
use MediaWiki\Title\Title;

// @codeCoverageIgnoreStart
$IP = getenv( 'MW_INSTALL_PATH' ) ?: __DIR__ . '/../../..';
require_once "$IP/maintenance/Maintenance.php";
// @codeCoverageIgnoreEnd

class SetTrending extends Maintenance {
	public function __construct() {
		parent::__construct();
		$this->addDescription( 'Store the trending articles list read from standard input as JSON' );
		$this->addOption( 'ttl', 'Seconds to keep the list (default 259200, three days)', false, true );
		$this->addOption( 'clear', 'Remove the stored list instead' );
		$this->addOption( 'show', 'Print the stored list instead' );
	}

	public function execute() {
		$cache = $this->getServiceContainer()->getMainWANObjectCache();
		$key = $cache->makeGlobalKey( ...TrendingHooks::CACHE_KEY_PARTS );
		if ( $this->hasOption( 'show' ) ) {
			$this->output( json_encode( $cache->get( $key ) ) . "
" );
			return;
		}
		if ( $this->hasOption( 'clear' ) ) {
			$cache->delete( $key );
			$this->output( "Cleared\n" );
			return;
		}
		$list = json_decode( (string)stream_get_contents( STDIN ), true );
		if ( !is_array( $list ) || !$list || count( $list ) > 12 ) {
			$this->fatalError( 'Expected a JSON list of 1 to 12 [title, shown text] pairs' );
		}
		$pages = [];
		foreach ( $list as $item ) {
			if ( !is_array( $item ) || !is_string( $item[0] ?? null ) || $item[0] === '' ) {
				$this->fatalError( 'Every entry must be [title, shown text]' );
			}
			$pages[] = [ $item[0], is_string( $item[1] ?? null ) ? $item[1] : '' ];
		}
		$cache->set( $key, [ 'updated' => wfTimestampNow(), 'pages' => $pages ], (int)$this->getOption( 'ttl', 259200 ) );
		$this->output( 'Stored ' . count( $pages ) . " pages\n" );
	}

	/**
	 * The trending row is filled in when the page is rendered, so the main page
	 * HTML cached for logged-out readers (CDN) has to be purged to show a new list.
	 */
	private function purgeMainPage(): void {
		$this->getServiceContainer()->getHtmlCacheUpdater()->purgeTitleUrls(
			[ Title::newMainPage() ],
			\MediaWiki\Cache\HTMLCacheUpdater::PURGE_INTENT_TXROUND_REFLECTED
		);
	}
}

// @codeCoverageIgnoreStart
$maintClass = SetTrending::class;
require_once RUN_MAINTENANCE_IF_MAIN;
// @codeCoverageIgnoreEnd
