<?php
declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Hooks;

use MediaWiki\Config\Config;
use MediaWiki\Hook\ParserAfterTidyHook;
use MediaWiki\Hook\ParserOptionsRegisterHook;
use MediaWiki\Page\Hook\ArticleParserOptionsHook;
use MediaWiki\Skins\CitizenTardis\Components\CitizenTardisComponentBodyContent;

/**
 * Wraps article sections when the page is parsed, so the result is stored in
 * the parser cache instead of being rebuilt on every view.
 *
 * Article views with this skin set a parser option of their own. It is part of
 * the parser cache key, so other skins keep sharing the plain cached HTML. The
 * skin still wraps at view time when the HTML arrives unwrapped (previews,
 * pages parsed without the option).
 */
class SectionHooks implements
	ParserOptionsRegisterHook,
	ArticleParserOptionsHook,
	ParserAfterTidyHook
{

	public const OPTION = 'citizentardissections';

	public function __construct(
		private readonly Config $config
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function onParserOptionsRegister( &$defaults, &$inCacheKey, &$lazyLoad ) {
		$defaults[self::OPTION] = false;
		$inCacheKey[self::OPTION] = true;
	}

	/**
	 * @inheritDoc
	 */
	public function onArticleParserOptions( $article, $popts ) {
		if ( $article->getContext()->getSkin()->getSkinName() !== 'citizen-tardis' ) {
			return;
		}
		$title = $article->getTitle();
		if (
			$this->config->get( 'CitizenTardisEnableCollapsibleSections' ) === false ||
			$title->isMainPage() ||
			!$title->isContentPage() ||
			$title->getContentModel() !== CONTENT_MODEL_WIKITEXT
		) {
			return;
		}
		$popts->setOption( self::OPTION, true );
	}

	/**
	 * @inheritDoc
	 */
	public function onParserAfterTidy( $parser, &$text ) {
		$popts = $parser->getOptions();
		if ( !$popts->getOption( self::OPTION ) || $popts->getInterfaceMessage() ) {
			return;
		}
		$text = CitizenTardisComponentBodyContent::wrapFragment( $text );
	}
}
