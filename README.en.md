# Modo Content Scheduler

[Polska wersja](README.md)

**Scheduled content blocks for Modo CMS 3.x**: show promotions, notices and
seasonal sections only within a selected date range. No CDN, no external
services.

Repository: [ModoCMS-Plugins/plugin-modo-content-scheduler](https://github.com/ModoCMS-Plugins/plugin-modo-content-scheduler)

☕ Support: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Installation

1. Download the repository (**Code → Download ZIP**) or clone it.
2. Copy the **contents** into `plugins/modo-content-scheduler/`.
3. Enable **Modo Content Scheduler** in **Plugins → Plugins**.
4. Open **Plugins → Modo Content Scheduler** and add your first block.
5. Clear the page cache if caching is enabled.

Requirements: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Shortcode

```text
[modo_schedule id="promo-2026"]
[modo_schedule id="promo-2026" fallback="Offer coming soon"]
[modo_schedule from="2026-12-01" to="2026-12-31"]
    <p>Holiday content</p>
[/modo_schedule]
```

- `id` / `key` — block key from the admin,
- `fallback` — text shown when the block is inactive,
- `from` / `to` — date range for inline content (`YYYY-MM-DD` or date and time).

Template functions:

```php
<?php echo modo_schedule('promo-2026'); ?>
<?php if (modo_schedule_active('promo-2026')): ?>…<?php endif; ?>
```

---

## 3. Admin

- block list with an “active now” indicator,
- edit key, title, HTML content, start/end dates and status,
- delete,
- **Purge cache** button.

---

## 4. Cache

Saving and deleting a block purge the page cache. A start/end transition may be
delayed by the cache TTL — use **Purge cache** or a short TTL around campaign
dates.

---

## 5. Data

```text
modo_schedule_blocks
```

Deactivation removes nothing.

---

## 6. Security

- CSRF in the admin,
- prepared statements,
- escaped form fields,
- HTML content is allowed for trusted editors (same as the page editor).

---

## 7. Credits

- **DisplayOnDate** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-DisplayOnDate). Functional inspiration only; the Modo CMS implementation was written independently and does not copy the original code.

---

## 8. License

MIT — see [LICENSE](LICENSE).
