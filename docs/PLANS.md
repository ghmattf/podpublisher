# Plans

Plans for work that is not built yet. Nothing here is a decision until the owner agrees; once built, the decisions move to docs/DECISIONS.md and the plan is deleted from this file.

## Several people, each managing only their own podcasts (idea from the owner, 2026-11-26)

Not agreed or scheduled. Notes so far:
- Do TODO 56 first: with several users the storage location must not be a per-user or editable setting.
- Ownership: store the owner's user id on each podcast (episodes follow their podcast). Add one PodPublisher capability for "manage my podcasts"; administrators manage all. Every action, list, Ajax call, file upload and delete checks "may this user manage this podcast" in one place, instead of today's single `manage_options` check.
- Keep administrator-only: Settings, adopting a feed from a file on the server, deleting a podcast's files by hand, anything that can reach outside the user's own podcast folder.
- WordPress posts: the post author is limited to the user (or people they may pick), categories limited to what they may use, and posts need `publish_posts` as today.
- Hosting safety on your server: a disk quota per user, a limit on podcasts per user, a no-scripts rule in the Podcast folder, and a way to see and suspend a podcast (its feed is public on your domain).
- Podcast folder names must be unique and cannot be chosen to land on another user's folder.

## Import time splits and chapters from The Split Kit and its clones (TODO 61, planned 2026-12-26)

Building started 2026-12-26. Done: time split import by event link or saved file (0.35.0, decision 122; `class-podpub-tsk.php`, `tests/test_tsk.php`); Import button and source list (0.35.1, decision 123). Left: TODO 62 to 66. The version numbers in the steps below are out of date; use the next free minor version.

### Priority (owner, 2026-12-26)
There are other alternatives, but TSK is the most important. Build and check TSK first; add a clone only once there is a sample from it. File import and the server list stay in the plan so others can be used.

### Gate: check real data first (owner, 2026-12-26)
Before the TSK import is built, check the plan against a real saved `getblocks` reply (and one from each clone to be supported). Get it by opening `https://api.thesplitkit.com/api/sk/getblocks?guid=<event guid>` in a browser, saving the page and giving the file to the session. Check: field names, empty values, durations, start times, recipient types, default block. Do not commit a real reply to the repo without the owner's agreement (it holds payment addresses).

