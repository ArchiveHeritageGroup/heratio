# Example market or language pack (empty skeleton)

This folder shows the shape of a market or language pack. It holds no terms on
purpose.

A pack for a market or language - for example South Africa (including
apartheid-era racial classifications and Afrikaans terms), Zimbabwe, or any
other - must be written and reviewed with the source communities and subject
experts it concerns. It is never written by the software vendor alone, and
Heratio does not ship one it has invented.

## How a pack is built

A pack is one JSON file in the MicroPasts guideline format, so it can be shared
with other tools, with a few extra keys that Heratio reads and other tools
ignore:

- `code` - a short identifier, for example `za-en` or `zw-sn`
- `name`, `version`, `description`
- `market` - the market the pack serves (for example `za`), and `language`
- `authors` - the people and communities who wrote and reviewed it
- `license`, `source`, `attribution`
- `categories` - category codes and labels; new codes are added to the
  Dropdown Manager when the pack is imported
- `rules` - the terms (`id`, `term`, `pattern`, `isRegex`, `caseSensitive`,
  `category`, `severity` of `high`, `medium` or `low`, `explanation`,
  `alternatives`, `citation`, `exemptInQuotes`, `exemptContexts`)

## How a pack is installed

- Import the file under Admin > Reparative description > Guideline packs, or
- run `php artisan ahg:reparative-packs --import=/path/to/pack.json`, or
- ship it in its own Composer package and register the file path from that
  package's service provider:

```php
\AhgReparative\Services\PackRegistry::register('/path/to/pack.json');
```

then run `php artisan ahg:reparative-packs --sync`. A pack whose code and
version are already installed is left alone; a new version is installed beside
the old one, so earlier decisions keep pointing at the version they used.
