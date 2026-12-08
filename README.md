# Architecture Firm Website — standalone WordPress plugin

This plugin creates a public architecture firm website and a private content panel. It does not require or access ArchTMS.

## Installation on a new WordPress site

1. Zip the entire `arch-firm-website` folder (the ZIP must contain the folder and `arch-firm-website.php` inside it).
2. In WordPress, go to Plugins → Add New → Upload Plugin. Upload the ZIP and activate it.
3. Activation creates Home, About, Projects, Services, Team, Contact and Website Admin pages. It sets the new Home page as the WordPress static front page, so visiting the domain root displays the public website automatically. Other pages appear at `/about/`, `/projects/`, `/services/`, `/team/`, `/contact/`, and `/admin/` on a standard permalink setup.
4. Sign in as a WordPress Administrator and open **Firm Website** in the WordPress menu, or visit `/admin/`. Edit firm details, homepage text, images, portfolio projects, services, and team members. Published changes appear immediately.
5. Visitors can view every public page and send contact enquiries without signing in. Enquiries appear in Website Admin. Email delivery also depends on the WordPress mail setup.

The plugin uses its own HTML templates and CSS for its pages and does not call `wp_head()`/`wp_footer()`, preventing the existing WordPress theme's layout from taking over. Its Website Admin requires WordPress `manage_options` permission; logged-out users go to the normal WordPress sign-in and return to the panel. Use WordPress Users to manage administrator accounts. No ArchTMS account or plugin is needed.

The plugin stores website projects, services, team members and enquiries in its own WordPress post types. No external repository or separate database is needed. Disabling the plugin restores the site's prior front-page selection if it is still pointing to the plugin's Home page; it does not delete website content or pages.

If a site already has pages named About, Projects or Contact, activation creates distinct `arch-firm-` page slugs for collisions and keeps existing pages intact. The site should have HTTPS enabled, and contact email should be tested after configuring WordPress mail delivery.

This first release has one editable site design and one main image per project. It does not import the existing 4Line Architects website or link to ArchTMS records.

Version 1.6.0: existing plugin-owned admin pages migrate to `/admin/` unless that slug is already occupied. The old `/website-admin/` URL redirects to the renamed page when unoccupied. Existing content and login permissions are unchanged.

Version 1.7.0: distinct full-width service and studio section backgrounds (warm ivory #F4F1E9 and soft sage #DCE3D5). Applied at runtime to existing ArchWeb assets without reinstalling them.

## 1.8.0
Four original service illustrations, replaceable with image URLs in Services. Existing saved content and verified repository assets are retained.

## 1.9.0
Remove visible service card numbering and reduce the gap above service titles.

## 2.0.0
Optional LinkedIn, Instagram and Facebook IDs or URLs in Contact; validated profile links in the public footer. Existing saved contact data is migrated on read.

## 2.1.0

- Replaces the public footer Back to top text with an accessible upward arrow.
- Removes the public Studio admin link for all visitors, including signed-in administrators, at all screen sizes. Direct /admin access remains unchanged.


## 2.2.0

- Uses coloured LinkedIn, Instagram and Facebook brand-style footer icons instead of monochrome outline icons.


## 2.3.0

- Replaces the diagrammatic project thumbnails with realistic project-style images that match the project headlines.

## 2.4.0

- Resolve saved legacy project SVG paths and generated image filenames to packaged assets; identify generated visualisations.


## 2.5.0

- Renders saved logo and display mode in initial PHP HTML for homepage header/footer and project headers. Removes the asynchronous branding replacement to avoid flashing the original placeholder logo. No database reset or repository reinstallation required.


## 2.6.0

- Fixed public header on desktop and mobile, with a dark background for readability and anchor offset. Mobile navigation remains accessible on project detail pages.

## 2.7.0

- Bold team member designations on desktop and mobile.

## 2.8.0
- Portfolio cards are non-clickable; individual image captions replaced with a single portfolio image note.

## 2.9.0

- Simplifies default portfolio labels to category names and displays them in bold, including existing saved labels.

## 3.0.0

- Hide project detail link in admin; upload project images to WordPress Media Library with preview.

## 3.0.1

- Remove the portfolio footer note.


## 3.1.0

- Compact admin image previews and upload controls for project, service and team images; existing logo upload retained.

## 3.1.1

- Corrects removal of the detail page link field from the Projects editor, retaining stored values.

## 3.2.0

Reviews after Team; private admin CRUD, optional photo upload, rating, order and publication controls. No default reviews.

## 3.2.1
Four clearly labeled demo reviews are seeded only when no review option exists. Existing saved reviews (including an intentionally empty list) are preserved.

## 3.2.2
- Removed review carousel buttons and automatic movement; reviews remain manually scrollable by touch, mouse scrollbar or keyboard.


## 3.2.3

- Added gentle horizontal auto-movement to the public Reviews section, while preserving touch/drag/manual scrolling and pausing on interaction.

## 3.2.4

- Fix review movement by accumulating elapsed-time displacement and disabling scroll snapping.

## 3.2.5

- Light sage fixed header and mobile menu with dark navigation text.
