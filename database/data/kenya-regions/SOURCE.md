# Kenyan electoral geography source

This directory vendors the structured Kenya records published by
[`nicanor-korir/kenya-regions`](https://github.com/nicanor-korir/kenya-regions),
pinned to commit
[`7d6ed81ef158392137a983240499019ce074e229`](https://github.com/nicanor-korir/kenya-regions/commit/7d6ed81ef158392137a983240499019ce074e229).
The upstream repository and its data are distributed under the MIT License;
the original licence is included as [`LICENSE`](./LICENSE).

The county, constituency and ward records are the upstream package's
`data/counties.json`, `data/constituencies.json` and `data/wards.json`.
[`sources/iebc-hierarchy.csv`](./sources/iebc-hierarchy.csv) is included from
the same commit with normalized LF line endings and is the IEBC hierarchy
backbone. The importer
cross-checks county, constituency and ward code coverage plus every parent
relationship against that CSV. Imported display names come from the upstream
structured JSON records; the importer does not rewrite names based on CSV text.
The pinned country record and the upstream 27-record `name-conflicts.json` are
also retained.

Upstream attributes the hierarchy to the IEBC county/constituency/ward
listing. Its data-source notes describe cross-checking ward names against the
2013 IEBC boundary shapefile, with OCHA Common Operational Dataset records
used for p-codes and other attributes. See
[`sources/README.md`](./sources/README.md) for the source repository's full
provenance notes and its warning not to substitute administrative sub-counties
for electoral constituencies.

The `code`, `isoCode` and `pcode` fields are different code systems:

- The source `code` is the electoral county, constituency or ward code. EBursary
  stores it as text in the respective `official_code` field.
- `isoCode` is the county's ISO 3166-2 code (for example `KE-30`), not its
  constitutional county code.
- `pcode` is the OCHA/HDX P-code (for example `KE047`), not an IEBC code.

The upstream hierarchy is authoritative for the imported ward names/codes.
The source documents 27 unresolved code/name disagreements against its
2013-boundary cross-check. EBursary preserves the hierarchy record for each and
does not guess or silently apply a correction. The full conflict list is
[`name-conflicts.json`](./name-conflicts.json).

All vendored JSON, CSV, licence and source documentation files were retrieved
from the pinned commit. Their SHA-256 digests are recorded in
[`SHA256SUMS`](./SHA256SUMS) and can be verified from the repository root with
`sha256sum --check database/data/kenya-regions/SHA256SUMS`.
