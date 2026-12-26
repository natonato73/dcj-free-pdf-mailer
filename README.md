# DCJ Free PDF Mailer

DCJ Free PDF Mailer is a WordPress plugin for distributing free PDF files through email signup forms.

It was built for Dream Coloring Journey content, but the plugin structure is intentionally simple: each PDF setting is managed from the WordPress admin screen, and each setting can be displayed on a page or post with a shortcode.

## Overview

This plugin displays a small email form for a selected free PDF. When a visitor submits their email address, WordPress sends an email containing the configured PDF URL.

PDF settings are stored in WordPress options. The plugin does not create a custom database table.

## Main Features

- Manage multiple free PDF settings from the WordPress admin screen.
- Add, edit, delete, and duplicate PDF settings.
- Generate suggested management IDs such as `dcj-001-ja`.
- Select PDF URLs and thumbnail URLs from the WordPress Media Library.
- Switch default text between Japanese and English in the new item form.
- Display a confirmation preview in the admin screen.
- Send PDF download links by email.
- Mail diagnostics panel in the admin screen.
- Basic check between the site domain and the sender email domain.
- Send a test email from the admin screen.
- Optional reCAPTCHA v3 spam protection for the free PDF form.
- Add `{{unsubscribe_url}}` to email body text to include a token-protected unsubscribe URL.
- Add `{{newsletter_unsubscribe_block}}` to show unsubscribe guidance only when the visitor opted in to email updates.
- Optional newsletter opt-in checkbox.
- Prevent repeated submissions from the same email address for a short period.
- Save recent submission logs and display them in the admin screen.
- Search and filter the submission log by email address, PDF management ID, and newsletter opt-in status.
- Apply current admin search and filter conditions to CSV exports.
- Newsletter opt-in status in submission logs and CSV export.
- Subscriber list management.
- Search and filter subscribers by email address and status.
- Manual subscriber add from the admin screen.
- Subscriber CSV import with preview and execution confirmation.
- Subscriber CSV export.
- Broadcast CSV export.
- Export subscribed email addresses only for broadcast use.
- Helper CSV for manual import into an email marketing service.
- Subscriber status management.
- Mark subscribers as subscribed or unsubscribed.
- Delete individual subscribers from the subscriber list.

## Requirements

- WordPress with administrator access.
- A working `wp_mail()` environment.
- PHP version compatible with the active WordPress site.

The plugin has been checked in a LocalWP development environment and on the production site used for this project.

## Installation

1. Copy the plugin folder to `wp-content/plugins/dcj-free-pdf-mailer`.
2. Activate **DCJ Free PDF Mailer** from the WordPress plugins screen.
3. Open **DCJ Free PDF** in the WordPress admin menu.
4. Add a PDF setting.
5. Place the shortcode on a page or post.

## File Structure And Distribution

The plugin is made of the main `dcj-free-pdf-mailer.php` file and helper classes under `includes/`.

The `includes/` folder contains admin notice display, CSV export helpers, reCAPTCHA v3 verification, unsubscribe URL handling, subscriber helper logic, and `includes/index.php` for direct access protection. This split keeps the existing behavior while making the code easier to maintain.

When creating a distribution zip, include the `includes/` folder. Do not include development files such as `.git` or `.codex` in the zip.

## Shortcode Example

```text
[dcj_free_pdf id="dcj-001-ja"]
```

Replace `dcj-001-ja` with the management ID configured in the admin screen.

## Notes About PDF URLs

Use a PDF URL that can be opened directly in a browser.

Do not use URLs under locations that block direct access, such as some download-manager protected paths. For example, URLs under `/wp-content/uploads/dlm_uploads/` may return `Forbidden` depending on the site configuration.

PDF files uploaded through the standard WordPress Media Library are usually suitable, as long as the URL can be opened directly.

## Notes About Email Delivery

This plugin uses WordPress mail sending through `wp_mail()`. Delivery depends on the hosting environment, mail settings, and recipient mail provider.

If a recipient cannot find the email, they should check spam, junk, or promotions folders. For more reliable delivery, configure WordPress to send mail through an authenticated SMTP service.

The admin screen includes a basic mail diagnostics panel. It shows the site URL, site domain, WordPress admin email address, sender name, sender email address, and sender email domain. It can also send a test email using `wp_mail()` and the configured sender settings. This is only a basic check and does not guarantee mail delivery. SMTP settings and SPF / DKIM / DMARC checks may still be needed.

