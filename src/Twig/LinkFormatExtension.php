<?php

declare(strict_types=1);

/*
 * This file is part of SuluProjekt_Vorlage.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Twig-Filter für Links in einfachen Textfeldern aus dem Admin.
 */
final class LinkFormatExtension extends AbstractExtension
{
    /**
     * Link in Markdown-Schreibweise: [Text](https://…). Nur http(s), keine Klammern
     * oder Leerzeichen in der URL.
     */
    private const MARKDOWN_LINK_PATTERN = '~\[([^\[\]]+)\]\((https?://[^\s()<>]+)\)~i';

    /**
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('copyright_links', $this->copyrightLinks(...), ['is_safe' => ['html']]),
            new TwigFilter('tel_href', $this->telHref(...)),
        ];
    }

    /**
     * Escaped den Text vollständig und wandelt danach nur Links der Form
     * [Text](https://…) in <a>-Elemente um. HTML aus dem Admin wird nie
     * ungefiltert ausgegeben.
     */
    public function copyrightLinks(?string $text): string
    {
        $escaped = \htmlspecialchars($text ?? '', \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8');

        // Runs on the escaped text, so neither label nor URL can contain markup or break out of the attribute
        $linked = \preg_replace_callback(
            self::MARKDOWN_LINK_PATTERN,
            static fn (array $match): string => \sprintf('<a href="%s">%s</a>', $match[2], $match[1]),
            $escaped,
        );

        // preg_* returns null on a regex error: fall back to the plain escaped text
        return $linked ?? $escaped;
    }

    /**
     * Macht aus einer lesbar geschriebenen Telefonnummer den Wert für tel:-Links.
     * Beispiel: "+49 (0) 171 / 00 00 000" ergibt "+491710000000", "0049 171 …"
     * ebenfalls "+49171…". Eine nationale Nummer ("0171 …") bleibt national.
     */
    public function telHref(?string $phone): string
    {
        $phone = \trim($phone ?? '');

        // International prefix 00 means the same as +
        if (\str_starts_with($phone, '00')) {
            $phone = '+' . \substr($phone, 2);
        }

        // The trunk prefix "(0)" is only dialled nationally and must not be part of the international number
        $phone = \preg_replace('~\(\s*0\s*\)~', '', $phone) ?? $phone;

        $digits = \preg_replace('~\D~', '', $phone) ?? '';

        return (\str_starts_with($phone, '+') ? '+' : '') . $digits;
    }
}
