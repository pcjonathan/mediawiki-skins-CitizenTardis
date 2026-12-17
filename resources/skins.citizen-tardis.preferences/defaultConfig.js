const { PreferencesConfig } = require( './types.js' );

/**
 * Built-in default preferences configuration.
 * Uses the same schema as admin overrides from MediaWiki:CitizenTardis-preferences.json.
 *
 * @param {boolean} [isV4] Whether the v4 preview generation is active. Defaults
 *   to the root class; the docs reference generator passes it explicitly so it
 *   can render both channels from Node, where there is no DOM.
 * @return {PreferencesConfig} Default config with sections and preferences
 */
function getDefaultConfig( isV4 = document.documentElement.classList.contains( 'citizen-tardis-v4' ) ) {
	// Black ships as a theme on the preview channel; the legacy world
	// keeps the pure-black switch instead.
	// citizen-tardis-v4-remove — at the 4.0 flip, drop the isV4 parameter, inline the
	// v4 branches, and delete the pure-black entry.
	const themeOptions = [
		{ value: 'os', labelMsg: 'citizen-tardis-theme-os-label' },
		{ value: 'day', labelMsg: 'citizen-tardis-theme-day-label' },
		{ value: 'night', labelMsg: 'citizen-tardis-theme-night-label' }
	];
	if ( isV4 ) {
		themeOptions.push( { value: 'black', labelMsg: 'citizen-tardis-theme-black-label' } );
	}

	return {
		sections: {
			appearance: { labelMsg: 'citizen-tardis-preferences-section-appearance' },
			behavior: { labelMsg: 'citizen-tardis-preferences-section-behavior' }
		},
		preferences: {
			'skin-theme': {
				section: 'appearance',
				options: themeOptions,
				// The legacy world draws the themes as a segmented track of
				// icons. On v4 the ThemePicker claims skin-theme before a
				// widget type is read, so this type is inert there.
				type: isV4 ? 'radio' : 'segmented',
				// citizen-tardis-v4-remove
				...( isV4 ? {} : { variant: 'theme' } ),
				// v4 relabels this to just "Theme".
				// The legacy arm is deleted at the 4.0 flip when this
				// conditional collapses to the v4 value.
				labelMsg: isV4 ? 'citizen-tardis-theme-name-v4' : 'citizen-tardis-theme-name',
				visibilityCondition: 'always'
			},
			'citizen-tardis-feature-custom-font-size': {
				section: 'appearance',
				options: [
					{ value: 'small', labelMsg: 'citizen-tardis-feature-custom-font-size-small-label' },
					{ value: 'standard', labelMsg: 'citizen-tardis-feature-custom-font-size-standard-label' },
					{ value: 'large', labelMsg: 'citizen-tardis-feature-custom-font-size-large-label' },
					{ value: 'xlarge', labelMsg: 'citizen-tardis-feature-custom-font-size-xlarge-label' }
				],
				type: 'segmented',
				variant: 'font-size',
				labelMsg: 'citizen-tardis-feature-custom-font-size-name',
				visibilityCondition: 'always'
			},
			'citizen-tardis-feature-custom-width': {
				section: 'appearance',
				options: [
					{ value: 'standard', labelMsg: 'citizen-tardis-feature-custom-width-standard-label' },
					{ value: 'wide', labelMsg: 'citizen-tardis-feature-custom-width-wide-label' },
					{ value: 'full', labelMsg: 'citizen-tardis-feature-custom-width-full-label' }
				],
				type: 'segmented',
				variant: 'width',
				labelMsg: 'citizen-tardis-feature-custom-width-name',
				visibilityCondition: 'always'
			},
			// Switch preferences use short-form options (strings).
			// normalizeConfig() converts these to { value: '0' } / { value: '1' }.
			...( isV4 ? {} : {
				'citizen-tardis-feature-pure-black': {
					section: 'appearance',
					options: [ '0', '1' ],
					type: 'switch',
					labelMsg: 'citizen-tardis-feature-pure-black-name',
					descriptionMsg: 'citizen-tardis-feature-pure-black-description',
					visibilityCondition: 'dark-theme'
				}
			} ),
			'citizen-tardis-feature-roundels': {
				section: 'appearance',
				options: [ '0', '1' ],
				type: 'switch',
				labelMsg: 'citizen-tardis-feature-roundels-name',
				visibilityCondition: 'always'
			},
			'citizen-tardis-feature-autohide-navigation': {
				section: 'behavior',
				options: [ '0', '1' ],
				type: 'switch',
				labelMsg: 'citizen-tardis-feature-autohide-navigation-name',
				descriptionMsg: 'citizen-tardis-feature-autohide-navigation-description',
				visibilityCondition: 'tablet-viewport'
			},
			'citizen-tardis-feature-performance-mode': {
				section: 'behavior',
				options: [ '0', '1' ],
				type: 'switch',
				labelMsg: 'citizen-tardis-feature-performance-mode-name',
				descriptionMsg: 'citizen-tardis-feature-performance-mode-description',
				visibilityCondition: 'always'
			}
		}
	};
}

module.exports = getDefaultConfig;
