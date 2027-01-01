.. _introduction:

============
Introduction
============

.. _what-it-does:

What does it do?
================

The extension stores family trees in TYPO3 and shows them on a website. One
TYPO3 installation can contain several family trees, each with settings of its
own. 
This is the successor of the extension `kbm_gy (Genealogical Database) <https://extensions.typo3.org/extension/kbm_gy/>`__,
which was supported with TYPO3 versions below 6.

**On the website**

*  Overview lists by surname, given name, birthplace, living place, profession
   and year of birth, with a search
*  A page for each person with names, dates, places, relatives, events, photos,
   media files and sources
*  Lists of the progeny and the ancestors of a person
*  :ref:`Privacy settings <privacy>` that hide the data of living people
*  A :ref:`form for editors <website-editing>`, whose changes can be checked
   before they are published

**In the backend**

*  Forms for people, partnerships, events, places and sources
*  A module to check the changes from the website and to
   :ref:`tidy up and save family trees <maintenance>`
*  :ref:`Emails <notifications>` about birthdays and wedding days

For privacy reasons we strongly recommend using MFA for backend and frontend login.

The labels are available in English and German.

.. figure:: ../Images/Person.png
   :alt: Page of John Fitzgerald Kennedy with photo, dates and relatives
   :class: with-shadow

   The page of a person. The data of living people is hidden.

.. figure:: ../Images/Overview.png
   :alt: List of surnames with the number of people
   :class: with-shadow

   The overview list of a family tree by surname

.. _gedcom:

Exchange with other genealogy programs
======================================

The separate extension `gy_gedcom <https://github.com/kbm1959/gy_gedcom>`__
imports, exports and merges family trees as GEDCOM files. This extension does
not need it.

.. _terms:

Terms
=====

Family tree
   A folder in the page tree of TYPO3 with the records of related people.

Main folder and data folder
   The main folder contains the people. The data folder is a subfolder for all
   other records, for example places, names and sources. See :ref:`folders`.

Partnership
   The connection of two people, with or without a marriage.

Event
   Everything with a date or place that has no fields of its own, for example an
   emigration.
