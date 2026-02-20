# Genealogy

## TYPO3 v13 configuration note

For TYPO3 v13 projects, include this extension configuration via **Site Sets**:

- Site Management → Sites → your site → **Sets**
- Add `Genealogical Table` (set name: `kbm/genealogy`)

This set imports:

- `EXT:genealogy/Configuration/TypoScript/setup.typoscript`

Configuration values are edited per site via Site Set settings.

Legacy static template registration is still present for compatibility (`Genealogical Table` in template records), but the preferred TYPO3 v13 path is Site Sets.
Typo3 extension to manage genealogical data

- in development (february 2026)
