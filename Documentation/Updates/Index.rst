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
#. Look for new wizards in :guilabel:`Admin Tools > Upgrade`. Only remove old fields
   and tables after the wizards have run.
#. Editors without admin rights need new fields in the :guilabel:`Allowed
   excludefields` of their user group.

In TYPO3 v14, the modules :guilabel:`Maintenance` and :guilabel:`Upgrade` are in the
group :guilabel:`System`.

.. tip::

   Make a :ref:`backup <backup>` before the update.

The following changes need more steps. They are only relevant if your family tree
was created with an older version.

.. _update-media:

Media posters and media folder
==============================

* The setting ``tx_genealogy.photoFolder`` is now called ``tx_genealogy.mediaFolder``.
  Rename it in the page TSconfig of your folders. The old name has no effect any more.
* The poster belongs to a media file now, no longer to the person. Update the database
  first (:guilabel:`Analyze Database Structure`, only add fields). Then run the upgrade
  wizard "Genealogy: connect the media posters with their media files". Afterwards the
  column ``media_poster`` of the people can be removed.

.. _update-titles:

Titles behind the name
======================

The table for titles behind the name was merged with the name additions. So there is one
field for everything before the name (title) and one for everything behind it (name
addition, for example "Jr." or "MBA"). After the update:

1. Clear all caches.
2. Run the upgrade wizard "Genealogy: merge the titles behind the name with the name
   additions" in :guilabel:`Admin Tools > Upgrade`, or
   ``vendor/bin/typo3 upgrade:run genealogy_titleSuffixes``.
3. Only then remove the old tables and the old field with
   :guilabel:`Analyze Database Structure`.

.. _update-living-places:

Living places
=============

The field "Living place" was replaced by events of the type "Residence", and addresses
that are not in use become such events, too. After the update:

1. Make a backup of the database and clear all caches.
2. Run the upgrade wizard "Genealogy: turn living places and former addresses into
   events" in :guilabel:`Admin Tools > Upgrade`, or
   ``vendor/bin/typo3 upgrade:run genealogy_livingPlaces``. Until then, the website does
   not show the old living places.
3. Check the result. Only then remove the old field ``life_location`` with
   :guilabel:`Analyze Database Structure`.

The wizard follows these rules:

* A living place that is the city of the address in use needs no event.
* An address that is not in use becomes a residence with the street, and the zip code if
  it differs from the one of the place. Its fields are emptied.
* If a street has no city and the person has exactly one living place, this place
  becomes the city of the street.

.. _update-translations:

Translated records
==================

Earlier versions offered translations of the records, but the website did not support
them. The database columns ``l10n_parent``, ``l10n_state`` and ``l10n_diffsource`` of
the tables of this extension are not needed any more and can be removed with
:guilabel:`Analyze Database Structure`. The column ``sys_language_uid`` stays:
translated records of earlier versions are not displayed.
