# Gravity PDF templates

Templates in this folder are served straight from the theme by
`app/Hooks/GravityPdf.php`. They show up in the Gravity PDF template list
without being uploaded through the Template Manager, for this theme and every
child theme.

A template with the same ID in `uploads/PDF_EXTENDED_TEMPLATES/` (or its
per-site subfolder on multisite) takes precedence over the one in this folder.
Remove such an uploaded copy to fall back to the theme version.

Template IDs are the file names. PDFs on forms store that ID, so do not rename
a template file once it is in use.

## yard-condensed

"Yard | Condensed": two-column layout, field label left, value right,
full-width section headers. Preselected for new PDFs as long as the default
template in Forms → Settings → PDF is still Gravity PDF's own default (Zadani).

- The active theme's `resources/images/logo.png` (or `logo.svg`) is printed at
  45px high above the table, if present. A child theme without a logo falls
  back to the parent theme's logo. The logo is left out when the PDF has its
  own header or first page header.
- Header and footer (also for the first page) can be set per PDF on the
  Template tab.
- Fields (including section headers) with the `exclude` CSS class are left out.
- Section headers with no value rows under them are dropped, so intro sections
  holding only HTML blocks never show up empty.
- Choice fields (radio, checkbox, select) print the choice label, not the
  stored value. Consent fields print their checkbox text instead of `1`.
- OpenID login fields (`owc-signicat-openid-*`) are only printed when a single
  provider per login slot has a value (owc-signicat-openid <= 3.2.4 fills in
  every provider).
- Extra rows (`Label | Value`, merge tags allowed) can be added per PDF on the
  Template tab, above or below a chosen section.

Files:

- `yard-condensed.php`: the template.
- `config/yard-condensed.php`: config class `Yard_Condensed`. The class name
  must match the file name (hyphens to underscores, each word capitalised).
