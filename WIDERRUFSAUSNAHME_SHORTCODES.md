# Widerrufsausnahme-Shortcodes Dokumentation

## Überblick
Das Plugin bietet für jede Widerrufsausnahme einen eigenen Shortcode, damit Shop-Betreiber die Hinweise flexibel an beliebiger Stelle einbinden können.

## Verfügbare Shortcodes

### 1. Maßanfertigungen
```
[widerruf_massanfertigungen]
```
**Rechtsgrundlage:** Art. 16 lit. c RL 2011/83/EU

### 2. Verderbliche Waren
```
[widerruf_verderbliche_waren]
```
**Rechtsgrundlage:** Art. 16 lit. d RL 2011/83/EU

### 3. Hygieneartikel
```
[widerruf_hygieneartikel]
```
**Rechtsgrundlage:** Art. 16 lit. e RL 2011/83/EU

### 4. Versiegelte Medien
```
[widerruf_versiegelte_medien]
```
**Rechtsgrundlage:** Art. 16 lit. i RL 2011/83/EU

### 5. Digitale Inhalte
```
[widerruf_digitale_inhalte]
```
**Rechtsgrundlage:** Art. 16 lit. m RL 2011/83/EU

### 6. Dienstleistungen
```
[widerruf_dienstleistungen]
```
**Rechtsgrundlage:** Art. 16 lit. a RL 2011/83/EU

### 7. Presseprodukte
```
[widerruf_presseprodukte]
```
**Rechtsgrundlage:** Art. 16 lit. j RL 2011/83/EU

### 8. Termingebundene Leistungen
```
[widerruf_termingebunden]
```
**Rechtsgrundlage:** Art. 16 lit. l RL 2011/83/EU

### 9. Vermischte Waren
```
[widerruf_vermischte_waren]
```
**Rechtsgrundlage:** Art. 16 lit. f RL 2011/83/EU

### 10. Versteigerungen
```
[widerruf_versteigerungen]
```
**Rechtsgrundlage:** Art. 16 lit. k RL 2011/83/EU

### 11. Notdienste
```
[widerruf_notdienste]
```
**Rechtsgrundlage:** Art. 16 lit. h RL 2011/83/EU

## Universal-Shortcode
```
[widerruf_ausnahme typ="TYPE"]
```

Beispiel:
```
[widerruf_ausnahme typ="digital_content"]
[widerruf_ausnahme typ="widerruf_digitale_inhalte"]
```

## Optionale Parameter

Alle Shortcodes unterstützen folgende Parameter:

- `show_description="no"` - Blendet die Beschreibung aus
- `show_legal="no"` - Blendet die Rechtsgrundlage aus
- `custom_text="..."` - Eigener Beschreibungstext
- `class="..."` - Zusätzliche CSS-Klasse

### Beispiele:

```
[widerruf_digitale_inhalte show_description="no"]
```
Zeigt nur Titel und Rechtsgrundlage ohne Beschreibung

```
[widerruf_massanfertigungen custom_text="Diese maßgefertigten Produkte können nicht zurückgegeben werden."]
```
Verwendet einen eigenen Beschreibungstext

```
[widerruf_dienstleistungen class="my-custom-style"]
```
Fügt eine eigene CSS-Klasse hinzu

## Shortcode für Dokumentation
```
[widerruf_shortcodes_liste]
```
Zeigt eine vollständige Liste aller verfügbaren Shortcodes mit Beschreibungen

## Verwendung im Code

### PHP Template
```php
<?php echo do_shortcode('[widerruf_digitale_inhalte]'); ?>
```

### Gutenberg Block
Im Block-Editor können die Shortcodes direkt in einen Shortcode-Block eingefügt werden.

### Widget
Die Shortcodes können in Text-Widgets verwendet werden.

## Logik-Übersicht

1. **Produktgruppe zuweisen** → Bestimmt den Typ der Widerrufsausnahme
2. **Checkbox "Vom Widerrufsrecht ausschließen"** → Steuert die Anzeige im Frontend
   - ☑️ Aktiviert: Hinweis wird angezeigt
   - ☐ Deaktiviert: Kein Hinweis
3. **Shortcodes** → Ermöglichen manuelle Platzierung der Hinweise

## Styling

Die Hinweise verwenden einheitliches Styling:
- Roter Rahmen
- ⚠️ Warnsymbol
- Kompaktes Layout
- Responsive für Mobile