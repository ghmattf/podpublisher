# PodPublisher

A WordPress plugin for publishing Podcasting 2.0 feeds and files from your own site. You keep the audio, artwork and RSS feed on your own hosting, and manage them from the WordPress dashboard.

Podcasting 2.0 apps are the target. Apple Podcasts, Spotify and similar services are supported only as secondary accommodations: you get warnings and optional fields, never blockers.

## Features

**Podcasts and episodes**
- Manage several podcasts, each with its own folder and feed
- Upload large audio files in pieces, so the server's upload limit doesn't stop them
- Adopt an existing feed, keeping its GUIDs and listing what would be lost before anything is written
- Smaller copies of pictures for apps to choose from

**Podcasting 2.0 tags**
- Value (Lightning payments) and value time splits
- Chapters, transcripts and soundbites
- People, location, funding and license
- Live episodes, trailers and alternate files
- Cross-app comments, podroll and block

**Importing**
- Time splits from pasted code, a file, or [The Split Kit](https://thesplitkit.com)
- Chapters from a `chapters.json` file

**Your WordPress site**
- A post for each episode, with picture and a link back to the show page
- A page for each show that lists its episodes
- Optional titles and podcast app links on both

**Extras**
- Tell Podcast Index when a feed changes
- Optional OP3 download statistics
- Search for locations by name (OpenStreetMap)

## Requirements

- WordPress 5.8 or later
- PHP 7.4 or later

Optional plugins:
- [Pagelayer](https://wordpress.org/plugins/pagelayer/): its Posts block lists episodes on the show page (otherwise WordPress's Latest Posts block is used)
- [Podcast 2.0 Link Resolver](https://github.com/ghmattf/p20-link-resolver): app links on show pages and episode posts

## Install

1. Download `podpublisher.zip` from the [latest release](https://github.com/ghmattf/podpublisher/releases/latest).
2. In WordPress, go to **Plugins > Add New > Upload Plugin**, choose the zip and activate it.
3. Open **PodPublisher** in the dashboard menu to add or adopt a podcast.

## Status

PodPublisher is in early development (version 0.x), so features may change between releases.

## Development

See [AGENTS.md](AGENTS.md). Run the checks with `tests/run-all.sh`. To release, bump the version in `plugin/podpublisher.php` and `plugin/readme.txt` in a pull request; merging to `main` creates the GitHub release and attaches the plugin zip.

## License

GPL-2.0-or-later
