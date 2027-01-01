.. _website-editing-setup:

==================
Set up the editing
==================

Website users can edit people, their further names, source details, parents,
partnerships, events and photos, and add new people if their user group is listed in the
page TSconfig of the main folder:

.. code-block:: typoscript

   tx_genealogy {
       # Changes of these user groups have to be accepted in the backend (uids, separated by commas)
       editGroups = 3
       # Changes of these user groups are saved directly
       editWithoutReviewGroups = 4
       # Folder for uploaded photos and media files (optional), for example an own one for each family tree
       mediaFolder = 1:/genealogy/images/muster/
   }

Nobody may edit by default. Editors find the link "Edit" on the page of a person, but
only if the privacy settings allow them to see this person. To switch off privacy for
the editors:

.. code-block:: typoscript

   [3 in frontend.user.userGroupIds]
       tx_genealogy.privacyEnabled = 0
   [end]

.. important::

   Do not use conditions with the uid or name of a single user: TYPO3 caches the
   pages for each combination of user groups, not for each user.

The login itself needs a login form, for example of the system extension
``felogin``.

For privacy reasons we strongly recommend using MFA for the frontend login!

.. _supervisor-permissions:

Permissions of the supervisors
==============================

Supervisors accept or reject the changes in the backend module
:guilabel:`Genealogy maintenance`. They need access to the module, a mount point for the
family tree, the permission to edit content there and the permission to modify all
tables of the extension, because accepted changes may create new places, sources, names
and so on. They also need all fields of these tables in the
:guilabel:`Allowed excludefields` of their backend user group. If a permission is
missing, the change is not saved and the module names the missing fields.

Supervisors who are no administrators additionally need the permission to modify "File
Reference" (``sys_file_reference``) and "File Metadata" (``sys_file_metadata``), all
allowed excludefields of the title, description, alternative text and date in both
tables, the file permissions to read and write files, and a file mount that contains
``mediaFolder``.

.. _proposed-photos:

Photos of open proposals
========================

Until a proposal is accepted, its photos are in ``var/genealogy/photos/``, which is not
accessible from the web. If the website is moved to another server, copy this folder,
too. Photos without an open proposal are deleted there after a day. Accepted photos are
copied to ``mediaFolder``. Removing a photo from a person does not delete the file.
