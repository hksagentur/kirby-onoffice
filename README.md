# Kirby onOffice

API integration for [onOffice](https://onoffice.com/), a digital solution for property marketing.

## Requirements

Kirby CMS (`>=5.0`)  
PHP (`>=8.2`)

## Installation

### Composer

```sh
composer require hksagentur/kirby-onoffice
```

### Download

Download the project archive and copy the files to the plugin directory of your kirby installation. By default this directory is located at `/site/plugins`.

## Usage

The plugin registers two page models with their blueprints. Create a page with the template `onoffice-properties`: it lists the properties from onOffice as virtual children with the template `onoffice-property`. Templates for both are up to the site.

### Credentials

The plugin reads the API credentials from the environment:

```sh
ONOFFICE_API_KEY=…
ONOFFICE_API_SECRET=…
ONOFFICE_API_VERSION=latest
```

The fields in the section `onoffice-options` of the properties page override them. Without credentials the plugin sends no request and the page has no children.

### Fields

The API answers with the fields listed in the option `api.fields`, separately for the list (`properties`) and a single property (`property`). Add the fields your templates show:

```php
return [
    'hksagentur.onoffice' => [
        'api' => [
            'fields' => [
                'property' => ['Id', 'objekttitel', 'kaufpreis', 'wohnflaeche', /* … */],
                'properties' => ['Id', 'objekttitel', /* … */],
            ],
        ],
    ],
];
```

Fields that aren't part of the page's content are available through `$property->data('kaufpreis')`, or as a method call (`$property->kaufpreis()`). onOffice returns an empty number field as zero; the plugin reads such a `0` or `0.00` as empty, so `isEmpty()`, `or()` and `hasData()` work as expected (a real zero is empty as well).

### Property pages

A property page offers these methods in addition to its fields:

| Method | Returns |
| --- | --- |
| `marketingStatus()` | `PropertyMarketingStatus::Available`, `Reserved` or `Sold`, from `reserviert` and `verkauft` (sold wins); `isAvailable()` tells whether to show it |
| `images()`, `coverImage()` | The property's images as virtual files |
| `documents()` | The property's documents, only if the site serves them (see below) |

A page is built from the API's data object with `Property::toPage($propertiesPage)`, its images and documents with `toFile($propertyPage)` on `PropertyImage` and `PropertyFile`. The slug joins title and object number, the UUIDs derive from the onOffice IDs (`page://onoffice-property-{id}`, `file://onoffice-image-{id}`, `file://onoffice-file-{id}`), so they stay valid across requests. Each model creates its children through a protected pair of factory methods, `newPage()`/`newPages()` on `PropertiesPage` and `newFile()`/`newFiles()` on `PropertyPage`; a model of your own can override them, for example to return a subclass of `Pages` or `Files` with methods of its own.

Labels come from the translations `hksagentur.onoffice.propertyMarketingStatus.*` and `hksagentur.onoffice.propertyImageType.*`. The translations `hksagentur.onoffice.values.{field}.{value}` name the values of some select fields (`zustand`, `heizungsart` …) for templates to use. Override or extend them in the site's language files.

### Listing text

Property listings mark up their titles by convention: `|` separates the title from additions, `*…*` emphasises words. Neither onOffice nor the portals document this; it is a habit of agents. The field method `listingText()` removes the markup and fills a format for Kirby's `Str::template()` with these placeholders:

| Placeholder | Contains |
| --- | --- |
| `{{ text }}` | The whole text: title and subtitle joined by `separator` (default format) |
| `{{ title }}` | The first part that isn't empty |
| `{{ subtitle }}` | The parts after it, joined by `glue` |
| `{{ parts.0 }}`, `{{ parts.1 }}` … | Each part; use `{{ parts.2 ?: "" }}` for one that may be missing |

Only pairs of asterisks around words are removed (`*Neubau*`, not `20*30 m`), whitespace is collapsed and empty parts are dropped. A title `*Neubau* freistehendes Einfamilienhaus | hintere Bebauung` gives:

```php
<?= $page->title()->listingText()->esc() ?>                 // Neubau freistehendes Einfamilienhaus – hintere Bebauung
<?= $page->title()->listingText('{{ title }}')->esc() ?>    // Neubau freistehendes Einfamilienhaus
<?= $page->title()->listingText([
    'format' => '<strong>{{ title }}</strong>{< subtitle ? "<br>" : "" >}{{ subtitle }}',
    'html' => true,
]) ?>
```

A string is the format, an array the options: `format`, `separator` (`' – '`, between title and subtitle), `glue` (`', '`, between the parts of the subtitle) and `html`. Without `html` the result is plain text and needs escaping like any field; `Str::template()` then also resolves `{ … }` and `{< … >}` in the format. With `html` the format is HTML (`Str::safeTemplate()`): `{{ … }}` is escaped, `{< … >}` is not, so use the latter only for literals of the format. A misspelt placeholder stays in the output.

Before and after parsing it runs the hooks `hksagentur.onoffice.listingtext:before` and `:after` with `$text`, `$field` and `$options`, so a site can handle its own markup:

```php
'hooks' => [
    // drop a leading `*Neubau*`
    'hksagentur.onoffice.listingtext:before' => function (string $text) {
        return preg_replace('/^\s*\*Neubau\*\s*/iu', '', $text);
    },
],
```

### Images

The property's images (`images()`, `coverImage()`) are `PropertyImage`s, virtual files whose URLs point to onOffice's image service, which scales an image into the box named at the end of its URL (`…/image.jpg@960x1920`). Kirby's image methods ask onOffice for that size instead of creating thumbnails locally:

```php
$image->resize(960)->url();
$image->srcset();          // the srcset `default` of the option `thumbs.srcsets`
$image->srcset([320, 640, 960]);
```

onOffice can't crop. A thumb with only a width, or with `crop`, asks for a box twice as tall as wide, so the width decides and CSS crops (`object-fit`). Options such as `quality` or `format` are ignored.

onOffice doesn't report the size of an image and doesn't upscale: asked for a larger box than it stores, it delivers the stored resolution. The plugin finds that size by requesting the image unscaled (`ImageUrl::unscaled()`) and reading only its first bytes (`Hks\OnOffice\Http\RemoteImage`).

> [!NOTE]
> Unlike with a Kirby file, the first call of `width()`, `height()`, `ratio()`, `orientation()` or `dimensions()` on an image sends requests to onOffice: one for each image of the property that has no size yet, in parallel, with a timeout of 5 seconds. The sizes are cached for good in the plugin cache `images`, since an image that changes gets a new URL, so a page pays this once per new image. An image that can't be measured has 0 × 0 and is tried again on the next request. Methods that only build URLs, such as `url()`, `resize()` or `srcset()`, send no requests.

Documents are `PropertyFile`s without a size. `PropertyImage` extends `PropertyFile`, so both pass `instanceof PropertyFile`; ask `type() === 'image'` to tell them apart, as with Kirby's own files.

Other remote images get the same size handling from `VirtualImage`, or from the trait `IsVirtualImage` on a file class of your own: the first call of a size method reads the start of the image at `originalUrl()` and caches its size in the plugin cache `images`. `originalUrl()` is `url()` unless a class overrides it, as `PropertyImage` does with the URL that asks onOffice for the stored size.

### Documents

onOffice keeps internal documents, such as calculations, next to the public ones and addresses them by sequential IDs. The plugin therefore serves no documents by default. To serve them at `/onoffice/property/{id}/file/{file}.{extension}`, enable the option `files`:

```php
return [
    'hksagentur.onoffice' => [
        'files' => true,
    ],
];
```

### Cache

API answers are cached for an hour in the plugin cache `api`; empty answers, as after a failed request, are not. The properties page has a button in the Panel that clears it.

## License

ISC License. Please see [License File](LICENSE.txt) for more information.
