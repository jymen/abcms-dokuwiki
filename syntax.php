<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;

/**
 * abcms plugin, syntax: <abcms>…ABC…</abcms>
 *
 * Optional attributes on the opening tag:
 *   tune=N   which tune of a multi-tune book is shown, counted from 1 (default 1)
 *   noedit   never offer "Edit in AbcMusicStudio" for this block
 *
 * The server writes the ABC text into the page, nothing else: the reader's browser draws and plays it
 * (script.js mounts the AbcMusicStudio embed over the text). Without JavaScript the ABC stays readable.
 *
 * @license GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 */
class syntax_plugin_abcms extends SyntaxPlugin
{
    /** The same pattern as action.php's save, which must find the block again in the raw text. */
    public const BLOCK_PATTERN = '<abcms\b[^>\r\n]*>.*?</abcms>';

    /** @inheritdoc */
    public function getType()
    {
        return 'protected';
    }

    /** @inheritdoc */
    public function getPType()
    {
        return 'block';
    }

    /** @inheritdoc */
    public function getSort()
    {
        return 155;
    }

    /** @inheritdoc */
    public function connectTo($mode)
    {
        $this->Lexer->addSpecialPattern(self::BLOCK_PATTERN, $mode, 'plugin_abcms');
    }

    /** @inheritdoc */
    public function handle($match, $state, $pos, Handler $handler)
    {
        $close = strpos($match, '>');
        $attributes = substr($match, 6, $close - 6);
        $abc = substr($match, $close + 1, -strlen('</abcms>'));

        $tune = 1;
        if (preg_match('/\btune\s*=\s*"?(\d+)"?/i', $attributes, $m)) {
            $tune = max(1, (int)$m[1]);
        }

        return [
            'abc' => self::normalise($abc),
            'tune' => $tune,
            'edit' => !preg_match('/\bnoedit\b/i', $attributes),
            'pos' => $pos,
        ];
    }

    /** @inheritdoc */
    public function render($format, Doku_Renderer $renderer, $data)
    {
        if ($format === 'metadata') {
            // Nothing for the page abstract: the ABC text must never become the description a link preview shows.
            return true;
        }
        if ($format !== 'xhtml') {
            return false;
        }

        $renderer->doc .= '<div class="abcms-embed"'
            . ' data-abcms-tune="' . (int)$data['tune'] . '"'
            . ' data-abcms-pos="' . (int)$data['pos'] . '"'
            . ' data-abcms-edit="' . ($data['edit'] ? '1' : '0') . '">'
            . '<pre class="abcms-source">' . hsc($data['abc']) . '</pre>'
            . '</div>' . DOKU_LF;
        return true;
    }

    /**
     * The form in which a block's ABC is compared and stored: Unix line ends, no surrounding blank lines.
     */
    public static function normalise(string $abc): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $abc));
    }
}
