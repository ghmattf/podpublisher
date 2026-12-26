#!/usr/bin/env bash
# Runs every check. Needs: php (and node 18+ once JS tests are added).
set -u
cd "$(dirname "$0")"
fail=0
step() { echo; echo "== $1"; shift; "$@" || fail=1; }
for f in ../plugin/*.php ../plugin/includes/*.php; do php -l "$f" >/dev/null || { echo "PHP syntax error: $f"; fail=1; }; done
for f in ../plugin/assets/js/*.js; do [ -e "$f" ] && { node --check "$f" || fail=1; }; done
step "Version agrees in plugin header, PODPUB_VERSION and readme.txt" bash -c '
  h=$(sed -n "s/^ \* Version:[[:space:]]*//p" ../plugin/podpublisher.php | head -n1 | tr -d "[:space:]")
  c=$(sed -n "s/^define( .PODPUB_VERSION., .\([0-9.]*\). );.*/\1/p" ../plugin/podpublisher.php | head -n1)
  r=$(sed -n "s/^Stable tag:[[:space:]]*//p" ../plugin/readme.txt | head -n1 | tr -d "[:space:]")
  echo "header=$h constant=$c readme=$r"
  [ -n "$h" ] && [ "$h" = "$c" ] && [ "$h" = "$r" ]'
step "Admin menu structure (stubbed WordPress)" php test_admin_menu.php
step "Folder names and podcast/episode folder layout" php test_storage.php
step "Podcast details, show art, feed XML and save flow" php test_feed_details.php
step "Episodes: audio, dates, folders, feed items, delete" php test_episodes.php
step "Admin pages render (podcast page, episode list and form)" php test_admin_render.php
step "Podcasting 2.0 tags: checking, feed XML, saving" php test_p20.php
step "Chunk D: chapters, transcripts, soundbites, alternate files, comments, status" php test_chunk_d.php
step "Chunk D part 2: pictures and sizes, explicit, trailers, live, numbers, people" php test_chunk_d2.php
step "WordPress posts and the podcast page" php test_posts.php
step "Chunked audio upload: pieces, order, limits, expiry, Save" php test_chunks.php
step "OP3 download counting" php test_op3.php
step "Delete podcast: records, episodes, optional folder removal" php test_delete_podcast.php
step "Location search: parsing, cache, one-per-second lock, settings, OSM address" php test_geo.php
step "Adopt a feed: read, report lost tags, confirm, in-place write" php test_adopt.php
step "Adopt a feed screen and confirm handler" php test_adopt_admin.php
step "Adopt using the feed's own folder (0.26.0)" php test_adopt_folder.php
step "Time splits from The Split Kit" php test_tsk.php
step "Adopt: rich text as show notes (0.28.0)" php test_adopt_html.php
step "Security hardening 0.24.4: HTML transcripts, shortcodes, Podcast Index notice" php test_hardening.php
step "Install zip: plugin folder is named podpublisher inside the zip (so WordPress upgrades, not installs a second plugin)" bash -c 'z=$(mktemp -u).zip; ./build-zip.sh "$z" >/dev/null && rm -f "$z"'
step "Admin screen script is valid JavaScript" node -e "
const s=require('fs').readFileSync('../plugin/includes/class-podpub-admin.php','utf8');const m=s.match(/<<<'JS'\\n([\\s\\S]*?)\\nJS;/);if(!m)process.exit(1);new Function(m[1]);"
echo; [ $fail -eq 0 ] && echo "ALL CHECKS PASSED" || echo "SOME CHECKS FAILED"
exit $fail
