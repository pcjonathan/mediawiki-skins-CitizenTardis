<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis;

use BadMethodCallException;
use MediaWiki\Cache\GenderCache;
use MediaWiki\Config\Config;
use MediaWiki\Languages\LanguageConverterFactory;
use MediaWiki\Languages\LanguageNameUtils;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Permissions\PermissionManager;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisAsidePanelDeclared;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisAsidePanelLastModified;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisAsidePanelTableOfContents;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentBodyContent;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentFooter;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentMainMenu;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentPageAside;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentPageFooter;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentPageHeading;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentPageTools;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentSiteStats;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentStickyHeader;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentUserInfo;
use MediaWiki\Skins\CitizenTardis\Menu\NavigationMenuTransformer;
use MediaWiki\SpecialPage\SpecialPageFactory;
use MediaWiki\Title\Title;
use MediaWiki\User\TempUser\TempUserConfig;
use MediaWiki\User\UserFactory;
use MediaWiki\User\UserGroupManager;
use MediaWiki\User\UserIdentityLookup;
use MediaWiki\Utils\UrlUtils;
use MobileContext;
use SkinMustache;
use SkinTemplate;

/**
 * Skin subclass for CitizenTardis
 * @ingroup Skins
 */
class SkinCitizenTardis extends SkinMustache {

	private const CLIENTPREFS_THEME_MAP = [
		'auto' => 'os',
		'light' => 'day',
		'dark' => 'night'
	];

	private const DEFAULT_CLIENT_PREFS = [
		'skin-theme' => 'os',
		'citizen-tardis-feature-autohide-navigation' => '1',
		'citizen-tardis-feature-image-dimming' => '0',
		'citizen-tardis-feature-roundels' => '1',
		'citizen-tardis-feature-pure-black' => '0',
		'citizen-tardis-feature-custom-font-size' => 'standard',
		'citizen-tardis-feature-custom-width' => 'standard',
		'citizen-tardis-feature-performance-mode' => '1',
	];

	private const OPTIONAL_FONT_MODULES = [
		'CitizenTardisEnableCJKFonts' => 'skins.citizen-tardis.styles.fonts.cjk',
		'CitizenTardisEnableARFonts' => 'skins.citizen-tardis.styles.fonts.ar',
	];

	/** For caching purposes */
	private ?array $languages = null;

	/**
	 * Merged notification data (count, alert state, link target) returned by
	 * NavigationMenuTransformer from Echo's navigation links. Assigned while
	 * the navigation menus are built inside parent::getTemplateData(), so the
	 * value is ready by the time this skin assembles its own template data.
	 * Null when the user has no notifications portlet.
	 *
	 * Shape: count: int, href: string, prefs-href: string, has-unread: bool,
	 * placeholder-rows: bool[]
	 */
	private ?array $notificationData = null;

	/**
	 * Overrides template, styles and scripts module
	 *
	 * @inheritDoc
	 */
	public function __construct(
		private readonly UserFactory $userFactory,
		private readonly GenderCache $genderCache,
		private readonly UserIdentityLookup $userIdentityLookup,
		private readonly LanguageConverterFactory $languageConverterFactory,
		private readonly LanguageNameUtils $languageNameUtils,
		private readonly PermissionManager $permissionManager,
		private readonly UserGroupManager $userGroupManager,
		private readonly UrlUtils $urlUtils,
		private readonly TempUserConfig $tempUserConfig,
		private readonly SpecialPageFactory $specialPageFactory,
		// @phan-suppress-next-line PhanUndeclaredTypeParameter,PhanUndeclaredTypeProperty
		private readonly ?MobileContext $mfContext,
		array $options = []
	) {
		if ( !isset( $options['name'] ) ) {
			$options['name'] = 'citizen-tardis';
		}

		// Add skin-specific features that only modify the $options array.
		// OutputPage modifications (HTML classes, metadata) are deferred to
		// initPage() and getHtmlElementAttributes() so that they only run
		// when CitizenTardis is the active rendering skin. Without this separation,
		// Special:Preferences pollutes other skins' OutputPage when it
		// instantiates all registered skins to gather their configuration.
		$this->buildSkinFeatures( $options );
		parent::__construct( $options );
	}

	/**
	 * @inheritDoc
	 */
	public function initPage( OutputPage $out ): void {
		parent::initPage( $out );
		$this->addMetadata( $out, $this->getConfig() );
	}

