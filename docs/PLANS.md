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

## Short episode description with a link to the full show notes (idea from the owner, 2026-12-09)

Not agreed or built. Today `<description>` carries the whole plain-text description, and the full HTML show notes (if any) go in `content:encoded`. The episode post body is the show notes, or the description when there are no show notes.

Proposed:
- **Per-podcast choice on the Details tab, "Episode descriptions in the feed":** (1) as written (today's behaviour, the default, so no existing feed changes); (2) short description plus a link to the full show notes.
- **Per-episode field "Short description"** (plain text, up to 280 characters, optional). If left empty in mode 2, it is cut from the start of the description at a sentence or word end, without a trailing partial word.
- **What mode 2 writes:** `<description>` = short text, a blank line, then `Full show notes: <episode post address>` (plain text, so every app can show it; apps that make links will link it). `itunes:summary` follows the same text unless the owner filled the Summary field. `content:encoded` keeps the full HTML show notes, or `<p>` plus the full description when there are no show notes, so the full text always reaches apps that show it.
- **Link target:** the episode's WordPress post address when the episode has a published post. When there is no post, the link line is left out (open question: or use the Website address, as the `<link>` element does).
- **Adopt:** feeds are adopted as written (mode 1). With TODO 60, an HTML description is kept as show notes, so switching an adopted podcast to mode 2 afterwards gives a short description and a link to the post that holds the full notes.
- **Page and post:** unchanged; the post body stays the full show notes.
- **Tests:** short text cut points (sentence, word, 280 limit, entity and multibyte safe), the written description and link in both modes, no link when there is no post, `content:encoded` fallback to the description, the form field and saving.
- **Release:** minor version bump (0.27.0). Docs: a DECISIONS entry, and TODO 60 stays separate.

Open questions for the owner: link line wording and position; mode per podcast or a per-episode override; what to do when there is no post.
