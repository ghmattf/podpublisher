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

59. Adopt set-up, Review episodes (view only): the episode number is missing. The number from the feed (`itunes:episode`, or the one found in the title) is not shown in the view-only list or episode. Check what the import reads for the example feed and show it. Seen with the owner's example feed.

60. Automatic smaller copies of animated GIFs for episode and show pictures. Today no smaller copies are made for a GIF. Make a smaller copy that stays animated (or, if that cannot be done, a still JPEG/PNG), so apps get a size they can use. Needs a check of what the server's image library (GD / Imagick) can do.

## New (2026-12-10)

61. Delete podcast button on the edit podcast screens: below the save buttons (on each tab that has them) add a Delete podcast button. It asks for confirmation that the feed and all files will be permanently deleted and lost forever, and that the owner must make sure everything is backed up first. Accepting removes the directory assigned to the podcast. Note for the design: today Delete podcast is a section at the bottom of the Feed and files tab (and removes only what PodPublisher made); a podcast adopted into its own existing folder or a shared folder (decision 106) is never removed by PodPublisher, so decide what the button does there (for example remove only the subfolder PodPublisher made, or remove the folder only when the owner confirms by typing the podcast name).

62. Creating a new podcast should use the same step-by-step set-up as adopting a feed (decisions 111, 114): Details, Podcasting 2.0, WordPress posts, review, then Create podcast, with nothing written until then. Today New podcast makes the folder and records straight away.