	/**
	 * @inheritDoc
	 */
	public function getHtmlElementAttributes(): array {
		$attrs = parent::getHtmlElementAttributes();
		$config = $this->getConfig();
		$classes = [];

		// Default client preferences: on-wiki JSON defaults override the
		// built-in values; the deprecated $wgCitizenTardisThemeDefault sits
		// between them for skin-theme only.
		$defaults = self::DEFAULT_CLIENT_PREFS;

		// citizen-tardis-v4-remove — $wgCitizenTardisThemeDefault is deprecated in
		// favor of the skin-theme `default` in
		// MediaWiki:CitizenTardis-preferences.json. At the 4.0 flip delete this
		// block, CLIENTPREFS_THEME_MAP, the ThemeDefault entry in
		// skin.json and its section in docs/src/config/index.md. Nothing
		// else needs adding: the `skin-theme` entry in
		// DEFAULT_CLIENT_PREFS keeps serving the terminal fallback once
		// this block is gone, matching init.js's `|| 'os'`.
		$theme = $config->get( 'CitizenTardisThemeDefault' );
		if ( isset( self::CLIENTPREFS_THEME_MAP[$theme] ) ) {
			$defaults['skin-theme'] = self::CLIENTPREFS_THEME_MAP[$theme];
		} elseif ( is_string( $theme ) && preg_match( '/^[a-zA-Z0-9]+$/', $theme ) === 1 ) {
			// Theme values outside the legacy vocabulary — 'black' or a
			// wiki-defined theme — map straight to their clientpref class.
			// The charset mirrors the clientprefs value validation in
			// MediaWiki core (isValidFeatureValue in mediawiki.user.js);
			// keep the two in sync.
			$defaults['skin-theme'] = $theme;
		}

		foreach ( $this->getOnWikiDefaults() as $feature => $value ) {
			$defaults[$feature] = $value;
		}

		foreach ( $defaults as $feature => $value ) {
			$classes[] = $feature . '-clientpref-' . $value;
		}

		// Header position
		$headerPosition = $config->get( 'CitizenTardisHeaderPosition' );
		if ( !in_array( $headerPosition, [ 'left', 'right', 'top', 'bottom' ], true ) ) {
			$headerPosition = 'left';
		}
		$classes[] = 'citizen-tardis-header-position-' . $headerPosition;

		// Header position (mobile and tablet)
		$headerPositionMobile = $config->get( 'CitizenTardisHeaderPositionMobile' );
		if ( !in_array( $headerPositionMobile, [ 'top', 'bottom' ], true ) ) {
			$headerPositionMobile = 'bottom';
		}
		$classes[] = 'citizen-tardis-header-position-mobile-' . $headerPositionMobile;

		$attrs['class'] = trim( $attrs['class'] . ' ' . implode( ' ', $classes ) );

		// Cache-compat generation marker — travels with cached HTML so a future
		// compat slice can tell which era generated a stale page. Stamped
		// regardless of $wgCitizenTardisCompat: absence of the attribute has to mean
		// "older than the framework", so HTML generated while the flag was off
		// must still say which generation it belongs to.
		$marker = CompatSlices::getGenerationMarker( CompatSlices::getBasePath() );
		if ( $marker !== null ) {
			$attrs[CompatSlices::GENERATION_ATTRIBUTE] = $marker;
		}

		return $attrs;
	}

	/**
	 * Ensure CitizenTardis's own decoration runs after all SkinTemplateNavigation hooks
	 * @see T287622
	 *
	 * @param SkinTemplate $skin
	 * @param array &$content_navigation
	 */
	protected function runOnSkinTemplateNavigationHooks( SkinTemplate $skin, &$content_navigation ): void {
		parent::runOnSkinTemplateNavigationHooks( $skin, $content_navigation );
		$this->notificationData = ( new NavigationMenuTransformer( $this->specialPageFactory ) )
			->transform( $skin, $content_navigation );
	}

	/**
	 * Calls getLanguages with caching.
	 * From Vector 2022
	 */
	protected function getLanguagesCached(): array {
		if ( $this->languages === null ) {
			$this->languages = $this->getLanguages();
		}
		return $this->languages;
	}

	/**
	 * On-wiki gadget stylesheets that this skin replaces with its own CSS. They were
	 * written for older skins and fight this one, so they are dropped from the page.
	 */
	private const LEGACY_STYLE_MODULES = [ 'ext.gadget.modularStyles' ];

