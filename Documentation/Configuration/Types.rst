.. _types:

=========================
Types of events and names
=========================

.. _event-types:

Events
======

The types of the events are configured in the page TSconfig. The default list is in
``Configuration/page.tsconfig``. The main folder of a family tree can change it:

.. code-block:: typoscript

   tx_genealogy.eventTypes {
       # Events of a person
       person {
           # A new type
           pilgrimage.label = Pilgrimage

           # Another label for an existing type
           census.label = Population register

           # Do not offer this type any more. Existing events of this type remain.
           ordination.disabled = 1
       }

       # Events of a couple
       couple {
           golden_wedding.label = Golden wedding
       }
   }

The name before the dot is stored in the event (up to 60 letters, digits and
underscores), so it should not be changed later. ``label`` can be a text or a reference
to a language file (``LLL:EXT:...``). ``gedcom`` is the tag for GEDCOM files, for
example ``CENS``; types without a tag are general events there.

The type "Other" always exists. Its events can have a name of their own.

.. _name-types:

Further names
=============

The types are configured in the page TSconfig, in the same way as the types of the
events:

.. code-block:: typoscript

   tx_genealogy.nameTypes {
       # A new type
       pen_name.label = Pen name

       # Do not offer this type any more. Existing names of this type remain.
       house_name.disabled = 1
   }

``gedcom`` is the type of the name in GEDCOM files, for example ``aka``. The type "Other
name" always exists.
