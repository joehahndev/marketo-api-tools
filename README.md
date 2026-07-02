# Marketo API Tools

Small internal web tools built on the **Adobe Marketo REST API** to remove repetitive
work from an email team's day. Built while administering Marketo for a large university
advancement department; shared here (with credentials and instance details removed) as
working examples of practical MarTech tooling.

> Part of my portfolio — see the case study at
> [portfolio.joehahn.dev](https://portfolio.joehahn.dev).

## The problem these solved

Email review was a bottleneck: every design or copy tweak meant sending fresh test
emails to several members of leadership and waiting for inboxes. Asset reuse was
another: finding "that header image we used last spring" meant clicking through
Marketo's Design Studio one folder at a time.

## Tools

### `email-preview/`

| File | What it does |
|---|---|
| `show.php?emailId=123` | **The reviewer link.** Renders a pixel-perfect browser preview of any Marketo email by ID, with the mandatories — From name, From email, Reply-To, Subject, Preheader — listed at the top for verification. A checkbox overlays every image's alt text and every link's href on the rendered email for QA. |
| `pdf.php?emailId=123` | Snapshot/PDF export of the rendered email (html2canvas, with a small same-origin image proxy to work around CORS). Useful for archiving approvals. |
| `send-samples.php` | Bulk utility: finds every email edited in the last 7 days and sends a sample of each to the configured recipient. |

Reviewers stopped needing test sends at all — they bookmark `show.php?emailId=…` and
always see the latest saved version.

### `image-search/`

`index.html` — instant, as-you-type filtering over your Design Studio image list
(supports multi-word fragment matching), with one-click copy of the full image URL and
an optional thumbnail view that also reports each image's native resolution.

The file list is a plain text file (`files.txt`) — start from `files.sample.txt`, or
export your own list from Design Studio.

## Setup

1. Copy `config.example.php` → `config.php` and fill in your REST host, LaunchPoint
   client ID/secret, and sample recipient. (`config.php` is git-ignored.)
2. Serve the folder from any PHP-capable web server.
3. For image search: copy `image-search/files.sample.txt` → `files.txt` and set
   `baseURL` in `index.html` to your Marketo LP domain + Munchkin ID.

**Deploy behind your VPN / SSO.** These are internal tools: `show.php` will render any
email in the instance to anyone who can reach it, so treat access to these pages as
access to your email content.

## Notes

- Plain PHP + cURL, no framework, no Composer — deliberately deployable on any
  bare-bones internal web host.
- Marketo REST auth is OAuth client-credentials; tokens are fetched per request here
  for simplicity. At higher volume you'd cache the token for its ~1h lifetime.
