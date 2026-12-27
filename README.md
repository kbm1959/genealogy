# Genealogy

## TYPO3 v13 configuration note

For TYPO3 v13 projects, include this extension configuration via **Site Sets**:

- Site Management → Sites → your site → **Sets**
- Add `Genealogical Table` (set name: `kbm/genealogy`)

This set imports:

- `EXT:genealogy/Configuration/TypoScript/setup.typoscript`

Configuration values are edited per site via Site Set settings.

Legacy static template registration is still present for compatibility (`Genealogical Table` in template records), but the preferred TYPO3 v13 path is Site Sets.

## Search for mother, father and partners in the backend

While typing, only people with a suitable age at the birth of the person are suggested as mother or father. As partners, only people with a suitable age difference (older or younger) and people without a birth year are suggested. The values can be changed in the page TSconfig of a folder (page properties → Resources), for example:

```
tx_genealogy {
    restrictMotherSearch = 1
    MotherMinAge = 14
    MotherMaxAge = 55

    restrictFatherSearch = 0

    restrictPartnerSearch = 1
    maxPartnerAgeDifference = 30
}
```

The default values are in `Configuration/page.tsconfig`.

## Website settings of a family tree

These site settings can be overridden for a single family tree in the page TSconfig of its main folder:

```
tx_genealogy {
    # Hide the data of people who died less than 10 years ago or, without a year of death, were born less than 110 years ago
    privacyEnabled = 1
    privacyDeathAgo = 10
    privacyBirthAgo = 110
    # 1: show the name of hidden people, 0: only the note that the data may not be viewed
    showNameOfHiddenPerson = 1

    # People without a year of death are considered to be alive up to this age
    aliveMaxAge = 100

    # Lists: entries per page, and show the search box if there are more entries than this
    listTopicsPerPage = 50
    searchBoxMinItemsToDisplay = 26
}
```

A setting that is missing in the folder keeps the value of the site.

With `privacyEnabled = 1`, hidden people are still part of all lists, counts and family views, in the same order as without privacy. Instead of their data, the note that the data may not be viewed is displayed. `showNameOfHiddenPerson` decides whether their name is displayed above it (`1`) or only the note (`0`). There is never a link to the person.

Please note: with `showNameOfHiddenPerson = 1`, the lists by birth year, place and profession show which year, place or profession a hidden person belongs to.

A search finds hidden people only if their names are displayed, and never with digits, because the search includes the birth date.

The pages of a person always use the settings of the folder that contains the person. If a list shows several folders, the strictest privacy settings of these folders apply, and the other settings are taken from the site.

Typo3 extension to manage genealogical data

- in development (february 2026)
