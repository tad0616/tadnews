<?php

namespace XoopsModules\Tadnews;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 文章內文與頁籤內容存檔前的處理
 *
 * clean()：移除會執行的程式碼（script、事件屬性、javascript: 網址等），給不是模組管理員的作者使用。
 *   使用 HTMLPurifier（XOOPS 2.7.x 內建，2.5.x 用 Protector 附的版本），嵌入的影片、地圖與編輯器做出來的版面都保留；
 *   找不到 HTMLPurifier 時改用 Xmf\FilterInput，只保留基本排版標籤，iframe 與 style 會移除。
 *   最後再處理燈箱圖說、語法上色等前端程式會重新解讀的寫法，這些文字本身無害，但到了頁面上可能變成標籤或事件。
 * neutralize()：所有人存檔都要做，而且必須是最後一步；由幾段內容組成的文章，組好之後要再做一次。
 *   文章顯示時核心還會轉換 BBCode 與網址，摘要也會先移除標籤、把前後的文字接在一起，文字因此可能變成新的屬性。
 */
class ContentFilter
{
    //編輯器「嵌入」工具自己帶的程式，網址必須完全相同
    private const EMBED_SCRIPTS = ['//if-cdn.com/embed.js', 'https://if-cdn.com/embed.js', '//cdn.iframe.ly/embed.js', 'https://cdn.iframe.ly/embed.js'];

    private const BLOCK_TAGS = ['section', 'article', 'header', 'footer', 'nav', 'aside', 'main', 'figure', 'figcaption'];

    //舊文章常在這些標籤裡放段落或表格，要允許才不會把版面拆開
    private const INLINE_TAGS = ['span', 'strong', 'em', 'b', 'i', 'u', 's', 'strike', 'del', 'ins', 'small', 'big', 'font'];

    private const LINK_TARGETS = ['_blank', '_self', '_parent', '_top'];

    //無障礙屬性
    private const TEXT_ATTRS = [
        'role', 'tabindex', 'aria-label', 'aria-hidden', 'aria-labelledby', 'aria-describedby', 'aria-controls', 'aria-expanded',
        'aria-selected', 'aria-current',
    ];

    //編輯器嵌入、摺疊與頁籤元件使用的屬性，以及可以接受的內容
    private const COMPONENT_ATTRS = [
        '/^[#.][\p{L}\p{N}_-]+$/u'      => ['data-bs-target', 'data-bs-parent', 'data-target', 'data-parent'],
        '~^(?:https?:)?//[^\s"\'<>]+$~i' => ['data-oembed-url', 'data-iframely-url'],
        //不收 table：表格元件會把表頭的文字原樣放回標籤裡
        '/^(?:collapse|tab|pill|list|dropdown|modal|offcanvas|tooltip|popover|button)$/' => ['data-bs-toggle', 'data-toggle'],
    ];

    //內容是網址或樣式的屬性，過濾時已經檢查過
    private const URL_ATTRS = ['href', 'src', 'poster', 'cite', 'longdesc', 'url', 'style', 'data-oembed-url', 'data-iframely-url'];

    //HTMLPurifier 不認得的排版樣式
    private const LAYOUT_CSS = [
        'flex', 'flex-direction', 'flex-wrap', 'flex-flow', 'flex-grow', 'flex-shrink', 'flex-basis', 'order',
        'justify-content', 'justify-items', 'justify-self', 'align-items', 'align-content', 'align-self', 'place-items', 'place-content',
        'gap', 'row-gap', 'column-gap', 'grid-template-columns', 'grid-template-rows', 'grid-template-areas', 'grid-column', 'grid-row',
        'box-shadow', 'text-shadow', 'box-sizing', 'transform', 'transform-origin', 'object-fit', 'object-position', 'aspect-ratio',
        'word-break', 'overflow-wrap', 'word-wrap', 'text-overflow', 'overflow-x', 'overflow-y', 'cursor',
        'background-size', 'background-clip', 'column-count', 'columns', 'writing-mode',
    ];

    private const DISPLAY_VALUES = [
        'inline', 'block', 'inline-block', 'flex', 'inline-flex', 'grid', 'inline-grid', 'list-item', 'table', 'inline-table',
        'table-row-group', 'table-header-group', 'table-footer-group', 'table-row', 'table-column-group', 'table-column',
        'table-cell', 'table-caption', 'none',
    ];

    //沒有 HTMLPurifier 時保留的標籤與屬性
    private const BASIC_TAGS = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'span', 'div', 'a', 'img', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    private const BASIC_ATTRS = ['href', 'src', 'alt', 'title', 'class', 'id', 'target', 'rel', 'width', 'height', 'colspan', 'rowspan', 'scope'];

