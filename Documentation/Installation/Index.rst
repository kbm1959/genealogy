.. _installation:

============
Installation
============

.. _requirements:

Requirements
============

*  TYPO3 v13.4 or v14.3
*  MySQL or MariaDB, other databases are not tested
*  The extension `static_info_tables
   <https://extensions.typo3.org/extension/static_info_tables>`__ for countries
   and regions. Composer installs it automatically.
*  Optional: the system extension Scheduler, to send :ref:`emails
   <notifications>` every day

.. _install:

Install the extension
=====================

#. Install the package with Composer:

   .. code-block:: bash

      composer require kbm/genealogy

   Without Composer, install ``genealogy`` in the module :guilabel:`Extensions`.
   Install ``static_info_tables`` first.

#. Create the tables and import the countries:

   .. code-block:: bash

      vendor/bin/typo3 extension:setup
      vendor/bin/typo3 cache:flush

#. Open :guilabel:`Site Management > Sites` (in TYPO3 v14 :guilabel:`Sites >
   Setup`), edit your site and add
   :guilabel:`Genealogical Table` to the :guilabel:`Sets for this Site`. The name
   of the set is ``kbm/genealogy``.

The settings can now be changed per site, see :ref:`site-settings`.

.. note::

   A static template with the name :guilabel:`Genealogical Table` still exists
   for older projects. It contains no default values for the settings, so please
   use the site set.

.. _first-tree:

Create the first family tree
============================

.. _folders:

Folders for the records
-----------------------

#. Create a page of the type :guilabel:`Folder` for the family tree, the main
   folder. It contains the people.
#. Create a second folder inside of it, for example with the name "Data". It
   contains all other records: places, names, sources, partnerships and so on.
#. Open the page properties of the main folder and select the second folder in
   the tab :guilabel:`Genealogy`, field :guilabel:`General Record Storage page`.

The forms then save new records in the right folder and only suggest entries of
this family tree. The data folder is optional. Without it, all records are in the
main folder.

In the backend, both folders have their own icon: a small family tree for the main
folder, a list for the data folder. If you do not see them at once, reload the page tree.

.. figure:: ../Images/DataFolder.png
   :alt: Page properties of the main folder, tab Genealogy
   :class: with-shadow

   The data folder is selected in the page properties of the main folder

.. _pages:

Pages for the website
---------------------

#. Create a page for the overview, for example "Family tree", and add the content
   element :guilabel:`Genealogical Table`.
#. Create a second page for the people, for example as a subpage that is hidden
   in menus, and add the same content element.
#. Select in the tab :guilabel:`Plugin` of both elements the main folder as
   :guilabel:`Storage folder(s)`, and the second page as
   :guilabel:`Destination page`.

The second page is optional. Without a destination page, everything appears on the
same page. All options are described in :ref:`plugin-options`.

.. _first-person:

First person
------------

Open the module :guilabel:`Web > List` (in TYPO3 v14 :guilabel:`Content >
Records`), select the main folder and create a record of the type
:guilabel:`Person`. The chapter :ref:`for-editors` describes the form.
If you have a GEDCOM file, import it with the extension ``gy_gedcom`` instead.

.. tip::

   By default, the :ref:`privacy settings <privacy>` hide people who were born
   less than 110 years ago or died less than 10 years ago.
