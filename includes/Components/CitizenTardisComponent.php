<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\CitizenTardis\Components;

/**
 * Component interface for managing CitizenTardis-modified components
 *
 * @internal
 */
interface CitizenTardisComponent {

	public function getTemplateData(): array;
}
