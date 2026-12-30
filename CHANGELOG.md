# v1.1.0
##  12/30/2026

1. [](#new)
    * Account name and profile picture are fetched with the posts, available via `meta_feed_profile()`

# v1.0.1
##  11/27/2026

1. [](#bugfix)
    * Network errors when calling the Meta API are retried once before a failure is reported

# v1.0.0
##  11/22/2026

1. [](#new)
    * Setup guide for a permanent system user token
1. [](#improved)
    * A token refresh that does not extend the expiry date counts as failed and sends the error mail
    * README: `fb_user` tokens are not renewed automatically
    * A failed error mail is logged as an error and shown in the activity overview
1. [](#removed)
    * Instagram Login tokens (`ig_login`): never tested, and Meta marks that setup as legacy

# v0.2.0
##  11/18/2026

1. [](#new)
    * Error mail notification, throttled per error type
    * Activity overview of recent fetch and token refresh runs in the plugin settings

# v0.1.0
##  07/28/2026

1. [](#new)
    * ChangeLog started...
