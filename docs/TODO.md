# To do (owner requests, not yet done)

Wording is the owner's. Completed items are removed from this list (the history is in git and docs/DECISIONS.md).

## New (2026-11-20)

5. I want to replicate the features of https://sovereignfeeds.com or other podcast management tools. Build it. (Large: to be done in chunks, one per request; the proposed breakdown is in docs/DECISIONS.md. Chunks A (0.4.0), B (0.5.0), C (0.7.0) and D (0.8.0, 0.9.0) are done. Owner, 2026-11-23: E (import) is not required because TODO 2 covers it; G (raw XML editor) is not required; H, favourites, is not relevant, and live value block updating is out of scope at this stage. Left: F, Podcast Index and Podping; the owner picks.)

## New (2026-11-26)

44. WordPress post content and link.


## New (2026-11-26, evening)


56. Remove the editable "Podcast folder" and "Public address" settings; always use the default folder inside the WordPress uploads folder (the most secure option). Keep existing installs working (migration), and move the upload staging folder inside the Podcast folder.

## New (2026-12-08)

57. Feed download / backup option: let the owner download the current feed file (and a backup of the whole podcast folder or feed history) from the podcast page.

## New (2026-12-08, night)
60. HTML in descriptions. Today adopting turns an episode's HTML description into plain text and leaves the show notes empty, so links and lists are lost. Proposed (plan first, not built): (a) when an adopted episode's `<description>` or `itunes:summary` holds HTML and the feed has no `content:encoded`, keep the cleaned HTML (p, ol, ul, li, a, br, b, i; same cleaning as show notes) as the show notes and a plain-text version as the description; (b) optionally allow the same few tags in the show description (written in CDATA, 4000 bytes, plain fallback in `itunes:summary`); (c) the adopt report says "HTML kept as show notes" instead of "HTML removed".
