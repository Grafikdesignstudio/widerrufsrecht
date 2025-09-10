# Language Files

This directory contains translation files for the Widerrufsrecht Button plugin.

## Generating POT File

To generate a .pot file for translation, use WP-CLI:

```bash
wp i18n make-pot . languages/widerrufsrecht-button.pot --domain=widerrufsrecht-button
```

## Creating Translations

After generating the POT file, create language-specific files:

- German: `widerrufsrecht-button-de_DE.po` and `widerrufsrecht-button-de_DE.mo`
- English: `widerrufsrecht-button-en_US.po` and `widerrufsrecht-button-en_US.mo`

## Textdomain

The plugin uses the textdomain `widerrufsrecht-button` throughout all translatable strings.

## Default Strings

The plugin automatically detects the site locale and provides appropriate defaults:

### German (de_DE)
- Button Label: "Vertrag widerrufen"
- Confirmation Headline: "Widerruf erfolgreich eingereicht"
- Confirmation Body: "Ihr Widerruf wurde erfolgreich entgegengenommen. Sie erhalten in Kürze eine Bestätigung per E-Mail."

### English (en_US)
- Button Label: "Withdraw from contract"
- Confirmation Headline: "Withdrawal successfully submitted"
- Confirmation Body: "Your withdrawal request has been received successfully. You will receive a confirmation email shortly."