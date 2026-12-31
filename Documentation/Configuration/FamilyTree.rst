.. _family-tree:

===========================
Settings of a family tree
===========================

Enter these settings in the page TSconfig of the main folder (page properties,
tab :guilabel:`Resources`). They also apply to its subfolders. The default values
are in the file :file:`Configuration/page.tsconfig` of the extension.

.. _family-tree-website:

Website
=======

These site settings can be overridden for a single family tree in the page TSconfig of
its main folder:

.. code-block:: typoscript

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

A setting that is missing in the folder keeps the value of the site.

The settings for hidden people are described in :ref:`privacy`.

.. _comments:

Comments on the website
=======================

With ``showCommentsAsTitleTag = 1``, some texts with a comment are underlined with dots,
and the comment appears when the mouse is over them:

* in the overview lists: surnames, given names, places and professions
* in the data at the top of a person's page: titles, given names, surname, name
  additions, places and the profession

At places, only the city is underlined. Comments with more than 1000 characters are
shortened. The comments of people, partnerships, events, further names and further
relations are always part of the page as normal text. Please check the comments before
you switch this on, because everybody can read them. Devices without a mouse, like
smartphones, do not show them.

The link to a longer text is described in :ref:`further-explanation`.

.. _parent-search:

Search for mother, father and partners in the backend
=====================================================

While typing, only people with a suitable age at the birth of the person are suggested
as mother or father. As partners, only people with a suitable age difference (older or
younger) and people without a birth year are suggested. The values can be changed in the
page TSconfig of a folder (page properties → Resources), for example:

.. code-block:: typoscript

   tx_genealogy {
       restrictMotherSearch = 1
       MotherMinAge = 14
       MotherMaxAge = 55

       restrictFatherSearch = 0

       restrictPartnerSearch = 1
       maxPartnerAgeDifference = 30
   }


These are the default values:
.. list-table::
   :header-rows: 1
   :widths: 40 15 45

   * - Setting
     - Default
     - Meaning
   * - ``restrictMotherSearch``, ``restrictFatherSearch``
     - 1
     - 1: suggest only people with a suitable age, 0: do not check the age
   * - ``MotherMinAge``, ``MotherMaxAge``
     - 12, 60
     - Age of the mother at the birth
   * - ``FatherMinAge``, ``FatherMaxAge``
     - 15, 75
     - Age of the father at the birth
   * - ``restrictPartnerSearch``
     - 1
     - 1: suggest only partners with a suitable age difference
   * - ``maxPartnerAgeDifference``
     - 50
     - Maximum difference in years, in both directions

.. _media-folder:

Folder for photos and media files
=================================

``tx_genealogy.mediaFolder`` is the folder for files that are uploaded in the form
of a person, in the backend or on the website. The default value is
``1:/genealogy/images/``: the number is the uid of the file storage. Use a folder
of its own for each family tree, for example:

.. code-block:: typoscript

   tx_genealogy.mediaFolder = 1:/genealogy/images/muster/

.. _default-country:

Default country of new places
=============================

New places can start with a default country, and also with a region. The values are
the uids of the tables ``static_countries`` and ``static_country_zones``. They are
used in the backend form and in the window for new places on the website. Without
this setting, the backend form starts with Germany, and the window without a
country. Example for the United States:

.. code-block:: typoscript

   TCAdefaults.tx_genealogy_domain_model_location {
       country = 220
       region =
   }

The settings for the :ref:`types of events and names <types>` and for the
:ref:`editors on the website <website-editing-setup>` have pages of their own.
