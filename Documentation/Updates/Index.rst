.. _updates:

=======
Updates
=======

.. _every-update:

After every update
==================

#. Clear all caches.
#. Run :guilabel:`Analyze Database Structure` in
   :guilabel:`Admin Tools > Maintenance`, and add the new tables and fields. The
   command ``vendor/bin/typo3 extension:setup`` does the same.
#. Read below and in the :ref:`change log <changelog>` whether the new version needs
   more steps. Only then remove old fields and tables.
#. Editors without admin rights need new fields in the :guilabel:`Allowed
   excludefields` of their user group.

In TYPO3 v14, the module :guilabel:`Maintenance` is in the group :guilabel:`System`.

.. tip::

   Make a :ref:`backup <backup>` before the update.

Changes that need more steps are described on this page.

.. _update-1-0-1:

Version 1.0.1
=============

The old field "Label Name" of places (column ``label_name`` in the table
``tx_genealogy_domain_model_location``) is no longer used. If you want to keep a text from
it, move it to the comment of the place. Then you can remove the column with
:guilabel:`Analyze Database Structure`. The field of people with the same name stays.
