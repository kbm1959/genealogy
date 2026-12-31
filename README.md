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
    # 1: show the sources at the end of the page of a person, 0: do not show them (default)
    showSources = 1
    # 1: show the comments of places, names and professions when the mouse is over them, 0: do not show them (default)
    showCommentsAsTitleTag = 1
    # 1: show the link [ref] to the further explanation of surnames, given names and places, 0: do not show it (default)
    showReferenceLink = 1

    # People without a year of death are considered to be alive up to this age, unless "Deceased, year unknown" is checked
    aliveMaxAge = 100

    # Lists: entries per page, and show the search box if there are more entries than this
    listTopicsPerPage = 50
    searchBoxMinItemsToDisplay = 26
}
```

A setting that is missing in the folder keeps the value of the site.

With `showCommentsAsTitleTag = 1`, some texts with a comment are underlined with dots, and the comment appears when the mouse is over them:

- in the overview lists: surnames, given names, places and professions
- in the data at the top of a person's page: titles, given names, surname, name additions, places and the profession

At places, only the city is underlined. Comments with more than 1000 characters are shortened. The comments of people, partnerships, events, further names and further relations are always part of the page as normal text. Please check the comments before you switch this on, because everybody can read them. Devices without a mouse, like smartphones, do not show them.

### Further explanation of surnames, given names and places

The comment of a surname, given name or place is a short note. The form in the backend accepts at most 100 characters. Longer comments of older records and of GEDCOM files are kept until somebody edits them.

A longer text belongs in a source:

1. Create a source with the title, author and publication. Enter the text as its comment, and a link if there is one.
2. Select it in the field "Source with further explanation" of the surname, given name or place.

With `showReferenceLink = 1`, the link [ref] appears behind the name or place, in the same overview lists and data as the comments above. It opens a new browser tab with the title, author, publication, archive, call number, comment and link of the source. The setting does not depend on `showCommentsAsTitleTag`.

Everybody can read these pages, **including the comment of the source**. So do not enter notes for editors there, and only publish texts you are allowed to publish. Without the setting, or without a visible source, the pages show nothing.

After an update of the extension, clear the caches and run "Analyze Database Structure" in the maintenance module, because the tables of surnames, given names and places have one new column each. Editors without admin rights need these fields in the "Allowed excludefields" of their user group.

With `privacyEnabled = 1`, hidden people are still part of all lists, counts and family views, in the same order as without privacy. Instead of their data, the note that the data may not be viewed is displayed. `showNameOfHiddenPerson` decides whether their name is displayed above it (`1`) or only the note (`0`). There is never a link to the person.

Please note: with `showNameOfHiddenPerson = 1`, the lists by birth year, place and profession show which year, place or profession a hidden person belongs to.

A search finds hidden people only if their names are displayed, and never with digits, because the search includes the birth date.

The pages of a person always use the settings of the folder that contains the person. If a list shows several folders, the strictest privacy settings of these folders apply, and the other settings are taken from the site.

## Colors

Three colors can be changed in the site settings ("Site Management > Settings"), or with TypoScript:

```
plugin.tx_genealogy_topicindex.settings {
    # Links
    linkColor = #995c06
    # Title bars, for example "Children" on the page of a person: background and text
    barBackgroundColor = #e9ecef
    barTextColor = #995c06
}
```

These are the default values. They apply to all family trees of the site. Links in a title bar have the color of its text. Links that look like buttons keep their own colors. Links are underlined only while the mouse is over them or if they are selected with the keyboard.

## Precision of dates

A small icon shows if the date of a birth, baptism, death, burial, marriage, divorce or event is not exact: before, after, between, about, calculated, estimated or a timespan. It is in front of the date, or between the two dates of a period. Exact dates have no icon. If only one date of a timespan is known, the icon means "from" or "until". The meaning appears when the mouse is over the icon. On phones and in print, a line at the end of the page explains the icons it contains.

## Sorting of progeny and ancestors

Visitors can change the sorting with the dropdown "Sorting" above the list. The first sorting is the one selected in the plugin.

- **Progeny:** "Families" shows each person followed by their own progeny, "Generations" all children, then all grandchildren and so on.
- **Ancestors:** "Parents" shows each person followed by their own ancestors. "Generations" all parents, then all grandparents and so on, which is the order of the Kekulé numbers. The former plugin setting "Kekule" had the same order and now works like "Generations".

## Events

The tab "Events" in the form of a person contains everything with a date or place that has no fields of its own, for example an emigration, a confirmation or the years in a profession. The form of a partnership has the same tab for events of the couple, for example the engagement. The website shows the events on the page of the person, ordered by date. People hidden by the privacy settings show no events.

The types of the events are configured in the page TSconfig. The default list is in `Configuration/page.tsconfig`. The main folder of a family tree can change it:

```
tx_genealogy.eventTypes {
    # Events of a person
    person {
        # A new type
        pilgrimage.label = Pilgrimage

        # Another label for an existing type
        census.label = Population register

        # Do not offer this type any more. Existing events of this type remain.
        ordination.disabled = 1
    }

    # Events of a couple
    couple {
        golden_wedding.label = Golden wedding
    }
}
```

The name before the dot is stored in the event (up to 60 letters, digits and underscores), so it should not be changed later. `label` can be a text or a reference to a language file (`LLL:EXT:...`). `gedcom` is the tag for GEDCOM files, for example `CENS`; types without a tag are general events there.

The type "Other" always exists. Its events can have a name of their own.

The form on the website has the tab "Events", too. Events of a couple are part of the partnership in the tab "Partners". One form can add up to 5 events of the person and 2 events to each partnership. Afterwards, more events can be added.

## Civil and church weddings

A partnership has fields for one main wedding. "Type of wedding" tells whether its date belongs to the civil or the church wedding, also if only one of them is known. A second wedding is an event of the couple with the type "Civil wedding" or "Church wedding", with its own date, place, source and comment. The website shows it directly below the main wedding.

The names of these two event types (`civil_wedding` and `church_wedding`) are fixed, because GEDCOM files need them. Their labels can be changed like those of all other types; the label is also used for the main wedding on the website.

## Addresses

The address of a person consists of the street, a place and these optional details:

- **ZIP code of the address:** only needed if the place has no zip code, or if a city has more than one. It takes precedence over the zip code of the place. So one place is enough for a big city: leave its zip code empty and enter the zip code at the addresses. Any text is possible, for example "01067" or "SW1A 1AA".
- **Latitude and longitude:** the position of the house. Without them, the city is linked to the map instead, if the place has coordinates.

The website shows the complete address only if "Address in use" is active, with a link to OpenStreetMap at the title "Address" if the address has coordinates of its own. Zip codes only appear in addresses, not at births, marriages and other events.

On the page of a person, the cities in the details and events of this person are linked to the map, too, if the places have coordinates. For relatives, only the cities of weddings are linked.

Both forms, in the backend and on the website, make moving easier:

- A button takes over the address of a partner or parent, if it is in use. On the website, only people the editor may see are offered.
- "The person has moved: keep the old address as a residence event" adds the old address to the events, with the type "Residence", if you enter a new one. Without this mark, the change is a correction of the old address.

### Former addresses

The address is always the place where the person lives now. If "Address in use" is switched off, saving turns the address into an event of the type "Residence" and empties its fields. This also happens if a new address is entered without this mark. If the person already has the same residence, no second event is added. Nothing happens if the type "Residence" is disabled in the page TSconfig.

### Places of stay

Former places of residence are events of the type "Residence". They should have a time with its precision, for example a timespan from 1950 to 1963. The text of the event can contain the street. The page of a person shows them in the line "Places of stay", ordered by time, with the date, the street, the place and the comment. Residences without a year follow at the end. The box "Events" does not repeat them.

The overview list "Living places", the cards of relatives and the pages with progeny and ancestors show the city of the current address and the places of all residences, without dates and streets.

### Notes

If an address changes and its coordinates do not, the old coordinates are removed.

After an update of the extension, run "Analyze Database Structure" in the maintenance module, because the table of people has three new columns. Editors without admin rights need the new fields in the "Allowed excludefields" of their user group.

## Call name and nickname

The call name (German: Rufname) is the given name a person is called by, if this is not the first one. The form of a person only offers the given names of the person. The title of a person's page shows the call name in semi-bold type, with the tooltip "Call name". If there are several given names and no call name, the first given name is emphasized without a tooltip.

A name that is not one of the given names, for example "Hannes" for "Johannes", belongs in the field "Nickname".

If a given name is removed from a person, the call name is removed as well. If the record of a given name is renamed, the call name changes with it.

After an update of the extension, clear the caches and run "Analyze Database Structure" in the maintenance module. Editors without admin rights need the new field in the "Allowed excludefields" of their user group.

## Further names

The tab "Person" in the form of a person has a list for further names, for example an alias, the name after an immigration or the name of a farm. The surname at birth, the married name and the nickname have fields of their own. The website shows the further names below the name of the person, for example "Also known as: Johann Muster". The search for people finds them, too. The list of surnames only contains the surnames at birth.

The types are configured in the page TSconfig, in the same way as the types of the events:

```
tx_genealogy.nameTypes {
    # A new type
    pen_name.label = Pen name

    # Do not offer this type any more. Existing names of this type remain.
    house_name.disabled = 1
}
```

`gedcom` is the type of the name in GEDCOM files, for example `aka`. The type "Other name" always exists.

Hidden people are only found by a further name if their names are displayed.

## Sources

A source has a name, author, publication (publisher, place and year), archive, call number, comment and link. These fields are edited in the backend only, because many people can share a source. On the website, editors choose a source by its name.

### Source details

A source like a church register is used for many people. The source details say where to find the entry for one of them: page or number, quote, link and comment, for example "174/67" in the source "Hermeskeil". They belong to a single use of the source: the name at birth, birth, baptism, death or burial of a person, the marriage or divorce of a couple, an event or a further name.

1. Enter the sources in their fields, for example at the birth, at an event or at the marriage. The name at birth has a field for its own sources, too.
2. Save the form.
3. Add the details in the tab "Sources". The field "Belongs to" lists every source of the form with its place, for example "Person: Birth – Hermeskeil" or "Partner Muster, Helene: Marriage – Hermeskeil". Several details for the same source are possible, for example for two pages.

In the backend, every partnership has a tab "Sources" of its own for its marriage, divorce and events. On the website, the tab "Sources" of the person contains all of them. There, sources entered in the form can be used at once, without saving first. Only the sources of a new partnership, event or further name can get details after it was saved. One form can add up to 5 source details.

If a source is removed from its field, or if an event or further name is deleted, the details are deleted, too. Details changed at the same time are kept, and their source stays in the field.

### Sources on the website

With the setting `showSources = 1` (site settings or page TSconfig of a family tree), the page of a person has a closed box "Sources" below the events and media files. It lists the sources of the names, dates, events and marriages, and the general sources of the person. The box is switched off by default, because sources can name private people. People hidden by the privacy policy have no page and therefore no box. The sources of a marriage are missing if the partner is hidden. The box also shows the page or number, the quote and the link of the source details. The comments of a source and of source details are not shown there. The only exception is a source that explains a surname, given name or place, see "Further explanation of surnames, given names and places".

## Media files

A person can have up to 10 additional media files, for example PDF documents, videos or audio recordings (tab "Media" of the backend form). Each file can have a poster, a small image. The page of the person shows the files in a closed box "Media" with poster, title, description, size and date. The poster and the title open the file. Videos and audio files without a poster have a player.

Title, description and date belong to the file: open them with the pencil icon next to the file. The title and description can also be entered at the person.

Files uploaded in the backend form of a person are saved in `tx_genealogy.mediaFolder` (page TSconfig), if the user may write there. The folder is created if it does not exist. Backend users who are no administrators need the field "Poster" of the table "File Reference" in their "Allowed excludefields" to add posters.

## Several languages

The labels of the website and the backend exist in English and German. On the website, they follow the language of the site (Site Management → Sites → your site → **Languages**), in the backend, the language of the backend user. The names of countries and regions, the titles of lists and the types of events follow the language, too.

The records themselves are not translated: names, places, professions, sources and comments appear in every language as they were entered. There is only one record for each person, and editors can use the form on the website in any language.

### Add a language to a website

1. Add the language to the site and choose the **fallback type** "fallback" with the default language as fallback. The plugins then also work in the new language without a translation.
2. Translate the pages: their titles in the menu, and the destination page of the plugin, too.
3. With the fallback types "strict" and "free", TYPO3 only shows translated content elements. Translate the plugins on all pages in this case, otherwise these pages are empty.
4. For German names of countries and regions, install the extension `static_info_tables_de` (for example `jambagecom/static-info-tables-de`) in a version for your TYPO3. Without it, the names are English.

A language menu that keeps the displayed person needs the parameters of the page:

```
page.10.dataProcessing.50 = language-menu
page.10.dataProcessing.50 {
    as = languageMenu
    addQueryString = untrusted
    addQueryString.exclude = cHash
}
```

Use it only if `$GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['enforceValidation']` is active, as in new TYPO3 installations. Otherwise, unknown parameters of a visitor can get into the links of a cached page.

### Translate the labels

The German texts are in files like `de.locallang.xlf` next to the English files. For a further language, copy them with the prefix of this language, for example `fr.locallang.xlf`. To change single texts in your project only, use `$GLOBALS['TYPO3_CONF_VARS']['SYS']['locallangXMLOverride']` in TYPO3 v13 or `$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']` in TYPO3 v14.