### Data check 1: one real TSK event (2026-12-26)
Owner supplied the `getblocks` reply for event `d6888f47-9255-4019-9ba1-35fdc1072378` (not committed: it holds payment addresses).
- Shape: `{status, blocks, settings}`. 7 blocks: the default (`type` `chapters`, no start, duration, feed GUID or recipients) and 6 `music` blocks, each with `startTime`, `duration` (decimals), `feedGuid`, `itemGuid`, `feedUrl`, `settings.split` 95 and a copy of the song's recipients. No overlaps.
- Event settings: `broadcastMode` `edit`, `editEnclosure` (address of the episode audio), `splits` 95 (plural, unlike the block's `split`), `podcast.autoSwitch`. No `includeDefault`.
- All 6 splits point to another feed, so this event needs only step 3 (not step 1).
- Recipients in the copies: keysend with and without `customKey`, Lightning address, `fee` true entries (shares then add to more than 100), and the same node address repeated with different `customValue` (never merge by address).
- Chapters: default block has title and picture; its link is the placeholder with no address.
- Inference, not verified: in `edit` mode times are positions in `editEnclosure`, so no offset is needed when the episode uses that same file.
- Idea, not agreed: warn when the episode's audio differs from `editEnclosure`.
- Not covered: a direct-recipient block, a block without duration, live mode, clones.

The six splits in that event (exact seconds, then as PodPublisher's whole seconds). Each is 95% to the song's feed. Usable as expected values in tests:

| Song | `startTime` / `duration` | Whole seconds | Clock |
|---|---|---|---|
| Love Like Yours | 1132.643 / 227.213 | 1133 / 227 | 18:53, 3:47 long |
| So Far Away | 2196.431 / 201.096 | 2196 / 201 | 36:36, 3:21 long |
| So Far Away (early version) | 2726.622 / 192.522 | 2727 / 193 | 45:27, 3:13 long |
| Don't Forget Me | 3639.747 / 257.04 | 3640 / 257 | 1:00:40, 4:17 long |
| Safe | 4468.804 / 234.744 | 4469 / 235 | 1:14:29, 3:55 long |
| Sing For You | 5667.143 / 198.528 | 5667 / 199 | 1:34:27, 3:19 long |

Until the import is built, such splits can be added by hand or with the existing time split paste import.

### What is known (from source code and web pages, not tested live)
- TSK: `GET /api/sk/getblocks?guid=` returns `{ blocks, settings }`; not a documented public API.
- TSK "Download Chapters" saves a chapters JSON file. PodPublisher already takes `chapters.json` uploads, but refuses the file if a chapter has no title (TSK can write an empty one). Times are rounded to whole seconds.
- TSK "Value Time Splits" gives a text box to copy, and the feed download screen saves a whole feed. PodPublisher can paste the other-feed splits today. TSK's text for direct recipients is wrong (all recipients in one tag, all marked `node`), and blocks without start time (including 0), duration or recipients are left out.
- Start times are the event timer's reading (from pressing Start, pauses not counted) when a block is broadcast, or set by hand. TSK has its own "Offset Time" tool.
- libre-splitkit (tsk.sirlibre.com) is a TSK port. Its page says it imports TSK events and exports time splits and chapter markers, and shows a waveform. No source code or API was found; it needs a sign-in. Whether it answers `getblocks` is unknown.

### Ways in (so that TSK being offline does not stop the work)
1. Server: a list in Settings, TSK by default, the owner can add others (https only). Works only for sites that answer the same `getblocks` request. A pasted link from a listed site picks that site.
2. File: upload or paste a saved `getblocks` reply, a TSK or clone time splits copy, or a chapters file. Works with any site, and offline.
3. After a fetch, "Save a copy" downloads what was read, as a backup.
Each new clone format needs a sample before it can be read.

### Keysend (owner, 2026-12-26: allow importing keysend recipients)
Import keeps keysend (node) recipients as adoption does (decision 105): address, share, `customKey`, `customValue`, fee; the form lists them read-only except share and removal. They enter only from a fetched or uploaded import held on the server, never from form fields. Hand-typed new recipients stay Lightning address only (decision 47). Address and key checks use `PodPub_P20::valid_node`.

### Steps (one per request, each a minor version)
1. **0.35.0 Time splits with their own recipients**, including keysend. A split is either another feed or its own recipients. Form, feed writer, paste/upload import and adoption (changes decisions 37 and 76). An episode with time splits still needs its own payments.
2. **0.36.0 Player on the episode Media tab** (see below). Useful without TSK.
3. **0.37.0 Import time splits**: the three ways in. Fetch with `wp_safe_remote_get` (only the UUID taken from the pasted link; timeout, 2 MB limit, no downgrade to http; keep only used fields). Skip the default block; skip other default blocks in `podcast`, `edit`, `music` mode unless `includeDefault`. `remote_percent` = `settings.split` or 100. Whole seconds, then offset. Skip and name blocks with no start, no duration, start below 0 after offset, a bad recipient (whole split, so money is not moved to others) or over 100. Fills the lists for review; nothing kept until Save episode.
4. **0.38.0 Import chapters**: same ways in. One chapter per block, the default block's chapter at the start and in gaps (as TSK's download does). Title from `title`, `line[0]`, `line[1]`, ignoring placeholders; none: skip and report. Non-https picture or link left out and reported. Fills the typed list (limit 200).

### Player and offset
- Plays the episode's audio (uploaded file or address): play/pause, jump 1 s and 10 s, shows the time.
- Buttons on each time split and chapter: "Start here", "End here" (sets length), "Play from here".
- Offset: choose an imported item, play to where it really starts, press "This starts here". The offset is that time minus the imported time; apply to all. Check a second item near the end: if it is off by a different amount, the recording was cut or the timer paused, so offer "shift this and all later ones". A number box stays for typing an offset.
- No waveform in the first version (decoding a long episode in the browser uses a lot of memory).
- Not checked: seeking on the owner's server (needs range requests) and in a browser.

### Not included
Live updates, signing in to TSK or a clone, sending anything to them, each song's own chapters file.

### Open questions
1. Ask TSK's developer (Steven Bell) and Sir Libre whether these addresses may be relied on (default: yes, before release).

### Notes for whoever builds this (read from the code, 2026-12-26)

PodPublisher touch points (0.34.0):
- `class-podpub-p20.php`: `timesplits()` requires a feed GUID; `write_value()` writes only `remoteItem` inside a split; `valid_node()`, `is_node()`, `node_ref()`, `node_recipients()` handle keysend; `chapters()`, `chapters_from_json()`, `chapters_json()`; limits `MAX_SPLITS` 100, `MAX_RECIPIENTS` 20, `MAX_CHAPTERS` 200.
- `class-podpub-splits-import.php`: paste/upload import; leaves out splits with their own recipients.
- `class-podpub-adopt.php`: reads only `remoteItem` from each split.
- `class-podpub-episodes.php` `save()`: takes `splits_import`, the splits file and the chapters file.
- `class-podpub-admin.php`: time split and chapter lists on the episode Media tab.
- `class-podpub-adopt.php` `check_redirect()` is the existing no-downgrade check for fetches.

TSK source (github.com/thebells1111/thesplitkit, commit 6072e6f, 2026-03-12), under `src/`:
- `lib/functions/addFeed.js`: what a block holds.
- `routes/(main)/chapters/[guid]/+page.svelte`: chapter download logic and placeholder titles.
- `routes/(main)/remotevalue/[guid]/+page.svelte` and `lib/CreateFeed/DownloadFeed.svelte`: time split text and feed download.
- `routes/(main)/events/dashboard/[guid]/Dashboard.svelte`: event timer and how `startTime` is set.
- `lib/Settings/MainSettings/OffsetStartTimes.svelte`: TSK's offset tool.

Sovereign Feeds importer (github.com/thebells1111/sovereign-feeds): `src/lib/Tags/ValueSplits/ValueSplits.svelte` (`loadBlocks`). It calls `https://curiohoster.com/api/sk/getblocks`; TSK's own pages call `https://api.thesplitkit.com`. That the two serve the same data is an inference.

The Podcast namespace allows a `valueTimeSplit` to hold either `valueRecipient` tags or one `remoteItem`.

Sessions so far could not reach `api.thesplitkit.com` (network settings), so real data has to come from the owner.

## Live episodes like sovereignfeeds.com (TODO 74, researched 2026-12-26, nothing built)

Owner: "what is required to add the feature for a live episode the same as sovereignfeeds.com?" then "save this documentation about live episodes". Compared with the Sovereign Feeds source (commit b04ed37, 2026-05-02).

**PodPublisher already has** (Episodes tab, `PodPub_P20::live()`, `write_channel()`, the Live episodes box in `class-podpub-admin.php`, adoption in `class-podpub-adopt.php`): several `podcast:liveItem`s with title, status (pending, live, ended), start, optional end, stream address and type, and an optional link (`podcast:contentLink`). Each is written with a guid, an `enclosure` (length 0) and nothing else.

**Missing**

1. Live value link: `<podcast:liveValue uri="https://curiohoster.com/event?event_id=<event guid>" protocol="socket.io"/>`, one field per live episode. It lets The Split Kit change who is paid during the show. Source: Sovereign Feeds `Tags/LiveValue/`, The Split Kit `lib/Share/Share.svelte`. Not confirmed in the namespace specification; adoption should read it too.
2. Podping: tell apps the show is live or finished (`https://podping.cloud/?url=<feed>&reason=live|liveEnd|update`, headers `Authorization: <token>` and a `User-Agent`; see Sovereign Feeds `routes/api/podping/+server.js`). Write the feed first, then send, because apps re-read the feed to confirm the status. The owner needs their own token; how to get one is not yet confirmed. Keep the token out of the repo. Podping was "not decided" before (DECISIONS, chunk F).
3. A `podcast:value` block per live episode (reuse the existing payment form and writer).
4. `podcast:chat`: server, protocol (irc by default), optional accountId, space, embedUrl.
5. Episode details: description, picture, people (reuse the episode fields).

**Fix with this work:** the live guid is made from the podcast guid and the title, so renaming makes apps see a new episode. Make it once and store it; keep the current value for existing live episodes and the original guid when adopting a feed.

**Not needed:** a streaming server (the plugin only publishes the stream address) and live time splits (The Split Kit sends those to apps; the import of TODO 64 brings them into the finished episode).

**Suggested order** (not yet agreed by the owner): guid fix and live value link; Podping; value block, chat and details.

**Closed by the owner (2026-12-27):** TODO 61, 64, 65 and 66 (decision 125).
