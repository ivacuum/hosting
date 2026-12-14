---
paths:
  - 'app/**'
---

# App 2

## Avoid caching Eloquent models and collections
Do not cache Eloquent `Model` or `Collection` instances in Redis or the application cache. Serializing models bloats cached payloads roughly 7x to 10x with internal Eloquent properties, triggers `Model::__wakeup()` and trait initialization on every hit, retains circular GC references from relationship autoloading closures, and risks `MissingAttributeException` or stale writes when only partial columns are cached. Cache final rendered/encoded outputs (such as JSON strings), compact scalar or ID arrays, or query small InnoDB-resident tables directly from MySQL instead.
