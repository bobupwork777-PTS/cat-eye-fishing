CAT EYE OUTFITTER - REFRESHED HOME PAGE

TO REVIEW (the live home page is not touched)
1. Upload index-new.html to the website's main folder, next to index.html.
2. Upload the folders images/home and images/facebook into the website's existing images folder.
3. Open https://cateyefishing.com/index-new.html

TO GO LIVE (after approval)
1. Rename the current index.html to index-old.html (your backup).
2. Rename index-new.html to index.html.

TO UNDO
Rename the files back.

TO REFRESH THE FACEBOOK PHOTOS
Replace the files in images/facebook (fb-01.jpg to fb-08.jpg), then update the dates and links in the page.
The live feed panel beside them updates by itself.

AUTHORIZATION FORM (cancel.html)
Upload together to public_html: cancel.html, send-authorization.php, mail-config.php, PHPMailer folder. Needs PHP 7 or newer.
Settings are in mail-config.php: mail_to is who receives the form.
With smtp_pass empty, email goes out through the hosting's own mail server. No password is needed.
If emails do not arrive, look in spam, then in error_log in the same folder.
