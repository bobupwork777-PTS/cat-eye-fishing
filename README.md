# Cat Eye Fishing — redesigned homepage

A complete, standalone redesign of **the homepage only** for [Cat Eye Fishing](https://cateyefishing.com/), built with standard HTML, CSS and JavaScript. No framework, build process, API key or package installation is required.

## Preview

1. Extract this ZIP into its own folder.
2. Open `index.html` in your browser, or run a local server:
   ```bash
   python -m http.server 8000
   ```
3. Visit `http://localhost:8000`.

## Project structure

- `index.html` — editable homepage copy, sections, SEO metadata and navigation.
- `assets/css/style.css` — responsive layout, palette, components and animation.
- `assets/css/fonts.css` — local font declarations.
- `assets/js/main.js` — accessible responsive navigation, hero slideshow, photo lightbox, scroll reveals and back-to-top.
- `assets/images/` — original Cat Eye Fishing photography and logo, optimized for display without changing the subjects.
- `assets/fonts/` — locally hosted Barlow Condensed and DM Sans (SIL Open Font License).

## Content and scope

This revision preserves the supplied homepage's fishing descriptions, activity types, original four hero slide topics, phone number, email and links. New visual treatment uses separate, original catch photographs from the project in a split-screen carousel rather than the original panoramic composites. The source was the live homepage retrieved on December 24, 2026.

The two mismatched activity headings on the old home page were aligned with their proper content and destinations. A third activity card highlights existing ice fishing; the existing Fishing Packages item has its own section. The current site's four-season description, red river catfishing paragraphs, and fall, ice, and spring/fall walleye descriptions are retained. Repeated calls to action and gallery images have been reorganized; introductory lines and button labels are adapted to the redesigned layout.

All inner-page menu links lead to the corresponding **existing live site** pages. No other page has been redesigned or duplicated. Booking uses the existing contact page; the phone and email links work directly. The Google, Facebook and TripAdvisor links point to the existing external platforms rather than embedding third-party feeds. No backend is required and no new booking form, payment service or fabricated reviews have been added.

## Deploying to the existing site

This package is a static frontend for design review or integration. Back up the current home page before replacing it. If the files are installed on the existing domain, upload the `assets` directory along with `index.html`; the original site's inner pages and their existing assets remain untouched. If the platform is Wix Studio, rebuild the equivalent layouts using its editor and use these files as design and developer references, rather than importing the entire ZIP as a native Wix project.

Before publishing, review photos, season availability, claims, booking details and legal/SEO settings with the business owner. Confirm permission to use the client-provided website photography and brand assets.

## Design tokens

- Pine green `#172B25`
- Deep green `#10201C`
- Amber `#EFAA63`
- Warm ivory `#F7F5EF`
- Rust `#91512C`

The site honors reduced-motion preferences. The slideshow can be paused and automatically pauses when hovered or focused.

## This redesign

Updated navigation, split-screen hero, trip cards, story and seasonal layouts, gallery, booking section and footer. The project remains standalone; no dependencies have been added. All supplied assets are retained. Git metadata is intentionally excluded from the distributable archive.

## Booking section update

The booking call-to-action now uses a generated scenic river illustration (booking-river.jpg) rather than the original water-texture banner, with a responsive left-aligned layout and existing booking, telephone and email links. The image is illustrative, not a documentary photo of the actual outfitter.
