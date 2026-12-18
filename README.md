# Widget Manager
Dashboard widget manager for EVO 1.4.x, 3.x and 3.5.x

http://www.tattoocms.it/extras/plugins/widget-manager.html

A small EVO plugin to hide, resize and sort default dashboard widgets

- Show/Hide widgets: show/hide/AdminOnly
- Widget size: 12/6/4/3
- Menu index: sort widget order by number

<img width="1051" height="739" alt="WidgetManager-142-config" src="https://github.com/user-attachments/assets/f012c160-0510-4b95-8642-be90af588c1c" />


# Troubleshooting/Faq

#### Q: Can't hide/show/resize widgets 

#### R: The plugin must be the last one to run in the dashboard
- Go to **Elements > Plugins > Edit Plugin Execution Order > OnManagerWelcomeHome** 
- Drag **Widget Manager** Plugin **BELOW** all other plugins (at the bottom of the list)
- Save