    /**
     * 移除會執行的程式碼
     */
    public static function clean(string $html): string
    {
        $html = mb_scrub($html, 'UTF-8');

        //舊版 HTMLPurifier 在新版 PHP 會產生大量棄用訊息，只在過濾期間略過
        set_error_handler(static fn() => true, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $purifier = self::purifier();

            return self::defuse(null === $purifier ? self::clean_basic($html) : $purifier->purify(self::tidy_table(self::empty_scripts($html))));
        } finally {
            restore_error_handler();
        }
    }

    /**
     * clean() 前後相比，是否移除了程式碼（用來決定要不要告訴作者）
     */
    public static function code_removed(string $before, string $after): bool
    {
        $code = '~<(?:script|style|link|meta|base|form|input|button|select|textarea|object|embed|applet|svg|math)\b'
            . '|<[a-z][^>]*?\s(?:on[a-z]+|srcdoc)\s*=|(?:java|vb)script\s*:~i';

        return preg_match_all($code, $after) < preg_match_all($code, $before);
    }

    /**
     * 避免顯示時的 BBCode 與網址轉換，把文字變成新的標籤或屬性；只改成實體，瀏覽器顯示的內容不變
     */
    public static function neutralize(string $html): string
    {
        //先處理標籤，移除標籤之後的文字才會與顯示時相同
        $html = self::replace_parts(str_replace("\0", '', $html), static fn(array $m): string => match (true) {
            isset($m['tag'])  => self::escape_tag($m['tag']),
            isset($m['open']) => self::escape_tag($m['open']) . $m['code'], //程式與樣式的內容不動
            '<' === $m[0]     => '&lt;',
            default           => $m[0], //文字與註解
        });

        $text = self::joined_text($html);
        $map  = [];
        if (self::has_quote_in_url($text)) {
            $map = ['"' => '&quot;', "'" => '&#039;'];
        }
        if (preg_match('~\[/[a-z]~i', $text)) {
            $map['['] = '&#91;'; //有成對的 BBCode 時照原樣顯示，不讓核心轉換
        }
        if ([] === $map) {
            return $html;
        }

        return self::replace_parts($html, static fn(array $m): string => isset($m['text']) ? strtr($m['text'], $map) : $m[0]);
    }

    //顯示時會移除標籤與分頁記號，被隔開的文字會接在一起，要先接好才能檢查；傳回移除分頁記號前、後的文字
    private static function joined_text(string $html): string
    {
        $text = $joined = strip_tags($html);
        do {
            $joined = str_replace('--summary--', '', $joined, $count);
        } while ($count > 0);

        return $joined === $text ? $text : "{$text}\n{$joined}";
    }

    //網址會自動變成連結，中間的引號會提前結束連結的屬性；網址的範圍與 TadTools 的 Utility::linkify() 相同
    private static function has_quote_in_url(string $text): bool
    {
        if (false === preg_match_all('~(?:://|www\.)([^\s<（）【】「」『』、。，！？；：…\p{Han}]+)~iu', $text, $urls)) {
            return true;
        }
        foreach ($urls[1] as $url) {
            //網址結尾的引號後面沒有其他文字，不影響連結；改成實體反而會被當成網址的一部分
            if (false !== strpbrk(rtrim($url, '.,;:!?\'"`)]'), '"\'')) {
                return true;
            }
        }

        return false;
    }

    //把 HTML 分成註解、script 等標籤與裡面的程式、其他標籤、文字，逐段處理
    private static function replace_parts(string $html, callable $callback): string
    {
        //標籤名稱之後的部分；少了結尾的引號或「>」時一路比對到最後，和瀏覽器的解讀相同，也不會重複比對拖慢速度
        $rest    = '(?:[^>=]++|=\s*+"[^"]*+"?+|=\s*+\'[^\']*+\'?+|=)*+>?+';
        $pattern = '~<!--(?:[^-]++|-(?!->))*+(?:-->)?+'
            . "|(?<open><(?<name>script|style|textarea)(?=[\\s/>]){$rest})(?<code>(?:[^<]++|<(?!/\\k<name>[\\s/>]))*+)(?<closed>(?=<))?+"
            . "|(?<tag><[a-z/!?]{$rest})"
            . '|(?<text>[^<]++)|<~i';

        return preg_replace_callback($pattern, $callback, $html, -1, $count, PREG_UNMATCHED_AS_NULL) ?? $html;
    }

