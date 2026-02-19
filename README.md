# Quote Slideshow — WordPress Plugin

A lightweight plugin that lets you manage text quotes and display them as animated slideshows anywhere on your site using a simple shortcode.

---

## Installation

1. Copy the **`quote-slideshow/`** folder to `wp-content/plugins/`.
2. Go to **Plugins → Installed Plugins** in your WordPress dashboard and activate **Quote Slideshow**.

---

## Adding Quotes

1. In your dashboard, click **Quotes → Add New**.
2. Enter the quote text in the **Title** field.
3. Fill in the **Attribution** (author / source) and optionally a **Tag / Group**.
4. Publish the quote.

---

## Shortcode

Place `[quote_slideshow]` anywhere — a page, post, or widget.

### Options

| Attribute | Default | Description |
|-----------|---------|-------------|
| `tag` | *(all)* | Show only quotes that have this tag |
| `count` | `10` | Max number of quotes to show (`0` = all) |
| `order` | `random` | `random` · `newest` · `oldest` |
| `autoplay` | `5000` | Milliseconds between auto-advance (`0` = off) |
| `theme` | `dark` | `dark` · `light` |

### Examples

```
[quote_slideshow]
[quote_slideshow theme="light" order="newest" count="5"]
[quote_slideshow tag="motivation" autoplay="0"]
```

---

## Features

- **Fade + slide** transition between quotes.
- **Arrow buttons** and **dot navigation**.
- **Keyboard** navigation (← / →) when the slideshow is focused.
- **Touch / swipe** support for mobile.
- **Autoplay pauses** while the mouse hovers.
- Multiple independent slideshows on the same page.
- No jQuery or external libraries required.
