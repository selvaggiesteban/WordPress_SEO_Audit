<div align="center">

# 📝 SEO Article Generator

**AI-powered article factory for WordPress: Google Gemini plans, writes, and illustrates complete SEO-optimized posts, fills Yoast/Rank Math fields, converts them to Elementor, and publishes on autopilot.**

[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Version](https://img.shields.io/badge/Version-1.0.0-brightgreen)](CHANGELOG)
[![License](https://img.shields.io/badge/License-GPL--2.0%2B-blue)](LICENSE)
[![AI](https://img.shields.io/badge/AI-Google%20Gemini-8E75B2)](https://aistudio.google.com/app/apikey)

[Features](#-features) · [Pipeline](#-generation-pipeline) · [Autopilot](#-autopilot-scheduler) · [Installation](#-installation) · [Developer Reference](#-developer-reference) · [FAQ](#-faq)

</div>

---

## 📖 Overview

**SEO Article Generator** turns a focus keyword into a complete, publication-ready WordPress post — outline, body copy, metadata, images, internal links, and SEO plugin fields — in a single click. It is built for agencies and content teams that need a consistent publishing cadence without writing every article by hand.

Two execution modes:

- **Manual** — fill the creation form (or pick a keyword and fire) and get a draft/published post instantly.
- **Autopilot** — define weekday/hourly slots with keywords; WP-Cron generates the articles for you and logs every run.

## ✨ Features

- **Two-model Gemini pipeline** — `gemini-1.5-flash` produces structured JSON outlines and SEO metadata; `gemini-1.5-pro` writes the full HTML body. Best of both: speed where it matters, quality where it counts.
- **SEO-first content** — focus + secondary keywords, configurable word count, tone, audience, and article type; internal-link candidates are pulled from your existing published posts and suggested to the writer model.
- **AI images + manual images** — generate content and featured images through the image API, or upload your own with **auto-generated alt text** from your keywords.
- **WebP optimization** — uploaded and generated images are converted and optimized for speed before insertion.
- **Yoast & Rank Math integration** — auto-detects the active SEO plugin (or forces one) and fills title, meta description, focus keyword, Open Graph, Twitter cards, and robots directives.
- **Elementor conversion** — optional HTML → Elementor widget conversion (heading / text-editor / image) so posts open natively in the builder.
- **Autopilot scheduler** — per-day, per-hour keyword slots with shared defaults, daily execution guard, and a rolling 100-entry log.
- **Scheduling** — queue a single article for a future date/time from the creation form.
- **Full i18n** — English base with bundled Spanish translations (PHP-file fallback + standard `.mo` loading).
- **Hardened** — nonce checks, capability checks per endpoint, and sanitized inputs on every AJAX path.

## ⚙️ Generation Pipeline

```
Focus keyword (+ params)
      │
      ▼
1️⃣  OUTLINE          gemini-1.5-flash → JSON { title, slug, sections[] }
      │
      ▼
2️⃣  CONTENT          gemini-1.5-pro  → full HTML (h2/h3, intro, conclusion,
      │                                internal-link candidates injected)
      ▼
3️⃣  SEO METADATA     gemini-1.5-flash → { meta_title ≤60, meta_description ≤160 }
      │
      ▼
4️⃣  IMAGES           AI-generated (content + featured) or uploaded
      │               → alt text from keywords → WebP optimization
      ▼
5️⃣  PUBLISH          wp_insert_post (status/category/author/format)
      │               → attachments + featured image
      │               → Yoast/Rank Math fields filled
      │               → optional Elementor conversion
      ▼
   Edit / View URLs returned
```

## 🤖 Autopilot Scheduler

| Concept | Detail |
|---------|--------|
| Trigger | WP-Cron event `sag_autopilot_check`, scheduled hourly on activation |
| Slots | `{ weekday: [ { hour, keyword, secondary_keywords, custom_prompt } ] }` |
| Guard | Each `weekday_hour` slot executes at most once per day (tracked in `sag_autopilot_executed_today`) |
| Defaults | Shared language, type, tone, audience, word count, images, status, category, author, SEO plugin, link counts |
| Logging | Last 100 runs kept in `sag_autopilot_log` (date, hour, keyword, success, post_id, message) |
| Toggle | `sag_autopilot_enabled` option; disabled = zero API calls |

Configure everything under **Settings → Scheduler** in the plugin admin.

## 🔌 SEO Plugin Integration

Detection order (`sag_seo_plugin` = `auto`): **Yoast** (`WPSEO_VERSION`) → **Rank Math** (`RANK_MATH_VERSION`) → none.

| Target | Yoast fields | Rank Math fields |
|--------|--------------|------------------|
| Title | `_yoast_wpseo_title` | `rank_math_title` |
| Description | `_yoast_wpseo_metadesc` | `rank_math_description` |
| Focus keyword | `_yoast_wpseo_focuskw` | `rank_math_focus_keyword` (+ secondary keywords appended) |
| Open Graph | `_yoast_wpseo_opengraph-title/description` | `rank_math_og_title/description` |
| Twitter | `_yoast_wpseo_twitter-title/description` | `rank_math_twitter_title/description` |
| Robots | — | `rank_math_robots` = index, follow + advanced robots (max-image-preview: large) |

> Rank Math's `schema_Article` is intentionally **not** written — Rank Math auto-generates a valid Article schema from the meta already set, avoiding its internal `isPrimary` JS error.

## 📦 Requirements

| Requirement | Version |
|-------------|---------|
| WordPress | 5.8 or newer |
| PHP | 7.4 or newer |
| Google Gemini API key | For text generation ([Google AI Studio](https://aistudio.google.com/app/apikey)) |
| Image API endpoint | Optional — for AI image generation (configurable constant) |
| Yoast SEO or Rank Math | Optional — recommended for full metadata fill |
| Elementor | Optional — for native builder conversion |

## 🚀 Installation

1. Upload the `seo-article-generator` folder to `wp-content/plugins/` (or upload the zip via **Plugins → Add New**).
2. Activate — the hourly autopilot cron is scheduled automatically.
3. Open the plugin's admin page and set your **Gemini API key** in Settings.
4. (Optional) Choose SEO plugin, default post format/status, and configure autopilot slots.
5. Create your first article from the **Create Article** form.

## 🎛️ Article Parameters

| Parameter | Default | Description |
|-----------|---------|-------------|
| `focus_keyword` | *required* | Primary target keyword |
| `secondary_keywords` | — | Comma-separated supporting keywords |
| `language` | `es` | Output language |
| `article_type` | `informative` | informative / listicle / how-to / review… |
| `tone` | `professional` | Writing tone |
| `audience` | `general` | Target audience |
| `target_words` | `1500` | Desired length |
| `custom_prompt` | — | Extra editorial instructions |
| `generate_images` / `num_images` | `true` / `2` | AI content images |
| `generate_featured` | `true` | AI featured image |
| `uploaded_images` | — | Your own images (used when AI images are off), with per-image alt text |
| `post_status` | `draft` | draft / publish / future |
| `post_category` / `post_author` / `post_format` | 0 / current user / standard | Placement |
| `seo_plugin` | `auto` | auto / yoast / rankmath / none |
| `internal_links` / `external_links` | `2` / `1` | Link suggestions for the writer model |
| `schedule_date` / `schedule_time` | — | Future publishing (e.g. `09:00`) |

## 👨‍💻 Developer Reference

### File structure

```
seo-article-generator/
├── seo-article-generator.php      # Bootstrap, singleton, hooks, AJAX entry points
├── uninstall.php                  # Cleanup on deletion
├── admin/
│   ├── class-sag-admin.php        # Menu, settings registration
│   ├── css/ js/                   # Admin UI (form, scheduler, article form)
│   └── partials/                  # dashboard · create-article · history · scheduler · settings
├── includes/
│   ├── class-sag-api-client.php       # Gemini text + image client
│   ├── class-sag-article-creator.php  # Pipeline orchestrator (outline→content→SEO→images→post)
│   ├── class-sag-image-handler.php    # Attachments, alt text, upload optimization
│   ├── class-sag-webp-converter.php   # WebP conversion
│   ├── class-sag-seo-integration.php  # Yoast / Rank Math field writer
│   ├── class-sag-elementor.php        # HTML → Elementor widget converter
│   └── class-sag-scheduler.php        # Autopilot slots, guards, logging
└── languages/
    └── translations-es.php        # Spanish fallback translations
```

### AJAX endpoints

| Action | Capability | Purpose |
|--------|------------|---------|
| `sag_generate_article` | `edit_posts` | Run the full generation pipeline |
| `sag_optimize_image` | `upload_files` | Optimize/convert a single uploaded image |
| `sag_save_schedule` | `manage_options` | Persist autopilot schedule + defaults |

All endpoints verify the `sag_nonce` nonce.

### Options

`sag_license_key` · `sag_seo_plugin` · `sag_post_format` · `sag_default_status` · `sag_autopilot_enabled` · `sag_autopilot_schedule` · `sag_autopilot_defaults` · `sag_autopilot_executed_today` · `sag_autopilot_log`

### Hooks & constants

| Type | Name |
|------|------|
| Cron | `sag_autopilot_check` (hourly) |
| Filter | `gettext` (PHP translation fallback for domain `seo-article-generator`) |
| Constant | `SAG_API_BASE_URL` — image generation endpoint (override in `wp-config.php` to self-host) |
| Constants | `SAG_VERSION`, `SAG_PLUGIN_DIR`, `SAG_PLUGIN_URL`, `SAG_PLUGIN_BASENAME` |

## 🔐 Security notes

- Every AJAX handler runs `check_ajax_referer('sag_nonce')` plus a capability check matched to the action's sensitivity.
- All user input is sanitized (`sanitize_text_field`, `sanitize_textarea_field`, `intval`, `filter_var`).
- The Gemini API key is stored server-side and never printed to the page.
- Elementor conversion writes only known `_elementor_*` meta with validated widget structures.

## 🌍 Internationalization

- Base language: **English**; **Spanish** ships in `languages/translations-es.php`.
- Loading strategy: standard `load_plugin_textdomain` first, then a `gettext` filter fallback to the PHP array (more reliable than `.mo` on some hosts).
- Add a language by dropping `languages/translations-<code>.php` returning an array of `original => translation` pairs.

## ❓ FAQ

**Which Gemini models are used and can I change them?**
Outline + SEO metadata use `gemini-1.5-flash`; body content uses `gemini-1.5-pro`. Model IDs live in `class-sag-article-creator.php`.

**Do I need the image API?**
No. Disable AI images and upload your own — alt text is generated from your keywords automatically.

**Will it overwrite my existing SEO fields?**
It only writes Yoast/Rank Math fields on posts it creates.

**Why are autopilot articles stuck in draft?**
Default status is `draft` (`sag_default_status`). Change it in Settings or per-slot defaults.

**Can I run image generation on my own server?**
Yes — define `SAG_API_BASE_URL` in `wp-config.php` to point at your own endpoint implementing the same contract.

## 📝 Changelog

### 1.0.0
- Initial release: Gemini two-model pipeline, SEO metadata + Yoast/Rank Math integration, AI/manual images with WebP optimization, Elementor conversion, autopilot scheduler with logging, future-post scheduling, ES/EN i18n.

## 📄 License

Released under the **GPL-2.0-or-later** license.

## 👤 Author

**Esteban Selvaggi** — [github.com/selvaggiesteban](https://github.com/selvaggiesteban)

Bug reports and feature requests are welcome via [GitHub Issues](https://github.com/selvaggiesteban/WordPress_SEO_Audit/issues).