This script finds missing, outdated and unknown texts. It accepts the directories of several extensions:

`php Tests/checkLanguageFiles.php . ../gy_gedcom`

Texts for the developer or administrator, like the upgrade wizards, are only in English.

### Columns of older versions

Earlier versions offered translations of the records, but the website did not support them. The database columns `l10n_parent`, `l10n_state` and `l10n_diffsource` of the tables of this extension are not needed any more and can be removed with "Analyze Database Structure". The column `sys_language_uid` stays: translated records of earlier versions are not displayed.

## Editing on the website

Website users can edit people, their further names, source details, parents, partnerships, events and photos, and add new people if their user group is listed in the page TSconfig of the main folder:

```
tx_genealogy {
    # Changes of these user groups have to be accepted in the backend (uids, separated by commas)
    editGroups = 3
    # Changes of these user groups are saved directly
    editWithoutReviewGroups = 4
    # Folder for uploaded photos and media files (optional), for example an own one for each family tree
    mediaFolder = 1:/genealogy/images/molter_eiden/
}
```

Nobody may edit by default. Editors find the link "Edit" on the page of a person, but only if the privacy settings allow them to see this person. To switch off privacy for the editors:

```
[3 in frontend.user.userGroupIds]
    tx_genealogy.privacyEnabled = 0
[end]
```

