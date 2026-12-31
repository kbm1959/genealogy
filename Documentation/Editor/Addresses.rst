.. _addresses:

=========
Addresses
=========

The address of a person consists of the street, a place and these optional details:

* **ZIP code of the address:** only needed if the place has no zip code, or if a city
  has more than one. It takes precedence over the zip code of the place. So one place is
  enough for a big city: leave its zip code empty and enter the zip code at the
  addresses. Any text is possible, for example "01067" or "SW1A 1AA".
* **Latitude and longitude:** the position of the house. Without them, the city is
  linked to the map instead, if the place has coordinates.

The website shows the complete address only if :guilabel:`Address in use` is active,
with a link to OpenStreetMap at the title "Address" if the address has coordinates of
its own. Zip codes only appear in addresses, not at births, marriages and other events.

On the page of a person, the cities in the details and events of this person are linked
to the map, too, if the places have coordinates. For relatives, only the cities of
weddings are linked.

Both forms, in the backend and on the website, make moving easier:

* A button takes over the address of a partner or parent, if it is in use. On the
  website, only people the editor may see are offered.
* "The person has moved: keep the old address as a residence event" adds the old address
  to the events, with the type "Residence", if you enter a new one. Without this mark,
  the change is a correction of the old address.

.. _former-addresses:

Former addresses
================

The address is always the place where the person lives now. If
:guilabel:`Address in use` is switched off, saving turns the address into an event of
the type "Residence" and empties its fields. This also happens if a new address is
entered while :guilabel:`Address in use` is switched off. If the person already has the
same residence, no second event is added. Nothing happens if the type "Residence" is
disabled in the page TSconfig.

If an address changes and its coordinates do not, the old coordinates are removed.

.. _places-of-stay:

Places of stay
==============

Former places of residence are events of the type "Residence". They should have a time
with its precision, for example a timespan from 1950 to 1963. The text of the event can
contain the street. The page of a person shows them in the line "Places of stay",
ordered by time, with the date, the street, the place and the comment. Residences
without a year follow at the end. The box "Events" does not repeat them.

The overview list "Living places", the cards of relatives and the pages with progeny and
ancestors show the city of the current address and the places of all residences, without
dates and streets.
