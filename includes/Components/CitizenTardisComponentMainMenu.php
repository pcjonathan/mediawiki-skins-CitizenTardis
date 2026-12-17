<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Components;

/**
 * CitizenTardisComponentMainMenu component
 */
class CitizenTardisComponentMainMenu implements CitizenTardisComponent {

	public function __construct(
		private readonly array $sidebarData
	) {
	}

	public function getTemplateData(): array {
		return [
			'data-portlets-first' => (
				new CitizenTardisComponentMenu( $this->sidebarData['data-portlets-first'] )
			)->getTemplateData(),
			'array-portlets-rest' => array_map(
				static fn ( array $data ): array => ( new CitizenTardisComponentMenu( $data ) )->getTemplateData(),
				$this->sidebarData[ 'array-portlets-rest' ]
			)
		];
	}
}
