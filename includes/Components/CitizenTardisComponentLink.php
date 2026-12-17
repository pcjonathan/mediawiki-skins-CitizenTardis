<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Components;

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use MessageLocalizer;

/**
 * CitizenTardisComponentLink component
 */
class CitizenTardisComponentLink implements CitizenTardisComponent {

	public function __construct(
		private readonly string $href,
		private readonly string $text,
		private readonly ?string $icon = null,
		private readonly ?MessageLocalizer $localizer = null,
		private readonly ?string $accessKeyHint = null
	) {
	}

	public function getTemplateData(): array {
		$localizer = $this->localizer;
		$accessKeyHint = $this->accessKeyHint;
		$additionalAttributes = [];
		if ( $localizer ) {
			$msg = $localizer->msg( $accessKeyHint . '-label' );
			if ( $msg->exists() ) {
				$additionalAttributes[ 'aria-label' ] = $msg->text();
			}
		}
		return [
			'href' => $this->href,
			'icon' => $this->icon,
			'text' => $this->text,
			'array-attributes' => [
				[
					'key' => 'href',
					'value' => $this->href
				]
			],
			'html-attributes' => $localizer && $accessKeyHint ? Html::expandAttributes(
				Linker::tooltipAndAccesskeyAttribs(
					$accessKeyHint,
					[],
					[],
					$localizer
				) + $additionalAttributes
			) : '',
		];
	}
}
