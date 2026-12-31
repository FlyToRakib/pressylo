# Pressylo brand guideline

For the plugin **Pressylo** only. Each newspaper that uses Pressylo has its own logo and colors, set in the Newsroom.

![The Pressylo logo](wordpress/banner-1544x500.png)

## The logo

The newspaper sign and the name "Pressylo" together. The letters are shapes in the file, so no font is needed.

| File in [`logo/`](logo/) | Use it on |
|---|---|
| `pressylo-logo` | White and very light backgrounds. The first choice |
| `pressylo-logo-white` | Brand red |
| `pressylo-logo-on-dark` | Dark backgrounds |
| `pressylo-logo-black` | Print in one color, stamps |
| `pressylo-icon` | Places too small or too square for the name: app icon, profile picture |

Take the SVG where possible. Take the PNG where a website or program does not accept SVG. The PNG logos have a transparent background, the icon is always on red.

## Space and size

- **Free space:** on every side at least half the height of the newspaper sign. No text, picture or edge comes closer.
- **Smallest logo:** 100 px wide on screens, 25 mm in print.
- **Smallest icon:** the sign alone 20 px on screens. Below that its lines blur.

## Colors

| Color | Value | Use |
|---|---|---|
| **Brand red** | `#B80000` · RGB 184, 0, 0 | Sign on white, background of icon and banners |
| **Ink** | `#0F172A` · RGB 15, 23, 42 | Name on white |
| **White** | `#FFFFFF` · RGB 255, 255, 255 | Sign and name on red, name on dark |
| **Light red** | `#FF5A4F` · RGB 255, 90, 79 | Only the sign on dark, where brand red is too hard to see |
| **Dark** | `#15171C` · RGB 21, 23, 28 | Dark background |

Contrast: white on brand red 6.9:1, light red on dark 5.8:1. The colors of the screens are in the [project plan](../pressylo.md), Section 8.5.

## Letters

- **The name in the logo:** Schibsted Grotesk, ExtraBold (800), letters 3.5% closer. A free font under the SIL Open Font License. Never type the logo, take the file.
- **Text beside the logo:** Inter.
- **The name in a sentence:** "Pressylo", with a capital P only. Never "PressyLo", "PRESSYLO" or "Pressy Lo".

## Never

- Change the colors, the letters or the distance between sign and name.
- Stretch, turn, outline or shade the logo.
- Put the red logo on red, on dark or on a busy photo.
- Put the logo of WordPress or Facebook beside it as if they were partners.

## Sizes for WordPress

In [`wordpress/`](wordpress/). The release sends this folder to the page of the plugin on WordPress.org, so only files for that page belong here, with exactly these names.

| File | Where it shows |
|---|---|
| `icon-128x128.png` | Search and list of plugins |
| `icon-256x256.png` | The same, on sharp screens |
| `banner-772x250.png` | Top of the page of the plugin |
| `banner-1544x500.png` | The same, on sharp screens |

For the icon of a WordPress website: `logo/pressylo-icon-512x512.png`.

## Sizes for Facebook

In [`facebook/`](facebook/).

| File | Where it shows |
|---|---|
| `profile-720x720.png` | Profile picture. Facebook cuts it to a circle, the sign stays whole |
| `cover-1702x630.png` | Cover of the page. Phones cut the sides, the logo stays whole |
| `post-1080x1080.png` | Square post |
| `link-1200x630.png` | Picture of a shared link |

## Make the files again

The SVG files in `logo/` are the originals. This draws every PNG from them:

```
node tools/brand/draw-brand.mjs
```
