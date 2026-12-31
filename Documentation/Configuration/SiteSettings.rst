.. _site-settings:

=============
Site settings
=============

Change these values in :guilabel:`Site Management > Settings` (in TYPO3 v14
:guilabel:`Sites > Settings`). The settings marked
with "yes" can also be changed for a single family tree, see :ref:`family-tree`.

.. list-table::
   :header-rows: 1
   :widths: 32 18 38 12

   * - Setting
     - Default
     - Meaning
     - Per family tree
   * - ``Genealogy.privacyEnabled``
     - 1
     - Hide the data of living people, see :ref:`privacy`
     - yes
   * - ``Genealogy.privacyDeathAgo``
     - 10
     - Years after the death
     - yes
   * - ``Genealogy.privacyBirthAgo``
     - 110
     - Years after the birth, if the year of death is unknown
     - yes
   * - ``Genealogy.showNameOfHiddenPerson``
     - 1
     - Show the names of hidden people
     - yes
   * - ``Genealogy.aliveMaxAge``
     - 100
     - Up to this age, people without a year of death are considered to be alive
     - yes
   * - ``Genealogy.showSources``
     - 0
     - Show the sources on the page of a person, see :ref:`sources-website`
     - yes
   * - ``Genealogy.showCommentsAsTitleTag``
     - 0
     - Show comments when the mouse is over a text, see :ref:`comments`
     - yes
   * - ``Genealogy.showReferenceLink``
     - 0
     - Show the link [ref], see :ref:`further-explanation`
     - yes
   * - ``Genealogy.listTopicsPerPage``
     - 50
     - Entries per page of a list
     - yes
   * - ``Genealogy.searchBoxMinItemsToDisplay``
     - 26
     - Show the search box if a list has more entries than this
     - yes
   * - ``Genealogy.pagerMaxPageLinks``
     - 9
     - Maximum number of page links below a list
     - no
   * - ``Genealogy.linkColor``
     - ``#995c06``
     - Color of the links
     - no
   * - ``Genealogy.barBackgroundColor``
     - ``#e9ecef``
     - Background of the title bars
     - no
   * - ``Genealogy.barTextColor``
     - ``#995c06``
     - Text of the title bars
     - no
   * - ``Genealogy.lastModifiedDateFormat``
     - ``d.m.Y``
     - Format of the date of the last change
     - no
   * - ``Genealogy.storagePid``
     - 0
     - Storage folder for plugins without one
     - no
   * - ``Genealogy.templateRootPath``
     - path in the extension
     - Folder of the templates, see :ref:`templates`
     - no
   * - ``Genealogy.partialRootPath``
     - path in the extension
     - Folder of the partials
     - no
   * - ``Genealogy.layoutRootPath``
     - path in the extension
     - Folder of the layouts
     - no

``1`` means yes and ``0`` means no.

.. _colors:

Colors
======

Three colors can be changed in the site settings
(:guilabel:`Site Management > Settings`), or with TypoScript:

.. code-block:: typoscript

   plugin.tx_genealogy_topicindex.settings {
       # Links
       linkColor = #995c06
       # Title bars, for example "Children" on the page of a person: background and text
       barBackgroundColor = #e9ecef
       barTextColor = #995c06
   }

These are the default values. They apply to all family trees of the site. Links in a
title bar have the color of its text. Links that look like buttons keep their own
colors. Links are underlined only while the mouse is over them or if they are selected
with the keyboard.
