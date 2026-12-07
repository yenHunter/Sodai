# Modelling product variants in Laravel without a six-column table

A mug in three colours and two sizes is the first thing that breaks a shop's schema. Not
because it is hard to display — six swatches and a size picker — but because each of those
six combinations has its own SKU, its own price, its own photo and its own stock count.
Sage / 350 ml has 34 units; Charcoal / 450 ml has 9. The product is one page, one
description, one URL, and six inventories.

This is how Sodai models that, why the schema has five tables instead of one, and what it
costs. Everything below is the code that runs, not an illustration of it.

## Three ways to model a mug, and why I rejected them

**Flat columns.** `color`, `size`, `stock` on `products`. This works until the first product
with two options, and then it does not work at all: "Sage / 350" and "Sage / 450" each need
their own stock, so you end up with six product rows — six descriptions to keep in sync, six
photo galleries, six SEO titles, six URLs competing in search. The catalogue stops being a
catalogue and becomes a spreadsheet.

**A JSON column.** `options = {"color": "Sage", "size": "350 ml"}` on `product_variants`
with the variant-level columns kept flat is a genuinely reasonable middle ground, and it is
what a lot of shops do. But stock still has to live per combination, so you need one row per
combination anyway — at which point the JSON is only saving you a join table, in exchange for
losing referential integrity, losing the ability to query "every product available in Clay"
without string matching, and losing the swatch that belongs to the *value*, not to the
product.

**Full EAV.** `attributes`, `attribute_values`, `product_attribute_values` — infinitely
flexible, and every read becomes a chain of joins with a `GROUP BY` at the end. For
properties that behave like filters (colour, size, material) you want an indexed column and a
known set of values, not a key-value soup. EAV earns its complexity for *descriptive* custom
attributes — Sodai has a separate `attributes` table for exactly those, as filter chips — not
for the two options that determine what you are actually buying.

## The schema: four tables for the graph, one cache

```mermaid
erDiagram
    products ||--o{ product_variants : "one page, many SKUs"
    product_options ||--o{ product_option_values : "Color → Sage, Clay, Charcoal"
    product_variants ||--o{ product_variant_option_values : ""
    product_option_values ||--o{ product_variant_option_values : ""
    product_variants ||--o{ product_images : "own gallery"
    product_variants ||--o{ order_items : "snapshotted, nullable"

    products {
        bigint id
        string name
        string slug
        decimal min_price
        decimal max_price
        int total_stock
    }
    product_options {
        bigint id
        string name
        string slug
    }
    product_option_values {
        bigint id
        bigint product_option_id
        string value
        string swatch
    }
    product_variants {
        bigint id
        bigint product_id
        string sku
        decimal price
        int stock_quantity
        string thumbnail
        bool is_default
    }
    product_variant_option_values {
        bigint product_variant_id
        bigint product_option_value_id
    }
```

The tables, one sentence each:

- **`product_options`** — the option *types*: `Color`, `Size`, `Weight`, or anything an admin
  invents. Global, shared across the catalogue, because "filter by colour" has to mean the
  same thing on every product.
- **`product_option_values`** — the values under each type, with an optional `swatch` (hex for
  colours, an image path for patterns). `Color → Sage` carries `#A9B7A2`; `Size → 350 ml`
  carries nothing.
- **`product_variants`** — the purchasable row: SKU, price, purchase price, discount, stock,
  low-stock threshold, weight, thumbnail, `is_default`, `is_active`.
- **`product_variant_option_values`** — the join. A variant *is* a set of option values, and
  the whole design rests on that sentence.
- **`products`** — the page: name, slug, descriptions, category, brand, images and metadata,
  plus three cached aggregates (`min_price`, `max_price`, `total_stock`) that keep listing
  pages from joining variants.

The join table is where the integrity lives:

```php
// database/migrations/2026_06_17_140958_create_product_variant_option_values_table.php
Schema::create('product_variant_option_values', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')
        ->constrained()
        ->onDelete('cascade');
    $table->foreignId('product_option_value_id')
        ->constrained()
        ->onDelete('cascade');
    $table->timestamps();

    $table->unique(
        ['product_variant_id', 'product_option_value_id'],
        'variant_option_value_unique'
    );
});
```

That unique index is doing quiet work: it makes "the same variant, twice" a database error
instead of a bug that surfaces as double stock. What it cannot express is "one value per
option": `Color: Sage` and `Color: Clay` are two different value ids, so a variant carrying
both passes the index. The admin form only ever sends one value per option — the matrix is
generated from the option groups — but the database and the request validation (an array of
`option`/`value` pairs) would both accept a second one. If I were building this again I would
enforce it with a unique index on `(product_variant_id, option_id)`, which means carrying
`option_id` on the pivot; MySQL 8 cannot build that index over a joined column.

