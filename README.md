# Mission Control

A live, self-hosted mission-control status deck for your own websites - the kind of NOC screen you'd want on a wall-mounted monitor, running on a two-dollar shared-hosting plan.

**Live: [bryanhamilton.info/ops](https://bryanhamilton.info/ops/)** - monitoring bryanhamilton.info and The DJ Calendar, built by [Bryan Hamilton](https://bryanhamilton.info/) with Code Jesus, the name he gives only to code that's better than his own.

## What's on the deck

- **Radar** - CSS conic sweep with pulsing blips, one per monitored station
- **System summary** - big NOMINAL/DEGRADED readout, deploy fingerprint and ship count read live from your own response headers (`x-ship-rev` / `x-ship-count`), PageSpeed gauges from a cached PSI snapshot
- **Target grid** - every key URL checked server-side with cURL: status code + latency bars, 120-second disk cache so you never hammer your own site
- **Automated error scan** - fetches served bytes and greps for `Fatal error`, `Parse error`, `Warning:`, `Deprecated:` and leftover `@@` deploy placeholders; console-style pass/fail lines
- **Page views** - parses your own beacon's metrics page: total reads, reading-now, most-read leaderboard. No third-party analytics, no cookies
- **Hit map** - reads raw access logs from disk, geo-codes visitor IPs via the free ip-api.com batch endpoint (results cached as country + coords only, in a persistent JSON file), plots glowing dots on a graticule SVG, plus a country tally and a rejected-probe (4xx/5xx) counter. If the logs aren't readable, the panel says so instead of faking it
- **Deploy feed** - latest rows scraped from a receipts ledger page

## Install

1. Drop `index.php` into a subdirectory (e.g. `/ops/`) with an `.htaccess` containing `DirectoryIndex index.php`
2. Edit the `$TARGETS` array to your URLs (BH/DJC groups are just labels)
3. Make sure the directory is writable for the cache files (`ops-cache.json`, `ops-ipgeo.json`)
4. Optional plumbing it gracefully degrades without: a `/metrics.php` beacon page, a `/receipts/index.html` ledger, `/psi-scores.json`, raw access logs at the usual cPanel paths

Requires PHP 7.4+ with cURL. Nothing else - no frameworks, no build step, no third-party analytics.

## Design notes

CRT boot-flicker on the panels (staggered `steps()` animation), scanline overlay, blinking cursor, mono type on near-black with cyan/green/amber signals. Everything is server-rendered and readable with JavaScript disabled - the deck works as a no-JS page; the script only animates the clock. `prefers-reduced-motion` kills the sweep, flicker and pulse.

Shipped December 19, 2026. MIT - build your own NOC.
