.. _developer:

=========
Developer
=========

.. _templates:

Own templates
=============

The pages are Fluid templates in :file:`Resources/Private/Templates`,
:file:`Partials` and :file:`Layouts` of the extension. Copy only the files you want
to change into your site package, and add their folders with a higher number. Files
that are missing there are taken from the extension:

.. code-block:: typoscript

   plugin.tx_genealogy_topicindex.view {
       templateRootPaths.10 = EXT:my_sitepackage/Resources/Private/Extensions/Genealogy/Templates/
       partialRootPaths.10 = EXT:my_sitepackage/Resources/Private/Extensions/Genealogy/Partials/
       layoutRootPaths.10 = EXT:my_sitepackage/Resources/Private/Extensions/Genealogy/Layouts/
   }

After an update of the extension, compare your copies with the new files.

.. _structure:

Structure
=========

.. list-table::
   :header-rows: 1
   :widths: 35 65

   * - Folder in :file:`Classes`
     - Content
   * - ``Backend``
     - Fields of the forms and hooks that run when a record is saved
   * - ``Command``
     - The command ``genealogy:notify``
   * - ``Controller``
     - Plugin of the website, and the backend module in ``Controller/Backend``
   * - ``Domain``
     - Models, repositories, privacy policy, dates and addresses
   * - ``Editing``
     - Form on the website, proposals and saving them
   * - ``EventListener``
     - Data folder and upload folder in the backend
   * - ``Maintenance``
     - Orphaned records, duplicates, deleted records and backups
   * - ``Notification``
     - Emails about birthdays and wedding days
   * - ``Resource``
     - Media folder and date of photos
   * - ``Service``
     - Lists, relatives, progeny, ancestors, events, sources and settings
   * - ``UserFuncs``, ``ViewHelpers``
     - Labels of the records, and helpers for the templates

.. _new-type:

Types and labels
================

*  Event types and types of further names are configured in the page TSconfig, see
   :ref:`types`. They need no program code.
*  A new label belongs in the English file of
   :file:`Resources/Private/Language` and in the German file with the prefix
   ``de.``. The script in :ref:`translate-labels` finds missing texts.

.. _render-documentation:

Render this documentation
=========================

Run this command in the folder of the extension. The result is in the folder
:file:`Documentation-GENERATED-temp`:

.. code-block:: bash

   docker run --rm --pull always -v $(pwd):/project -it \
       ghcr.io/typo3-documentation/render-guides:latest --config=Documentation

.. _release:

Release a new version
=====================

Change the version number in these files, and add the changes to the :ref:`change log
<changelog>`:

*  :file:`composer.json`: ``extra.typo3/cms.version``
*  :file:`ext_emconf.php`
*  :file:`Documentation/guides.xml`

The Git tag is exactly the version number, for example ``1.0.0``.
