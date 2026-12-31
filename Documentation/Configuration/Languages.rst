.. _languages:

=================
Several languages
=================

The labels of the website and the backend exist in English and German. On the website,
they follow the language of the site (:guilabel:`Site Management > Sites`, tab
:guilabel:`Languages`), in the backend, the language of the backend user. The names of
countries and regions, the titles of lists and the types of events follow the language,
too.

The records themselves are not translated: names, places, professions, sources and
comments appear in every language as they were entered. There is only one record for
each person, and editors can use the form on the website in any language.

.. _add-language:

Add a language to a website
===========================

1. Add the language to the site and choose the **fallback type** "fallback" with the
   default language as fallback. The plugins then also work in the new language without
   a translation.
2. Translate the pages: their titles in the menu, and the destination page of the
   plugin, too.
3. With the fallback types "strict" and "free", TYPO3 only shows translated content
   elements. Translate the plugins on all pages in this case, otherwise these pages are
   empty.
4. For German names of countries and regions, install the extension
   ``static_info_tables_de`` (for example ``jambagecom/static-info-tables-de``) in a
   version for your TYPO3. Without it, the names are English.

A language menu that keeps the displayed person needs the parameters of the page:

.. code-block:: typoscript

   page.10.dataProcessing.50 = language-menu
   page.10.dataProcessing.50 {
       as = languageMenu
       addQueryString = untrusted
       addQueryString.exclude = cHash
   }

Use it only if ``$GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['enforceValidation']``
is active, as in new TYPO3 installations. Otherwise, unknown parameters of a visitor can
get into the links of a cached page.

.. _translate-labels:

Translate the labels
====================

The German texts are in files like ``de.locallang.xlf`` next to the English files. For a
further language, copy them with the prefix of this language, for example
``fr.locallang.xlf``. To change single texts in your project only, use
``$GLOBALS['TYPO3_CONF_VARS']['SYS']['locallangXMLOverride']`` in TYPO3 v13 or
``$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']`` in TYPO3 v14.

This script finds missing, outdated and unknown texts. It accepts the directories of
several extensions:


.. code-block:: bash

   php Tests/checkLanguageFiles.php . ../gy_gedcom
Texts for the developer or administrator, like the upgrade wizards, are only in English.