Newsletter opt-in is optional. Use opt-in status for future updates, product news, or marketing communications only when consent has been obtained, and handle exported email/log data carefully.

Use only active subscribed contacts for future newsletters or promotional emails. Do not send promotional emails to unsubscribed contacts.

The unsubscribe URL is included when `{{unsubscribe_url}}` is placed in the email body. For regular operation, `{{newsletter_unsubscribe_block}}` is usually more natural because it shows unsubscribe guidance only when the visitor opted in to email updates. Existing PDF settings are not updated automatically; add the tag manually if you want to use it in an existing email body.

Clicking an unsubscribe URL changes the subscriber status to unsubscribed, but it does not prevent the visitor from receiving the requested free PDF.

CSV exports include email addresses, so store and share them carefully. Submission log CSV files are for checking form submission history and records. The subscriber list CSV remains available for subscriber management and backup.

Subscriber CSV import is available for email addresses with confirmed consent. CSV files must include `email` and `lang`, and `lang` must be `ja` or `en`. Already registered or unsubscribed email addresses are skipped, unsubscribed contacts are not automatically returned to subscribed, duplicate rows in the CSV are skipped, and invalid email addresses, missing or invalid language values, or unconfirmed consent rows are skipped. Imported subscribers use the existing subscriber storage format and appear in the subscriber list and CSV exports.

Manual subscriber add and subscriber CSV import require a language value of `ja` or `en` for new subscriber records. Existing subscriber records with a blank language value may remain for backward compatibility, but new blank language values are not added through these admin workflows.

For future newsletters, product announcements, or coupons, use the broadcast CSV export. It is intended to help with manual import into an email marketing service and includes subscribed contacts only. Broadcast CSV files can be exported for all languages, Japanese only, or English only. Always check the CSV content, consent status, unsubscribed contacts, and the email marketing service settings before sending.

reCAPTCHA v3 is optional. To use it, create v3 keys in the Google reCAPTCHA admin screen, register the actual domain where the form is installed, and enter the Site Key, Secret Key, and score threshold in the plugin settings. A threshold of `0.5` is a practical starting point; if valid submissions fail, try a lower value such as `0.3`. When reCAPTCHA is disabled, the form works as before.

## Development Status

Current status:

- Admin add/edit/delete flow is implemented.
- Duplicate flow is implemented.
- Media Library URL picker is implemented.
- Suggested ID generator is implemented.
- Japanese/English default text switching is implemented.
- Email sending is working.
- Optional reCAPTCHA v3 verification is implemented.
- Submission logging is implemented.
- Submission log search/filtering is implemented.
- Newsletter opt-in tracking is implemented.
- Subscriber list management is implemented.
- Subscriber status management is implemented.
- Subscriber search/filtering and unsubscribe URL handling are implemented.
- Broadcast CSV export for subscribed contacts is implemented, including all-language, Japanese-only, and English-only exports.
- Manual subscriber add is implemented.
- Subscriber CSV import with preview and execution confirmation is implemented.

This plugin is still project-specific and should be reviewed before reuse on unrelated sites.

## Planned License

License is planned as GPL-compatible for WordPress distribution. Final license text should be confirmed before public release.


## 2026-12-22 Download Monitor 運用記録

ボス共有の本番試験では、英語 dcj-026-en / DLM 2487（版 #2489）でフォームからメール1通を受信し、計測リンクのPDFが元ファイルとSHA-256一致。累計は2件から3件、最終完了は12/22 00:12:20 JST。配布URLは計測URLのまま維持したとの報告。

先行分を含め本番確認済み7件、残85件。新旧ブリッジとローダーは停止し、既存MailerとDownload Monitorは稼働しているとの報告。証跡は dcj-026-en-2487-production-run-20261222/run-summary.md。

次回はID・言語・有効な版・PDF同一性を読み取りで確認し、未設定と重複を分ける。成功済み7件は再変更しない。一括変更は未実施。個別試験の承認範囲、復元結果、計測を維持するかどうかを記録する。メール送信・匿名GETは承認された試験回数に限定し、累計と最終日時を前後で確認する。ログにメールアドレスや認証情報を残さない。
