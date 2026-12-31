.. _review:

=================
Check the changes
=================

Open the backend module :guilabel:`Web > Genealogy maintenance` (in TYPO3 v14 in the
group :guilabel:`Content`). The function
:guilabel:`Changes from the website` lists the open proposals. A proposal shows the
old and new values, and the entries that would be created. Accept or reject it.

.. figure:: ../Images/Review.png
   :alt: Old and new values of a proposal with buttons to accept and reject it
   :class: with-shadow

   A proposal in the backend module

The list "All changes" is grouped by day and can be filtered by editor, reviewer
("Checked by"), time range and number of entries. Entries are never deleted
automatically.

.. _change-log:

Log
===

All changes, including rejected ones and those saved directly, are stored in the table
``tx_genealogy_changerequest`` with the old and new values, the editor and the
supervisor. The table can not be edited in the backend.
