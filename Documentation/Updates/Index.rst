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

Changes that need more steps are described on this page. Version 1.0.0 is the first
release, so there are none yet.
