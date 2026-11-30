APPROACH TAX NEWS (plugin) 1.0.0
================================
Install this plugin AND the updated "Approach Tax 2027" theme (1.1.0). The plugin holds the content and admin tools; the theme draws the pages. If the plugin is switched off, the site simply hides Tax News.

INSTALL
1. Plugins > Add New > Upload Plugin > approach-tax-news.zip > Activate.
2. Appearance > Themes > upload the new approach-tax.zip (replace the current one).
3. Settings > Permalinks > Save (once), so /tax-news/ works.
4. Optional: install the Approach Courses plugin (already on your site) to link articles to programs.

WRITING POSTS (Tax News > New post)
- Pick a category card first. IRS News & Updates: add the IRS link and the 3-line summary. ApproachTax Article: just write. External article: source name + original link (required) and your 2-3 sentence note in the article box; never paste the full article.
- Short summary: the text on cards. Cover image: upload, or leave empty to use the category colour.
- Editor buttons: Bold, Italic, Heading (use Heading 2 for sections; they build the "In this article" list), lists, Link, Key takeaway (callout box). Image / Video / PDF: "Add Media".
- Where it shows: Feature at top (the newest featured post sits big on /tax-news/), Show on homepage, Email to subscribers (goes in the next Monday newsletter), Students only (signed-in students only; others see a sign-in box).
- Link to program: shows a Related program card with price and Enroll button.
- Publish now, or use "Schedule" in the Publish box to pick a date and time.

HOMEPAGE
- "What's new in tax." appears after Programs. It shows the newest posts marked "Show on homepage", one per category when possible. It hides itself if there are none.

IRS FEED (Tax News > IRS feed)
- Paste the IRS newsroom RSS address, choose how often to check. New headlines land in "Pending review"; nothing shows on the site until you click Approve & publish. "Add my summary first" opens the post for editing. Dismiss removes it for good (it will not be re-imported).
- The IRS feed address is not pre-filled: confirm the right IRS newsroom feed on irs.gov and paste it in.
- WordPress runs scheduled checks when the site gets visits. For exact timing, ask your host to run wp-cron by a real cron job.

KEY IRS DATES (Tax News > Key IRS dates)
- Edit the dates shown on the Tax News page and in the dashboard "Next IRS deadline" card. Past dates hide automatically. Check them against IRS.gov; the starting dates are examples.

NEWSLETTER (Tax News > Newsletter)
- Sign-up forms are on the Tax News page, every article and the footer. New subscribers confirm by email first, every email has an unsubscribe link.
- Every Monday 8:00 (site time) the posts with "Email to subscribers" are sent to confirmed subscribers in small batches. "Send now", "Send a test to me" and a CSV export are on the same page.
- For reliable delivery install an SMTP plugin (e.g. WP Mail SMTP) or connect Brevo / SendGrid.

STUDENT DASHBOARD
- A "Tax News" link with the number of new posts since the student's last visit, plus "Latest IRS updates" and "Next IRS deadline" cards under the welcome banner.

REST (for developers): approach/v1/news/subscribe, news/view, news/dashboard, news/seen. Data: post type tax_news, taxonomies news_category and news_tag, post meta prefixed _tn_.
