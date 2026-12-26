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

## Import time splits and chapters from The Split Kit (TODO 61, planned 2026-12-26)

Not agreed or built yet.

### What the owner does
On an episode: paste The Split Kit (TSK) event link or event GUID, set an optional time offset, tick "Time splits" and/or "Chapters", choose replace or add, press "Fetch from The Split Kit". The lists on the form fill in and a report names everything skipped or changed. Nothing is stored until "Save episode"; the feed is written only by the podcast's Save (decision 73).

### Where the data comes from
`GET https://api.thesplitkit.com/api/sk/getblocks?guid=<event guid>` returns `{ blocks, settings }`. This is read from TSK's source (github.com/thebells1111/thesplitkit, 2026-03-12 copy), as is Sovereign Feeds' importer (github.com/thebells1111/sovereign-feeds, `ValueSplits.svelte`). It is not a documented public API. **Not tested against the real service** (the session could not reach it).

Block fields used: `startTime` and `duration` (seconds, decimals), `settings.split` (percentage), `settings.default`, `feedGuid`, `itemGuid`, `value.destinations[]` (`name`, `address`, `type`, `split`, `fee`, `customKey`, `customValue`), `title`, `line[]`, `image`, `link.url`. Event settings used: `broadcastMode`, `includeDefault`. `blocks[0]` is the default block and may be empty.

### Step 1: time splits with their own recipients (0.35.0)
Needed first; useful without TSK.
- A time split is either "another feed" (as today) or "its own recipients" (never both). Recipients: name, Lightning address, share, fee. Existing limit of 20 recipients.
- Episode form: the time split pop-up gets that choice and a recipient list.
- Feed writer (`PodPub_P20::write_value`): write `podcast:valueRecipient` inside `podcast:valueTimeSplit`.
- Paste/upload import and feed adoption: keep these splits instead of leaving them out (changes decisions 37 and 76).
- Unchanged: an episode with time splits still needs its own payment recipients.
- Tests: check, save, feed XML, paste import, adopt, old saved splits unchanged.

### Step 2: import time splits from TSK (0.36.0)
- New class `class-podpub-tsk.php`: take only the UUID from what was pasted; the host is fixed. Fetch with `wp_safe_remote_get` (short timeout, 2 MB limit, refuse redirect to http). Never store the raw reply; keep only the fields above. Admin only, with nonce.
- Skip the first (default) block. In `podcast`, `edit` and `music` mode skip other default blocks unless `includeDefault` is on (same as Sovereign Feeds).
- Block with `feedGuid`: remote split. Without it but with recipients: recipient split (step 1). With neither: no split.
- `remote_percent` = `settings.split`, 100 if unset. Times rounded to whole seconds (decision 77), then the offset is added.
- Skip and name in the report: no start time, no duration, start below 0 after the offset, over the 100 limit, or a bad recipient. A start of 0 is valid. Overlaps are reported, not changed.
- If any recipient in a block cannot be kept, skip the whole split (dropping one would move money to the others).
- If the episode has no payments yet, say so and offer to copy the podcast's. Never use TSK's default block's recipients without asking.
- Tests use a saved sample reply, with `wp_safe_remote_get` stood in.

### Step 3: import chapters from TSK (0.37.0)
- Same fetch. Follow TSK's own "Download Chapters" logic: one chapter per block with a start time; the default block's chapter at the beginning and in gaps after a block ends.
- Title: `title`, else `line[0]`, else `line[1]`, ignoring TSK placeholders ("Title - click to edit", "Text - click to edit"). No title: skip and report (PodPublisher requires one).
- `image` to picture, `link.url` to link; non-https ones are left out and reported.
- Whole seconds (decision 73); two chapters on the same second: keep the block's over the default one.
- Fills the typed chapter list, so PodPublisher writes `chapters.json` as now. Warn if the episode uses an outside chapters address, which the list would replace. Limit 200.
- Pictures stay at their original addresses (not copied).

### Not included
Live (real-time) updates, TSK login, sending anything to TSK, chapters from each song's own chapters file, `remoteStartTime` (TSK blocks have none).

### Open questions for the owner
1. Some TSK recipients are keysend (node) ones, and PodPublisher accepts new Lightning addresses only (decisions 47, 105). Default: skip a recipient split that has one, and report it. Splits that point to another feed are not affected.
2. Before step 2 is finished: a real TSK event link, or better the saved text of its `getblocks` reply, to check the data shape. Blocks added without audio may have no duration and would be skipped.
3. Ask TSK's developer (Steven Bell) whether this address is all right to rely on. Default: yes, ask before release.