Do not use conditions with the uid or name of a single user: TYPO3 caches the pages for each combination of user groups, not for each user.

Supervisors accept or reject the changes in the backend module "Genealogy maintenance". They need access to the module, a mount point for the family tree, the permission to edit content there and the permission to modify all tables of the extension, because accepted changes may create new places, sources, names and so on. They also need all fields of these tables in the "Allowed excludefields" of their backend user group. If a permission is missing, the change is not saved and the module names the missing fields.

The list "All changes" is grouped by day and can be filtered by editor, reviewer ("Checked by"), time range and number of entries. Entries are never deleted automatically.

Editors choose parents and partners from the existing people. For all other fields, existing entries are suggested, and new entries are created as soon as the change is accepted. The backend module shows these new entries.

### New names, professions, places, sources, titles, name additions and denominations

The button "+" next to these fields opens a window in which a new entry can be described with all its fields, like in the backend. A place, surname or given name can also get a source with further explanations: the button "+" of this field opens a second window on top of the first one. The windows list similar entries that already exist, so an editor can use one of them instead.

- Nothing is created before the change is saved or accepted. The backend module and the log contain all fields of the new entries.
- A new place needs a country, also in the backend form. A place that is only typed into a field, without the window, still has none.
- If the country of a place changes in the backend, a region that is not part of the new country is emptied.
- The page TSconfig of the main folder can contain a default country, and also a region, for new places. The values are the uids of the tables `static_countries` and `static_country_zones`. They are used in the backend form and in the window on the website. Without this setting, the backend form starts with Germany, and the window without a country. Example for the United States:

  ```
  TCAdefaults.tx_genealogy_domain_model_location {
      country = 220
      region =
  }
  ```