## Writing a variant: option values are looked up, never re-typed

The admin form does not send option value ids. It sends what a human typed — an option name
and a value — and the service resolves them:

```php
// app/Services/Admin/ProductService.php
private function syncVariantOptionValues(ProductVariant $variant, array $optionValuePairs): void
{
    $valueIds = [];

    foreach ($optionValuePairs as $pair) {
        $optionName = trim($pair['option'] ?? '');
        $value = trim($pair['value'] ?? '');

        if ($optionName === '' || $value === '') {
            continue;
        }

        $valueIds[] = $this->resolveOptionValue($optionName, $value, $pair['swatch'] ?? null)->id;
    }

    $variant->optionValues()->sync($valueIds);
}

private function resolveOptionValue(string $optionName, string $value, ?string $swatch = null): ProductOptionValue
{
    $option = ProductOption::firstOrCreate(
        ['slug' => Str::slug($optionName)],
        ['name' => $optionName]
    );

    $optionValue = ProductOptionValue::firstOrCreate(
        [
            'product_option_id' => $option->id,
            'slug' => Str::slug($value),
        ],
        [
            'value' => $value,
            'swatch' => $swatch,
        ]
    );

    if ($swatch && $optionValue->swatch !== $swatch) {
        $optionValue->update(['swatch' => $swatch]);
    }

    return $optionValue;
}
```

Three consequences worth naming, because they are the price of the flexibility:

1. **"Sage" is created once and reused forever.** The second mug that comes in Sage attaches
   to the same `product_option_values` row, inherits the same swatch, and joins the same
   "every product available in Sage" query. That is the payoff.
2. **A near-duplicate creates a new value.** `Sage` and `Sage Green` are two rows with two
   slugs. Case differences collapse (`Str::slug` lowercases, and the input is trimmed), but
   nothing collapses a second word. The admin form mitigates it by offering the values that
   already exist for that option; the schema cannot.
3. **Option names are strings, and they are global.** Renaming "Color" to "Colour" renames it
   on every product in the catalogue. That is correct for a filter and surprising for anyone
   who edits one product expecting a local change.

Swatches belong here, on the value, and not on the variant. A variant-level swatch would be
duplicated six times for a six-colour product and would drift the first time someone edited
one of them.

## Reading it: key the variant by the set, not by the label

The product page needs the opposite direction — from a selection to a purchasable row. The
tempting key is the label (`"Sage / 350 ml"`), and it is a trap: rename the option value and
every key in the page's JavaScript breaks silently.

Sodai keys combinations by the **sorted set of option-value ids**:

```php
// app/Services/Visitor/ProductCatalogService.php
$combinations = $variants->mapWithKeys(function ($variant) {
    $key = $variant->optionValues->pluck('id')->sort()->implode('-');

    return [$key => [
        'variant_id' => $variant->id,
        'sku' => $variant->sku,
        'price' => (float) $variant->price,
        'final_price' => $variant->final_price,
        'stock_quantity' => $variant->stock_quantity,
        'is_in_stock' => $variant->is_in_stock,
        'thumbnail_url' => $variant->thumbnail_url,
        // …gallery images, weight, is_default
    ]];
});
```

and the browser rebuilds the same key from whatever the visitor clicked:

```js
// resources/js/pages/visitor-product-details.js
function resolveVariant() {
    const ids = Object.values(selected).map(Number).sort((a, b) => a - b)
    const variant = combinations[ids.join('-')]

    if (!variant) {
        stockEl.textContent = 'Not Available'
        addToCartBtn.disabled = true
        return
    }

    priceEl.textContent = formatMoney(variant.final_price, moneyOptions(priceEl))
    skuEl.textContent = 'SKU#: ' + variant.sku
    variantIdInput.value = variant.variant_id
    addToCartBtn.disabled = !variant.is_in_stock
}
```

Sorting is what makes the key order-independent: `Sage` then `350 ml` and `350 ml` then
`Sage` produce the same string, so the visitor can click the options in any order. Sorting
*ids* rather than labels is what makes it rename-proof. And a combination with no row —
"Sage / 450 ml" that was never created — resolves to `undefined`, which is exactly the
message a shop should show: not available, button disabled. There is no separate
"which combinations exist" list to maintain; the variants are the list.

