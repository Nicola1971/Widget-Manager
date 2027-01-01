# Widget Manager
**Your dashboard, your way**

Arrange the dashboard of Evolution CMS: order, width and visibility of every widget.

http://www.tattoocms.it/extras/plugins/widget-manager.html

Open the dashboard and click **Arrange**, at the top right. Every widget gets its commands, and you see the result while you work:

- **Arrows**: move the widget before or after the others
- **Width**: 1/4, 1/3, 1/2, 2/3, 3/4 or full width
- **Visibility**: visible, administrators only, hidden

Then **Save**. **Original layout** goes back to the dashboard as it was before the plugin.

## How it works

- It works with the widgets of Evolution and with the ones of any other plugin
- The layout is saved in the database and is the same for all the users
- A plugin whose widgets are all hidden is not executed: a hidden RSS feed does not slow down the dashboard
- A widget installed later appears at the end, until you move it
- It follows light and dark themes. With the EvoFLAT theme there is also a button in System Settings > EvoFlat Theme > Dashboard

The order of execution of the plugins no longer matters.

## Who can arrange the dashboard

Choose it in the configuration of the plugin, **Show Arrange button for**:

- **All** (default): the users who can change the system settings
- **AdminOnly**: administrators
- **AdminExcluded**: the users who can change the system settings, except administrators
- **ThisRoleOnly**: the role with the id written in **Show only to this role**
- **ThisUserOnly**: the username written in **Show only to this user**

A role or a user chosen here does not need the permission to change the system settings. More ids or usernames can be separated by commas. The layout is still the same for everybody.

## Requirements

Evolution CMS 1.4.x, 3.x or 3.5.x, PHP 7.4 or later.

## Update from 1.x

The dashboard keeps the order, widths and visibility set in the configuration of the plugin. When you save a layout with **Arrange** it takes their place, and the old fields in the configuration have no more effect.

## Languages

English, Dutch, French, German, Italian, Russian, Spanish and Ukrainian. The language is the one of the manager.
