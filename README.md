# abcms: AbcMusicStudio scores in DokuWiki

> **Archived (2026-11-28).** The AbcMusicStudio wiki moved away from DokuWiki; this plugin is no
> longer maintained. It still works against any AbcMusicStudio site that serves `/embed`. For
> help: contact@abcmusicstudio.org.

Write a tune in ABC notation inside `<abcms>` and your readers get a drawn score they can play,
slow down, transpose and loop. Everything happens in the reader's browser, through the
[AbcMusicStudio](https://www.abcmusicstudio.org/) embed: your server only stores and sends the
ABC text, as it would any other paragraph.

```
<abcms>
X:1
T:The Humours of Glendart
R:jig
M:6/8
L:1/8
K:Dmaj
|:BAF AFE|FED EFA|BAF AFE|FEE E2A|
BAF AFE|FED FAB|dcB AFE|FDD D2A:|
</abcms>
```

Options on the opening tag:

| Option | Effect |
|---|---|
| `tune=2` | In a book of several tunes (`X:1`, `X:2`, …), the tune shown first, counted from 1. |
| `noedit` | Never offer "Edit in AbcMusicStudio" for this block. |

## Editing a tune

A signed-in user who may edit the page sees **Edit in AbcMusicStudio** under the score. It opens
the AbcMusicStudio editor in a new window (an AbcMusicStudio account is needed there), and
**Send back** writes the edited tune into its `<abcms>` block as a normal page revision, with the
summary "Tune edited in AbcMusicStudio".

The save is refused, and nothing is written, unless the user has edit rights on the page, the
security token matches, the page has not changed since it was shown, nobody else holds its edit
lock, and the block still holds the text the user started from. A refusal says why in a
message box under the score, with the edited tune kept there for copying and a reload button; the
page never reloads by itself after a refusal. A successful save says so, then reloads the page. Readers without edit rights never
see the Edit button. Set `allow_edit` off to remove the feature entirely.

## Configuration

Admin → Configuration Settings → abcms:

| Setting | Default | Meaning |
|---|---|---|
| `origin` | `https://beta.abcmusicstudio.org` | The AbcMusicStudio site that draws and plays the scores. Leave the default: when the next app version reaches www, a plugin update moves it there. |
| `allow_edit` | on | Offer the edit round trip to readers who may edit the page. |

## What your server does, and what it does not

- It writes the ABC into the page as escaped text, and nothing else: no image, no score drawn on
  the server, no request to another site. The page cache works as usual.
- The page abstract (the description link previews show) gets no text from a score block.
- Each reader's browser loads `{origin}/embed/abcms-embed.js` and frames `{origin}/embed`. If your
  site sends a Content-Security-Policy, allow that origin in `script-src` and `frame-src`.
- Without JavaScript, or when the AbcMusicStudio site cannot be reached, the reader sees the ABC
  text.

## Install

Admin → Extension Manager → Manual install → Install from URL:
`https://github.com/jymen/abcms-dokuwiki/archive/refs/heads/main.zip`. Or unpack the zip into
`lib/plugins/abcms/`. On a hardened server, keep the plugin's files owned by root and
read-only for the PHP user.

## Help

Bugs and requests: this repository's issues. Partnerships, other wiki engines, anything else:
contact@abcmusicstudio.org. The full integrators' guide, also for plain web pages:
<https://wiki.abcmusicstudio.org/en/integrate>.

## Licence

GPL 2, like DokuWiki.