- Two entries can not have the same label, for example `54411 Hermeskeil (DEU, RP)`. A place with the same name needs another ZIP code, country or region.
- If the same entry was created after a change was proposed, the existing one is used and the module shows a warning.
- With one form, up to five new entries of each kind can be described.
- Existing entries can only be changed in the backend.
- The windows need JavaScript.

### New people

The link "Add a person" is next to "Edit". Editors choose how the new person is related to the displayed one: father, mother, brother, sister, partner, son or daughter. They get the same form as for editing, with the relationship already filled in, and with the gender except for partners. Only choices that make sense appear: father and mother if they are missing, brother and sister if a parent is known, partner, son and daughter if the person is or became old enough (`MotherMinAge` and `FatherMinAge`, see above). A brother or sister starts with the same parents, which can be changed for half-siblings. If a person with the same name and a similar year of birth exists, they have to confirm that the new person is someone else. The backend module also shows such people to the supervisor, including those hidden by the privacy settings. The person is created as soon as the supervisor accepts the proposal.

### Photos

Editors can upload JPEG, PNG and WebP photos, edit the descriptions, change the order and remove photos. The format, width and height of a photo are never changed. Hidden data like the position of the camera is removed. The image data is not touched, except for JPEG photos that have to be rotated: ImageMagick or GraphicsMagick saves them again with the same quality. The size of an upload is limited to 15 MB, or less if `upload_max_filesize` or `post_max_size` of PHP are lower.

