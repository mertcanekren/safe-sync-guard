# safe-sync-guard

Stops a sync from mass-deleting your local records when a remote API returns an empty or partial list.

PHP 7.4+, zero dependencies, two small classes. Works on shared hosting.

## The problem

A common sync pattern: fetch the supplier's product list, upsert what came back, **delete what didn't**.

It works until the day the API answers `success: true` with an empty list, a single broken record, or the first page of a paginated response. Then the sync faithfully deletes everything that is "missing". I have seen a cron delete 1,299 products in one run this way.

`safe-sync-guard` sits between "compute the diff" and "run the deletes" and refuses the deletes when the response looks wrong.

## Rules

A sync is blocked when any of these is true:

| Rule | Default | Catches |
|---|---|---|
| Remote returned fewer than `minIncoming` items | 1 | empty / broken responses |
| Remote's own `total_count` differs from what it returned | off unless you pass it | partial pages |
| Sync would delete more than `maxDeleteRatio` of local items | 20% | mass deletes |
| Remote list is smaller than `minIncomingRatio` of local list | 50% | sudden drops |

Inserts and updates are never blocked. Only deletes are guarded.

## Usage

```php
use SafeSyncGuard\SyncGuard;

$guard = new SyncGuard(
    10,   // minIncoming
    0.2,  // maxDeleteRatio
    0.5   // minIncomingRatio
);

$decision = $guard->evaluate($localSkus, $remoteSkus, $response['total_count'] ?? null);

// upsert $remoteItems here, always safe

if ($decision->isSafe()) {
    deleteSkus($decision->toDelete());
} else {
    error_log('Deletes skipped: ' . implode(' ', $decision->reasons()));
}
```

`evaluate()` also gives you `toAdd()`, `toDelete()` and `toKeep()`. It uses key sets, so lists of tens of thousands of ids are fine.

A full PDO example is in [`examples/supplier-sync.php`](examples/supplier-sync.php).

## Install

Copy the two files in `src/` into your project, or load it with Composer from GitHub:

```json
{
    "repositories": [{"type": "vcs", "url": "https://github.com/mertcanekren/safe-sync-guard"}],
    "require": {"mertcanekren/safe-sync-guard": "dev-main"}
}
```

## Tests

```bash
php tests/run.php
```

No PHPUnit needed. Tested on PHP 7.4 and 8.x.

## Also do this

The guard is the last line. In the sync that taught me this, these also mattered:

- Log every run (count received, count deleted, duration). A cron that fails silently for weeks is worse than one that fails loudly.
- Run the deletes in one transaction.
- Use a lock (`GET_LOCK` or a lock file) so two runs never overlap.
- Retry the API call before giving up.

---

**Türkçe:** Tedarikçi API'si boş ya da yarım liste döndüğünde senkronun yerel ürünleri toplu silmesini engelleyen küçük bir PHP kütüphanesi. Hikâyesi: [API "başarılı" dedi, senkron 1299 ürünü sildi](https://mertcanekren.github.io/blog/api-basarili-dedi-urunler-silindi).

## License

MIT
