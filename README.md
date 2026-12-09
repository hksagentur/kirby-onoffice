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
ONOFFICE_API_LANGUAGE=DEU
```

The fields in the section `onoffice-options` of the properties page override them. Without credentials the plugin sends no request and the page has no children.

### Fields

The API answers with the fields listed in the option `api.fields`. The plugin fetches all properties with one list request (in batches of 500, onOffice's maximum), so the list carries every field a page has: add the fields your templates show, the detail page's as well as the listings'; the plugin always requests the fields the pages read themselves (ID, object number, title, status, publication and creation date). The properties page reads the option in `additionalFields()` and joins it with `requiredFields()` in `requestedFields()`, the list each request sends. A site model for `onoffice-properties` can extend `requiredFields()` with the fields its own methods read, or replace `additionalFields()` to take the list from somewhere else, without repeating the required fields:

```php
return [
    'hksagentur.onoffice' => [
        'api' => [
            'fields' => ['Id', 'objekttitel', 'kaufpreis', 'wohnflaeche', /* … */],
        ],
    ],
];
```

A list of your own replaces the default list rather than adding to it. Keep the fields the plugin's blueprints show if the Panel should show them: `objekttyp`, `objektart`, `objektbeschreibung`, `strasse`, `hausnummer`, `plz`, `ort`, `breitengrad`, `laengengrad` and `geaendert_am`.

A property page's content holds these fields under their onOffice names, so `$property->ort()` or `$pages->filterBy('ort', 'Achim')` work as with any Kirby page. Where Kirby has a page method of the same name, Kirby's wins: `$property->status()` and `$property->id()` are the page's status and ID, so read onOffice's with `$property->content()->get('status')`. A field that wasn't requested, or is misspelt, is empty, as an unknown field is on any Kirby page; the plugin never loads fields later. One list for listing and detail pages means one cached request and no page that shows older data than another; with 35 properties and 52 fields the response is about 115 KB. With several hundred properties every request builds all pages from that response, and it is time to think about paginating the listing. onOffice returns an empty number as zero and an empty date as `0000-00-00`; the plugin reads both as empty, so `isEmpty()` and `or()` work as expected (a real zero is empty as well).

`$property->zustand()` and `$property->content()->get('zustand')` return a Kirby field (`Hks\OnOffice\Cms\PropertyField`) that also knows what onOffice says about it, so `value()`, `toDate()`, `or()` and the site's field methods work as usual:

| Method | Returns |
| --- | --- |
| `label()` | The field's name, e.g. „Zustand“ |
| `text()` | The value as visitors read it, from the field's formatter: for select fields the labels of the values, e.g. „Erstbezug“ for `erstbezug`; „Ja“ for a yes/no field that is set; otherwise the value |
| `definition()` | onOffice's field information (type, label, permitted values), if any |

```php
<?php foreach (['kaufpreis', 'wohnflaeche', 'zustand'] as $key) : ?>
    <?php $field = $page->content()->get($key) ?>
    <?php if ($field->isNotEmpty()) : ?>
        <dt><?= $field->label()->esc() ?></dt>
        <dd><?= $field->text()->esc() ?></dd>
    <?php endif ?>
<?php endforeach ?>
```

Call `text()` and `label()` on the field itself, before other field methods: these return a copy as a plain Kirby field or with an altered value (`$field->upper()->text()` looks up the wrong value). A site field method called `text`, `label`, `definition` or `formatter` is hidden on property fields.

Labels come from onOffice's field information (one request per language, cached), in the language of the option `api.language` (onOffice's three-letter code, default `DEU`). The translations `hksagentur.onoffice.fields.{field}` and `hksagentur.onoffice.values.{field}.{value}` override them, for wording that suits visitors better than the CRM's. Yes/no fields read `hksagentur.onoffice.values.{field}.true`, then `hksagentur.onoffice.values.boolean.true` („Ja“); a no arrives as zero and is empty, like any other zero. A site without languages translates in English („Yes“), as Kirby does there; a site plugin can set the key under `translations.en`.

`text()` asks a formatter (`Hks\OnOffice\Cms\Contracts\Formatter`, one method `format(PropertyField $field): ?string`, or a closure with the same signature). The option `formatters` names one per type in onOffice: yes/no and select fields have one by default, and a site adds or replaces types in its config (`'hksagentur.onoffice.formatters' => ['date' => DateFormatter::class]` keeps the defaults; `null` turns one off). A page model names its own for single fields in `fieldFormatters()`, as Laravel models name their casts, and these win. The package doesn't format numbers or dates, since that depends on the site's language and units:

```php
class OnOfficePropertyPage extends \Hks\OnOffice\Cms\PropertyPage
{
    public function fieldFormatters(): array
    {
        return [
            'kaufpreis' => PriceFormatter::class,
            'wohnflaeche' => new AreaFormatter(unit: 'm²'),
            'kaltmiete' => fn (PropertyField $field) => sprintf('%d € im Monat', $field->toInt()),
        ];
    }
}
```

### Property pages

A property page offers these methods in addition to its fields:

| Method | Returns |
| --- | --- |
| `title()` | The field `objekttitel` |
| `onOfficeId()` | The property's ID in onOffice |
| `fieldDefinitions()` | See above |
| `images()`, `coverImage()` | The property's images as virtual files |
| `documents()` | The property's documents released for the website (see below) |
| `expose()` | The first of these documents with the type „Exposé“ in onOffice, if any |

A page is built from the API's data object with `Property::toPage(['parent' => $propertiesPage])`, as the model registered for `onoffice-property`: a site model in `site/models/onoffice-property.php` that extends `PropertyPage` takes its place, its images and documents with `toFile(['parent' => $propertyPage])` on `PropertyImage` and `PropertyFile`. Both take Kirby's props, which override the defaults; a property page also takes `images`, its `PropertyImages`, so the properties page fetches the images of all properties with one request (277 images of 35 properties are about 80 KB) instead of one per page. The slug joins title and object number, the UUIDs derive from the onOffice IDs (`page://onoffice-property-{id}`, `file://onoffice-image-{id}`, `file://onoffice-file-{id}`), so they stay valid across requests. Each model creates its children through a protected pair of factory methods, `newPage()`/`newPages()` on `PropertiesPage` and `newFile()`/`newFiles()` on `PropertyPage`; a model of your own can override them, for example to return a subclass of `Pages` or `Files` with methods of its own.

