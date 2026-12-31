.. _media:

======================
Photos and media files
======================

.. _photos:

Photos
======

A person can have up to 25 photos. They should be at least 240 pixels wide.

Each photo has a title (required), a description, an alternative text for people with
disabilities and a date. They are stored in the metadata of the file, so they are the
same for all people with this photo. An empty alternative text becomes a copy of the
description, or of the title if there is no description, also in the backend. If a photo
without title is added in the backend form of a person, the texts entered there are
saved in the file, too. If no date is entered for a new photo, the date saved by the
camera (EXIF) is used, also for uploads in the backend. Dates can be incomplete:
``24.12.1985``, ``12.1985``, ``1985`` or ``ca. 1985``.

.. _media-files:

Media files
===========

A person can have up to 10 additional media files, for example PDF documents, videos or
audio recordings (tab "Media" of the backend form). Each file can have a poster, a small
image. The page of the person shows the files in a closed box "Media" with poster,
title, description, size and date. The poster and the title open the file. Videos and
audio files without a poster have a player.

Title, description and date belong to the file: open them with the pencil icon next to
the file. The title and description can also be entered at the person.

Files uploaded in the backend form of a person are saved in ``tx_genealogy.mediaFolder``
(page TSconfig), if the user may write there. The folder is created if it does not
exist. Backend users who are no administrators need the field "Poster" of the table
"File Reference" in their :guilabel:`Allowed excludefields` to add posters.
