# ArchTMS Website companion plugin

Independent public architectural practice website with an ArchTMS administrator panel. Portfolio projects are separate from ArchTMS project records.

## Install

1. Install and activate ArchTMS (`banka-tms-app`) on the same WordPress installation.
2. Zip this `archtms-website` directory, upload it in WordPress → Plugins → Add New → Upload Plugin, and activate it. Activation creates `/architecture/` and its About, Projects, Services, Team, Contact and Admin child pages. Existing pages with these paths are reused; inspect them before activation if the site already uses `/architecture/`.
3. Visit `/tms-dashboard/` and log in with an active **ArchTMS Admin** account. Open `/architecture/admin/` to enter the firm's details and add published projects, services and team members.
4. Share `/architecture/` as the public website. Visitors do not need a login. Contact form submissions appear in Website Admin; delivery to the configured email additionally depends on the WordPress mail setup.

The plugin does not change the WordPress homepage or create navigation outside `/architecture/`. Set up a domain or redirect for `/architecture/` separately if you want the public site at the domain root. The public pages use their own full-page HTML template and CSS instead of the active theme. They deliberately do not call `wp_head()` or `wp_footer()`, so theme and other plugins' front-end assets/widgets are not injected.

Website Admin uses the existing ArchTMS signed session and currently permits only active ArchTMS Admin users. WordPress login alone does not grant panel access. The panel redirects signed-out visitors to the ArchTMS login. Each edit validates a WordPress nonce and checks the role. Records can be unpublished or moved to trash; public pages only show published records. Uploaded images are restricted to JPG, PNG and WebP up to 5 MB.

Version 1 has a single site design and a single image per project. Importing the existing 4Line Architects site and connecting to ArchTMS projects are future work. Existing ArchWeb deployment and its admin data remain separate.