	/**
	 * Gadgets queues its stylesheets in BeforePageDisplay, which runs after the
	 * skin's own hooks; this runs later, before the page head is built.
	 * OutputPage has no way to remove a queued module, hence the bound closure.
	 */
	public function generateHTML() {
		$out = $this->getOutput();
		$drop = self::LEGACY_STYLE_MODULES;
		\Closure::bind( static function () use ( $out, $drop ) {
			foreach ( $drop as $module ) {
				unset( $out->mModuleStyles[$module] );
			}
		}, null, OutputPage::class )->__invoke();
		return parent::generateHTML();
	}

	/**
	 * @inheritDoc
	 */
	public function getTemplateData(): array {
		$parentData = parent::getTemplateData();
		self::polyfillFooterPortlets( $parentData );

		$config = $this->getConfig();
		$localizer = $this->getContext();
		$lang = $this->getLanguage();
		$out = $this->getOutput();
		$title = $this->getTitle();
		$user = $this->getUser();

		[ $sidebar, $pageToolsMenu ] = $this->extractPageToolsFromSidebar(
			$parentData['data-portlets-sidebar']
		);

		// Scope matches the .page-Main_Page.action-view main-page styles.
		// skin.mustache renders the page header after the content on the main
		// page so its bottom placement holds from the first streamed paint.
		$isMainPageView = $title->isMainPage() && $this->getActionName() === 'view';

		// Held in a variable because two decisions need it: the aside renders it
		// as a panel, and the scroll spy is queued only when it has sections.
		$tocPanel = new CitizenTardisAsidePanelTableOfContents(
			$parentData['data-toc'] ?? [],
			$localizer,
			$config
		);
		// Captured before the loop below runs the panel's getTemplateData(),
		// which decorates the section list in place. Asking afterwards reads
		// mutated state and only happens to give the same answer.
		$tocHasContent = $tocPanel->hasContent();

		$components = [
			'data-footer' => new CitizenTardisComponentFooter(
				$localizer,
				[
					'data-footer-places' => $parentData['data-portlets']['data-footer-places'] ?? [],
					'data-footer-icons' => $parentData['data-portlets']['data-footer-icons'] ?? [],
					'html-copyright' => $this->findFooterInfoHtml(
						$parentData['data-portlets']['data-footer-info'] ?? [],
						'footer-info-copyright'
					),
				]
			),
			'data-main-menu' => new CitizenTardisComponentMainMenu( $sidebar ),
			'data-page-footer' => new CitizenTardisComponentPageFooter(
				$localizer,
				$parentData['data-portlets']['data-footer-info'] ?? []
			),
			'data-page-heading' => new CitizenTardisComponentPageHeading(
				$this->userFactory,
				$this->genderCache,
				$this->userIdentityLookup,
				$this->languageConverterFactory,
				$lang,
				$localizer,
				$out,
				$title,
				$parentData['html-title-heading']
			),
			// Built-ins first: the container keeps the first panel with an id.
			'data-page-aside' => new CitizenTardisComponentPageAside( [
				new CitizenTardisAsidePanelLastModified(
					$localizer,
					$title,
					$parentData['data-last-modified']
				),
				$tocPanel,
				// The main page never renders the aside, so it skips the read.
				...( $isMainPageView ? [] : $this->getDeclaredAsidePanels() ),
			] ),
			'data-page-tools' => new CitizenTardisComponentPageTools(
				$config,
				$localizer,
				$title,
				$user,
				$this->permissionManager,
				count( $this->getLanguagesCached() ),
				$pageToolsMenu,
				// These portlets can be unindexed
				$parentData['data-portlets']['data-languages'] ?? [],
				$parentData['data-portlets']['data-variants'] ?? []
			),
			'data-site-stats' => new CitizenTardisComponentSiteStats(
				$config,
				$localizer,
				$lang,
				$this->languageNameUtils
			),
			'data-user-info' => new CitizenTardisComponentUserInfo(
				$this->userGroupManager,
				$lang,
				$localizer,
				$user,
				$this->tempUserConfig,
				$parentData['data-portlets']['data-user-page']
			),
			'data-sticky-header' => new CitizenTardisComponentStickyHeader(
				visualEditorTabPositionFirst: $this->isVisualEditorTabPositionFirst(
					$parentData['data-portlets']['data-views']
				),
				enableShare: $config->get( 'CitizenTardisEnableShare' ) && $title->exists() && $title->isContentPage()
			),
			'data-body-content' => new CitizenTardisComponentBodyContent(
				$parentData['html-body-content'],
				$this->shouldMakeSections( $config, $title )
			),
		];

		foreach ( $components as $key => $component ) {
			$parentData[$key] = $component->getTemplateData();
		}

		// The outline panel returns core's data enriched, nested under its own
		// `data-toc` key in the aside's panel entries. Removed so core's un-enriched
		// copy cannot survive at root, where a future partial opening
		// `{{#data-toc}}` outside `{{#is-toc}}` would silently render it in
		// place of the enriched one.
		unset( $parentData['data-toc'] );

		// TODO: Pass tagline through the component instead of reaching across template data
		$parentData['data-sticky-header']['html-sticky-header-tagline'] =
			$this->prepareStickyHeaderTagline( $parentData['data-page-heading']['html-tagline'] );

		// TODO: Pass the home icon through the component instead of injecting into logos data
		$parentData['data-logos']['icon-home'] = 'home';

		// Returned by NavigationMenuTransformer while the navigation menus were
		// built (inside parent::getTemplateData above). Drives the
		// notifications dropdown in Header.mustache.
		$parentData['data-notifications'] = $this->notificationData;

		$parentData['is-mainpage'] = $isMainPageView;

		// Core has no message for the associated-pages menu, so SkinComponentMenu
		// falls back to the raw menu name (T252727) and the heading reads
		// "associated-pages". Nobody saw that while the heading was
		// screen-reader-only in the bar; it is a visible row heading once the
		// menu moves into the overflow card. Matched on the fallback rather than
		// set outright, so a message added upstream would win.
		if ( ( $parentData['data-portlets']['data-associated-pages']['label'] ?? null ) === 'associated-pages' ) {
			$parentData['data-portlets']['data-associated-pages']['label'] =
				$this->msg( 'citizen-tardis-page-associated-pages' )->text();
		}

		// The column is worth its width only when something in it stays in
		// view: a column of flow panels alone is blank below the first screen.
		// The main page is a single-column layout of its own.
		$parentData['aside-enabled'] = !$isMainPageView
			&& $parentData['data-page-aside']['has-sticky-panels'];

		if ( $parentData['aside-enabled'] ) {
			// This body class depends on template data so it can't move to
			// getHtmlElementAttributes(). Safe here because getTemplateData()
			// only runs for the active rendering skin.
			$out->addBodyClasses( 'citizen-tardis-page-aside-enabled' );

			if ( $tocHasContent ) {
				$out->addModules( [ 'skins.citizen-tardis.toc' ] );
			}
		}

		return $parentData;
	}

