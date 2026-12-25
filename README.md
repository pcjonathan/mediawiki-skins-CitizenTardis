# Citizen-Tardis

A fork of [Citizen](https://github.com/StarCitizenTools/mediawiki-skins-Citizen), the responsive MediaWiki skin with automatic light and dark themes, used by Tardis Wiki.

Citizen is licensed under GPL-3.0-or-later, and so is this fork. See LICENSE for the licence text and CREDITS.md for the upstream contributors.

Repository: https://github.com/pcjonathan/mediawiki-skins-CitizenTardis

## Requirements

MediaWiki 1.46 or later.

## Installation

Place this directory in `skins/Citizen-Tardis` and add the following to `LocalSettings.php`:

    wfLoadSkin( 'Citizen-Tardis' );

Options are the same as Citizen's, with the prefix `$wgCitizenTardis` instead of `$wgCitizen`, for example:

    $wgCitizenTardisHeaderPositionMobile = 'top';

## Site styles

The skin does not load `MediaWiki:Common.css`. Site-wide overrides for this skin go in `MediaWiki:Citizen-tardis.css`.

## Changes from Citizen

The fork is kept small so that upstream changes are easy to bring in.

* Renamed to Citizen-Tardis (skin key `citizen-tardis`, prefix `citizen-tardis-`), so it can run next to the stock Citizen skin and its on-wiki styles.
* Colours: a darker, bluer dark theme and a pale blue light theme.
* Main font: Nunito (SIL Open Font License, served from the skin; see `licenses/Nunito LICENSE`), with Citizen's Roboto Flex for scripts Nunito does not cover.
* Small video embeds open in a lightbox (`videoLightbox.js`).
* Optional "Roundels" background pattern, switched on or off in the preferences panel.
* Main page, menu footer bar and other Tardis Wiki styling in `resources/skins.citizen-tardis.wiki/`.
* "Image dimming" removed from the preferences panel.
* A fix for the table of contents highlighting the wrong section.
* `template-styles.css`: styles for the wiki's own templates, in place of the `modularStyles` gadget, which this skin does not load.
* `legacy-gadgets.css` and `legacyGadgets.js`: compatibility for older on-wiki gadgets. They are clearly marked and can be deleted when those gadgets are retired.
