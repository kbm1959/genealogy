.. _website-form:

====================
The form for editors
====================

Editors open a person and choose "Edit". The form has the same tabs as the form in
the backend. The link "My changes" shows what became of the own changes, grouped by
day. A proposal can be withdrawn there as long as nobody has checked it.

.. figure:: ../Images/EditForm.png
   :alt: Form of a person on the website
   :class: with-shadow

   The form on the website

Editors choose parents and partners from the existing people. For all other fields,
existing entries are suggested, and new entries are created as soon as the change is
accepted. The backend module shows these new entries.

.. _new-entries:

New entries with the button "+"
===============================

This works for names, professions, places, sources, titles, name additions and
denominations.

The button "+" next to these fields opens a window in which a new entry can be described
with all its fields, like in the backend. A place, surname or given name can also get a
source with further explanations: the button "+" of this field opens a second window on
top of the first one. The windows list similar entries that already exist, so an editor
can use one of them instead.

.. figure:: ../Images/NewEntry.png
   :alt: Window with the fields of a new given name
   :class: with-shadow

   The window for a new given name

* Nothing is created before the change is saved or accepted. The backend module and the
  log contain all fields of the new entries.
* A new place needs a country, also in the backend form. A place that is only typed into
  a field, without the window, still has none.
* A new place can start with a default country, see :ref:`default-country`.
* Two entries can not have the same label, for example ``54411 Hermeskeil (DEU, RP)``. A
  place with the same name needs another ZIP code, country or region.
* If the same entry was created after a change was proposed, the existing one is used
  and the module shows a warning.
* With one form, up to five new entries of each kind can be described.
* Existing entries can only be changed in the backend.
* The windows need JavaScript.

.. _new-people:

New people
==========

The link "Add a person" is next to "Edit". Editors choose how the new person is related
to the displayed one: father, mother, brother, sister, partner, son or daughter. They
get the same form as for editing, with the relationship already filled in, and with the
gender except for partners. Only choices that make sense appear: father and mother if
they are missing, brother and sister if a parent is known, partner, son and daughter if
the person is or became old enough (``MotherMinAge`` and ``FatherMinAge``, see
:ref:`parent-search`). A brother or sister starts with the same parents, which can be
changed for half-siblings. If a person with the same name and a similar year of birth
exists, they have to confirm that the new person is someone else. The backend module
also shows such people to the supervisor, including those hidden by the privacy
settings. The person is created as soon as the supervisor accepts the proposal.

.. _website-photos:

Photos
======

Editors can upload JPEG, PNG and WebP photos, edit the descriptions, change the order
and remove photos. The format, width and height of a photo are never changed. Hidden
data like the position of the camera is removed. The image data is not touched, except
for JPEG photos that have to be rotated: ImageMagick or GraphicsMagick saves them again
with the same quality. The size of an upload is limited to 15 MB, or less if
``upload_max_filesize`` or ``post_max_size`` of PHP are lower.

The texts of a photo are described in :ref:`photos`.
