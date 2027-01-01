# Genealogical Table (genealogy)

TYPO3 extension to manage family trees and show them on a website: people with their relatives, progeny and ancestors, events, photos and information sources.

![Page of a person](Documentation/Images/Person.png)

- Overview lists (surnames, givennames, places, ...), pages of people, progeny and ancestors, for all screen sizes
- Configurable privacy settings that hide the data of living people
- Editing form on the website, with a review in the backend
- Tools to tidy up and save a family tree, email notification service about birthdays and wedding days
- Labels in English and German

The extension [gy_gedcom](https://github.com/kbm1959/gy_gedcom) imports (version 5.5, 5.5.1, 5.5.5), exports (version 5.5.1, 5.5.5) and merges GEDCOM files.

## Requirements

- TYPO3 v13.4 or v14.3
- `sjbr/static-info-tables` (installed by Composer)

## Installation

```shell
composer require kbm/genealogy
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Then add the site set `Genealogical Table` (`kbm/genealogy`) to your site, and [create the first family tree](Documentation/Installation/Index.rst).

## Documentation

The manual on docs.typo3.org: https://docs.typo3.org/p/kbm/genealogy/main/en-us/

The same pages in this repository:

- [Introduction](Documentation/Introduction/Index.rst)
- [Installation](Documentation/Installation/Index.rst)
- Configuration: [plugin and pages](Documentation/Configuration/Plugin.rst), [site settings](Documentation/Configuration/SiteSettings.rst), [settings of a family tree](Documentation/Configuration/FamilyTree.rst), [privacy](Documentation/Configuration/Privacy.rst), [types of events and names](Documentation/Configuration/Types.rst), [languages](Documentation/Configuration/Languages.rst), [emails](Documentation/Configuration/Notifications.rst)
- For editors: [people](Documentation/Editor/People.rst), [names](Documentation/Editor/Names.rst), [events](Documentation/Editor/Events.rst), [addresses](Documentation/Editor/Addresses.rst), [sources](Documentation/Editor/Sources.rst), [photos and media files](Documentation/Editor/Media.rst)
- Editing on the website: [setup](Documentation/WebsiteEditing/Setup.rst), [form](Documentation/WebsiteEditing/Form.rst), [review](Documentation/WebsiteEditing/Review.rst)
- [Tidying up and saving](Documentation/Maintenance/Index.rst)
- [Developer](Documentation/Developer/Index.rst)
- [Updates](Documentation/Updates/Index.rst): please read this page before you update the extension
- [Known problems](Documentation/KnownProblems/Index.rst)
- [Change log](Documentation/ChangeLog/Index.rst)
