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

## Adopt improvements (from testing the V4V Music Spotlight feed, owner, 2026-12-08)

Agreed in outline, not built. TODO 58.

1. **Superseded tags.** The "Things that will change" list names tags that are replaced by a newer one (for example the old RSS `category` by `itunes:category`, `image/description`, `image/width`, `image/height`, `managingEditor`, `itunes:summary` by the description). When both exist, the values are compared. Same: just noted. Different: a single-value field (description, summary) keeps the new tag's value and the report shows both texts so the owner can fix it; a multi-value field (categories, keywords) has the extra values merged into the new tag. Open question for the owner: for a single-value field, should the old value win instead?
2. **Show art.** The picture comes from `itunes:image href` (or `image/url` if that is missing); the real size is read from the file. `image/width` and `height` are never used on import. When we write them (TODO 58), they are the real pixel size of the stored picture.
3. **Channel pubDate.** Written once the first episode is published to the feed, and not before. The date is kept after that (it does not move). For an adopted feed: the feed's own channel `pubDate` if it has one, else the time of the first write. Open question: RSS readers usually expect the newest episode's date here; the owner asked for the first episode's date.
4. **Keysend (node) recipients in adopted feeds.** Reverses decision 47 for imported blocks only. A node recipient (address, split, `customKey`, `customValue`) is kept and written back as it was. In the form it is listed but read-only; only the split can be changed and the row can be removed. New or edited rows are still Lightning address only; to replace a node recipient the owner removes it and adds a Lightning address. The server accepts a node row only if it already exists on the saved podcast (the form cannot invent one). Until this is built, adopt drops node recipients one by one, which hands their share to the other recipients; the report should say so more strongly.
5. **No second category.** One category only; an empty `itunes:category` or `category` is ignored.
6. **Episode link.** Written as the episode's post address when there is one, else the Website address from Details.
7. **No empty-element noise.** Elements and attributes with no value (`<category/>`, `<itunes:category text=""/>`) are not listed as lost.
8. To check before building: the source feed uses `<podcast:value type="lightning" method="keysend">`; PodPublisher writes `method="lnaddress"` (decision 47). Check this against the Podcasting 2.0 namespace.

