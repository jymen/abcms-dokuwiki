<?php

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;

/**
 * abcms plugin, actions:
 *  - DOKUWIKI_STARTED: hands script.js the AbcMusicStudio address and, for a reader who may edit the page, what it
 *    needs to save an edited tune (page date, security token). Computed per request, never in the page cache.
 *  - AJAX_CALL_UNKNOWN "plugin_abcms_save": writes an edited tune back into its <abcms> block.
 *
 * The save refuses unless every one of these holds: a signed-in user with edit rights on the page, a valid security
 * token, the page unchanged since it was shown (same modification date), not locked by someone else, and the block
 * found again with exactly the text the reader started from. Anything else answers an error and writes nothing.
 *
 * @license GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
class action_plugin_abcms extends ActionPlugin
{
    /** The embed's own limit on one payload (docs: phase 1, 64 KB of ABC). */
    private const MAX_ABC_BYTES = 65536;

    /** @inheritdoc */
    public function register(EventHandler $controller)
    {
        $controller->register_hook('DOKUWIKI_STARTED', 'AFTER', $this, 'addJsInfo');
        $controller->register_hook('AJAX_CALL_UNKNOWN', 'BEFORE', $this, 'handleAjax');
    }

    /**
     * @param Event $event DOKUWIKI_STARTED
     */
    public function addJsInfo(Event $event)
    {
        global $JSINFO, $INFO, $ACT, $REV, $INPUT;

        $canEdit = $this->getConf('allow_edit')
            && $INPUT->server->str('REMOTE_USER') !== ''
            && act_clean($ACT) === 'show'
            && !$REV
            && !empty($INFO['exists'])
            && ($INFO['perm'] ?? AUTH_NONE) >= AUTH_EDIT;

        $info = ['origin' => rtrim((string)$this->getConf('origin'), '/'), 'canEdit' => $canEdit];
        if ($canEdit) {
            $info['lastmod'] = (int)$INFO['lastmod'];
            $info['sectok'] = getSecurityToken();
        }
        $JSINFO['plugin_abcms'] = $info;
    }

    /**
     * @param Event $event AJAX_CALL_UNKNOWN, data is the call name
     */
    public function handleAjax(Event $event)
    {
        if ($event->data !== 'plugin_abcms_save') {
            return;
        }
        $event->preventDefault();
        $event->stopPropagation();

        [$status, $body] = $this->save();
        http_status($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body);
    }

    /**
     * @return array{0:int, 1:array} HTTP status and JSON body
     */
    private function save(): array
    {
        global $INPUT;

        if ($INPUT->server->str('REQUEST_METHOD') !== 'POST') {
            return [405, ['error' => 'method']];
        }
        if (!$this->getConf('allow_edit') || $INPUT->server->str('REMOTE_USER') === '') {
            return [403, ['error' => 'forbidden']];
        }
        if (!checkSecurityToken()) {
            return [403, ['error' => 'token']];
        }

        $id = cleanID($INPUT->post->str('id'));
        if ($id === '' || auth_quickaclcheck($id) < AUTH_EDIT || !page_exists($id)) {
            return [403, ['error' => 'forbidden']];
        }

        $abc = syntax_plugin_abcms::normalise($INPUT->post->str('abc'));
        $original = syntax_plugin_abcms::normalise($INPUT->post->str('original'));
        if ($abc === '' || strlen($abc) > self::MAX_ABC_BYTES || strpos($abc, '</abcms>') !== false) {
            return [400, ['error' => 'abc']];
        }

        if (checklock($id)) {
            return [409, ['error' => 'locked']];
        }
        if ($INPUT->post->int('lastmod') !== (int)@filemtime(wikiFN($id))) {
            return [409, ['error' => 'changed']];
        }

        $raw = rawWiki($id);
        $block = $this->findBlock($raw, $original, $INPUT->post->int('pos'));
        if ($block === null) {
            return [409, ['error' => 'changed']];
        }
        if ($abc === $original) {
            return [200, ['ok' => true, 'changed' => false]];
        }

        [$start, $length] = $block;
        $text = substr($raw, 0, $start) . "\n" . $abc . "\n" . substr($raw, $start + $length);
        if (checkwordblock($text)) {
            return [403, ['error' => 'blocked']];
        }

        lock($id);
        saveWikiText($id, $text, $this->getLang('summary'));
        unlock($id);

        return [200, ['ok' => true, 'changed' => true]];
    }

    /**
     * Finds the inner text of the <abcms> block holding $original, nearest to the byte offset the parser reported.
     *
     * @return array{0:int, 1:int}|null start and length of the inner text in $raw
     */
    private function findBlock(string $raw, string $original, int $pos): ?array
    {
        if (!preg_match_all('#' . syntax_plugin_abcms::BLOCK_PATTERN . '#s', $raw, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $best = null;
        $bestDistance = PHP_INT_MAX;
        foreach ($matches[0] as [$whole, $offset]) {
            $open = strpos($whole, '>') + 1;
            $inner = substr($whole, $open, -strlen('</abcms>'));
            if (syntax_plugin_abcms::normalise($inner) !== $original) {
                continue;
            }
            $distance = abs($offset - $pos);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = [$offset + $open, strlen($inner)];
            }
        }
        return $best;
    }
}