	/**
	 * Extracts the page tools menu from the sidebar and returns both.
	 * From Vector 2022
	 *
	 * @return array [ $sidebar, $pageToolsMenu ]
	 */
	private function extractPageToolsFromSidebar( array $sidebar ): array {
		$restPortlets = $sidebar[ 'array-portlets-rest' ] ?? [];
		$pageToolsMenu = [];
		$toolboxMenuIndex = array_search(
			CitizenTardisComponentPageTools::TOOLBOX_ID,
			array_column(
				$restPortlets,
				'id'
			)
		);

		if ( $toolboxMenuIndex !== false ) {
			$pageToolsMenu = array_splice( $restPortlets, $toolboxMenuIndex, 1 );
			$sidebar['array-portlets-rest'] = $restPortlets;
		}

		return [ $sidebar, $pageToolsMenu ];
	}

	/**
	 * Check whether Visual Editor Tab Position is first
	 * From Vector 2022
	 */
	private function isVisualEditorTabPositionFirst( array $dataViews ): bool {
		foreach ( $dataViews[ 'array-items' ] as $item ) {
			if ( $item[ 'name' ] === 've-edit' ) {
				return true;
			}
			if ( $item[ 'name' ] === 'edit' ) {
				return false;
			}
		}
		return false;
	}

	/**
	 * Check if collapsible sections should be made
	 */
	private function shouldMakeSections( Config $config, Title $title ): bool {
		if (
			$config->get( 'CitizenTardisEnableCollapsibleSections' ) === false ||
			!$title->canExist() ||
			$title->isMainPage() ||
			!$title->isContentPage() ||
			$title->getContentModel() !== CONTENT_MODEL_WIKITEXT
		) {
			return false;
		}

		// If MF is installed, check if page is in mobile view and let MF do the formatting
		// @phan-suppress-next-line PhanUndeclaredClassMethod MobileFrontend is an optional dependency
		return $this->mfContext === null || !$this->mfContext->shouldDisplayMobileView();
	}

