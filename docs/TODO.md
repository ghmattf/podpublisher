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

## New (2026-12-09)

58. Adopt set-up, Review episodes (view only): the episode picture is missing. The picture address read from the feed (`itunes:image`/`podcast:images` on the item) is kept for the Create step but the view-only episode does not show it. Show it (from the feed address) in the view-only episode and in the list. Seen with the owner's example feed.

59. Adopt set-up, Review episodes (view only): the episode number is missing. The number from the feed (`itunes:episode`, or the one found in the title) is not shown in the view-only list or episode. Check what the import reads for the example feed and show it. Seen with the owner's example feed.

60. Automatic smaller copies of animated GIFs for episode and show pictures. Today no smaller copies are made for a GIF. Make a smaller copy that stays animated (or, if that cannot be done, a still JPEG/PNG), so apps get a size they can use. Needs a check of what the server's image library (GD / Imagick) can do.
