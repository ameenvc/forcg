# SaaS administration theme

The platform screens use the application's bundled OneUI theme. The company workspace keeps its existing layout.

- `resources/views/saas/layout.blade.php`: OneUI sidebar, header, account menu, footer, and asset loading.
- `resources/views/saas/login.blade.php`: responsive platform sign-in and password visibility control.
- `resources/views/saas/tenants.blade.php`: tenant summary cards, search/pagination, registration/edit dialogs, and activity.
- `resources/views/saas/partials/alerts.blade.php`: escaped status and validation messages.
- `public/css/saas-admin.css`: scoped SaaS styling layered over OneUI.
- `public/js/saas-admin.js`: address preview, password visibility, modal validation recovery, copy feedback, and navigation helpers.

The layout loads `jquery.min.js` followed by the existing `oneui.app.js` bundle, which already contains Bootstrap. Do not also load `oneui.core.min.js`: loading Bootstrap twice makes dropdowns toggle twice. No additional npm packages or frontend build are required for the SaaS-specific files.

The central layout does not inherit `layouts.backend`: the company layout loads tenant-specific data and integrations which are not part of platform administration. Counts and activity come from the central registry; payment information and unimplemented sections are not simulated.

All forms retain their existing Laravel routes, CSRF protection, and server-side validation. Dialog validation returns to the submitted form and preserves its values. The table scrolls horizontally within its container on small screens, while the page remains within the viewport. OneUI supplies modal focus handling and responsive navigation. Reduced motion, labelled fields, keyboard focus, and live status feedback are supported.

## Brand assets

The CGBOD wordmark uses the existing `public/media/photos/logo_cgbod.png`. The Setilas attribution uses `public/images/setilas.png` on the login and admin footers. The official Setilas favicon is reused from `public/media/favicons/Setilas_logo.jfif`. Images retain their original colors and aspect ratios and load locally.

## Deployment

Pull the latest code, clear compiled Blade views with `php artisan view:clear`, and reload the browser. The SaaS hostname and administrator credentials are unchanged.

## Verification

The Laravel tenancy suites cover platform login, tenant lifecycle changes, and host/database boundaries. Browser verification additionally covers the desktop/mobile layouts, password visibility, native OneUI navigation and dialogs, registration validation and retained input, address preview, search, editing a plan, suspension, and sign-out.

## Typography and visual hierarchy

The central screens use the existing locally served CGBOD Inter UI variable font (400–700), preloaded once and displayed with swap. This avoids an external font service and preserves icon font families.

| Element | Default size |
| --- | --- |
| Body copy and form values | 18px / 1.125rem |
| Labels, navigation, buttons, table values, helper text | 16px / 1rem |
| Metadata, table headers, status badges, footers | 14px / .875rem |
| Card titles | 20px / 1.25rem |
| Dialog and settings section titles | 24px |
| Page titles | Responsive 32–40px |
| Metric values | 40px desktop, 32px phone |

Sizes use relative units so user font settings and text scaling work. Muted text uses a darker slate color; status and plan badges use stronger foreground colors. Inputs are at least 52px high, primary actions at least 44px, and compact directory actions at least 44px. Phone forms keep 18px input text, and lengthy dialogs scroll to their submit controls. Buttons in the directory have consistent spacing and can wrap within the action column. The wide table scrolls inside its own container.

Rounded cards, subtle shadows, clearer heading weights, and consistent form spacing provide the same visual language across login, dashboard, setup/edit/password/DNS dialogs, and Cloudflare configuration. The administration stylesheet is scoped to `.saas-app` and does not restyle company modules.

The typography refresh was checked in Chromium at 360, 390, 768, 1280, and 1440px widths and with 200% text scaling. Verification covered font loading, overflow, registration validation, domain preview, modal controls and scrolling, and settings layouts. Preview images use local test organizations.

The reading-comfort revision increases the entire type scale, including mobile metadata and security screens. The central stylesheet URL carries its file modification time as a cache version so a deployment does not retain an older cached stylesheet.

The sidebar alignment revision uses a 280px desktop navigation column with a flexible native scrolling area and a separate footer. It removes the duplicate promotional registration card, prevents the footer from covering navigation, and aligns icon, label and badge columns consistently. The larger reading scale is retained.

The tenant directory groups its creation date with organization metadata, freeing desktop space for management actions while preserving the same information. Navigation margins are reset to remove OneUI’s negative list offsets.

The tenant directory now uses compact summary cards, narrower row spacing and a three-dot action menu. Workspace/DNS/readiness metadata wraps without reducing the established text scale; phone cards keep Plan and Status together. Dropdowns remain outside clipping containers and retain keyboard dismissal and existing role-aware actions. Repeated activity labels and excess setup-card copy were removed.

Cloudflare automation status is shown in the directory and per hosting location during registration. Initial Cloudflare configuration defaults to automatic assignment after setup; existing manual settings remain manual. Automatic mode requires at least one server target, and registration checks that its selected location has a target. Credentials are configured once in Cloudflare DNS settings; no live DNS operation is performed just by displaying or saving the directory.
