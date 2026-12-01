<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

final class KenyanGeographyImporter
{
    private const EXPECTED_COUNTS = [
        'counties' => 47,
        'constituencies' => 290,
        'wards' => 1450,
    ];

    private array $country;
    private array $counties;
    private array $constituencies;
    private array $wards;
    private array $conflicts;

    public function __construct(
        private PDO $db,
        private string $dataDirectory
    ) {
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->country = $this->readJson('country.json');
        $this->counties = $this->readJson('counties.json');
        $this->constituencies = $this->readJson('constituencies.json');
        $this->wards = $this->readJson('wards.json');
        $conflictData = $this->readJson('name-conflicts.json');
        $this->conflicts = $conflictData['conflicts'] ?? [];

        $this->validateSource($conflictData);
    }

    /**
     * Import without deleting records. Existing rows are adopted and updated in
     * place so all references to their internal IDs remain valid.
     *
     * @return array{counties:int,constituencies:int,wards:int,unresolved_conflicts:int}
     */
    public function import(): array
    {
        if ($this->db->inTransaction()) {
            throw new RuntimeException('The geography import requires its own transaction.');
        }

        $this->db->beginTransaction();

        try {
            $countryId = $this->importCountry();
            $countyIds = $this->importCounties($countryId);
            $constituencyIds = $this->importConstituencies($countyIds);
            $this->importWards($countyIds, $constituencyIds);
            $this->validateDatabase($countryId, $countyIds, $constituencyIds);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return [
            'counties' => self::EXPECTED_COUNTS['counties'],
            'constituencies' => self::EXPECTED_COUNTS['constituencies'],
            'wards' => self::EXPECTED_COUNTS['wards'],
            'unresolved_conflicts' => count($this->conflicts),
        ];
    }

    private function readJson(string $filename): array
    {
        $path = rtrim($this->dataDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . $filename;
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read geography source file: ' . $filename);
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException(
                'Invalid JSON in geography source file: ' . $filename,
                0,
                $exception
            );
        }

        if (!is_array($data)) {
            throw new RuntimeException('Unexpected JSON structure in ' . $filename . '.');
        }

        return $data;
    }

    private function validateSource(array $conflictData): void
    {
        if (
            !isset($this->country['name']['common'], $this->country['codes']['iso3166Alpha2']) ||
            $this->country['name']['common'] !== 'Kenya' ||
            $this->country['codes']['iso3166Alpha2'] !== 'KE'
        ) {
            throw new RuntimeException('The pinned country record is not Kenya (ISO 3166-1 alpha-2 KE).');
        }

        foreach ([
            'counties' => $this->counties,
            'constituencies' => $this->constituencies,
            'wards' => $this->wards,
        ] as $level => $records) {
            if (count($records) !== self::EXPECTED_COUNTS[$level]) {
                throw new RuntimeException(sprintf(
                    'Source has %d %s; expected %d.',
                    count($records),
                    $level,
                    self::EXPECTED_COUNTS[$level]
                ));
            }
        }

        $countyByCode = [];
        $countyPcodes = [];
        foreach ($this->counties as $record) {
            $code = $this->sourceCode($record['code'] ?? null, 'county code');
            $this->assertUnique($countyByCode, $code, 'county code');
            $this->assertUnique(
                $countyPcodes,
                $this->sourceText($record['pcode'] ?? null, 'county p-code'),
                'county p-code'
            );
            $this->sourceText($record['name'] ?? null, 'county name');
            $this->sourceText($record['isoCode'] ?? null, 'county ISO code');
        }

        $constituencyByCode = [];
        $constituencyPcodes = [];
        foreach ($this->constituencies as $record) {
            $code = $this->sourceCode($record['code'] ?? null, 'constituency code');
            $this->assertUnique($constituencyByCode, $code, 'constituency code');
            $this->assertUnique(
                $constituencyPcodes,
                $this->sourceText($record['pcode'] ?? null, 'constituency p-code'),
                'constituency p-code'
            );
            $this->sourceText($record['name'] ?? null, 'constituency name');
            $countyCode = $this->sourceCode($record['countyCode'] ?? null, 'constituency county code');
            if (!isset($countyByCode[$countyCode])) {
                throw new RuntimeException('A source constituency refers to a missing county code.');
            }
        }

        $wardCodes = [];
        foreach ($this->wards as $record) {
            $code = $this->sourceCode($record['code'] ?? null, 'ward code');
            $this->assertUnique($wardCodes, $code, 'ward code');
            $this->sourceText($record['name'] ?? null, 'ward name');
            $countyCode = $this->sourceCode($record['countyCode'] ?? null, 'ward county code');
            $constituencyCode = $this->sourceCode(
                $record['constituencyCode'] ?? null,
                'ward constituency code'
            );
            if (
                !isset($countyByCode[$countyCode]) ||
                !isset($constituencyByCode[$constituencyCode])
            ) {
                throw new RuntimeException('A source ward refers to a missing parent code.');
            }
            $constituency = $this->findSourceRecord($this->constituencies, 'code', $constituencyCode);
            if ($this->sourceCode($constituency['countyCode'] ?? null, 'constituency county code') !== $countyCode) {
                throw new RuntimeException('A source ward and its constituency have different county ancestry.');
            }
        }

        if (
            (int) ($conflictData['count'] ?? -1) !== 27 ||
            count($this->conflicts) !== 27
        ) {
            throw new RuntimeException('The pinned conflict report must contain all 27 documented disagreements.');
        }
        $conflictCodes = [];
        foreach ($this->conflicts as $conflict) {
            $code = $this->sourceCode($conflict['code'] ?? null, 'conflicting ward code');
            $this->assertUnique($conflictCodes, $code, 'conflicting ward code');
            if (
                !isset($wardCodes[$code]) ||
                !is_string($conflict['hierarchy'] ?? null) ||
                !is_string($conflict['shapefile'] ?? null)
            ) {
                throw new RuntimeException('The source conflict report contains an invalid ward record.');
            }
        }

        $this->validateHierarchyCsv($countyByCode, $constituencyByCode, $wardCodes);
    }

    private function validateHierarchyCsv(
        array $countyCodes,
        array $constituencyCodes,
        array $wardCodes
    ): void {
        $path = rtrim($this->dataDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'sources' . DIRECTORY_SEPARATOR . 'iebc-hierarchy.csv';
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the pinned IEBC hierarchy CSV.');
        }

        try {
            $header = fgetcsv($handle);
            if ($header !== [
                'county_code',
                'county_name',
                'constituency_code',
                'constituency_name',
                'ward_code',
                'ward_name',
            ]) {
                throw new RuntimeException('Unexpected columns in the pinned IEBC hierarchy CSV.');
            }

            $seenCounties = [];
            $seenConstituencies = [];
            $seenWards = [];
            $rowCount = 0;
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== 6) {
                    throw new RuntimeException('Malformed row in the pinned IEBC hierarchy CSV.');
                }

                [$countyCode, $countyName, $constituencyCode, $constituencyName, $wardCode, $wardName] = $row;
                $rowCount++;
                $countyCode = $this->sourceCode($countyCode, 'CSV county code');
                $constituencyCode = $this->sourceCode($constituencyCode, 'CSV constituency code');
                $wardCode = $this->sourceCode($wardCode, 'CSV ward code');
                $this->sourceText($countyName, 'CSV county name');
                $this->sourceText($constituencyName, 'CSV constituency name');
                $this->sourceText($wardName, 'CSV ward name');
                $county = $this->findSourceRecord($this->counties, 'code', $countyCode);
                $constituency = $this->findSourceRecord(
                    $this->constituencies,
                    'code',
                    $constituencyCode
                );
                $ward = $this->findSourceRecord($this->wards, 'code', $wardCode);

                if (
                    $this->sourceCode($constituency['countyCode'] ?? null, 'CSV constituency parent') !== $countyCode ||
                    $this->sourceCode($ward['countyCode'] ?? null, 'CSV ward county parent') !== $countyCode ||
                    $this->sourceCode($ward['constituencyCode'] ?? null, 'CSV ward constituency parent') !== $constituencyCode
                ) {
                    throw new RuntimeException(
                        'The structured JSON parent codes do not agree with the pinned IEBC hierarchy CSV at ward code ' . $wardCode . '.'
                    );
                }

                $seenCounties[$countyCode] = true;
                $seenConstituencies[$constituencyCode] = true;
                $seenWards[$wardCode] = true;
            }

            if (
                $rowCount !== self::EXPECTED_COUNTS['wards'] ||
                count($seenCounties) !== count($countyCodes) ||
                count($seenConstituencies) !== count($constituencyCodes) ||
                count($seenWards) !== count($wardCodes)
            ) {
                throw new RuntimeException('The IEBC hierarchy CSV coverage does not match the structured records.');
            }
        } finally {
            fclose($handle);
        }
    }

    private function importCountry(): int
    {
        $countryCode = $this->country['codes']['iso3166Alpha2'];
        $countryName = $this->country['name']['common'];
        $id = $this->findUniqueId('countries', [
            ['country_code', $countryCode],
            ['name', $countryName],
        ]);

        if ($id === null) {
            $statement = $this->db->prepare(
                'INSERT INTO countries (name, country_code) VALUES (:name, :country_code)'
            );
            $statement->execute([
                'name' => $countryName,
                'country_code' => $countryCode,
            ]);
            return (int) $this->db->lastInsertId();
        }

        $statement = $this->db->prepare(
            'UPDATE countries SET name = :name, country_code = :country_code WHERE id = :id'
        );
        $statement->execute([
            'name' => $countryName,
            'country_code' => $countryCode,
            'id' => $id,
        ]);
        return $id;
    }

    private function importCounties(int $countryId): array
    {
        $ids = [];
        foreach ($this->counties as $record) {
            $code = $this->sourceCode($record['code'], 'county code');
            $pcode = $this->sourceText($record['pcode'], 'county p-code');
            $isoCode = $this->sourceText($record['isoCode'], 'county ISO code');
            $name = $this->sourceText($record['name'], 'county name');
            $legacyCode = str_pad($code, 3, '0', STR_PAD_LEFT);
            $conditions = [
                ['official_code', $code],
                ['pcode', $pcode],
                ['iso_code', $isoCode],
                ['county_code', $code],
                ['county_code', $legacyCode],
                ['name', $name],
            ];
            foreach ($this->aliases($record) as $alias) {
                $conditions[] = ['name', $alias];
            }

            $id = $this->findUniqueId('counties', $conditions);
            $values = [
                'country_id' => $countryId,
                'name' => $name,
                'county_code' => $legacyCode,
                'official_code' => $code,
                'iso_code' => $isoCode,
                'pcode' => $pcode,
            ];
            $id = $this->saveLocation('counties', $id, $values);
            $ids[$code] = $id;
        }

        return $ids;
    }

    private function importConstituencies(array $countyIds): array
    {
        $ids = [];
        foreach ($this->constituencies as $record) {
            $code = $this->sourceCode($record['code'], 'constituency code');
            $countyCode = $this->sourceCode($record['countyCode'], 'constituency county code');
            $countyId = $countyIds[$countyCode] ?? null;
            if ($countyId === null) {
                throw new RuntimeException('Cannot find imported parent county for constituency ' . $code . '.');
            }

            $name = $this->sourceText($record['name'], 'constituency name');
            $conditions = [
                ['official_code', $code],
                ['pcode', $this->sourceText($record['pcode'], 'constituency p-code')],
                ['county_id' => $countyId, 'name' => $name],
            ];
            foreach ($this->aliases($record) as $alias) {
                $conditions[] = ['county_id' => $countyId, 'name' => $alias];
            }
            $id = $this->findUniqueId('constituencies', $conditions);
            $id = $this->saveLocation('constituencies', $id, [
                'county_id' => $countyId,
                'official_code' => $code,
                'pcode' => $this->sourceText($record['pcode'], 'constituency p-code'),
                'name' => $name,
            ]);
            $ids[$code] = $id;
        }

        return $ids;
    }

    private function importWards(array $countyIds, array $constituencyIds): void
    {
        foreach ($this->wards as $record) {
            $code = $this->sourceCode($record['code'], 'ward code');
            $countyCode = $this->sourceCode($record['countyCode'], 'ward county code');
            $constituencyCode = $this->sourceCode(
                $record['constituencyCode'],
                'ward constituency code'
            );
            $countyId = $countyIds[$countyCode] ?? null;
            $constituencyId = $constituencyIds[$constituencyCode] ?? null;
            if ($countyId === null || $constituencyId === null) {
                throw new RuntimeException('Cannot resolve a source ward parent for code ' . $code . '.');
            }

            $name = $this->sourceText($record['name'], 'ward name');
            $conditions = [
                ['official_code', $code],
                ['constituency_id' => $constituencyId, 'name' => $name],
            ];
            foreach ($this->aliases($record) as $alias) {
                $conditions[] = ['constituency_id' => $constituencyId, 'name' => $alias];
            }
            $id = $this->findUniqueId('wards', $conditions);
            $this->saveLocation('wards', $id, [
                'county_id' => $countyId,
                'constituency_id' => $constituencyId,
                'official_code' => $code,
                'name' => $name,
            ]);
        }
    }

    private function saveLocation(string $table, ?int $id, array $values): int
    {
        if ($id === null) {
            $columns = array_keys($values);
            $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);
            $statement = $this->db->prepare(sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                $table,
                implode(', ', $columns),
                implode(', ', $placeholders)
            ));
            $statement->execute($values);
            return (int) $this->db->lastInsertId();
        }

        $assignments = [];
        foreach (array_keys($values) as $column) {
            $assignments[] = $column . ' = :' . $column;
        }
        $statement = $this->db->prepare(sprintf(
            'UPDATE %s SET %s WHERE id = :id',
            $table,
            implode(', ', $assignments)
        ));
        $statement->execute($values + ['id' => $id]);
        return $id;
    }

    private function findUniqueId(string $table, array $conditions): ?int
    {
        $allowedColumns = [
            'countries' => ['country_code', 'name'],
            'counties' => ['official_code', 'pcode', 'iso_code', 'county_code', 'name'],
            'constituencies' => ['official_code', 'pcode', 'county_id', 'name'],
            'wards' => ['official_code', 'constituency_id', 'name'],
        ];
        if (!isset($allowedColumns[$table])) {
            throw new RuntimeException('Invalid geography table.');
        }

        $matches = [];
        foreach ($conditions as $condition) {
            if (array_is_list($condition)) {
                [$column, $value] = $condition;
                $condition = [$column => $value];
            }
            foreach ($condition as $column => $value) {
                if (!in_array($column, $allowedColumns[$table], true)) {
                    throw new RuntimeException('Invalid geography match field.');
                }
            }
            $where = [];
            $parameters = [];
            foreach ($condition as $column => $value) {
                $parameter = 'value_' . count($parameters);
                $where[] = $column . ' = :' . $parameter;
                $parameters[$parameter] = $value;
            }
            $statement = $this->db->prepare(
                'SELECT id FROM ' . $table . ' WHERE ' . implode(' AND ', $where)
            );
            $statement->execute($parameters);
            foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $match) {
                $matches[(int) $match] = true;
            }
        }

        if (count($matches) > 1) {
            throw new RuntimeException(
                'Existing ' . $table . ' rows match more than one source record; no rows were changed.'
            );
        }

        return $matches === [] ? null : (int) array_key_first($matches);
    }

    private function validateDatabase(
        int $countryId,
        array $countyIds,
        array $constituencyIds
    ): void {
        $this->assertCount('countries', 1);
        $this->assertCount('counties', self::EXPECTED_COUNTS['counties']);
        $this->assertCount('constituencies', self::EXPECTED_COUNTS['constituencies']);
        $this->assertCount('wards', self::EXPECTED_COUNTS['wards']);

        $this->assertNoRows(
            'SELECT c.id FROM counties c LEFT JOIN countries p ON p.id = c.country_id WHERE p.id IS NULL',
            'A county has no valid country parent.'
        );
        $this->assertNoRows(
            'SELECT co.id FROM constituencies co LEFT JOIN counties c ON c.id = co.county_id WHERE c.id IS NULL',
            'A constituency has no valid county parent.'
        );
        $this->assertNoRows(
            'SELECT w.id FROM wards w LEFT JOIN constituencies co ON co.id = w.constituency_id
             LEFT JOIN counties c ON c.id = w.county_id
             WHERE co.id IS NULL OR c.id IS NULL OR co.county_id <> w.county_id',
            'A ward has missing or inconsistent constituency/county ancestry.'
        );
        $this->assertNoRows(
            'SELECT official_code FROM counties GROUP BY official_code HAVING official_code IS NULL OR COUNT(*) <> 1',
            'County official codes are missing or duplicated.'
        );
        $this->assertNoRows(
            'SELECT iso_code FROM counties GROUP BY iso_code HAVING iso_code IS NULL OR COUNT(*) <> 1',
            'County ISO codes are missing or duplicated.'
        );
        $this->assertNoRows(
            'SELECT pcode FROM counties GROUP BY pcode HAVING pcode IS NULL OR COUNT(*) <> 1',
            'County p-codes are missing or duplicated.'
        );
        $this->assertNoRows(
            'SELECT official_code FROM constituencies GROUP BY official_code HAVING official_code IS NULL OR COUNT(*) <> 1',
            'Constituency official codes are missing or duplicated.'
        );
        $this->assertNoRows(
            'SELECT pcode FROM constituencies GROUP BY pcode HAVING pcode IS NULL OR COUNT(*) <> 1',
            'Constituency p-codes are missing or duplicated.'
        );
        $this->assertNoRows(
            'SELECT official_code FROM wards GROUP BY official_code HAVING official_code IS NULL OR COUNT(*) <> 1',
            'Ward official codes are missing or duplicated.'
        );

        $country = $this->db->prepare(
            'SELECT id FROM countries WHERE id = :id AND name = :name AND country_code = :code'
        );
        $country->execute([
            'id' => $countryId,
            'name' => $this->country['name']['common'],
            'code' => $this->country['codes']['iso3166Alpha2'],
        ]);
        if (!$country->fetchColumn()) {
            throw new RuntimeException('The database country root is not the expected Kenya record.');
        }

        $checkCounty = $this->db->prepare(
            'SELECT id, country_id, name, iso_code, pcode
             FROM counties WHERE official_code = :code'
        );
        foreach ($this->counties as $record) {
            $code = $this->sourceCode($record['code'], 'county code');
            $id = $countyIds[$code] ?? null;
            $checkCounty->execute(['code' => $code]);
            $county = $checkCounty->fetch(PDO::FETCH_ASSOC);
            if (
                !$county ||
                (int) $county['id'] !== $id ||
                (int) $county['country_id'] !== $countryId ||
                $county['name'] !== $record['name'] ||
                $county['iso_code'] !== $record['isoCode'] ||
                $county['pcode'] !== $record['pcode']
            ) {
                throw new RuntimeException('Imported county code or attributes do not match the pinned source.');
            }
            $this->assertChildren(
                'constituencies',
                'county_id',
                $id,
                $this->expectedConstituencies($code),
                'constituencies for county ' . $record['name']
            );
        }

        $checkConstituency = $this->db->prepare(
            'SELECT id, county_id, name, pcode
             FROM constituencies WHERE official_code = :code'
        );
        foreach ($this->constituencies as $record) {
            $code = $this->sourceCode($record['code'], 'constituency code');
            $countyCode = $this->sourceCode($record['countyCode'], 'constituency county code');
            $id = $constituencyIds[$code] ?? null;
            $checkConstituency->execute(['code' => $code]);
            $constituency = $checkConstituency->fetch(PDO::FETCH_ASSOC);
            if (
                !$constituency ||
                (int) $constituency['id'] !== $id ||
                (int) $constituency['county_id'] !== ($countyIds[$countyCode] ?? 0) ||
                $constituency['name'] !== $record['name'] ||
                $constituency['pcode'] !== $record['pcode']
            ) {
                throw new RuntimeException('Imported constituency code or county ancestry does not match the pinned source.');
            }
            $this->assertChildren(
                'wards',
                'constituency_id',
                $id,
                $this->expectedWards($code),
                'wards for constituency ' . $record['name']
            );
        }

        $checkWard = $this->db->prepare(
            'SELECT county_id, constituency_id, name
             FROM wards WHERE official_code = :code'
        );
        foreach ($this->wards as $record) {
            $code = $this->sourceCode($record['code'], 'ward code');
            $countyCode = $this->sourceCode($record['countyCode'], 'ward county code');
            $constituencyCode = $this->sourceCode(
                $record['constituencyCode'],
                'ward constituency code'
            );
            $checkWard->execute(['code' => $code]);
            $ward = $checkWard->fetch(PDO::FETCH_ASSOC);
            if (
                !$ward ||
                (int) $ward['county_id'] !== ($countyIds[$countyCode] ?? 0) ||
                (int) $ward['constituency_id'] !== ($constituencyIds[$constituencyCode] ?? 0) ||
                $ward['name'] !== $record['name']
            ) {
                throw new RuntimeException('Imported ward code or parent ancestry does not match the pinned source.');
            }
        }
    }

    private function assertCount(string $table, int $expected): void
    {
        $count = (int) $this->db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        if ($count !== $expected) {
            throw new RuntimeException(sprintf(
                'Database has %d %s; expected exactly %d. Existing unmatched rows were retained; import rolled back.',
                $count,
                $table,
                $expected
            ));
        }
    }

    private function assertNoRows(string $query, string $message): void
    {
        if ($this->db->query($query)->fetchColumn() !== false) {
            throw new RuntimeException($message);
        }
    }

    private function assertChildren(
        string $table,
        string $parentColumn,
        ?int $parentId,
        int $expected,
        string $description
    ): void {
        if ($parentId === null) {
            throw new RuntimeException('Missing imported parent for ' . $description . '.');
        }
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $parentColumn . ' = :parent_id'
        );
        $statement->execute(['parent_id' => $parentId]);
        $actual = (int) $statement->fetchColumn();
        if ($actual !== $expected || $actual < 1) {
            throw new RuntimeException(sprintf(
                'Expected %d %s, found %d; import rolled back.',
                $expected,
                $description,
                $actual
            ));
        }
    }

    private function expectedConstituencies(string $countyCode): int
    {
        return count(array_filter(
            $this->constituencies,
            fn (array $record): bool =>
                $this->sourceCode($record['countyCode'], 'constituency county code') === $countyCode
        ));
    }

    private function expectedWards(string $constituencyCode): int
    {
        return count(array_filter(
            $this->wards,
            fn (array $record): bool =>
                $this->sourceCode($record['constituencyCode'], 'ward constituency code') === $constituencyCode
        ));
    }

    private function sourceCode(mixed $value, string $label): string
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[0-9]+\z/', (string) $value)) {
            throw new RuntimeException('Invalid ' . $label . ' in pinned source records.');
        }
        return (string) $value;
    }

    private function sourceText(mixed $value, string $label): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Invalid ' . $label . ' in pinned source records.');
        }
        return trim($value);
    }

    private function aliases(array $record): array
    {
        if (!isset($record['aliases']) || !is_array($record['aliases'])) {
            return [];
        }
        return array_values(array_filter(
            $record['aliases'],
            static fn (mixed $alias): bool => is_string($alias) && trim($alias) !== ''
        ));
    }

    private function assertUnique(array &$seen, string $value, string $label): void
    {
        if (isset($seen[$value])) {
            throw new RuntimeException('Duplicate ' . $label . ' in pinned source records: ' . $value . '.');
        }
        $seen[$value] = true;
    }

    private function findSourceRecord(array $records, string $key, string $value): array
    {
        foreach ($records as $record) {
            if (isset($record[$key]) && (string) $record[$key] === $value) {
                return $record;
            }
        }
        throw new RuntimeException('A parent record is missing from pinned source data.');
    }
}
