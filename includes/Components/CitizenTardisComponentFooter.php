<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Components;

use MessageLocalizer;

/**
 * CitizenTardisComponentFooter component
 *
 * Consumes the polyfilled $parentData['data-portlets'] footer slice
 * (data-footer-places, data-footer-icons) produced by
 * SkinCitizenTardis::polyfillFooterPortlets().
 */
class CitizenTardisComponentFooter implements CitizenTardisComponent {

	public function __construct(
		private readonly MessageLocalizer $localizer,
		private readonly array $footerPortlets
	) {
	}

	public function getTemplateData(): array {
		return [
			'data-footer-places' => $this->footerPortlets['data-footer-places'] ?? [],
			'data-footer-icons' => $this->footerPortlets['data-footer-icons'] ?? [],
			'html-copyright' => $this->footerPortlets['html-copyright'] ?? '',
			'msg-citizen-tardis-footer-desc' => $this->localizer
				->msg( 'citizen-tardis-footer-desc' )->inContentLanguage()->parse(),
			'msg-citizen-tardis-footer-tagline' => $this->localizer
				->msg( 'citizen-tardis-footer-tagline' )->inContentLanguage()->parse(),
		];
	}
}
