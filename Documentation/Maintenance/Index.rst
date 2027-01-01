.. _maintenance:

=====================
Tidying up and saving
=====================

Administrators find five more functions in the menu at the top of the backend module
:guilabel:`Genealogy maintenance`. The family tree is chosen on the page. For orphaned
records and possible duplicates, a second menu contains the kinds of records with their
numbers. Other backend users only see the changes from the website. The functions work
in the live workspace.

.. _orphans:

Orphaned records
================

The report shows:

* people without name, relatives and any other information except dates,
* records that belong to nobody, for example events of a missing person,
* places, names, sources, professions and so on that nobody uses,
* broken connections, and partnerships with only one person,
* people without connection to the biggest group of relatives.

The first three can be selected and deleted. They can be restored, for example with the
module :guilabel:`Recycler`. Entries used in open proposals from the website count as
used.

.. _duplicates:

Possible duplicates
===================

The report shows names, places, professions, sources and so on with the same or a
similar spelling, for example "Müller" and "Mueller" or "Josef" and "Joseph". Places are
only duplicates if ZIP code, country and region do not contradict each other. To merge
entries, choose the one to keep. All references move to it, also those in open
proposals. It gets all comments and the values it does not have yet, and the call names
and titles of the people are adapted. The other entries are deleted.

People appear in the report if they have the same surname and first given name, at least
one more common fact (date of birth or death, parents, partner, place of birth or death)
and no contradiction. Dates may differ by two years, unless both are complete. People
can not be merged automatically.

.. figure:: ../Images/Duplicates.png
   :alt: Groups of similar given names
   :class: with-shadow

   Possible duplicates of given names

The button "These are different" hides a group from the report. Hidden groups can be
displayed again.

.. _remove-deleted:

Remove deleted records
======================

Deleted records stay in the database until they are removed here. The list also contains
the records of deleted folders. It can be limited to records deleted at least 30, 90 or
365 days ago. Make a backup of the database first, because this can not be undone.

* Links to photos and media files are removed, too. The files stay.
* Deleted records stay if a remaining record or an open proposal still refers to them.
* The record history of TYPO3 (``sys_history``) and the log of the changes from the
  website may still contain old values.

.. _backup:

Backup
======

Creates a compressed SQL file with the complete database or with one family tree. The
files are in the folder ``var/genealogy_backups`` of the TYPO3 installation and can be
downloaded and deleted in the module. This works with MySQL and MariaDB. Photos and
media files are not included, only their titles, descriptions and links.

* Backups contain data of living people, and those of the complete database also the
  encrypted passwords. Only the user of the web server can read the files. With Composer, the folder ``var`` is outside of the document
  root, so nobody can open them with a web address. Without Composer, it is
  ``typo3temp/var``. In this case, make sure that the web server denies the access.
* Keep a copy somewhere else, because the folder is on the same server as the database.
* The backup of the complete database contains all tables. Caches and logins (sessions)
  are empty.
* The secrets of the second factor of a login (MFA) are not saved. After you restore the
  complete database, all users have to set up their second factor again. Until then,
  the password is enough to log in.
* The backup of a family tree contains its folders, all its records including deleted
  ones, the changes proposed on the website and the texts of its photos and media files.
  It does not contain website users, page contents and the record history of TYPO3.

There is no button to restore a backup. Use the command line, or import the file with a
tool like phpMyAdmin. The backup of a family tree replaces this family tree: records
created after the backup disappear, other family trees stay. It is made for the same
TYPO3 system, because the records keep their uids.

.. code-block:: bash

   gunzip -c var/genealogy_backups/tree-17-example_20261231-120000-0123456789abcdef.sql.gz | mysql -u user -p database
   vendor/bin/typo3 cache:flush
   vendor/bin/typo3 referenceindex:update
