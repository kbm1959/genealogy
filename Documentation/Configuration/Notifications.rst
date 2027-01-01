.. _notifications:

=======================================
Emails about birthdays and wedding days
=======================================

The extension can send emails about the birthdays and wedding days of living people.
Each record "Notification" belongs to one recipient. Create it in the backend module
:guilabel:`Genealogy maintenance`, function "Notifications", or in the data folder of
the family tree. Only administrators can do this, because the emails contain data of
living people.

* **People:** One or more people. They may be deceased, for example the
  great-grandparents.
* **Who is included:** Only these people, also their progeny, or also the partners of
  all of them. The number of generations can be limited.
* **When:** On the day itself and/or 1, 3, 7, 14 or 30 days before.
* **Only special ones:** Birthdays: 18, every 10 years and from 75 on every 5 years.
  Wedding days: every 10 years, 25 and from 60 on every 5 years.
* **Contents:** Phone numbers and email address of people with a birthday, and links to
  the people on the website. The links need a site with a complete address, for example
  ``https://www.example.org/`` instead of ``/``.
* **Language:** English or German.

The function "Notifications" shows the next 30 days for each recipient. The button "Send
a test email to me" sends them to the email address of your backend user, not to the
recipient.

.. _notifications-who:

Who is reported
===============

* Only people who are probably alive, by the same rule as on the website (setting
  ``aliveMaxAge``). People with any information about a death or burial, and hidden
  people, are not reported. Their progeny is.
* Only complete and exact dates. People born on 29 February have their birthday on 28
  February in other years.
* Wedding days only if both partners are alive and there is no divorce, separation or
  annulment. Civil and church weddings are reported separately if they were on different
  days.

.. _notifications-send:

Send the emails
===============

The command has to run once a day:

.. code-block:: bash

   vendor/bin/typo3 genealogy:notify

With the system extension Scheduler (``composer require typo3/cms-scheduler``), create a
task: in TYPO3 v13 "Execute console commands" with the command ``genealogy:notify``, in
v14 directly ``genealogy:notify``. Choose the type "Recurring" and the frequency
``0 6 * * *`` (every day at 6:00). The Scheduler itself needs a cron job on the server,
for example:

.. code-block:: bash

   */15 * * * * /usr/bin/php /path/to/project/vendor/bin/typo3 scheduler:run

* Each recipient gets one email a day at most, and none if there is nothing to report.
  It does not matter if the command runs more often.
* If the command did not run for some days, the next run makes up for up to 3 days. If
  an email can not be sent, the next run tries again.
* ``vendor/bin/typo3 genealogy:notify --dry-run`` shows the birthdays and wedding days
  and sends nothing. Another day can be added, for example ``--date=2027-05-01``.
* Set the sender in the TYPO3 settings:
  ``$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress']`` and
  ``defaultMailFromName``.

The emails contain data of living people and are usually not encrypted. The privacy
settings of the website do not apply to them. Only enter recipients who may know these
data.
