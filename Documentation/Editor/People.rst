.. _people:

=======================
People and partnerships
=======================

Open the module :guilabel:`Web > List` (in TYPO3 v14 :guilabel:`Content >
Records`), select the main folder of the family tree, and create or open a record
of the type :guilabel:`Person`. The form has these tabs:

.. list-table::
   :header-rows: 1
   :widths: 22 78

   * - Tab
     - Content
   * - Person
     - Given names, surname at birth, call name, nickname, gender, title, name
       addition and further names, see :ref:`names`
   * - Details
     - Professions, education, comment
   * - Address
     - Where the person lives now, phone and email, see :ref:`addresses`
   * - Birth
     - Date, place and sources of birth and baptism, denomination
   * - Parents
     - Mother and father, or an adopted or foster child
   * - Partners
     - Partnerships with marriage, divorce and events of the couple
   * - Events
     - Everything else with a date or place, see :ref:`events`
   * - Death
     - Date, place and sources of death and burial, cause of death
   * - Sources
     - Page, number and quote of the sources, see :ref:`source-details`
   * - Media
     - Photos and other files, see :ref:`media`

.. figure:: ../Images/PersonForm.png
   :alt: Form of a person in the backend
   :class: with-shadow

   The tab "Person" of the form

.. _enter-relatives:

Enter relatives
===============

*  Type a part of the name into the field for the mother, father or partner, and
   select the person. Only people with a :ref:`suitable age <parent-search>` are
   suggested.
*  If a relative does not exist yet, create the person first.
*  Children are not entered at their parents. Select the parents in the form of the
   child instead.
*  A partnership belongs to both people. Enter it only once.

.. _dates:

Dates
=====

A date can be incomplete: leave out the day, or the day and the month. The field
for the precision tells how exact the date is: exactly, before, after, between,
about, calculated, estimated or timespan. Only "between" and "timespan" have a
second date.

A small icon shows if the date of a birth, baptism, death, burial, marriage, divorce or
event is not exact: before, after, between, about, calculated, estimated or a timespan.
It is in front of the date, or between the two dates of a period. Exact dates have no
icon. If only one date of a timespan is known, the icon means "from" or "until". The
meaning appears when the mouse is over the icon. On phones and in print, a line at the
end of the page explains the icons it contains.

.. _weddings:

Civil and church weddings
=========================

A partnership has fields for one main wedding. :guilabel:`Type of wedding` tells whether
its date belongs to the civil or the church wedding, also if only one of them is known.
A second wedding is an event of the couple with the type "Civil wedding" or "Church
wedding", with its own date, place, source and comment. The website shows it directly
below the main wedding.

The names of these two event types (``civil_wedding`` and ``church_wedding``) are fixed,
because GEDCOM files need them. Their labels can be changed like those of all other
types; the label is also used for the main wedding on the website.

.. _places:

Places
======

A place has a city, and optionally a ZIP code, country, region, comment, coordinates
and a link. Each place exists only once in a family tree. Two entries can not have
the same label, for example ``54411 Hermeskeil (DEU, RP)``. A place with the same
name needs another ZIP code, country or region. If the country of a place changes, a
region that is not part of the new country is emptied.

With latitude and longitude, the page of a person links the place to OpenStreetMap.
