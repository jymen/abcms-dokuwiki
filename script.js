/**
 * abcms plugin, browser side: mounts the AbcMusicStudio embed over every <abcms> block and, for a reader who may edit
 * the page, saves the tune that comes back from "Edit in AbcMusicStudio" into its block.
 *
 * The ABC stays in the page as text (pre.abcms-source): it is the input, and what a reader sees without JavaScript or
 * when the AbcMusicStudio site cannot be reached.
 */
(function () {
    'use strict';

    function text(key) {
        var lang = window.LANG && LANG.plugins && LANG.plugins.abcms;
        return (lang && lang[key]) || key;
    }

    /**
     * One message under the block, in DokuWiki's own message boxes (div.info / success / notify / error, styled by
     * the core for every template). A refusal comes with a reload button and never reloads by itself.
     */
    function setStatus(block, kind, message, withReload, keptAbc) {
        var status = block.querySelector('.abcms-status');
        if (!status) {
            status = document.createElement('div');
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            block.appendChild(status);
        }
        status.className = 'abcms-status ' + kind;
        status.textContent = message;
        if (withReload) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'button abcms-reload';
            button.textContent = text('reload');
            button.addEventListener('click', function () {
                window.location.reload();
            });
            status.appendChild(document.createTextNode(' '));
            status.appendChild(button);
        }
        if (keptAbc) {
            // The editor window has closed: the refused text lives here, ready to copy.
            var kept = document.createElement('textarea');
            kept.className = 'abcms-kept';
            kept.readOnly = true;
            kept.rows = Math.min(12, keptAbc.split('\n').length + 1);
            kept.value = keptAbc;
            kept.setAttribute('aria-label', text('kept'));
            status.appendChild(kept);
        }
        status.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function save(block, info, original, abc) {
        setStatus(block, 'info', text('saving'), false);
        jQuery.post(DOKU_BASE + 'lib/exe/ajax.php', {
            call: 'plugin_abcms_save',
            id: JSINFO.id,
            pos: block.getAttribute('data-abcms-pos'),
            original: original,
            abc: abc,
            lastmod: info.lastmod,
            sectok: info.sectok
        }).done(function (body) {
            setStatus(block, 'success', text(body && body.changed === false ? 'unchanged' : 'saved'), false);
            // The page as the server now has it: proves the save and refreshes every block's position and date.
            window.setTimeout(function () {
                window.location.reload();
            }, 1500);
        }).fail(function (xhr) {
            var error = xhr.responseJSON && xhr.responseJSON.error;
            var known = error === 'changed' || error === 'locked';
            setStatus(block, known ? 'notify' : 'error', text(known ? error : 'failed'), true, abc);
        });
    }

    function mount(block, info) {
        var source = block.querySelector('pre.abcms-source');
        if (!source) {
            return;
        }
        var original = source.textContent;
        var options = {
            abc: original,
            origin: info.origin,
            tune: Math.max(0, parseInt(block.getAttribute('data-abcms-tune'), 10) - 1 || 0)
        };
        if (info.canEdit && block.getAttribute('data-abcms-edit') === '1') {
            options.edit = { ref: JSINFO.id };
            options.onEdited = function (abc) {
                save(block, info, original, abc);
            };
        }
        window.AbcmsEmbed.mount(block, options);
        source.hidden = true;
    }

    function start() {
        var blocks = document.querySelectorAll('div.abcms-embed');
        var info = window.JSINFO && JSINFO.plugin_abcms;
        if (!blocks.length || !info || !info.origin) {
            return;
        }

        var script = document.createElement('script');
        script.src = info.origin + '/embed/abcms-embed.js';
        script.async = true;
        script.onload = function () {
            if (!window.AbcmsEmbed) {
                return;
            }
            for (var i = 0; i < blocks.length; i++) {
                mount(blocks[i], info);
            }
        };
        script.onerror = function () {
            for (var i = 0; i < blocks.length; i++) {
                setStatus(blocks[i], 'info', text('unavailable'), false);
            }
        };
        document.head.appendChild(script);
    }

    jQuery(start);
})();
