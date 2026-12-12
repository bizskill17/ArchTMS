# Architecture Firm Website — standalone WordPress plugin

This plugin creates a public architecture firm website and a private content panel. It does not require or access ArchTMS.

## Installation on a new WordPress site

1. Zip the entire `arch-firm-website` folder (the ZIP must contain the folder and `arch-firm-website.php` inside it).
2. In WordPress, go to Plugins → Add New → Upload Plugin. Upload the ZIP and activate it.
3. Activation creates Home, About, Projects, Services, Team, Contact and Website Admin pages. It sets the new Home page as the WordPress static front page, so visiting the domain root displays the public website automatically. Other pages appear at `/about/`, `/projects/`, `/services/`, `/team/`, `/contact/`, and `/website-admin/` on a standard permalink setup.
4. Sign in as a WordPress Administrator and open **Firm Website** in the WordPress menu, or visit `/website-admin/`. Edit firm details, homepage text, images, portfolio projects, services, and team members. Published changes appear immediately.
5. Visitors can view every public page and send contact enquiries without signing in. Enquiries appear in Website Admin. Email delivery also depends on the WordPress mail setup.

The plugin uses its own HTML templates and CSS for its pages and does not call `wp_head()`/`wp_footer()`, preventing the existing WordPress theme's layout from taking over. Its Website Admin requires WordPress `manage_options` permission; logged-out users go to the normal WordPress sign-in and return to the panel. Use WordPress Users to manage administrator accounts. No ArchTMS account or plugin is needed.

The plugin stores website projects, services, team members and enquiries in its own WordPress post types. No external repository or separate database is needed. Disabling the plugin restores the site's prior front-page selection if it is still pointing to the plugin's Home page; it does not delete website content or pages.

If a site already has pages named About, Projects or Contact, activation creates distinct `arch-firm-` page slugs for collisions and keeps existing pages intact. The site should have HTTPS enabled, and contact email should be tested after configuring WordPress mail delivery.

This first release has one editable site design and one main image per project. It does not import the existing 4Line Architects website or link to ArchTMS records.