Each photo has a title (required), a description, an alternative text for people with disabilities and a date. They are stored in the metadata of the file, so they are the same for all people with this photo. An empty alternative text becomes a copy of the description, or of the title if there is no description, also in the backend. If a photo without title is added in the backend form of a person, the texts entered there are saved in the file, too. If no date is entered for a new photo, the date saved by the camera (EXIF) is used, also for uploads in the backend. Dates can be incomplete: `24.12.1985`, `12.1985`, `1985` or `ca. 1985`.

Until a proposal is accepted, its photos are in `var/genealogy/photos/`, which is not accessible from the web. If the website is moved to another server, copy this folder, too. Photos without an open proposal are deleted there after a day. Accepted photos are copied to `mediaFolder`. Removing a photo from a person does not delete the file.

Supervisors who are no administrators additionally need the permission to modify "File Reference" (`sys_file_reference`) and "File Metadata" (`sys_file_metadata`), all allowed excludefields of the title, description, alternative text and date in both tables, the file permissions to read and write files, and a file mount that contains `mediaFolder`.

### Log

All changes, including rejected ones and those saved directly, are stored in the table `tx_genealogy_changerequest` with the old and new values, the editor and the supervisor. The table can not be edited in the backend. After an update of the extension, create it with "Analyze Database Structure" in the maintenance module.

## Tidying up and saving a family tree

Administrators find five more functions in the menu at the top of the backend module "Genealogy maintenance". The family tree is chosen on the page. For orphaned records and possible duplicates, a second menu contains the kinds of records with their numbers. Other backend users only see the changes from the website. The functions work in the live workspace.

### Orphaned records

The report shows:

- people without name, relatives and any other information except dates,
- records that belong to nobody, for example events of a missing person,
- places, names, sources, professions and so on that nobody uses,
- broken connections, and partnerships with only one person,
- people without connection to the biggest group of relatives.

The first three can be selected and deleted. They can be restored, for example with the module "Recycler". Entries used in open proposals from the website count as used.

### Possible duplicates

The report shows names, places, professions, sources and so on with the same or a similar spelling, for example "Müller" and "Mueller" or "Josef" and "Joseph". Places are only duplicates if ZIP code, country and region do not contradict each other. To merge entries, choose the one to keep. All references move to it, also those in open proposals. It gets all comments and the values it does not have yet, and the call names and titles of the people are adapted. The other entries are deleted.

People appear in the report if they have the same surname and first given name, at least one more common fact (date of birth or death, parents, partner, place of birth or death) and no contradiction. Dates may differ by two years, unless both are complete. People can not be merged automatically.

The button "These are different" hides a group from the report. Hidden groups can be displayed again.

### Remove deleted records

Deleted records stay in the database until they are removed here. The list also contains the records of deleted folders. It can be limited to records deleted at least 30, 90 or 365 days ago. Make a backup of the database first, because this can not be undone.

- Links to photos and media files are removed, too. The files stay.
- Deleted records stay if a remaining record or an open proposal still refers to them.
- The record history of TYPO3 (`sys_history`) and the log of the changes from the website may still contain old values.

### Backup

Creates a compressed SQL file with the complete database or with one family tree. The files are in the folder `var/genealogy_backups` of the TYPO3 installation and can be downloaded and deleted in the module. This works with MySQL and MariaDB. Photos and media files are not included, only their titles, descriptions and links.

- Backups contain data of living people, and those of the complete database also the encrypted passwords. With Composer, the folder `var` is outside of the document root, so nobody can open them with a web address. Without Composer, it is `typo3temp/var`. In this case, make sure that the web server denies the access.
- Keep a copy somewhere else, because the folder is on the same server as the database.
- The backup of the complete database contains all tables. Caches and logins (sessions) are empty.
- The backup of a family tree contains its folders, all its records including deleted ones, the changes proposed on the website and the texts of its photos and media files. It does not contain website users, page contents and the record history of TYPO3.

There is no button to restore a backup. Use the command line, or import the file with a tool like phpMyAdmin. The backup of a family tree replaces this family tree: records created after the backup disappear, other family trees stay. It is made for the same TYPO3 system, because the records keep their uids.