The `JSON_HEX_TAG` flags on the inline `<script type="application/json">` block are not
decoration either. Product names and option values are admin-entered text; without the
escaping, a value containing `</script>` ends the block early and the rest of the page
becomes script. There is a test for that (`SecurityHardeningTest`), because it is the kind of
thing that only gets noticed by someone trying it.

## The three cached columns, and the one method allowed to write them

Listing pages sort by price and filter by "in stock". Doing that through the pivot on every
request means a join, a `GROUP BY`, and a `MIN`/`MAX` per product. So `products` carries
`min_price`, `max_price` and `total_stock`, recomputed from active variants:

```php
// app/Models/Product.php
public function refreshPriceAndStockCache(): void
{
    $variants = $this->variants()->active()->get();

    $this->update([
        'min_price' => $variants->min('price') ?? 0,
        'max_price' => $variants->max('price') ?? 0,
        'total_stock' => $variants->sum('stock_quantity'),
    ]);
}
```

with the listing query reading it directly:

```php
// app/Models/Product.php — price filter without touching variants
public function scopePriceRange($query, $min, $max)
{
    return $query->where(function ($q) use ($min, $max) {
        $q->whereBetween('min_price', [$min, $max])
            ->orWhereBetween('max_price', [$min, $max])
            ->orWhere(function ($q2) use ($min, $max) {
                $q2->where('min_price', '<=', $min)->where('max_price', '>=', $max);
            });
    });
}
```

The cache is only correct if every stock path calls the refresh, so there is exactly one
method that writes those three columns and a short list of callers: product create and update,
the admin's inline stock update, the storefront checkout, and the admin order builder when it
adds or edits lines. That list is the maintenance cost of the design, and it is a real one —
a new stock path that forgets to call it produces a shop that sells the last unit while the
listing still says it is out of stock. Because the values are *derivable*, the damage is
recoverable (a `php artisan` command could recompute every row in one pass), which is the
reason I am comfortable caching them at all.

Two details that are deliberate and easy to get wrong:

- The cache stores **list prices** (`price`), not the discounted `final_price`. The product's
  "was" price is the highest variant price, and the discount shown on the card is derived:
  `max_price - final_price`. Storing the discounted range would make the strikethrough price
  the same as the sale price.
- The refresh only looks at **active** variants. Deactivating every variant of a product
  makes its cached stock zero, which is what the storefront should see — the variants are
  still there for the admin, and the product drops out of "in stock" filters instead of
  advertising inventory it will not sell.

## The boundary that matters: order lines are snapshots

This is the part I would defend hardest. The catalogue is mutable: prices change, options are
renamed, variants are retired. An order placed last year must not.

```php
// app/Services/Shared/PricingService.php
public function buildOrderItemPayload(Product $product, ProductVariant $variant, int $quantity): array
{
    $unitPrice = $variant->final_price;

    return [
        'product' => $product,
        'variant' => $variant,
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'product_name' => $product->name,
        'product_sku' => $variant->sku,
        'product_image' => $variant->thumbnail ?? $product->thumbnail,
        'variant_options' => $variant->options_label,   // "Color: Clay, Size: 350 ml"
        'unit_price' => $unitPrice,
        'quantity' => $quantity,
        'total_price' => round($unitPrice * $quantity, 2),
    ];
}
```

Every field an invoice needs is copied at order time: name, SKU, image, the readable option
string, unit price. The foreign keys stay for reporting and stock maths, but they are
**nullable and `nullOnDelete`**:

```php
$table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
```

So deleting a variant never rewrites history — it detaches it. The order still renders
`Color: Clay, Size: 350 ml` because that string was written when the order was placed, not
computed from a join that no longer resolves. The readable string comes from one accessor on
the variant (`options_label`, which maps `optionValues` to `"Name: value"` and loads the
`option` relation first), so the storefront cart, the admin order builder and the invoice all
print options the same way.

## What the schema forces when you delete

The graph makes deletion a business decision rather than a cascade:

- A variant **with order or cart history cannot be deleted** — `ProductService::deleteVariants`
  throws with the SKU in the message, and the product-level delete has the same guard. Retire
  it with `is_active = false` instead; the row is still there for the orders that reference it.
- The variant's gallery images and pivot rows go with it (`onDelete('cascade')` on the pivot,
  explicit cleanup for files), so nothing is orphaned in storage.
- **Exactly one variant is always the default.** `ensureExactlyOneDefaultVariant` runs after
  edits: if two are flagged it keeps the first, if none it promotes the lowest active one.
  Without that, "add to cart" from a listing card — where the visitor never picked options —
  has nothing to fall back to.

