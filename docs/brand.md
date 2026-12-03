# Brand and documentation style

MasteryStack is a local development stack, not a hosting product. The visual language should feel precise and calm: charcoal surfaces, one emerald signal color, technical type, and enough space for long working sessions.

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../brand/masterystack-logo.svg">
    <img src="../brand/masterystack-logo-light.svg" alt="MasteryStack" width="320">
  </picture>
</p>

## Assets

| Asset | Path | Use |
|---|---|---|
| Primary logo | `brand/masterystack-logo.svg` | Dark backgrounds |
| Light logo | `brand/masterystack-logo-light.svg` | Light backgrounds and docs |
| Mark | `brand/masterystack-mark.svg` | Compact use on dark backgrounds |
| Light mark | `brand/masterystack-mark-light.svg` | Compact use on light backgrounds |
| App icon | `brand/masterystack-icon.svg` / `brand/masterystack-icon-512.png` | Repository avatar, app icon |
| README header | `brand/masterystack-header.svg` / `docs/images/header.png` | Project banner |
| Social preview | `brand/masterystack-social-preview.svg` / `.png` | GitHub social preview, 1280×640 |

SVG files are the source of truth. Edit the SVG and regenerate raster exports; do not hand-edit the PNGs.

## Palette

| Token | Hex | Use |
|---|---|---|
| Ink | `#0B100E` | Dark backgrounds |
| Surface | `#121B17` | Cards, panels, inputs |
| Line | `#26352E` | Borders and dividers |
| Mint | `#E8F0EC` | Primary text on dark |
| Muted | `#9FB5A9` | Secondary text on dark |
| Emerald | `#2EE6A6` | Signal color on dark |
| Emerald deep | `#047857` | Signal color on light |
| Paper | `#F7FAF8` | Light backgrounds |

Use emerald for one thing at a time: an active layer, a command prompt, or a single accent rule. Do not turn every heading, icon, and border green.

## Typography

| Role | Typeface | Notes |
|---|---|---|
| Display and headings | [Space Grotesk](https://fonts.google.com/specimen/Space+Grotesk) 600 | Tight tracking, short headings |
| Body and UI | Inter or the system sans-serif stack | Default for long text |
| Code, commands, labels | [IBM Plex Mono](https://fonts.google.com/specimen/IBM+Plex+Mono) 400/500 | Commands, service names, small metadata |

Keep headings sentence case. Do not use all-caps labels or decorative typographic labels above sections.

## Logo usage

- Give the logo clear space equal to half the height of its mark.
- Keep the primary logo at least 120px wide and the mark at least 24px wide.
- Do not stretch, rotate, recolor, outline, or place the logo on a busy photograph.
- Keep Magento Mastery as attribution only. Do not combine its branding with the MasteryStack mark or imply endorsement.

## Documentation style

- Use one H1 per page, in sentence case.
- Lead with the outcome, then the command or steps. Prefer tested commands over prose.
- Tag every code fence with its language, for example `bash`, `dotenv`, `php`, or `text`.
- Use blockquotes for callouts with a bold label:

  > **Note.** This is a neutral note.
  >
  > **Warning.** This action can destroy data.

- Use tables for reference data and screenshots only when they add information. Write alt text and redact credentials, hostnames, and private paths.
- Use the product name **MasteryStack** and the tagline **One stack. All your projects.** exactly.
- Do not use emoji in product UI, documentation, or release notes.

## GitHub settings

- Repository avatar: upload `brand/masterystack-icon-512.png`.
- Social preview: upload `brand/masterystack-social-preview.png` in repository settings.
- README header: use `docs/images/header.png` with the alt text `MasteryStack — One stack. All your projects.`
