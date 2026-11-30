# Eigene Snippets: Icons, Links, Telefonnummern

Hilfen für Textfelder und Snippets aus `config/templates/snippets/`.

## Icons

Icons kommen aus dem Tailwind-Theme-Bundle, nicht aus FontAwesome. Der
Feldtyp `iw_theme_icon_picker` bietet im Admin:

- die Heroicons des Bundles, in den Varianten outline und solid
- oder ein eigenes Bild aus der Medienbibliothek, für alles, was Heroicons
  nicht haben (z. B. ein Logo oder ein Marken-Icon wie WhatsApp)
- eine Größe (Standard, automatisch, 16–72 px)

**Im Snippet-XML** eine Eigenschaft mit frei wählbarem Namen anlegen:

```xml
<property name="topbar_phone_icon" type="iw_theme_icon_picker" colspan="12">
    <meta>
        <title lang="de">Icon vor der Telefonnummer</title>
        <title lang="en">Icon before the phone number</title>
    </meta>
</property>
```

**Im Template** mit dem Partial des Bundles ausgeben. Ist kein Icon gewählt,
kommt nichts heraus:

```twig
{{ include('@ItechWorldSuluTailwindTheme/blocks/common/_icon.html.twig', {
    icon: snippet.content.topbar_phone_icon|default(null),
    class: 'size-4',
}, with_context: false) }}
```

- Heroicons übernehmen die Textfarbe (`currentColor`).
- Neue Tailwind-Klassen im Template brauchen einen neuen Asset-Build
  (`npm run build`, danach den Admin-Build, siehe `docs/installation.md`).
- Weitere Möglichkeiten (Button mit Icon, Position, Abstand) stehen in
  `vendor/itech-world/sulu-tailwind-theme-bundle/doc/button-field.md`.

Beispiel im Projekt: Snippet `wsc_topbar` mit `templates/base.html.twig`.

## Links in Textfeldern

Ein einfaches Textfeld (`text_line`) gibt HTML nur als Text aus. Für Links
gibt es den Twig-Filter `copyright_links` (`src/Twig/LinkFormatExtension.php`):

```
© {year} Firmenname | Powered by [Sulu DXP](https://sulu.io) & [Web-SEO-Consulting](https://web-seo-consulting.eu)
```

- Schreibweise `[Text](https://…)`, nur `http://` und `https://`, ohne
  Leerzeichen oder Klammern in der URL.
- Der übrige Text wird escaped. HTML wie `<a>` oder `<script>` erscheint als
  Text, `javascript:`-Links werden nicht umgewandelt.
- Genutzt im Copyright-Text der Theme-Einstellungen (Footer).

## Telefonnummern

Telefonnummern dürfen im Admin lesbar geschrieben werden. Der Filter
`tel_href` erzeugt daraus den Wert für den Anruf-Link:

| Eingabe | `tel:`-Link |
|---|---|
| `+49 (0) 171 / 00 00 000` | `+491710000000` |
| `0049 171 0000000` | `+491710000000` |
| `0171 / 00 00 000` | `01710000000` |

```twig
<a href="tel:{{ company.phone|tel_href }}">{{ company.phone }}</a>
```

Genutzt in der oberen Leiste (`wsc_topbar`) und in der Kontaktspalte des
Footers (`wsc_company`).

## Farben der oberen Leiste

Die obere Leiste (`wsc_topbar`) übernimmt die Footer-Farben der
Theme-Einstellungen: Hintergrund (auch ein Verlauf), Text, Links und Links
beim Überfahren. Der Button tauscht Hintergrund- und Textfarbe. Solange keine
Footer-Farben gesetzt sind, nutzt die Leiste die umgekehrten Seitenfarben
(dunkler Hintergrund, helle Schrift).

Das Theme-CSS wird beim Speichern der Theme-Einstellungen neu erzeugt. Wer die
Werte direkt in der Datenbank ändert, muss `bin/adminconsole
iw-sulu:theme:compile` ausführen.
