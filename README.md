# Mautic SES Bounce/Complaint Handler via Amazon SNS

If you're self-hosting Mautic (v6.x) and using Amazon SES, this script consumes SNS notifications for bounces and complaints and optionally updates your contacts in Mautic. It's dead simple, but took hours to get right — so here you go.

## What It Does

- Accepts HTTP POSTs from Amazon SNS
- Parses bounce and complaint messages
- Logs them in a location the webserver can write to (without hitting Symfony permission hell)
- Optional: lets you take action on bounced contacts (tag them, DNC them, whatever)

## Why the Logs Go Where They Do

We originally tried logging to `/var/log/apache2`, but Symfony + web user permissions + CLI context created a mess. This script writes to `/var/log/bounce-hook.log`, which can be owned by the webserver user and read without triggering Symfony’s file access protections. You can tail it, grep it, or parse it — your call.

## Installation

1. Clone the repo:
   ```bash
   git clone https://github.com/YOUR-USERNAME/mautic-sns-handler.git
   cd mautic-sns-handler
   ```

2. Copy and edit `.env`:
   ```bash
   cp .env.example .env
   ```

3. Point your web server to `sns-handler.php` and make sure AWS can post to it.

4. Subscribe your SNS topic to:
   ```
   https://yourserver.com/bounce-hooks
   ```

## Requirements

- Mautic v6.x
- PHP 7.4 or newer
- Apache or Nginx
- AWS SES + SNS set up correctly

## Security Note

This script doesn’t validate SNS message signatures yet. You’ll want to restrict access (IP filtering, auth, etc.) if using it publicly.

---

MIT License. Use it, modify it, don’t blame me if it breaks something.