And the interaction with soft deletes is the one that bit me. `product_variants` uses
soft deletes, `sku` is globally unique, and a soft-deleted row still occupies its SKU. That
is the right behaviour for a shop — you do not want yesterday's SKU to reappear on a
different product — but it means "reuse this SKU" is a real error, and someone has to say so:

```php
// app/Services/Admin/ProductCsvService.php
$existing = ProductVariant::withTrashed()->where('sku', $sku)->first();

if ($existing && $existing->trashed()) {
    throw new \RuntimeException("SKU \"{$sku}\" belongs to a deleted variant and cannot be reused.");
}

if ($existing) {
    throw new \RuntimeException("SKU \"{$sku}\" already belongs to another product.");
}
```

The CSV importer is where the model really gets exercised, because it is the only place where
variants arrive as flat rows. Its rule is the article's thesis in one line: **one row per
variant, rows grouped into products by name, variants matched by SKU.** Matching by row
number or by the option label would make an import depend on the order of the file or the
wording of a value; matching by SKU makes re-importing the exported file an update rather
than a duplicate.

## Lessons, in the order I learned them

1. **A variant is a set. Store the set.** Every other decision — the merge key in JavaScript,
   the pivot, the "not available" state — follows from that one sentence. The alternatives
   are all attempts to avoid writing it down.
2. **Denormalise at the boundary, not in the middle.** Order lines copy everything they need;
   the catalogue does not. The first is history, the second is a cache.
3. **One writer for an aggregate.** `min_price`, `max_price` and `total_stock` are written in
   exactly one method. The callers are the cost, and the callers are the bug risk.
4. **Eager loading is part of the model.** Options are three relations deep
   (`variants.optionValues.option`). Forget one and a page with a couple of dozen variants
   turns every row into three more queries; the fix is in the `with()` call, not in the
   database.
5. **Flexible strings need a validation story.** Free-text option names are what make the
   admin usable and what makes "Sage" and "Sage Green" two different things. Offer the
   existing values in the UI, and accept that the database will not save you.
6. **Soft deletes turn unique columns into rules.** A SKU stays taken after the variant is
   gone. Write that rule down (and throw a sentence a shop owner can read), or the importer
   becomes the place where it is discovered.

## Two fixes this article forced

Writing the section above made two of these obvious enough to fix immediately, and both fixes
are the kind the article argues for: cache an aggregate in one method, and make the model
describe the schema it actually has.

- `Product::has_variants` asked the database whether any variant had option values — once per
  product, which is exactly one query per card on a listing page. The count now lives in
  `products.variant_count`, written by `refreshPriceAndStockCache()` alongside the price and
  stock aggregates and backfilled in the migration from the same predicate the accessor used
  to run. One test asserts the accessor now runs **zero** queries; another keeps the old
  meaning pinned — a deactivated variant still counts.
- `Product::$fillable` listed `sku` although SKUs live on variants and the products table has
  no such column, so mass-assigning one was a database error waiting for a caller. It is gone,
  and a test hands a `sku` to `Product::create()` and asserts it is ignored.

## What I would change

- The per-variant option uniqueness (one value per option) is still a form convention: the
  pivot's unique index stops the same value twice, not two values of the same option. MySQL 8
  cannot express a functional unique index over a joined column, so the real fix is carrying
  `option_id` on the pivot — a migration, not a one-liner.
- Weight exists twice: as a `Weight` option value ("250 g") and as `product_variants.weight` +
  `weight_unit` (the number shipping actually needs). The option is for humans, the columns
  are for arithmetic, and nothing keeps them in sync.

## Try it

```bash
git clone https://github.com/yenHunter/Sodai.git
cd Sodai
composer run setup
php artisan storage:link
php artisan demo:seed
composer run dev
```

The demo catalogue has 8 products and 22 variants, including the mug this article is about
(Sage, Clay and Charcoal in 350 ml and 450 ml, each with its own SKU, price and stock). Open
any product and click the swatches; the SKU, price and stock under the title change with the
selection.

- **Repository:** [github.com/yenHunter/Sodai](https://github.com/yenHunter/Sodai)
- **The full case study:** [`docs/case-study.md`](https://github.com/yenHunter/Sodai/blob/main/docs/case-study.md)
- **Architecture diagram:** [`docs/architecture.md`](https://github.com/yenHunter/Sodai/blob/main/docs/architecture.md)

---

I'm **Firoz Ebna Jobaier**, a PHP and Laravel developer. Sodai is my open-source
single-vendor shop — storefront, admin panel, 519 tests — and the place where I work out how
much structure a feature actually needs. Find me on [GitHub](https://github.com/yenHunter) or
[LinkedIn](https://www.linkedin.com/in/firoz-ebna-jobaier).
