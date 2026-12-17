# Site Navigation Menu

`Site Navigation (Menu).php` is a responsive WordPress navigation menu snippet. It registers the `[site_nav]` shortcode and builds the menu from the menus configured in the WordPress dashboard. It supports a mobile toggle, dropdown submenus, active-page styling, and colors from the site's Elementor or block-theme palette.

## Install

Add the PHP code to a PHP snippets plugin or your child theme's `functions.php`, then save and activate it. The code is a snippet and does not include PHP opening and closing tags.

Create a menu in **Appearance > Menus**, then place one of these shortcodes in a page or template:

```text
[site_nav]
[site_nav menu="Main Menu"]
[site_nav location="primary"]
```

The first shortcode uses the first available menu. Choose a menu by name, slug, or ID with `menu`, or use a registered theme menu location with `location`.

## Options

| Attribute | Purpose |
| --- | --- |
| `ink` | Link color; accepts a site global-color name or CSS color value. |
| `accent` | Hover, active, and submenu-toggle color; accepts a site global-color name or CSS color value. |
| `toggle_bg` | Mobile menu button background color. |
| `toggle_icon` | Mobile menu button icon color; otherwise a contrasting color is selected. |
| `breakpoint` | Screen width in pixels where the mobile menu starts (default `900`; values outside 320–1920 use the default). |

For example:

```text
[site_nav menu="Main Menu" ink="#15355B" accent="#F39126" breakpoint="768"]
```

Menu items and up to two menu levels are managed in WordPress. If no menu is available, users who can edit theme options see a prompt to create one.
