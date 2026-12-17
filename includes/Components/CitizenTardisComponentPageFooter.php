<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Components;

use MessageLocalizer;

/**
 * CitizenTardisComponentPageFooter component
 *
 * Consumes $parentData['data-portlets']['data-footer-info'] (polyfilled
 * by SkinCitizenTardis::polyfillFooterPortlets() for MW 1.43–1.46 compatibility).
 */
class CitizenTardisComponentPageFooter implements CitizenTardisComponent {

	public function __construct(
		private readonly MessageLocalizer $localizer,
		private readonly array $footerData
	) {
	}

	public function getTemplateData(): array {
		$footerData = $this->footerData;

		if ( !isset( $footerData['array-items'] ) ) {
			return $footerData;
		}

		foreach ( $footerData['array-items'] as &$item ) {
			$name = $item['name'] ?? '';
			$msg = $this->localizer->msg( 'citizen-tardis-page-info-' . $name );
			$item['label'] = $msg->exists() ? $msg->text() : ( $item['label'] ?? '' );
		}

		return $footerData;
	}
}