	/**
	 * Finds one item of the footer-info list by its element id.
	 *
	 * @param array $footerInfo Footer menu data (array-items of id/html)
	 * @param string $id Element id of the wanted item
	 * @return string The item's HTML, or an empty string
	 */
	private function findFooterInfoHtml( array $footerInfo, string $id ): string {
		foreach ( $footerInfo['array-items'] ?? [] as $item ) {
			if ( ( $item['id'] ?? '' ) === $id ) {
				return (string)( $item['html'] ?? '' );
			}
		}
		return '';
	}

	/**
	 * Per-preference defaults from MediaWiki:CitizenTardis-preferences.json.
	 *
	 * @return array<string, string> feature name => default value
	 */
	private function getOnWikiDefaults(): array {
		$data = $this->readOnWikiJsonPerView( PreferencesConfigProvider::PAGE_NAME );
		return $data === null ? [] : PreferencesConfigProvider::extractDefaults( $data );
	}

	/**
	 * Panels the wiki declares in MediaWiki:CitizenTardis-page-aside.json.
	 *
	 * A declared panel counts as having content when its module is loaded.
	 * Gadgets queues a gadget's module in BeforePageDisplay, after checking
	 * every condition the gadget sets, and core runs that hook before the
	 * skin renders — so by now the list is final. The filter also drops
	 * modules this page disallows by origin (site scripts on restricted
	 * special pages, safemode) and modules ResourceLoader does not know.
	 *
	 * @return CitizenTardisAsidePanelDeclared[]
	 */
	private function getDeclaredAsidePanels(): array {
		$data = $this->readOnWikiJsonPerView( CitizenTardisAsidePanelDeclared::PAGE_NAME );
		if ( $data === null ) {
			return [];
		}
		return CitizenTardisAsidePanelDeclared::fromConfig(
			$data,
			$this->getOutput()->getModules( true ),
			$this->getContext()
		);
	}

