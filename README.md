# Lark Ridge Insurance: a WordPress concept demo

Lark Ridge Insurance is a made-up insurer with 61 made-up local agents in real North Dakota towns. Clockwork built this site as a concept: one way an insurer's marketing team could run its website in WordPress. No real company, agent or customer appears in it.

## Try it

Open the demo in your browser, no sign-in or install needed:

https://jsmith-cw.github.io/lark-ridge-playground/

That page's Open the demo button opens https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/jsmith-cw/lark-ridge-playground/main/playground/blueprint.json. If it doesn't load the first time, reload the page.

It runs in WordPress Playground, so the whole site lives in your own browser. Nothing you change reaches anyone else. Playground keeps your copy in this browser under Playgrounds, so you can come back to it, and opening the link again starts a fresh copy. Use a current version of Edge, Chrome, Firefox or Safari.

## What's here

- `wp-content/plugins/agent-directory/`: agent sync from a mock agent system, the agent finder, agent profile blocks and the quote request flow.
- `wp-content/themes/lark-ridge/`: the block theme.
- `playground/`: the blueprint that builds the demo site, and the setup script it runs.
- `index.html`: the short link above, served by GitHub Pages.

Everything runs offline inside WordPress: the agent data and map data are bundled files, and there are no API keys.

This repository is published from Clockwork's working copy, so changes made here directly are overwritten. Code is licensed GPL-2.0-or-later, like WordPress.
