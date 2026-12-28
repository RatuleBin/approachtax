APPROACH COURSES: WordPress plugin
==================================
Build courses, sell them with Stripe Checkout, enroll students automatically,
and manage students, payments and progress from the WordPress admin.

Requires: the "Approach Tax 2027" theme (for the student dashboard page), WordPress 6.0+, PHP 7.4+, HTTPS.

INSTALL
1. Plugins > Add New > Upload Plugin > approach-courses.zip > Install > Activate.
2. Approach LMS > Settings > "Import starter courses" (optional: loads your Mastering the Individual Tax Return course).
3. Connect Stripe (below).

DEMO / TEST MODE (default until Stripe keys are added)  [new in 1.2.0]
- With no Stripe secret key saved, the plugin runs in DEMO mode so you can show the whole website to your client:
  "Enroll now (demo)" enrolls the student instantly, creates their account, and opens the course. No money moves.
- Demo enrollments are labelled "Demo (no payment)" in Students and Payments, and are recorded with amount 0,
  so they never count as revenue.
- A yellow reminder shows in the WordPress admin while the site is in demo mode.
- Safety: if someone types an email that already has an account, demo mode asks them to sign in first (it never signs
  anyone into an existing account).
- As soon as a real secret key (sk_test_... or sk_live_...) is saved, the SAME Enroll button switches to real Stripe
  Checkout automatically. Nothing else has to be changed.

HAND-OVER CHECKLIST (for your client)
1. Approach LMS > Settings > Demo enrollments > "Remove all demo enrollments" (clears the practice data).
   Delete any practice student accounts under Approach LMS > Students if wanted.
2. Follow "CONNECT STRIPE" below with the client's own Stripe account (test keys first, then live keys).
3. Settings > Payment mode > choose "Stripe only" and Save. This guarantees courses can never be taken for free,
   even if the keys are removed by mistake.
4. Buy a course once with a Stripe test card (4242 4242 4242 4242), then switch to live keys.

CONNECT STRIPE (about 5 minutes)
1. stripe.com > Developers > API keys > copy the SECRET key (sk_test_... to practise, sk_live_... for real sales).
   Do NOT use the Publishable key (pk_...): Stripe rejects it, and this plugin will not save it.
