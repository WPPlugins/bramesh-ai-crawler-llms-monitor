=== Bramesh AI Crawler & llms.txt Monitor ===
Contributors: bramesh
Tags: llms.txt, ai seo, chatgpt, perplexity, ai bots
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Auto-generate an llms.txt file for AI search engines and log AI crawler visits (GPTBot, ClaudeBot, PerplexityBot, Google-Extended) locally.

== Description ==

Bramesh AI Crawler & llms.txt Monitor helps WordPress site owners stay visible in AI search engines like ChatGPT, Claude, Perplexity, and Gemini.

Features:

* Automatically serves a clean Markdown `/llms.txt` file with your key pages and recent articles.
* Logs AI crawler visits locally in your database (no external API calls or tracking scripts).
* Lightweight dashboard showing total AI bot crawls, top bots, and recently crawled URLs.
* One-click CSV export for analyzing or sharing your bot activity logs.
* Clean uninstall that removes its database table and options.

== Installation ==

1. Upload the `bramesh-ai-crawler-llms-monitor` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **AI Crawler Monitor** in your admin menu and open `/llms.txt` to verify it is live.

== Screenshots ==

1. AI Crawler Monitor dashboard showing total crawls, top bots, recent logs, and CSV export.
2. Live `/llms.txt` Markdown output and settings controls.

== Changelog ==

= 1.0.2 =
* Renamed to Bramesh AI Crawler & llms.txt Monitor and aligned slug/text domain to avoid third-party naming conflicts.

= 1.0.1 =
* Added one-click CSV export and LiteSpeed/Nginx caching tip in the admin dashboard.

= 1.0.0 =
* Initial release with dynamic `/llms.txt` generation and local AI bot logging.