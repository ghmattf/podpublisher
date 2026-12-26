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

## New (2026-12-26): import time splits and chapters from The Split Kit

Details are in docs/PLANS.md. Owner, 2026-12-26: "let's start implementing the tsk import features".

61. Data check, before the import is built ("This must be done prior to implementation to ensure it is correct"): get a saved `getblocks` reply from a real TSK event (ideally with a few songs, a direct-recipient block and chapters), and a sample from each clone to be supported, and check the plan against them. One TSK event (edit mode, songs only) was checked on 2026-12-26 (docs/PLANS.md). Still needed from the owner: an event with a direct-recipient block, and clone samples.

62. Time splits with their own payment recipients, including keysend ("Allow importing keysend recipients"): form, feed, paste/upload import and adoption.

63. A player to play the audio, add chapters and VTS manually at the correct location, and calculate the time offset.

64. Import VTS from TSK, what is left (event link and saved-file import is built, 0.35.0): more sites such as tsk.sirlibre.com (needs a sample from each), a server list in Settings, a "Save a copy" of fetched data, and splits with their own recipients (after TODO 62). TSK is the most important.

65. Import chapters from TSK (same ways in as TODO 64).

66. Before releasing the import: ask TSK's developer (Steven Bell) and Sir Libre whether their data addresses may be relied on (suggested by the session, the owner has not answered).

71. I need an import button so for the VTS so that i don't need to save the file but it will add the VTS to the screen. uploading a VTS file should also update the VTS items.

72. i want a drop down list to select the vts import type. Code / TheSplitKit / File upload. Hide the options not selected.