2. Approach LMS > Settings > paste it into "Secret key" > Save.
3. Stripe > Developers > Webhooks > Add endpoint:
   - URL: shown on the Settings page (https://yoursite.com/wp-json/approach/v1/stripe-webhook)
   - Events: checkout.session.completed, checkout.session.async_payment_succeeded,
     checkout.session.async_payment_failed, checkout.session.expired, charge.refunded, charge.dispute.created
4. Copy the "Signing secret" (whsec_...) into "Webhook signing secret" > Save.
5. TEST FIRST with test keys: buy a course with card 4242 4242 4242 4242 (any future date, any CVC).
   Then switch to live keys and create a new live webhook.
Optional (more secure): put the keys in wp-config.php instead of the database:
   define( 'APPROACH_LMS_STRIPE_SECRET', 'sk_live_...' );
   define( 'APPROACH_LMS_STRIPE_WEBHOOK_SECRET', 'whsec_...' );

ADD / EDIT / DELETE COURSES
Approach LMS > Courses > Add course.
- Title, Excerpt (short description) and Course image (right side) appear on the website cards.
- "Course details & pricing": price, currency, badge, instructor, open/closed for sale.
- "Curriculum": add modules, then lessons. Each lesson can have text sections, a video
  (YouTube / Vimeo / uploaded file), a file (PDF etc.) and quiz questions.
  "Counts as" = Lesson, Knowledge check, or Final exam (unlocks after all other lessons are done).
- Publish to sell. Move to Draft or Trash to remove it from the site. Students who already bought keep
  their records; to stop access use Students > student > Revoke access.

STUDENTS & PAYMENTS (admin)
- Approach LMS > Students: name, email, phone, courses, amount paid, progress %, last activity.
  Search, filter by course, export to CSV.
- ADD A STUDENT: Students > "Add student". Enter name + email (+ phone), tick the courses, and either let the
  student choose their own password (they get a setup email) or type a temporary password. If the email
  already has an account, the courses are added to it.
- Click a student to manage them:
    Enroll in a course ........ gives access without a payment
    Remove access ............. per course (can be restored); "Delete record" removes a manual enrollment
    Remove access to all courses
    Delete student account .... deletes the login + progress. Payment records are ALWAYS kept.
                                Staff accounts (admins, editors) cannot be deleted from here.
- SIGN-IN HELP (on the student page), use in this order if a student cannot sign in:
    1. Email a password reset link
    2. Get a link to send myself (a one-time link you can paste into WhatsApp/SMS; valid 24 hours)
    3. Set a new password (you choose it and tell the student; their old sessions are signed out)
- Approach LMS > Payments: every checkout with status (active, pending, refunded, disputed, abandoned)
  and a link to the payment in Stripe. Export to CSV.

STUDENT ACCESS RULES
- Students never see the black WordPress toolbar and cannot open /wp-admin; they are sent to their dashboard.
- After signing in they land on the dashboard; after signing out they return to the home page.
- Staff accounts (anyone who can edit posts) are never affected.
- To turn these off: add_filter( 'approach_lms_block_admin', '__return_false' ); and
  add_filter( 'approach_lms_hide_admin_bar', '__return_false' );

WHAT HAPPENS WHEN SOMEONE BUYS
1. "Enroll now" asks for name, email (phone optional) and sends them to Stripe's hosted checkout.
2. After payment, the student account is created, access is granted, and they receive a password email
   and an enrollment email. You receive a sales notification (can be turned off).
3. The same browser is signed in automatically and lands in the course dashboard.
4. Refunds and chargebacks in Stripe remove access automatically.

REVIEWS (public reviews under each course)  [new in 1.3.0, replaces Community]
- The old Community feature has been removed. Reviews replace it.
- Every course card (homepage and the [approach_courses] grid) shows the star average and a "Check reviews" button.
  Clicking it opens a popup with the course's reviews: rating summary and 1-5 star breakdown on the left, and the
  reviews on the right (stars, text, photos you can enlarge, videos). Anyone can open it, no login needed.
  Press Esc, click the dark background or the X to close it.
- ONLY students who PAID for that course can write a review, once per course. They get: a star rating (required),
  text, up to 4 photos (JPG/PNG/WebP/GIF, 5 MB each) and a video (YouTube / Vimeo link, or an MP4/WebM/MOV upload).
  At least text, a photo or a video must go with the stars.
- Where students write it: inside the same popup (a "Write a review" button appears when they are signed in and own the
  course) and from a coral "Review this course" button on their dashboard.
- Public readers see names as "First L." with a "Verified student" badge. Emails are never shown.
- A student can delete their own review and write a new one. Refunded / revoked students can no longer review.
- Approach LMS > Reviews: see every review, Approve (when approval is on), Feature (shows first) or Delete.
  Filter by course. Deleting a review also deletes its photos and video files.
- Approach LMS > Settings > Reviews:
    On / Off ............ turn reviews off entirely
    Who can review ...... "Only students who paid" (default) or "Any enrolled student" (includes manual enrollments).
                          While the site is in DEMO mode, demo enrollments can review so you can show your client.
    Approve first ....... if Yes, new reviews stay hidden from the public until you approve them (you get an email).
    Largest video upload  default 50 MB. The server limit still applies. A YouTube link works for longer videos.
- You get an email for each new review (same switch as "Notify me of new sales").
- Put the reviews of one course on any page: [approach_reviews course="individual-tax-return"].
- Uploaded files are saved in wp-content/uploads/approach-reviews/ with random file names.
- Limits: 6 review attempts per person per hour; text up to 2,000 characters.
- If you use a cache plugin, exclude /wp-json/approach/ from caching (reviews are loaded live from there).
- Themes that draw their own course cards: the Approach Tax theme (updated front-page.php) already does this. For any
  other card, add this where the button should appear (it needs a card from approach_lms_cards()):
      <?php if ( function_exists( 'approach_lms_reviews_button_html' ) ) { echo approach_lms_reviews_button_html( $card ); } ?>
  Or add data-apr-reviews="course-slug" data-apr-title="Course title" to any button of your own to open the popup.
- UPGRADING from 1.2.0: Community data is NOT deleted. The old table (wp_approach_community) and the folder
  wp-content/uploads/approach-community/ stay where they are but are no longer used or shown. Delete them if you
  do not need them.

GOOGLE DRIVE VIDEOS, PRIVATE PDFs & POWERPOINT SLIDES  [1.3.2 / 1.4.0 / 1.4.1]
- Google Drive video: paste the Drive share link into the lesson's "Video link" box. It plays in the same video frame
  as YouTube / Vimeo. In Drive set sharing to "Anyone with the link" > Viewer. Use the link of one video file, not a folder.
- PRIVATE PDF (students can view but never download)  [new in 1.4.0]
  1. In the lesson, click "Upload private PDF" (under the File box) and choose the PDF. Leave "Let students download" unticked.
  2. The file is saved in wp-content/uploads/approach-private/, a folder the web server refuses to serve (.htaccess).
     Students never receive the file's address. The dashboard asks /wp-json/approach/v1/file, which checks the person is
     signed in AND enrolled in the course, and the pages are drawn on screen (no download button, no address to copy).
  3. PDFs picked from the normal media library still work, but they stay public at their address. The editor warns you:
     upload them again with "Upload private PDF" for full privacy.
- 1.5.2  FIX: images / logos / photos inside Canva-style PowerPoint exports were missing or showed as a grey panel in the
         viewer (pictures inside groups were drawn at the wrong size).
- 1.5.1  FIX: white / blank slides in the PowerPoint viewer. One element that could not be drawn used to blank the whole
         slide; it is now skipped and the rest of the slide shows. Blank draws are retried once fonts/pictures load or
         the frame becomes visible.
- 1.5.0  POWERPOINT IN THE BROWSER  (no LibreOffice needed; .pptx / .ppsx show like a PDF)
  1. In the lesson click "Upload private PDF or PowerPoint" and choose the .pptx (or .ppsx). Leave "Let students download" unticked.
  2. The file is kept as it is in the locked wp-content/uploads/approach-private/ folder. Students see it slide by slide in the
     dashboard (Previous / Next, arrow keys, swipe, Full screen). The dashboard asks /wp-json/approach/v1/file?format=pptx, which
     checks the person is signed in AND enrolled, exactly like private PDFs. The file's address is never sent to the page.
  3. .pptx / .ppsx links (media library, Dropbox, OneDrive) work too: the server fetches and caches them for a day.
  4. Older .ppt / .pps files still need LibreOffice (converted to a private PDF) - or just re-save them as .pptx.
  5. Drawing is done by the bundled "pptx-preview" library (assets/slides-viewer/vendor, ISC licence). It handles text, shapes,
     pictures, tables and common charts. It does NOT show animations, transitions, SmartArt, embedded video/audio, and fonts the
     student's device does not have are replaced. If one deck looks wrong, export it to PDF (File > Export > PDF) and upload that.
  6. Prefer LibreOffice's rendering? Add: add_filter( 'approach_lms_convert_slides_to_pdf', '__return_true' ); (needs LibreOffice).
  7. Needs no theme change: the viewer is a page inside this plugin that the dashboard already knows how to show in its frame.
  8. Honest limit: the browser must receive the file to draw it, so a technically skilled student could save it from the browser's
     developer tools (the same is true of PDFs). No screenshot or phone photo can be stopped either.
- 1.4.4  Admin note also shown for PowerPoint files in the media library.
- 1.4.3  PowerPoint fixes: Dropbox / OneDrive share links are turned into direct-download links before the server fetches them;
  failures now say why (blocked address, web page instead of file, HTTP error); admins see the real reason inside the lesson
  instead of a generic message; the File field label no longer suggests pasting links for slides. Needs the matching theme (1.0.1).
- POWERPOINT LINKS  [1.4.2]  Pasting a .pptx link (media library or any http(s) address) into a lesson's File field now works:
  the first time a student opens it, the server converts it to a private PDF (cached in the locked folder) and shows it in the
  private viewer. Needs LibreOffice on the server; without it, upload a PDF instead.
- POWERPOINT SLIDES  [1.4.1]  (same private viewer as PDFs: no Google or Microsoft viewer, no download button)
  1. In the lesson click "Upload private PDF or PowerPoint" and choose the .pptx (or .ppt / .ppsx). Leave "Let students download" unticked.
  2. The server converts it to a PDF (LibreOffice) and keeps ONLY the PDF, in the locked wp-content/uploads/approach-private/ folder.
     The PowerPoint itself is deleted right after the conversion. Students see the slides in the dashboard's private viewer.
  3. If your server has no LibreOffice, the button only offers PDF. Then in PowerPoint use File > Export > PDF and upload that PDF.
     (Ask your host to install LibreOffice, or add_filter( 'approach_lms_soffice_path', fn() => '/path/to/soffice' ); if it is in an unusual place.)
  4. Google Drive / Slides links in the File box are no longer shown to students (Google's viewer has pop-out and download controls).
     Lessons that still use one show "not available for private viewing" until you upload the deck as above.
     Google Drive VIDEO links are unchanged.
  (Developers: add_filter( 'approach_lms_allow_google_viewer', '__return_true' ); or 'approach_lms_allow_office_viewer' brings the old viewers back.)
- Needs the Approach Tax theme version that includes the private PDF viewer (assets/dashboard + assets/vendor/pdfjs).
- Honest limit: nothing can stop a screenshot, a phone photo, or a technically skilled student saving the data from the
  browser's developer tools. This blocks the normal ways of downloading and sharing, and every page carries the student's
  watermark. Reviews still accept YouTube / Vimeo links only.
- If your server is NGINX (not Apache / LiteSpeed), .htaccess is ignored: ask your host to deny access to
  wp-content/uploads/approach-private/.

SHORTCODES (any page, including Elementor's Shortcode widget)
  [approach_courses]                     grid of all published courses with Enroll buttons
  [approach_reviews course="individual-tax-return"]   the public reviews of one course (stars, text, photos, video)
  [approach_enroll course="individual-tax-return" label="Enroll now"]

NOTES
- Caching: the payment return page runs through admin-post.php so page-cache plugins (LiteSpeed, WP Rocket)
  cannot interfere. If you use a cache plugin, also exclude /wp-json/approach/ from caching.
- Quizzes: a student passes with a score of 80% or higher (they do not need every answer right). Each question can
  have an optional Hint (students reveal it before answering) and an optional Explanation (shown after they submit).
  Their best score and attempt count are saved with their progress. To change the pass mark, edit AQ_PASS in the
  theme's assets/dashboard/dashboard.js (search for "AQ_PASS=80").
- Quiz answers are checked in the student's browser, so a technical student could find them. Fine for
  progress tracking; do not rely on it for certification.
- Course content is only sent to students who own the course (checked on the server).
- Lesson progress is saved to your database, so it follows the student across devices.
- Prices must be at least about $0.50 (Stripe minimum). Free courses: enroll students manually.
- Taxes/VAT: not calculated. Enable Stripe Tax on your Stripe account if you need it.

LESSON FILE LINKS (preview for students)
Paste a link in the lesson's "File link" and students see it previewed in the dashboard:
- Canva (any /design/... share link, canva.link short links too): shown through Canva's embed. Share > "Anyone with the link can view".
- Google Docs / Slides / Sheets / Drive (and "Publish to the web" links): shown through Google's preview. Share > "Anyone with the link".
- PDF link: the server fetches it and streams it privately (needs a direct link to the .pdf).
- PowerPoint (.pptx) link: drawn slide by slide in the private viewer (needs a direct file link).
Turn the Canva/Google embeds off with: add_filter( 'approach_lms_allow_link_embeds', '__return_false' );

MASTERING THE INDIVIDUAL TAX RETURN — 8-WEEK STARTER COURSE  [starter data]
- The "individual-tax-return" entry in data/sample-courses.json is now the full 8-week course from the
  instructor's syllabus (Patrick Philizaire, MBA, EA): a "Before you begin" module (schedule: one day a
  week, Fri/Sat/Sun/Mon, 7:00-11:00 PM EST on Zoom; materials: IRS publications 17, 501, 502, 503, 505,
  529, 530, 536, instructor-provided 2025 software, Windows computer required), then Weeks 1-8 as modules,
  each with explanation lessons, a hands-on practice knowledge check, and a final exam ("Counts as Final
  exam") in Week 8. 49 lessons in total. Price, image, badge and learner label are unchanged.
- SLIDES: each week has "Slides: ..." lessons linked to the class PowerPoint decks hosted on the site
  itself (wp-content/uploads/2026/12/...), which the dashboard shows in its own slide viewer
  (Foundations / Filing Requirements / Filing Status in Week 1; Dependents and Residency Status in Week 2;
  Gross Income in Week 3; Deductions in Week 4; Credits in Week 5; Schedule C in Week 6; State Income Tax
  in Week 7 \u2014 that deck also contains the Form 1040-X amendments section). Week 8 has no deck yet, so
  those lessons are taught from their text sections and practice exercises until a deck is added.
- PRIVACY: with these site-hosted .pptx links, enrolled students see the slides in the locked viewer and
  never receive the file's address from the dashboard (the server fetches and caches the deck). BUT the
  files themselves sit in the public uploads folder and this repository is public, so anyone who knows a
  direct URL can download the deck. For a paid course, re-upload each deck in its lesson with
  "Upload private PDF or PowerPoint" (leave "Let students download" unticked), then clear the File
  link \u2014 the copy in the locked folder is then the only one students can reach.
- IMPORT: the starter importer never overwrites an existing course slug. A site that already imported the
  old placeholder version will NOT pick this up by importing again. Either edit the existing course in
  Approach LMS > Courses (the new text/quiz content is in data/sample-courses.json), or \u2014 only if no
  student is enrolled \u2014 delete the old course and import starter courses again.
