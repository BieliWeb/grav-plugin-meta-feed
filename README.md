# Meta Feed Plugin

The **Meta Feed** plugin for [Grav CMS](https://getgrav.org) fetches posts from Facebook Pages and
Instagram Business accounts through the Meta Graph API, stores them locally as Flex Objects, and
makes them available to your templates.

Media files are downloaded and stored alongside each post, so your site keeps working even when
Meta's CDN URLs expire.

## Features

- Facebook Pages and Instagram Business accounts through a single Graph API client
- Posts stored as Flex Objects — enable or disable individual posts in the admin
- Media downloaded locally, no expiring CDN URLs
- Warning mail when a token cannot be renewed
- One access token can serve both a Facebook Page and its linked Instagram account
- Scheduled fetching through Grav's built-in scheduler, plus a manual fetch button in the admin
- A plain, unstyled template you can drop in or copy and adapt
- No Composer dependencies

## Requirements

- Grav 2.0 or later
- Flex Objects plugin
- PHP 8.1 or later with the cURL extension

## Installation

### GPM Installation (preferred)

```bash
bin/gpm install meta-feed
```

### Manual Installation

Download the zip of this repository, unzip it under `/your/site/grav/user/plugins`, and rename the
folder to `meta-feed`.

### Admin Plugin

Browse the `Plugins` menu and click `Add`.

## Configuration

Copy `user/plugins/meta-feed/meta-feed.yaml` to `user/config/plugins/meta-feed.yaml` and edit that
copy, or use the admin panel.

```yaml
enabled: true
api_version: '21.0'
fetch_limit: 20
accounts:
  - name: My Instagram
    platform: instagram
    page_id: '17841445266872043'
    token_type: page
    access_token: 'EAAxxx...'
```

### Account options

| Option | Description |
|---|---|
| `name` | Display name, shown in the admin and in log messages |
| `platform` | `facebook` or `instagram` |
| `page_id` | Facebook Page ID or Instagram Business Account ID — identifies the account |
| `token_type` | `page` or `fb_user` |
| `access_token` | The access token |
| `token_expires` | Expiry date `YYYY-MM-DD`, not needed for `page` tokens |
| `app_id` | Meta App ID, required to refresh `fb_user` tokens |
| `app_secret` | Meta App Secret, required to refresh `fb_user` tokens |
| `use_shared_token` | Use another account's token |
| `shared_token_page_id` | The `page_id` of the account whose token to use |

### Token types

- **`page`** — A token that does not expire: a system user token (see Step 4) or a Page Access
  Token. Works for both a Facebook Page and its linked Instagram Business account. Recommended.
- **`fb_user`** — A long-lived Facebook user token, valid for 60 days. It **cannot be renewed
  automatically**: Meta answers the refresh with the same token and its remaining lifetime. The
  plugin treats that as a failure and sends the error mail, so the token has to be replaced by
  hand before it expires.

Instagram Login tokens (*API setup with Instagram login*) are not supported. Meta marks that setup
as legacy, and the plugin reads Instagram through the Facebook Login flow only.

### Sharing one token between accounts

When a Facebook Page and an Instagram account are linked, one token covers both. Configure the
Facebook account normally, then point the Instagram account at it:

```yaml
accounts:
  - name: My Facebook Page
    platform: facebook
    page_id: '1033808586790860'
    token_type: page
    access_token: 'EAAxxx...'

  - name: My Instagram
    platform: instagram
    page_id: '17841445266872043'
    use_shared_token: true
    shared_token_page_id: '1033808586790860'
```

## Getting your credentials

This is the fiddliest part of the setup, so it is worth following step by step. With a system user
token (Step 4) it happens once per site and the token never expires.

### Step 0 — Prerequisites

Before touching the developer console, make sure of the following. Most failed setups fail here.

- The Instagram account is a **Business** or **Creator** account, not a personal one.
  Check in the Instagram app under *Settings → Account type*.
- The Instagram account is **linked to a Facebook Page**.
- The Facebook Page belongs to a **Meta Business Portfolio** at
  [business.facebook.com](https://business.facebook.com).
- Your own Facebook account has **full access to that Page**. If the site belongs to a client, they
  add you at *business.facebook.com → Settings → People → Add person*, granting full access to the
  Page. A classic Page role is not always enough for Business apps — the access has to come through
  the Business Portfolio.

### Step 1 — Create the Meta app

1. Go to [developers.facebook.com](https://developers.facebook.com) → *My Apps* → **Create App**.
2. Fill in the app details.
3. On the **Use cases** screen, select **both** of these:
   - *Manage everything on your Page*
   - *Manage messaging and content on Instagram*
4. Finish the wizard.

### Step 2 — Add the permissions

The Graph API Explorer only offers permissions your app has actually enabled, so this step has to
come first.

1. In the app dashboard, open **Use cases** → next to the Instagram use case click **Customise**.
2. In the left sidebar choose **API setup with Facebook login**.
   This matters: the other entry, *API setup with Instagram login*, grants `instagram_business_*`
   permissions, which this plugin does not use.
3. Click **Add required content permissions**. That adds:
   - `instagram_basic`
   - `pages_read_engagement`
   - `pages_show_list`
   - plus `business_management` and `instagram_content_publishing`, which are harmless

You do not need the messaging permissions, and you do not need to configure webhooks.

### Step 3 — Find your IDs

You need the numeric ID of the Facebook Page and of the Instagram account. They go into `page_id`.

In the Business Portfolio: *Business settings → Accounts → Pages* and *→ Instagram accounts*.
Select the entry; its ID is shown under the name.

### Step 4 — Create a permanent token (system user, recommended)

A system user belongs to the Business Portfolio, not to a person, so its token does not expire and
is not invalidated by password changes. App Review was not needed for this in our setup: the app
was in development mode and the assets belong to the same business.

Menu names in Meta's UI change now and then.

1. The app, the Facebook Page and the Instagram account must be reachable from one Business
   Portfolio. If the app lives in another portfolio, share the assets with it first:
   *Business settings → Users → Partners → Add*, enter the Business Portfolio ID of the app's
   owner and share the Page and the Instagram account with the **Content** permission.
   Changing permissions of an Instagram account requires logging in once with that Instagram
   account when Meta asks for it.
2. In the portfolio that owns the app: *Business settings → Users → System users → Add*.
   Role *Admin*.
3. Select the system user → *Assign assets*: the Instagram account and the Facebook Page, each with
   the **Content** permission.
4. *Business settings → Accounts → Apps* → select the app → add the system user with
   **Manage app**. Without this the next step fails with "No permissions available".
5. Select the system user → **Generate token**. Choose the app, set expiry to **Never** and tick
   `instagram_basic`, `pages_read_engagement` and `pages_show_list`.
6. Configure the account with `token_type: page`, the token as `access_token` and no
   `token_expires`.

### Step 5 — Alternative: 60-day user token

Only if a system user is not possible. Generate a short-lived user token in the Graph API
Explorer (below), then exchange it for a 60-day one.

**Generate the user token**

1. Open the [Graph API Explorer](https://developers.facebook.com/tools/explorer).
2. Under **Meta App** select your app, and set *User or Page* to **User token**.
3. Add the permissions `pages_show_list`, `pages_read_engagement` and `instagram_basic`.
   The permission dropdown is a search field — clear it before typing a new permission name,
   otherwise it keeps filtering on the previous entry.
4. Click **Generate Access Token** and work through the Facebook Login for Business dialog:
   - tick the **Facebook Page** you want to read
   - tick the **Instagram account** you want to read
   - confirm the summary screen

The dialog lists the numeric ID underneath each Page and Instagram account. **Write both down** —
these are the `page_id` values for your configuration, and they are easier to grab here than
anywhere else.

If you did not note the IDs in the login dialog, `GET /me/accounts?fields=name,id,instagram_business_account`
returns them. An empty `{"data": []}` is normal for tokens scoped through a Business Portfolio;
use the IDs from the login dialog instead.

**Exchange it**

You need your App ID and App Secret from *App settings → Basic*:

```
GET /oauth/access_token
    ?grant_type=fb_exchange_token
    &client_id={app-id}
    &client_secret={app-secret}
    &fb_exchange_token={short-lived-token}
```

Configure the result with `token_type: fb_user` and a `token_expires` date 60 days out. This token
is not renewed automatically. About 15 days before expiry the plugin sends the error mail; then
generate a new user token, exchange it and replace the token.

### Step 6 — Verify

Click **Fetch Social Posts** in the admin toolbar, or run:

```bash
bin/plugin meta-feed fetch
```

Then check `user/data/meta-feed/posts/` for one folder per post, each containing `item.json` and
`image.jpg`.

### App Review

As long as only app administrators, developers and testers generate tokens, **no App Review is
required**. Review only becomes necessary if you want other people to log in through your app.

### Troubleshooting

| Symptom | Cause |
|---|---|
| `me/accounts` returns `{"data": []}` | Business-scoped token, or you lack Page access. Use the IDs from the login dialog. |
| `(#210) A page access token is required` | You are using a user token on a Page endpoint. Fetch the Page token, or use Instagram only. |
| `Invalid OAuth 2.0 Access Token` | The token expired. Short-lived Explorer tokens last 1–2 hours. |
| A permission is missing from the dropdown | It is not enabled in the app's use cases — see Step 2. Also clear the dropdown's search field. |
| Only `instagram_business_*` permissions offered | You are in *API setup with Instagram login*. Switch to *API setup with Facebook login*. |
| "No permissions available" when generating a system user token | The system user has no role in the app. Add it under *Accounts → Apps* with *Manage app*. |
| Instagram permissions are greyed out and Meta asks you to log in | Log in once with the Instagram account itself, then reload. |
| `Token was not extended, still valid until …` | Meta did not renew the `fb_user` token. Replace it, or switch to a system user token. |

## Usage

### The bundled template

The plugin ships a plain, unstyled partial as a starting point:

```twig
{% include 'partials/meta-feed.html.twig' %}
{% include 'partials/meta-feed.html.twig' with { provider: 'instagram', limit: 6 } %}
```

| Variable | Default | Description |
|---|---|---|
| `provider` | `''` | `instagram`, `facebook`, or empty for both |
| `limit` | `12` | Maximum number of posts, `0` for all |

It outputs a simple `<ul>` with `meta-feed` and `meta-feed__item` classes and brings no CSS of its
own, so it inherits your theme's styling. Copy it into your theme to change the markup:

```
user/plugins/meta-feed/templates/partials/meta-feed.html.twig
  →  your-theme/templates/partials/meta-feed.html.twig
```

### Building your own markup

```twig
{% for post in meta_feed_posts('instagram', 6) %}
    <img src="{{ post.imageUrl }}" alt="">
    <p>{{ post.message }}</p>
{% endfor %}
```

`meta_feed_posts(provider, limit)` returns posts sorted newest first. Both arguments are optional;
inactive posts are always filtered out.

### Post properties

| Property | Description |
|---|---|
| `post.provider` | `facebook` or `instagram` |
| `post.page_id` | The Page / User ID the post came from |
| `post.message` | Post text or caption |
| `post.imageUrl` | URL of the locally stored image; for videos this is the poster frame |
| `post.image_file` | Bare filename, e.g. `image.jpg` |
| `post.media_type` | `IMAGE`, `VIDEO` or `CAROUSEL_ALBUM` |
| `post.link` | Link to the original post |
| `post.published_at` | Publication timestamp |
| `post.active` | Whether the post is enabled in the admin |

Note the camelCase in `post.imageUrl`: it is a derived value backed by a `getImageUrl()` method
rather than a stored field, and Twig does not map `image_url` onto that method. The underlying
Flex media is also reachable directly as `post.media[post.image_file].url`.

### Flex Object templates

Posts are stored in the Flex directory `meta-feed-posts`. The rendering layouts live in
`templates/flex/meta-feed-posts/` and receive `collection` and `object`. Override them in your
theme if needed:

```
your-theme/templates/flex/meta-feed-posts/object/default.html.twig
your-theme/templates/flex/meta-feed-posts/collection/default.html.twig
```

### Disabling individual posts

### Profile

```twig
{% set profile = meta_feed_profile('instagram') %}
{% if profile and profile.picture %}
    <img src="{{ profile.picture.cropZoom(60, 60).url }}" alt="{{ profile.username }}">
{% endif %}
```

`meta_feed_profile(provider, page_id)` returns the first matching account, or `null` before the
first fetch. Both arguments are optional. Properties: `name`, `username` (Instagram only), `link`
and `picture` (a Grav medium). The profile is updated on every fetch; the picture is downloaded
again at most once a day and stored under `user/data/meta-feed/profiles`.

Posts appear in the admin under **Social Posts**. Switching a post to inactive removes it from
`meta_feed_posts()` without deleting it, and it will not be re-imported on the next fetch.

## Upgrading from 1.x

2.0.0 renames the Flex type from `post` to `meta-feed-posts`, so it can no longer clash with a
site's own `post` type. Stored posts stay where they are (`user/data/meta-feed/posts`), nothing
has to be migrated. Check two things:

1. Users with the old `admin.post` permission need `admin.meta-feed-posts` instead.
2. Theme overrides in `templates/flex/post/` move to `templates/flex/meta-feed-posts/` and use
   `collection` / `object` instead of `posts` / `post`.

Templates that only use `meta_feed_posts()` or `meta_feed_profile()` need no changes.

## Scheduling

The plugin registers two jobs with Grav's scheduler:

| Job | Default schedule | Purpose |
|---|---|---|
| `meta-feed-fetch` | hourly | Fetch new posts |
| `meta-feed-refresh-tokens` | Mondays at 05:00 | Refresh tokens within 15 days of expiry |

Hourly fetching is well within Meta's rate limits: it is one API call per account per hour, and
media is only downloaded for posts that are actually new. A weekly token check is enough: it only
matters for `fb_user` tokens, 15 days before they expire. `page` tokens are skipped.

Both schedules are configurable through the `fetch_at` and `refresh_at` options in the plugin
settings. Make sure Grav's scheduler cron entry is installed — see **Tools → Scheduler** in the
admin.

### Error notifications

If a fetch or token refresh fails, the plugin sends a mail through Grav's Email plugin. To
avoid a mail every hour, it sends at most one per error type (fetch, token refresh) and interval.
The sender is the one configured in the Email plugin (`plugins.email.from`).

| Option | Default | Purpose |
|---|---|---|
| `notify_email` | empty | Recipient. Empty disables notifications |
| `notify_interval_hours` | `24` | Minimum hours between two mails of the same type |

The time of the last mail is stored in `user/data/meta-feed/notify-state.json`, per error type. It is only
updated after the mailer accepted the message, so a failed send is retried on the next run.

If a refresh succeeds but the new expiry date is not later than the old one, it counts as failed
and triggers the error mail. Meta sometimes returns the same token with its remaining lifetime;
in that case the token has to be replaced manually.

### Activity overview

The plugin settings show an **Activity** section listing the last 100 fetch and token refresh runs with
time, status and details. The data is stored in `user/data/meta-feed/activity.json`. It requires
the `api.system.read` permission and Admin Next (Admin2).

### Manual runs

A **Fetch Social Posts** button is available in the admin toolbar. It asks for confirmation, then
fetches immediately and reports how many new posts were imported. The button requires the
`admin.meta-feed-posts.create` permission, or super admin.

From the command line:

```bash
bin/plugin meta-feed fetch
bin/plugin meta-feed refresh-tokens
```

## Storage

```
user/data/meta-feed/posts/
└── instagram-17854360229135492/
    ├── item.json
    └── image.jpg
```

Each post gets a deterministic `{platform}-{post_id}` folder, so a post is only ever imported once.
Admin changes such as disabling a post are preserved across fetches.

## Caching

Grav's page cache only watches the `pages` folder, so posts arriving under `user/data` would not
show up on a cached page until the cache expired on its own — by default after seven days. To avoid
that, the plugin clears Grav's cache whenever a fetch actually imported new posts. A fetch that
finds nothing new leaves the cache alone, so the hourly schedule does not cause needless churn.

Processed images are kept, unless you have enabled `system.cache.clear_images_by_default`.

Images under `user/data/` are served directly by the web server, while the JSON files are blocked —
Grav's shipped `.htaccess` and nginx configuration make exactly this distinction. If you use a
custom server configuration, make sure image files below `user/data/` remain reachable.

## License

MIT — see [LICENSE](LICENSE).
