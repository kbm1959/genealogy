.. _plugin-options:

=================
Plugin and pages
=================

The content element :guilabel:`Genealogical Table` has these options in the tab
:guilabel:`Plugin`:

.. list-table::
   :header-rows: 1
   :widths: 30 70

   * - Option
     - Meaning
   * - Storage folder(s)
     - Main folders of the family trees to show. The page of a person from another
       family tree is not found here.
   * - Recursive depth
     - Also use subfolders of the storage folders, up to this level.
   * - Destination page
     - Page that shows people, lists, progeny and ancestors. It needs the same
       content element. If it is empty, the current page is used.
   * - Display mode
     - The overview list: surnames, given names, birthplaces, living places,
       professions or birth years. "Single person" opens the page of one person at
       once.
   * - Single person target
     - The person for the display mode "Single person".
   * - Progeny sorting, Ancestors sorting
     - The first sorting of these lists, see :ref:`sorting`.

.. figure:: ../Images/Plugin.png
   :alt: Tab Plugin of the content element
   :class: with-shadow

   The options of the content element

.. _sorting:

Sorting of progeny and ancestors
================================

Visitors can change the sorting with the dropdown "Sorting" above the list. The first
sorting is the one selected in the plugin.

* **Progeny:** "Families" shows each person followed by their own progeny, "Generations"
  all children, then all grandchildren and so on.
* **Ancestors:** "Parents" shows each person followed by their own ancestors.
  "Generations" all parents, then all grandparents and so on, which is the order of the
  Kekulé numbers. The former plugin setting "Kekule" had the same order and now works
  like "Generations".

.. figure:: ../Images/Ancestors.png
   :alt: Ancestors of John Fitzgerald Kennedy with generation and Kekule number
   :class: with-shadow

   The ancestors, sorted by generations
