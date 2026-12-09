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

## Adopting as a step-by-step set-up that writes nothing until "Create podcast" (idea from the owner, 2026-12-09)

Not agreed or built. Today adopting writes everything at once when the owner confirms: the podcast, show art, episode folders, a page and posts (author = whoever is logged in, no categories so WordPress's default category), a backup and the rewritten feed.

Proposed:
- **Two stages.** "Confirm" on the adopt report only *stages* the podcast: the podcast record, details and episode records (database only), marked pending (meta `_podpub_pending` = the steps already visited). Nothing is written to the disk or WordPress: no feed rewrite, no backup, no page, no posts, no show-art download, no episode folders, no subfolder. Staging also skips the empty folder `Feeds::create()` makes today.
- **Wizard.** While pending, the podcast page shows a stepper: 1 Details, 2 Podcasting 2.0, 3 WordPress posts (author, categories, page on/off), 4 Feed and files (feed address, the folder or subfolder, OP3, what will be rewritten). Each step has Save and Next; the next step opens only after Next, so every step is visited. Saves in the wizard only store; they never write the feed or ask the page/post questions.
- **Create podcast.** At the end, in place of the "Delete podcast" section, a Create podcast button. It carries the warning: "This will rewrite the feed file in place (<path>). A backup copy (.bak) is made first." Pressing it does, in order: make the folder/subfolder and fetch show art and episode pictures, match existing audio, make a backup, write the feed, make the episode posts (using the author and categories chosen in step 3) and the page, clear the pending mark. It reports like today's adopt, including the 20-second limit for posts.
- **Leaving and returning.** A pending podcast is listed as "Not created yet: continue set-up", with Discard (the only place Delete lives until Create). Other actions that write the feed or posts (Save and write feed, episode save posts, page prompts) are off while pending.
- **Tests:** staging writes nothing (no files, no pages, no posts, feed file unchanged and no .bak); steps can't be skipped; Create does everything once with the chosen author and categories; discard of a pending podcast; list shows it.
- **Open questions:** wizard for adopting only, or also for new podcasts? Should the Episodes tab be a step (review the imported episodes)? Is "Discard" on the list page and on the first step enough?
- **Release note:** this supersedes the "page and posts at adopt" behaviour in 0.28.0; 0.28.0 (PR 21) is not released yet, so it can be held until this is built, or released first.
