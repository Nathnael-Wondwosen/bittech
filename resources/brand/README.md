# Brand: Bit Tech Business logo

`bit-tech-business-supplied.png` is the logo as supplied. It is low resolution, cropped at the bottom (part of the dot and a line of text underneath are cut off) and squeezed sideways to about 87% (its round dot is an oval). The website uses a clean vector redraw of the same design instead.

## The redraw

| | |
|---|---|
| Lettering | Source Sans 3 Semibold (SIL Open Font License), outlines at 89% width to match the Myriad-style original. Converted to paths, so no font is needed to display it. |
| "Bit Tech" | `#0A5173` (white on dark backgrounds) |
| "Business" | `#F06815` |
| Dot | `#FE1A14`, diameter 0.95 × cap height, centre 0.09 × cap height above the baseline, 0.13 × cap height from the "B" |
| Gap between "Tech" and "Business" | 0.30 × cap height |
| Tagline | "Bittech General Trading PLC" (`App\Support\Brand::TAGLINE`), Source Sans 3 Medium at 89% width, cap height 0.46 × the wordmark's, starting under the "B", 0.24 × cap height below the baseline, natural letter spacing. Same colour as "Bit Tech". |

Colours and proportions were measured on the supplied file.

## Files

| File | Use |
|---|---|
| `resources/views/components/logo.blade.php` | `<x-logo />`: inline SVG used across the website and the admin panel; switches "Bit Tech" and the tagline to white on dark backgrounds. `<x-logo :tagline="false" />` leaves the tagline out (the admin sidebar, which has its own "Admin panel" label) |
| `public/images/brand/logo.svg`, `logo-on-dark.svg` | Stand-alone logo with tagline for documents, social media, signage |
| `public/images/brand/logo-email.png` | E-mail header with tagline (480 × 86, shown at 240 px wide) |
| `public/images/brand/mark.svg`, `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png` | Icon: "BT" on the brand blue with the red dot (browser tab, phone home screen, collapsed admin sidebar) |

Leave clear space around the logo of at least half its height, and don't place the colour version on dark or busy backgrounds; use the white-ink version there.