	/**
	 * A JSON page under the MediaWiki namespace, for a read on every page view.
	 *
	 * Read through MessageCache, which serves NS_MEDIAWIKI pages from its
	 * individual-page cache (APCu → WAN → DB), so the steady-state cost is a
	 * local-server-cache (APCu) lookup — measured ~44µs per request, and
	 * ~1ms on a wiki with no local server cache configured, where every
	 * view falls through to the WAN cache. Web edits invalidate promptly;
	 * an edit made from the CLI reaches php-fpm workers on the next local
	 * server cache cycle (or a restart). Never OnWikiJsonReader here: it
	 * reads the latest revision from the database every time. The service
	 * is resolved from the container and the class is never named because
	 * it cannot be type-hinted portably: MW 1.43 has a global MessageCache
	 * class, later versions namespace it.
	 *
	 * @param string $pageName Title text under the MediaWiki namespace
	 * @return ?array Null when the page is missing, empty or not a JSON object
	 */
	private function readOnWikiJsonPerView( string $pageName ): ?array {
		$services = MediaWikiServices::getInstance();
		$messageCache = $services->getMessageCache();
		// A disabled cache means the wiki is not serving MediaWiki-namespace
		// content at all ($wgUseDatabaseMessages off, or a load failure), so
		// there is no on-wiki page to honour. Asking anyway would also trip a
		// deprecation inside core: the individual-page cache key is built from
		// the main cache's hash, which a disabled cache never has.
		if ( $messageCache->isDisabled() ) {
			return null;
		}

		$text = $messageCache->getMsgFromNamespace(
			$pageName,
			$services->getContentLanguage()->getCode()
		);
		if ( !is_string( $text ) || $text === '' ) {
			return null;
		}
		$data = json_decode( $text, true );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Prepare the tagline for the sticky header
	 * Replace <a> elements with <span> elements because
	 * you can't nest <a> elements in <a> elements
	 */
	private static function prepareStickyHeaderTagline( string $tagline ): string {
		return preg_replace(
			[ '/<a\b[^>]*>/i', '/<\/a\s*>/i' ],
			[ '<span>', '</span>' ],
			$tagline
		) ?? $tagline;
	}

	/**
	 * Set up skin features that modify the constructor $options array.
	 * Only bodyClasses and styles belong here — OutputPage modifications
	 * are handled by initPage() and getHtmlElementAttributes().
	 */
	private function buildSkinFeatures( array &$options ): void {
		$config = $this->getConfig();
		$title = $this->getOutput()->getTitle();

		if ( $title !== null ) {
			// Collapsible sections
			if (
				$config->get( 'CitizenTardisEnableCollapsibleSections' ) === true &&
				$title->isContentPage()
			) {
				$options['bodyClasses'][] = 'citizen-tardis-sections-enabled';
			}
		}

		foreach ( self::OPTIONAL_FONT_MODULES as $configKey => $module ) {
			if ( $config->get( $configKey ) === true ) {
				$options['styles'][] = $module;
			}
		}
	}

	/**
	 * Adds metadata to the output page (theme-color and manifest)
	 */
	private function addMetadata( OutputPage $out, Config $config ): void {
		$out->addMeta( 'theme-color', $config->get( 'CitizenTardisThemeColor' ) );

		if (
			$config->get( 'CitizenTardisEnableManifest' ) !== true ||
			$config->get( MainConfigNames::GroupPermissions )['*']['read'] !== true
		) {
			return;
		}

		try {
			$href = $this->urlUtils->expand( wfAppendQuery( wfScript( 'api' ),
					[ 'action' => 'citizen-tardis-appmanifest' ] ), PROTO_RELATIVE );
		} catch ( BadMethodCallException ) {
			$href = '';
		}

		$out->addLink( [
			'rel' => 'manifest',
			'href' => $href,
		] );
	}

	/**
	 * Normalize a footer menu data array to the canonical CitizenTardis shape that
	 * Footer.mustache consumes.
	 *
	 * Different sources of footer menu data carry slightly different outer
	 * fields — SkinComponentFooter::formatFooterDataForCurrentSpec strips
	 * 'class' and injects 'className', whereas raw portlet output (from
	 * SkinComponentMenu via getPortletData) keeps 'class' and never sets
	 * 'className'. This helper standardises on CitizenTardis's expected shape so
	 * the template can render either source identically.
	 *
	 * @param array $data Source menu data (must include 'array-items' to be usable)
	 * @param bool $isIcons True for footer-icons (toggles 'noprint' className)
	 * @param string $id Canonical DOM id (e.g. 'footer-places')
	 * @return array Canonical CitizenTardis footer menu shape
	 */
	private static function normalizeFooterMenu( array $data, bool $isIcons, string $id ): array {
		return [
			'id' => $id,
			'className' => $isIcons ? 'noprint' : null,
			'array-items' => $data['array-items'] ?? [],
		];
	}

	/**
	 * Populate $parentData['data-portlets']['data-footer-{places,info,icons}']
	 * so CitizenTardis's templates can consume the modern portlet location on every
	 * supported MW version.
	 *
	 * Either-or strategy: if the portlet bucket already carries items
	 * (canonical source on MW 1.47+), keep it but normalize its shape.
	 * Otherwise, build it from the legacy $parentData['data-footer'].*
	 * slice (canonical source on MW 1.43–1.46). When both are empty, the
	 * key is set to [] so Mustache skips the empty <nav> render.
	 *
	 * Trade-off: on MW 1.43–1.46, an extension that uses
	 * SkinTemplateNavigation::Universal directly with a footer-* key would
	 * populate only the portlet bucket, and this strategy would then NOT
	 * fall back to the legacy bucket — so the built-in privacy/about/
	 * disclaimer links would be dropped. This is accepted as a rare edge
	 * case (the MW manual documents that the new hook "only applies to
	 * modern skins using that menu"). T426358 forward-compat for MW 1.47
	 * is the primary scope.
	 *
	 * @param array &$parentData The full parent template data array
	 */
	private static function polyfillFooterPortlets( array &$parentData ): void {
		if ( !isset( $parentData['data-portlets'] ) || !is_array( $parentData['data-portlets'] ) ) {
			$parentData['data-portlets'] = [];
		}

		$pairs = [
			[ 'data-footer-places', 'data-places', false, 'footer-places' ],
			[ 'data-footer-info', 'data-info', false, 'footer-info' ],
			[ 'data-footer-icons', 'data-icons', true, 'footer-icons' ],
		];

		foreach ( $pairs as [ $portletKey, $legacyKey, $isIcons, $id ] ) {
			$portlet = $parentData['data-portlets'][ $portletKey ] ?? null;
			$legacy = $parentData['data-footer'][ $legacyKey ] ?? null;

			if ( !empty( $portlet['array-items'] ) ) {
				$source = $portlet;
			} elseif ( !empty( $legacy['array-items'] ) ) {
				$source = $legacy;
			} else {
				$parentData['data-portlets'][ $portletKey ] = [];
				continue;
			}

			$parentData['data-portlets'][ $portletKey ] = self::normalizeFooterMenu( $source, $isIcons, $id );
		}
	}

}
