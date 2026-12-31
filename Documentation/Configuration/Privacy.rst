.. _privacy:

=======
Privacy
=======

With ``privacyEnabled = 1``, the website hides the data of a person if

*  the year of death is known, but less than ``privacyDeathAgo`` years ago
   (default: 10), or
*  the year of death is unknown and the year of birth is less than
   ``privacyBirthAgo`` years ago (default: 110).

.. warning::

   People **without a year of birth and a year of death** are always displayed.
   Enter at least an estimated year of birth for living people.

.. _hidden-people:

What visitors see of hidden people
==================================

With ``privacyEnabled = 1``, hidden people are still part of all lists, counts and
family views, in the same order as without privacy. Instead of their data, the note that
the data may not be viewed is displayed. ``showNameOfHiddenPerson`` decides whether
their name is displayed above it (``1``) or only the note (``0``). There is never a link
to the person.

Please note: with ``showNameOfHiddenPerson = 1``, the lists by birth year, place and
profession show which year, place or profession a hidden person belongs to.

A search finds hidden people only if their names are displayed, and never with digits,
because the search includes the birth date.

The pages of a person always use the settings of the folder that contains the person. If
a list shows several folders, the strictest privacy settings of these folders apply.
Names of hidden people, sources, comments and the link [ref] only appear if all of these
folders allow it. The other settings are taken from the site.

.. _alive:

Who is considered to be alive
=============================

People without a year of death are considered to be alive up to the age
``aliveMaxAge`` (default: 100). If somebody has died, but the year is unknown,
activate :guilabel:`Deceased, year unknown` in the tab :guilabel:`Death` of the
person. This does not change which people are hidden: the rule above only uses the
years.

.. _privacy-more:

Other places with personal data
===============================

The privacy settings apply to the website only. Please also note:

*  The :ref:`emails about birthdays <notifications>` contain data of living people.
*  :ref:`Backups <backup>` contain all data.
*  Photos and media files are normal files in :file:`fileadmin`. Whoever knows the
   address of a file can open it.
