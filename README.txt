APPROACH TAX 2027: WordPress theme
==================================

INSTALL
1. WordPress admin > Appearance > Themes > Add New > Upload Theme > choose approach-tax.zip > Install > Activate.
2. Install the free "Elementor" plugin (Plugins > Add New) if you want to use the page builder.

BRANDED LOGIN
- The WordPress sign-in, lost-password and set-password screens are restyled to match the site
  (navy background, your logo, coral button). Nothing to configure; the logo comes from Customize > Site Identity
  if you set one, otherwise the Approach logo.

WHAT ACTIVATION DOES
- Creates a "Contact" page (/contact/) with a working message form. Messages are emailed to the
  Contact email (Appearance > Customize > "Approach: contact & social"). Phone is set there too.
  The form has spam protection (hidden field, timing check, 5 messages per hour per visitor).
- Creates a "Refund Policy" page (/refund-policy/) with your policy text and links it in the footer.
  Edit it any time under Pages; it is never recreated or overwritten.
- Creates a page called "Dashboard" that uses the "Student Dashboard" template.
- On a fresh site, creates a "Home" page and sets it as the static front page.

USING ELEMENTOR
- Any page/post: Edit with Elementor works as normal. The theme header and footer stay on the page.
- To REPLACE the built-in homepage design: Pages > Home > Edit with Elementor, and publish.
  (The built-in design shows until the front page has been built with Elementor.)
- Elementor Pro: Theme Builder header/footer/single/archive templates override the built-in header/footer.

EDITING THE BUILT-IN HOMEPAGE
- Menu: Appearance > Menus > assign to "Primary menu" (default links are used until then).
- Email / phone / Contact page URL / Instagram / Facebook / YouTube / Terms URL: Appearance > Customize > "Approach: contact & social".
  (Contact page URL is optional: leave it empty to use this site's own /contact/ page.)
- Logo: Appearance > Customize > Site Identity (defaults to the Approach logo).
- Programs section: built automatically from the courses in Approach LMS > Courses (newest first). The first 3 show;
  a "Load more programs" button reveals older ones. Prices and Enroll / Open course / Enrollment closed come from the plugin.
  Optional hand-designed cards: approach_programs() in inc/content.php.
- Reviews section: the APPROACH TAX LLC Google listing (cid 10596074365121315011). Shows the Trustindex
  "Widgets for Google Reviews" plugin ([trustindex no-registration=google]) when it is active.
  Otherwise it uses a pasted embed code, a Google API key, or reviews typed in Customize > "Approach: contact & social".
  With no API key it shows the three most recent real Google reviews and 5.0 / 89 as the summary; those are the
  defaults of approach_google_manual_reviews() and approach_google_rating / approach_google_count. Add a Places API
  key in the Customizer to pull all reviews live (Google returns up to 5 per place).
- FAQs, stats and headings: inc/content.php and front-page.php.

STUDENT DASHBOARD
- Lives on the "Dashboard" page. Visitors who are not logged in are sent to the WordPress login.
  To make it public: add_filter( 'approach_dashboard_requires_login', '__return_false' );
- Courses, lessons, quizzes and each student's progress come from the "Approach Courses" plugin
  (install it too). Without the plugin the dashboard shows a "plugin not active" message and the
  homepage shows the original three course cards as display-only.
- Quiz pass mark is 80% (AQ_PASS in assets/dashboard/dashboard.js). Hints and explanations are added per question in
  the plugin's course builder. Requires Approach Courses 1.5.3 or newer.
- Course cards on the homepage show Enroll / Open course / Enrollment closed automatically.

WOOCOMMERCE (optional)
- Payments use Stripe Checkout through the Approach Courses plugin, not WooCommerce.
- If WooCommerce happens to be active, the header cart icon links to its cart.

TAX NEWS (theme 1.1.0, needs the "Approach Tax News" plugin)
- Adds: "Tax News" menu link (lime NEW badge for 30 days, coral underline when active), the homepage "What's new in tax." section after Programs, /tax-news/ page, article pages (ApproachTax / IRS / external layouts), a footer Tax News column with newsletter sign-up, and dashboard link + widgets.
- Files: inc/tax-news.php, archive-tax_news.php, single-tax_news.php, assets/css/tax-news.css, assets/js/tax-news.js, assets/css/tax-news-dashboard.css, assets/js/tax-news-dashboard.js.
- If you use a custom Primary menu, "Tax News" is added automatically between About and Resources unless the menu already links to /tax-news/.


ALL-IN-ONE BUILD (theme 1.2.0)
==============================
This theme now includes the two plugins it used to need, so only the theme has to be installed:
- lms/   = "Approach Courses" 1.5.3 (courses, Stripe checkout, students, progress, reviews, protected files). Docs: lms/README-courses.txt
- news/  = "Approach Tax News" 1.0.3 (Tax News post type, IRS feed queue, newsletter). Docs: news/README-news.txt
- inc/modules.php loads both, creates their tables/roles/schedules on theme activation.

MOVING FROM THE OLD PLUGINS
1. Upload and activate this theme.
2. Deactivate and delete "Approach Courses" and "Approach Tax News" under Plugins.
   (If they are still active, their copy is used and the bundled one stays off; an admin notice reminds you.)
3. Your data is kept: same database tables and settings as before.

NOTE: content types, student data and the scheduled newsletter/IRS jobs now depend on this theme being active.
Switching to a different theme will hide Courses and Tax News until this theme is activated again (data is not deleted).
