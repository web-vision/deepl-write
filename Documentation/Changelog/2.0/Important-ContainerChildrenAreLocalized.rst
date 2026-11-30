..  _important-1796033171:

===========================================================
Important: Content elements inside containers are localized
===========================================================

Description
===========

With :guilabel:`b13/container` installed, localizing a page with
:guilabel:`DeepL Write` created the container elements in the target
language, but left them empty: the content elements inside a container were
not localized.

The `deeplwrite` command is now passed on to the children of a container,
including nested containers, the same way :guilabel:`b13/container` does it
for a plain localization.

Impact
======

Content elements inside containers are localized and rephrased with
:guilabel:`DeepL Write` together with their container. A project-specific
DataHandler hook that worked around this can be removed.
