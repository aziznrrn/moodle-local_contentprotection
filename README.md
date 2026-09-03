# Content Protection

[![Moodle Plugin CI](https://github.com/aziznrrn/moodle-local_contentprotection/actions/workflows/ci.yml/badge.svg)](https://github.com/aziznrrn/moodle-local_contentprotection/actions/workflows/ci.yml)

A Moodle local plugin that adds a layer of client-side content protection to
course pages: it disables right-click, keyboard shortcuts, text selection and
image dragging; injects a dynamic per-user watermark; detects Developer Tools;
and logs violation attempts to an admin report with configurable retention.

## What it does

- **Right-click (context menu) blocking** — configurable per feature.
- **Keyboard shortcut blocking** — pick which shortcuts to block: copy, cut,
  paste, select-all, save, print, view-source, DevTools (F12, Ctrl+Shift+I/J/C).
- **Text selection blocking** — whole page, course content area only, or Label /
  Page modules only.
- **Image drag blocking**.
- **Dynamic per-user watermark** — shows name, email, IP and/or date/time, and
  repositions at a configurable interval to make it harder to remove via
  Inspect Element.
- **Developer Tools detection** — best-effort detection with a configurable
  response: warning only, blur the whole page, redirect to Dashboard, or
  automatic logout.
- **Screenshot warning (experimental)** — shows a layered warning when the
  PrintScreen key is detected.
- **Violation log** — records right-click, shortcut, DevTools and selection
  attempts (user, course, event, IP, time) to an admin report, filterable by
  user and event, with a daily purge task and configurable retention (0 = keep
  forever).

Protection is scoped by role (e.g. students only, leave teachers unaffected)
and by where it applies: all courses, selected categories, selected courses, or
SCORM activities only.

## Screenshots

All shots are from a live Moodle 5.2 course page with the plugin active.

| | |
| --- | --- |
| ![Dynamic per-user watermark](docs/screenshots/watermark.png) | ![DevTools detected — warning banner](docs/screenshots/devtools-warning.png) |
| **Dynamic per-user watermark** (name, email, date/time; repositions periodically) | **DevTools detected** — configurable response: warn (shown), blur, redirect or logout |
| ![DevTools detected — page blurred](docs/screenshots/devtools-blur.png) | ![PrintScreen overlay warning](docs/screenshots/screenshot-warning.png) |
| **DevTools detected — blur response** | **PrintScreen pressed** — full-screen warning overlay (experimental) |

![Violation report](docs/screenshots/report.png)

**Violation report** — who tried what, where and when (filterable by user and event).

<details>
<summary>Full settings page</summary>

![Settings](docs/screenshots/settings.png)

</details>

## Honest positioning

This plugin is a **deterrent with an audit trail, not cryptographic
protection**. It raises the bar for casual copying and identifies who tried,
but a technical user with browser tooling can bypass client-side measures. If
you need real confidentiality, do not rely on this plugin alone.

## Requirements

- Moodle 4.5 – 5.2 (LTS-friendly: `requires = 2024100100`).
- No extra PHP extensions or services.

## Installation

1. Download the plugin zip or clone this repository.
2. Place the plugin in Moodle as `local/contentprotection`
   (the zip extracts to `local_contentprotection/` — rename the folder to
   `contentprotection` when putting it into the `local/` directory).
3. Complete the site upgrade (Site administration → Notifications, or
   `php admin/cli/upgrade.php`).
4. Configure under **Site administration → Content Protection**.

## Settings overview

| Section | What it controls |
| --- | --- |
| General | Master switch; apply to admins too |
| Protection features | Right-click, shortcuts, text selection (target scope), image drag, DevTools response, screenshot warning |
| Watermark | Enable dynamic watermark, shown fields (name, email, IP, date/time), reposition interval |
| Where protection applies | All courses / selected categories / selected courses / SCORM only; roles to protect |
| Logging | Enable violation log, retention days, link to the report |

The violation report lives under **Site administration → Reports → Content
protection violation log** (also linked from the settings page).

## Privacy

The plugin stores violation-attempt records (user id, course, event type, IP,
time) as security/audit data and provides a null privacy provider — the data is
neither exported nor erased through Moodle's privacy API. See the plugin's
privacy reason string for the exact wording.

## Running the tests

```sh
vendor/bin/phpunit --testsuite local_contentprotection_testsuite
```

or via [moodle-plugin-ci](https://github.com/moodle/moodle-plugin-ci) as run in
CI (4.5 / 5.0 / 5.1 / 5.2 × pgsql / mariadb).

## License

GNU GPL v3 or later.