```
gunzip -c var/genealogy_backups/tree-17-example_20261231-120000.sql.gz | mysql -u user -p database
vendor/bin/typo3 cache:flush
vendor/bin/typo3 referenceindex:update
```

## Emails about birthdays and wedding days

The extension can send emails about the birthdays and wedding days of living people. Each record "Notification" belongs to one recipient. Create it in the backend module "Genealogy maintenance", function "Notifications", or in the data folder of the family tree.

- **People:** One or more people. They may be deceased, for example the great-grandparents.
- **Who is included:** Only these people, also their progeny, or also the partners of all of them. The number of generations can be limited.
- **When:** On the day itself and/or 1, 3, 7, 14 or 30 days before.
- **Only special ones:** Birthdays: 18, every 10 years and from 75 on every 5 years. Wedding days: every 10 years, 25 and from 60 on every 5 years.
- **Contents:** Phone numbers and email address of people with a birthday, and links to the people on the website. The links need a site with a complete address, for example `https://www.example.org/` instead of `/`.
- **Language:** English or German.

The function "Notifications" shows the next 30 days for each recipient. The button "Send a test email to me" sends them to the email address of your backend user, not to the recipient.

### Who is reported

- Only people who are probably alive, by the same rule as on the website (setting `aliveMaxAge`). People with any information about a death or burial, and hidden people, are not reported. Their progeny is.
- Only complete and exact dates. People born on 29 February have their birthday on 28 February in other years.
- Wedding days only if both partners are alive and there is no divorce, separation or annulment. Civil and church weddings are reported separately if they were on different days.

### Send the emails

The command has to run once a day:

```
vendor/bin/typo3 genealogy:notify
```

With the system extension Scheduler (`composer require typo3/cms-scheduler`), create a task: in TYPO3 v13 "Execute console commands" with the command `genealogy:notify`, in v14 directly `genealogy:notify`. Choose the type "Recurring" and the frequency `0 6 * * *` (every day at 6:00). The Scheduler itself needs a cron job on the server, for example:

```
*/15 * * * * /usr/bin/php /path/to/project/vendor/bin/typo3 scheduler:run
```

- Each recipient gets one email a day at most, and none if there is nothing to report. It does not matter if the command runs more often.
- If the command did not run for some days, the next run makes up for up to 3 days. If an email can not be sent, the next run tries again.
- `vendor/bin/typo3 genealogy:notify --dry-run` shows the birthdays and wedding days and sends nothing. Another day can be added, for example `--date=2027-05-01`.
- Set the sender in the TYPO3 settings: `$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress']` and `defaultMailFromName`.

The emails contain data of living people and are usually not encrypted. The privacy settings of the website do not apply to them. Only enter recipients who may know these data.

## Update: media posters and media folder

- The setting `tx_genealogy.photoFolder` is now called `tx_genealogy.mediaFolder`. Rename it in the page TSconfig of your folders. The old name has no effect any more.
- The poster belongs to a media file now, no longer to the person. Update the database first ("Analyze Database Structure", only add fields). Then run the upgrade wizard "Genealogy: connect the media posters with their media files". Afterwards the column `media_poster` of the people can be removed.

## Update: titles behind the name

The table for titles behind the name was merged with the name additions. So there is one field for everything before the name (title) and one for everything behind it (name addition, for example "Jr." or "MBA"). After the update:

1. Clear all caches.
2. Run the upgrade wizard "Genealogy: merge the titles behind the name with the name additions" in "Admin Tools > Upgrade", or `vendor/bin/typo3 upgrade:run genealogy_titleSuffixes`.
3. Only then remove the old tables and the old field with "Analyze Database Structure".

## Update: living places

The field "Living place" was replaced by events of the type "Residence", and addresses that are not in use become such events, too. After the update:

1. Make a backup of the database and clear all caches.
2. Run the upgrade wizard "Genealogy: turn living places and former addresses into events" in "Admin Tools > Upgrade", or `vendor/bin/typo3 upgrade:run genealogy_livingPlaces`. Until then, the website does not show the old living places.
3. Check the result. Only then remove the old field `life_location` with "Analyze Database Structure".

The wizard follows these rules:

- A living place that is the city of the address in use needs no event.
- An address that is not in use becomes a residence with the street, and the zip code if it differs from the one of the place. Its fields are emptied.
- If a street has no city and the person has exactly one living place, this place becomes the city of the street.

Typo3 extension to manage genealogical data

- in development (february 2026)
