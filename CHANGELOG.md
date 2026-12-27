# Changelog

All notable changes to `eloquent-filters` will be documented in this file.

## v0.1.0 - 2026-12-27

The internals were rewritten. The public API did not change, but some filters return different records because of the fixes below.

### Security

- A filter could call any method on a model by using its name as a relationship, e.g. `truncate.x` emptied the table. Only relationships can be used now.
- An operator could name any class, e.g. `App\Some\Class:method`, which was then created and called. Only filter types from the config or the `filterTypes` property of the model can be used now.
- A property could reach Laravel's own `filter*` model methods, and model methods such as `filters()`, as if they were custom filters.

### Changed

- PHP 8.3 and Laravel 12 are now the minimum versions.
- Relationship methods must declare a relation return type, e.g. `: HasMany`, to be used in a filter. A docblock is not enough.
- `not-contains`, `not-starts-with`, `not-ends-with`, `not-in`, `not-between` and `boolean:not-equal` include null values, like the other `not-equal` operators.
- `%`, `_` and `\` are matched literally by the string operators.
- A period (`CarbonPeriod`, `DatePeriod`) must have an end date to be used as a date range.
- Invalid values, ranges and operators throw a `FilterParameterException` instead of a `TypeError` or a database error.

### Fixed

- `negate` was ignored on everything except array style relationship filters. It throws a `FilterParameterException` on custom filters that use joins, `having`, limits or unions.
- Dot notation on a relationship to the same model checked the field of the parent.
- `date:between` and `date:not-between` ignored the time on the last day of the range.
- `date:between` and `date:not-between` with date objects left out the first day on date columns in MySQL. The objects now count as whole days, unless the model casts the field to a `datetime` or uses it as a timestamp.
- `between` and `not-between` failed with generators.
- The namespaces and the dynamic filter example in the README.
