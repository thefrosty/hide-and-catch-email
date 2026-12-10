# Hide & Catch Email

[![CI Tests](https://github.com/thefrosty/wp-hide-and-catch-email/actions/workflows/main.yml/badge.svg)](https://github.com/thefrosty/wp-hide-and-catch-email/actions/workflows/main.yml)
[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/hide-and-catch-email)](https://wordpress.org/plugins/hide-and-catch-email/)

**Contributors:** austyfrosty  
**Donate link:** https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=F8F3JJ9ERQBYS  
**Tags:** email, lead generation, hide content, gated content  
**Requires at least:** 6.7  
**Tested up to:** 7.2  
**Requires PHP:** 8.3  
**Stable tag:** 1.0.0  
**License:** [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)

Hide a post's content behind a simple email-capture form.

<p align="center">
<a href="https://wordpress.org/plugins/hide-and-catch-email/"><img src="./.wordpress-org/banner-1544x500.png" width="1544" alt="Hide & Catch Email"></a>
</p>

> [!TIP]
> **Need more? [Hide & Catch Email Pro](https://frosty.media/plugins/wordpress-lead-generation/)** adds a Hidden Content block to hide just part of a post, a log of every submission, and email verification with a one-time code. It runs on top of this plugin.

## Description

Replace the content of any public post type with a short form. Visitors who are not logged in (or who don't have the role you choose, per post) fill in their name, email and a comment to reveal the content. You get each submission by email.

* **Hide a whole post:** tick "Hide this content behind the email form" in the Hide & Catch Email box on the edit screen.
* **Skip the form for your team:** choose which role and above always sees the content.
* **Fast and light:** a small, dependency-free script submits the form without a page reload. The form still works with JavaScript turned off.
* **Spam protection:** a hidden honeypot field plus per-visitor rate limiting.
* **Theme friendly:** override the form template by copying `templates/form-details.php` to `your-theme/hide-and-catch-email/form-details.php`.

Need to hide just part of a post with a block, a log of every submission or email verification? Add [Hide & Catch Email Pro](https://frosty.media/plugins/wordpress-lead-generation/), which runs on top of this plugin.

### For developers

* `hace_is_unlocked( $post_id )` checks access.
* `hace_loaded` fires with the plugin instance once its services are ready; add-ons (including Pro) hook in there.
* Filters include `hace_notification_recipient`, `hace_cookie_lifetime`, `hace_rate_limit`, `hace_require_message`, `hace_allow_send_copy`, `hace_check_email_domain`, `hace_capability_options` and `hace_settings_fields`.
* The JavaScript dispatches a `hace:unlocked` event on `document` after content is revealed.

**Keep a post unlocked for 30 days**
```php
add_filter('hace_cookie_lifetime', static fn(int $lifetime): int => 30 * DAY_IN_SECONDS);
```

**Run code after content is revealed**
```js
document.addEventListener('hace:unlocked', (event) => {
    console.log('Unlocked post', event.detail.postId);
});
```

### Page caching

Visitors who unlock a post receive a `hace_unlocked_{post ID}` cookie. If your page cache serves the same HTML to everyone, configure it to bypass the cache when a cookie starting with `hace_unlocked_` is present.

## Installation

1. Upload the `hide-and-catch-email` folder to `/wp-content/plugins/`, or install it from Plugins → Add New.
2. Activate the plugin.
3. Edit a post and use the Hide & Catch Email box.

Release zips are also attached to each [GitHub release](https://github.com/thefrosty/wp-hide-and-catch-email/releases).

## Frequently Asked Questions

### Where can I view submissions?

Each submission is emailed to the site admin address. The [Pro version](https://frosty.media/plugins/wordpress-lead-generation/) also keeps a log on each post.

### Does it work with the block editor?

Yes. The settings box appears in the editor sidebar.

### How long does a post stay unlocked?

Seven days by default. Change it with the `hace_cookie_lifetime` filter.

## Screenshots

1. The Hide & Catch Email box on the post edit screen  
   ![The Hide & Catch Email box on the post edit screen](./.wordpress-org/screenshot-1.jpg)
2. The email form that replaces the post's content  
   ![The email form that replaces the post's content](./.wordpress-org/screenshot-2.jpg)
3. The notification email you receive for each submission  
   ![The notification email you receive for each submission](./.wordpress-org/screenshot-3.jpg)

## Development

The plugin has no runtime dependencies. Composer installs the coding standards only:

```bash
composer install
DEFAULT_BRANCH=main composer phpcs      # check files changed since main
DEFAULT_BRANCH=main composer phpcs:fix  # fix what PHPCBF can
```

The scripts come from [wp-utilities-dev](https://github.com/thefrosty/wp-utilities-dev) and compare against `develop` unless `DEFAULT_BRANCH` is set.

Code follows PSR-12 plus the rules in [`phpcs-ruleset.xml`](./phpcs-ruleset.xml). CI runs PHPCS on PHP 8.3–8.5 and the WordPress Plugin Check on every pull request.

### Releasing

WordPress.org is deployed from GitHub; there's no need to touch SVN.

1. Bump `Version` in `hide-catch-email.php` and `Stable tag` in `readme.txt`, and add a changelog entry.
2. Publish a GitHub release tagged with that version (e.g. `1.0.1`).

The [deploy workflow](./.github/workflows/deploy.yml) checks that the tag, `Version` and `Stable tag` match, deploys to WordPress.org SVN (skipped for pre-releases) and attaches `hide-and-catch-email.zip` to the release. Readme or `.wordpress-org/` asset changes merged to `main` are synced to WordPress.org without a release.

## Changelog

### 1.0.0 (2026-12-09)

* Rebuilt for PHP 8.3+ and WordPress 6.7+.
* New: dependency-free JavaScript (no jQuery) that submits through the REST API and reveals content without a reload; works without JavaScript too.
* New: rate limiting, accessible error messages and an overridable form template.
* New: email addresses must use a domain that can receive mail (checked by DNS). Turn it off with the `hace_check_email_domain` filter.
* New: excerpts and feeds no longer expose hidden content.
* Security: signed, HttpOnly unlock cookies scoped to each post; all output escaped; meta box nonce and capability checks.
* New: the settings box links to Pro's Hidden Content block when you use the block editor without Pro.
* New: `hace_loaded` action for add-ons, and an `html` settings field type.
* Changed: clearer label for the main checkbox ("Hide the entire post content behind the email form").
* Changed: leftover `[hide-content]` tags from versions before 0.3 are quietly removed, along with anything inside them.
* Fix: the "send a copy" email now goes through `wp_mail()`.
* Fix: the comments field is refilled after an error.
* Changed: the text domain is now `hide-and-catch-email`.
* Changed: visitors who unlocked content with an earlier version will need to submit the form once more.

Older versions are listed in [`readme.txt`](./readme.txt).

## Upgrade Notice

### 1.0.0

Requires PHP 8.3 and WordPress 6.7. Rebuilt with modern, jQuery-free code. Existing post settings are kept.