Image types take their labels from the translations `hksagentur.onoffice.propertyImageType.*`.

The collection `onoffice/properties` holds the published properties of all published properties pages, in the order onOffice returns them: `$kirby->collection('onoffice/properties')`; sort it in your site as you need. If the request to onOffice fails, it is empty, so a page that lists properties still renders; in debug mode the error is thrown. It replaces the collection `properties` of 0.3, which looked through every page of the site for properties; it finds the properties pages through `$site->index()` and only reads their children.

### Listing text

Agents mark up property listings by convention. Neither onOffice nor the portals document it:

- `|` separates a title from its additions,
- `*…*` emphasises words (only pairs around words: `*Neubau*`, not `20*30 m`),
- blank lines separate paragraphs and lines starting with `-`, `–`, `•` or `*` and a space list things.

`ListingMarkup` holds these rules. Two field methods read a field by them.

`toListingTitle()` returns a `ListingTitle` for a title. Its parts are plain text without markup, with whitespace collapsed and empty parts dropped; escape them like any other text. A title `*Neubau* freistehendes Einfamilienhaus | hintere Bebauung` gives:

```php
<?php $title = $page->title()->toListingTitle() ?>

<?= esc($title) ?>              // Neubau freistehendes Einfamilienhaus – hintere Bebauung
<?= esc($title->title()) ?>     // Neubau freistehendes Einfamilienhaus
<?= esc($title->subtitle()) ?>  // hintere Bebauung
```

`text()` joins title and subtitle with `separator` (`' – '`), and so does the title as a string; `subtitle()` joins the parts after the first with `glue` (`', '`), and `parts()` returns all of them. Both are options: `toListingTitle(['separator' => ': '])`.

`toListingProse()` returns a `ListingProse` for a long text such as `objektbeschreibung`, `ausstatt_beschr` or `lage`. Its HTML has paragraphs, unordered lists and `<em>`; everything else is escaped, so HTML or KirbyTags written in onOffice never reach the page and it can be printed as it is:

```php
<?php if (($description = $page->objektbeschreibung()->toListingProse())->isNotEmpty()) : ?>
    <div class="prose">
        <?= $description ?>
    </div>
<?php endif ?>
```

```text
Highlights der Lage:                       <p>Highlights der Lage:</p>
                                           <ul>
- Ruhige Wohnlage                    →         <li>Ruhige Wohnlage</li>
- *Gute* Infrastruktur                         <li><em>Gute</em> Infrastruktur</li>
                                           </ul>
```

Single line breaks inside a paragraph become spaces, since agents often put each sentence on a line of its own; the option `breaks` keeps them as `<br>` (`toListingProse(['breaks' => true])`). A list item needs a space after its marker, so `-20 % Rabatt` stays text.

Before parsing, the methods run the hooks `hksagentur.onoffice.listingtitle:before` and `hksagentur.onoffice.listingprose:before` with `$text`, `$field` and `$options`, so a site can handle its own markup:

```php
'hooks' => [
    // drop a leading `*Neubau*`
    'hksagentur.onoffice.listingtitle:before' => function (string $text) {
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
> Unlike with a Kirby file, the first call of `width()`, `height()`, `ratio()`, `orientation()` or `dimensions()` on an image sends requests to onOffice: one for each image of the property that has no size yet, in parallel, with a timeout of 5 seconds. The sizes are cached for good in the plugin cache `images`, since an image that changes gets a new URL, so a page pays this once per new image. An image that can't be measured has 0 × 0 and is tried again on the next request. Methods that only build URLs, such as `url()`, `resize()` or `srcset()`, send no requests; a thumb measures the original only when its own size is asked for (`$image->resize(960)->width()`).

Documents are `PropertyFile`s without a size. `PropertyImage` extends `PropertyFile`, so both pass `instanceof PropertyFile`; ask `type() === 'image'` to tell them apart, as with Kirby's own files.

Other remote images get the same size handling from the trait `IsVirtualImage` on a file class of your own: the first call of a size method reads the start of the image at `originalUrl()` and caches its size in the plugin cache `images`. `originalUrl()` is `url()` unless a class overrides it, as `PropertyImage` does with the URL that asks onOffice for the stored size.

### Documents

onOffice keeps internal documents, such as calculations, next to the public ones and addresses them by sequential IDs. Its API returns every file of a property, whatever publication status the request asks for; only the flag `ispublishedonhomepage` tells which ones are released for the website. `documents()` and the route that serves files at `/onoffice/property/{id}/file/{file}.{extension}` therefore offer only the released ones (`PropertyFiles::published()`), and only for properties that aren't drafts. The route looks the file up in that cached list first and answers unknown IDs with a 404, without asking the API; a download then asks the API for the file and caches the answer, its content included, like every other.

### Cache

API answers are cached for an hour in the plugin cache `api`; empty answers, as after a failed request, are not. The properties page has a button in the Panel that clears it.

## License

ISC License. Please see [License File](LICENSE.txt) for more information.