    //HTMLPurifier 只移除不允許的 script 標籤，裡面的程式會變成文章裡的文字，先清空；沒有結尾標籤的不動，避免後面的內文跟著消失
    private static function empty_scripts(string $html): string
    {
        return self::replace_parts($html, static fn(array $m): string => isset($m['closed']) && 0 === strcasecmp($m['name'], 'script') ? $m['open'] : $m[0]);
    }

    //頁面上的燈箱、表格與語法上色程式，會把屬性或文字再當成 HTML 使用；先拆開能變成標籤、屬性或程式的寫法
    private static function defuse(string $html): string
    {
        //語法上色會把程式碼區塊裡的網址變成連結，並把 %3C 還原成「<」；有這類寫法時拿掉語言的 class，程式碼照原樣顯示
        $text     = html_entity_decode(self::joined_text($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $no_color = 1 === preg_match('/%3c|\]\(javascript:/i', preg_replace('/[\x00-\x20]+/', '', $text));

        return self::replace_parts($html, static fn(array $m): string => isset($m['tag']) ? self::defuse_tag($m['tag'], $no_color) : $m[0]);
    }

    private static function defuse_tag(string $tag, bool $no_color): string
    {
        return preg_replace_callback('~(?<=\s)([a-z][a-z0-9-]*)="([^"]*+)"~i', static function (array $m) use ($no_color): string {
            [$attr, $name, $value] = $m;
            $name                  = strtolower($name);
            if (in_array($name, self::URL_ATTRS, true)) {
                return $attr;
            }

            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ('class' === $name) {
                //fancybox.ajax 會讓燈箱抓取連結的網頁，當成 HTML 放進頁面
                $drop = '~["\'<>=`]|^fancybox\.ajax$' . ($no_color ? '|^lang(?:uage)?-' : '') . '~i';
                $safe = implode(' ', preg_grep($drop, preg_split('/\s+/', $value), PREG_GREP_INVERT));
            } else {
                //「<」後面接字母、/、! 或 ? 才會成為標籤；有「=」時，引號才可能結束原本的屬性、接上新的屬性
                $safe = preg_replace('~<(?=[a-z/!?])~i', '< ', $value);
                $safe = str_contains($safe, '=') ? strtr($safe, ['"' => '”', "'" => '’', '`' => '‘']) : $safe;
            }

            return $safe === $value ? $attr : "{$name}=\"" . htmlspecialchars($safe, ENT_QUOTES, 'UTF-8') . '"';
        }, $tag) ?? $tag;
    }

    //屬性裡的括號、分頁記號、換行、網址與電子郵件改成實體，就不會被當成標籤、BBCode、切開的位置或連結
    private static function escape_tag(string $tag): string
    {
        $body = strtr(substr($tag, 1, -1), ['<' => '&lt;', '>' => '&gt;', '[' => '&#91;', ']' => '&#93;']);
        $body = preg_replace('/-(?=-summary--)/', '&#45;', $body) ?? $body;

        //標籤跨行時，TadTools 的 linkify() 會連屬性裡的網址一起轉換；沒有使用 linkify() 的核心，會轉換空白與括號後面的網址、空白後面的電子郵件
        $pattern = '~((?<=\s)(?:style|srcset)\s*+)?=\s*+("[^"]*+"|\'[^\']*+\')|[\r\n]++~i';
        $body    = preg_replace_callback($pattern, static function (array $m): string {
            if (!isset($m[2])) {
                return ' '; //屬性之間的換行
            }
            $value = strtr($m[2], ["\r\n" => '&#10;', "\r" => '&#10;', "\n" => '&#10;']);
            $value = preg_replace('~(?<=\s)([^\s@]++)@~', '$1&#64;', $value) ?? $value;
            if ('' === $m[1]) {
                $value = preg_replace(['~(?<=[\s({])(https?|s?ftp|file|custom):(?=//)~i', '~(?<=[\s({])(www)\.~i'], ['$1&#58;', '$1&#46;'], $value) ?? $value;
            }

            return rtrim($m[1]) . "={$value}";
        }, $body) ?? $body;

        return "<{$body}" . substr($tag, -1);
    }

    //儲存格之間夾著的空白段落，會讓 HTMLPurifier 把整個表格拆掉，先移除
    private static function tidy_table(string $html): string
    {
        $empty = '\s*(?:</?p\b[^>]*>(?:\s|&nbsp;|\x{00a0})*)+';

        return preg_replace("~(</?(?:table|tbody|thead|tfoot|tr)\\b[^>]*>|</t[dh]>){$empty}(?=</?(?:tbody|thead|tfoot|tr)\\b|<t[dh]\\b|</table>)~iu", '$1', $html) ?? $html;
    }

    //找不到 HTMLPurifier 時傳回 null
    private static function purifier(): ?\HTMLPurifier
    {
        static $purifier = null;
        if (null !== $purifier) {
            return $purifier;
        }

        foreach (['vendor/ezyang/htmlpurifier', 'modules/protector'] as $dir) {
            $file = XOOPS_TRUST_PATH . "/{$dir}/library/HTMLPurifier.auto.php";
            if (!class_exists('HTMLPurifier') && is_file($file)) {
                require_once $file;
            }
        }
        if (!class_exists('HTMLPurifier')) {
            return null;
        }

        $config = \HTMLPurifier_Config::createDefault();
        foreach ([
            'Cache.DefinitionImpl'         => null,
            'HTML.DefinitionID'            => 'tadnews_content',
            'HTML.DefinitionRev'           => 1,
            'Core.AllowHostnameUnderscore' => true,
            'Attr.EnableID'                => true,
            'Attr.ID.HTML5'                => true,
            'Attr.AllowedFrameTargets'     => self::LINK_TARGETS,
            'HTML.SafeIframe'              => true,
            'URI.SafeIframeRegexp'         => '%^(https?:)?//%',
            'HTML.SafeScripting'           => self::EMBED_SCRIPTS,
            'Output.CommentScriptContents' => false, //預設會把 </script> 後面的文字誤當成程式，變成註解
            'URI.AllowedSchemes'           => ['http' => true, 'https' => true, 'mailto' => true, 'ftp' => true, 'tel' => true, 'data' => true],
            'CSS.AllowTricky'              => true,
            'CSS.Trusted'                  => true,
            'CSS.Proprietary'              => true,
            'CSS.MaxImgLength'             => null,
            'HTML.MaxImgLength'            => null,
        ] as $name => $value) {
            $config->set($name, $value);
        }

        $html = $config->maybeGetRawHTMLDefinition();
        if ($html) {
            self::add_elements($html);
            self::add_attributes($html);
        }
        self::add_css($config->getCSSDefinition());

        return $purifier = new \HTMLPurifier($config);
    }

    private static function add_elements(\HTMLPurifier_HTMLDefinition $html): void
    {
        foreach (self::BLOCK_TAGS as $tag) {
            $html->addElement($tag, 'Block', 'Flow', 'Common');
        }
        foreach (self::INLINE_TAGS as $tag) {
            $html->addElement($tag, 'Inline', 'Flow', 'Common');
        }
        $html->addElement('a', 'Inline', 'Flow', 'Common')->excludes = ['a' => true];
        $html->addElement('details', 'Block', 'Flow', 'Common', ['open' => 'Bool']);
        $html->addElement('summary', 'Block', 'Flow', 'Common');
        $html->addElement('mark', 'Inline', 'Inline', 'Common');
        $html->addElement('wbr', 'Inline', 'Empty', 'Core');
        $html->addElement('oembed', 'Block', 'Inline', 'Common', ['url' => 'URI']);

        $media = [
            'src'      => 'URI',
            'type'     => 'Text',
            'width'    => 'Length',
            'height'   => 'Length',
            'preload'  => 'Enum#auto,metadata,none',
            'controls' => 'Bool',
            'loop'     => 'Bool',
            'muted'    => 'Bool',
        ];
        $html->addElement('audio', 'Block', 'Flow', 'Common', $media);
        $html->addElement('video', 'Block', 'Flow', 'Common', $media + ['poster' => 'URI', 'playsinline' => 'Bool']);
        $html->addElement('source', 'Block', 'Empty', 'Common', ['src' => 'URI', 'type' => 'Text']);
        $html->addElement('track', 'Block', 'Empty', 'Common', ['src' => 'URI', 'kind' => 'Text', 'srclang' => 'Text', 'label' => 'Text', 'default' => 'Bool']);

        $html->addElement('map', 'Block', 'Flow', 'Common', ['name' => 'CDATA']);
        $html->addElement('area', 'Block', 'Empty', 'Common', [
            'alt'    => 'Text',
            'coords' => 'CDATA',
            'shape'  => 'Enum#rect,circle,poly,default',
            'href'   => 'URI',
            'target' => 'Enum#' . implode(',', self::LINK_TARGETS),
        ]);
    }

    private static function add_attributes(\HTMLPurifier_HTMLDefinition $html): void
    {
        $attrs = [
            'a'      => ['download' => 'Text', 'rel' => 'Text'],
            'img'    => ['usemap' => 'CDATA', 'loading' => 'Enum#lazy,eager', 'align' => 'Enum#left,right,top,middle,bottom,absmiddle,baseline'],
            'iframe' => ['allowfullscreen' => 'Bool', 'allow' => 'Text', 'loading' => 'Enum#lazy,eager', 'referrerpolicy' => 'Text'],
            'script' => ['async' => 'Bool', 'charset' => 'Enum#utf-8'],
        ];
        foreach ($attrs as $tag => $list) {
            foreach ($list as $name => $type) {
                $html->addAttribute($tag, $name, $type);
            }
        }

        $html->info_global_attr += array_fill_keys(self::TEXT_ATTRS, new \HTMLPurifier_AttrDef_Text());
        foreach (self::COMPONENT_ATTRS as $pattern => $names) {
            $html->info_global_attr += array_fill_keys($names, new class($pattern) extends \HTMLPurifier_AttrDef {
                public function __construct(private readonly string $pattern)
                {
                }

                public function validate($string, $config, $context)
                {
                    $string = trim($string);

                    return preg_match($this->pattern, $string) ? $string : false;
                }
            });
        }
    }

    private static function add_css(\HTMLPurifier_CSSDefinition $css): void
    {
        //只收數字、單位、顏色與排版用的函式；網址、url()、expression()、跳脫字元等一律不收
        $layout = new class extends \HTMLPurifier_AttrDef {
            private const FUNCTIONS = [
                'rgb', 'rgba', 'hsl', 'hsla', 'calc', 'min', 'max', 'clamp', 'var', 'repeat', 'minmax', 'linear-gradient', 'radial-gradient',
                'rotate', 'scale', 'scalex', 'scaley', 'translate', 'translatex', 'translatey', 'skew', 'cubic-bezier', '',
            ];

            public function validate($string, $config, $context)
            {
                $string = trim($this->parseCDATA($string));
                if ('' === $string || strlen($string) > 300 || preg_match('~[\\\\<>{}:;@"\'&]|/\*~', $string)) {
                    return false;
                }
                preg_match_all('/([a-z0-9_-]*)\s*\(/i', $string, $m);

                return array_diff(array_map('strtolower', $m[1]), self::FUNCTIONS) ? false : $string;
            }
        };
        foreach (self::LAYOUT_CSS as $name) {
            $css->info[$name] = $layout;
        }
        //背景另外允許漸層
        foreach (['background', 'background-image'] as $name) {
            $css->info[$name] = new \HTMLPurifier_AttrDef_CSS_Composite([$css->info[$name], $layout]);
        }
        $css->info['display'] = new \HTMLPurifier_AttrDef_Enum(self::DISPLAY_VALUES);
    }

    //沒有 HTMLPurifier 時的替代做法：只保留基本排版標籤，屬性值解碼檢查後重新跳脫
    private static function clean_basic(string $html): string
    {
        //連同內容一起移除，避免程式碼變成文章裡的文字
        $html = preg_replace('#<(script|style|iframe|object|applet|noscript|template|textarea|select|svg|math)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? '';

        $filter = new class(self::BASIC_TAGS, self::BASIC_ATTRS) extends \Xmf\FilterInput {
            public function __construct(array $tags, array $attrs)
            {
                parent::__construct($tags, $attrs);
            }

            //不解碼，已跳脫的文字才不會變成標籤
            protected function decode($source)
            {
                return $source;
            }

            //原本的做法會截斷含有「=」的網址，並移除屬性裡的空白
            protected function filterAttr($attrSet)
            {
                $attrs = [];
                foreach ($attrSet as $attr) {
                    [$name, $value] = explode('=', trim((string) $attr), 2) + [1 => ''];
                    $name           = strtolower(trim($name));
                    $value          = preg_replace('/^(["\'])(.*)\1$/s', '$2', trim($value));
                    $value          = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (!in_array($name, $this->attrArray, true) || (in_array($name, ['href', 'src'], true) && !$this->is_safe_url($value))) {
                        continue;
                    }
                    $attrs[] = $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                }

                return $attrs;
            }

            //相對路徑，或 http、https、ftp、mailto、tel 與內嵌圖片；瀏覽器會略過空白與控制字元，先移除再判斷
            private function is_safe_url(string $url): bool
            {
                $url = preg_replace('/[\x00-\x20]+/', '', $url);

                return !preg_match('~^[^/?#]*:~', $url) || preg_match('~^(?:(?:https?|ftp|mailto|tel):|data:image/(?:png|jpeg|gif|webp);)~i', $url);
            }
        };

        return $filter->process($html);
    }
}
