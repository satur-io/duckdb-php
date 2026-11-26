<?php

declare(strict_types=1);

namespace Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Saturio\DuckDB\DuckDB;
use Saturio\DuckDB\Exception\BindValueException;
use Saturio\DuckDB\Exception\PreparedStatementExecuteException;
use Saturio\DuckDB\Type\Blob;
use Saturio\DuckDB\Type\Date;
use Saturio\DuckDB\Type\Time;
use Saturio\DuckDB\Type\Timestamp;
use Saturio\DuckDB\Type\Type;
use Saturio\DuckDB\Type\UUID;

class PreparedStatementTest extends TestCase
{
    private DuckDB $db;

    protected function setUp(): void
    {
        $this->db = DuckDB::create();

        $this->db->query('CREATE TABLE test_data (i INTEGER, b BOOL, f FLOAT);');
        $this->db->query('INSERT INTO test_data VALUES (3, true, 1.1), (5, true, 1.2), (3, false, 1.1), (3, null, 1.2);');
    }

    public function testPreparedStatementNamedParameter(): void
    {
        $expectedResult = [[3, true, 1.1], [5, true, 1.2]];
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_data WHERE b = $bool_value');
        $preparedStatement->bindParam('bool_value', true);
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEqualsWithDelta($expectedResult, $arrayResult, delta: 0.0000001);
    }

    public function testPreparedStatementNamedParameterInvalid(): void
    {
        $this->expectException(BindValueException::class);
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_data WHERE b = $bool_value');
        $preparedStatement->bindParam('invalid', true);
    }

    public function testPreparedStatementBool(): void
    {
        $expectedResult = [[3, true, 1.1], [5, true, 1.2]];
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_data WHERE b = $1');
        $preparedStatement->bindParam(1, true);
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEqualsWithDelta($expectedResult, $arrayResult, delta: 0.0000001);
    }

    public function testPreparedStatementInt(): void
    {
        $expectedResult = [[3, true, 1.1], [3, false, 1.1], [3, null, 1.2]];
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_data WHERE i = ?');
        $preparedStatement->bindParam(1, 3);
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEqualsWithDelta($expectedResult, $arrayResult, delta: 0.0000001);
    }

    public function testPreparedStatementFloat(): void
    {
        $expectedResult = [[3, true, 1.1], [3, false, 1.1]];
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_data WHERE f = ?');
        $preparedStatement->bindParam(1, 1.1);
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEqualsWithDelta($expectedResult, $arrayResult, delta: 0.0000001);
    }

    public function testPreparedStatementString(): void
    {
        $this->db->query('CREATE TABLE test_string (i INTEGER, s VARCHAR);');
        $this->db->query("INSERT INTO test_string VALUES (3, 'Hello'), (5, 'Duck'), (3, ''), (3, null);");

        $expectedResult = [[5, 'Duck']];

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_string WHERE s = ?');
        $preparedStatement->bindParam(1, 'Duck');
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEquals($expectedResult, $arrayResult);
    }

    public function testPreparedStatementDate(): void
    {
        $this->db->query('CREATE TABLE test_date (i INTEGER, d DATE);');
        $this->db->query("INSERT INTO test_date VALUES (3, '2024-07-07'), (5, '1521-04-23'), (3, null);");

        $expectedResult = [[5, new Date(1521, 04, 23)]];

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_date WHERE d = ?');
        $preparedStatement->bindParam(1, new Date(1521, 04, 23));
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEquals($expectedResult, $arrayResult);
    }

    public function testPreparedStatementTime(): void
    {
        $this->db->query('CREATE TABLE test_time (i INTEGER, t TIME);');
        $this->db->query("INSERT INTO test_time VALUES (3, '3:50:20.56200'), (5, '3:50:20.56201'), (3, null);");

        $expectedResult = [[5, new Time(3, 50, 20, microseconds: 56201)]];

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_time WHERE t = ?');
        $preparedStatement->bindParam(1, new Time(3, 50, 20, microseconds: 56201));
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEquals($expectedResult, $arrayResult);
    }

    public function testPreparedStatementTimestamp(): void
    {
        $this->db->query('CREATE TABLE test_timestamp (i INTEGER, t TIMESTAMP);');
        $this->db->query("INSERT INTO test_timestamp VALUES (3, '2024-12-31 3:50:20.56200'), (5, '2024-12-31 3:50:20.56201'), (3, null);");

        $expectedResult = [[
            5,
            new Timestamp(
                new Date(2024, 12, 31),
                new Time(3, 50, 20, microseconds: 56201),
            ),
        ]];

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_timestamp WHERE t = ?');
        $preparedStatement->bindParam(
            1,
            new Timestamp(
                new Date(2024, 12, 31),
                new Time(3, 50, 20, microseconds: 56201),
            )
        );
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEquals($expectedResult, $arrayResult);
    }

    public function testPreparedStatementTimestampNs(): void
    {
        $this->db->query('CREATE TABLE test_timestamp (i INTEGER, t TIMESTAMP_NS);');
        $this->db->query("INSERT INTO test_timestamp VALUES (3, '2024-12-31 3:50:20.562010001'), (5, '2024-12-31 3:50:20.56201'), (3, null);");

        $expectedResult = [[
            3,
            new Timestamp(
                new Date(2024, 12, 31),
                new Time(3, 50, 20, nanoseconds: 562010001),
            ),
        ]];

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_timestamp WHERE t = ?');
        $preparedStatement->bindParam(
            1,
            new Timestamp(
                new Date(2024, 12, 31),
                new Time(3, 50, 20, nanoseconds: 562010001),
            ),
            Type::DUCKDB_TYPE_TIMESTAMP_NS,
        );
        $result = $preparedStatement->execute();

        $arrayResult = iterator_to_array($result->rows());

        $this->assertEquals($expectedResult, $arrayResult);
    }

    public function testPreparedStatementTimestampTzNs(): void
    {
        $this->db->query("SET TimeZone = 'UTC';");
        $this->db->query('CREATE TABLE test_timestamp_tz_ns (i INTEGER, t TIMESTAMPTZ_NS);');
        $this->db->query("INSERT INTO test_timestamp_tz_ns VALUES (3, '2024-12-31 03:50:20.562010001+00'), (5, '2024-12-31 03:50:20.56201+00'), (3, null);");

        $timestamp = new Timestamp(
            new Date(2024, 12, 31),
            new Time(3, 50, 20, nanoseconds: 562010001, isTimeZoned: true),
        );

        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_timestamp_tz_ns WHERE t = ?');
        $preparedStatement->bindParam(1, $timestamp, Type::DUCKDB_TYPE_TIMESTAMP_TZ_NS);
        $result = $preparedStatement->execute();

        $this->assertEquals([[3, $timestamp]], iterator_to_array($result->rows()));
    }

    public function testPreparedStatementBlob(): void
    {
        $this->db->query('CREATE TABLE test_blob (i INTEGER, b BLOB);');
        $expectedValues = [3, '123\xAA\xAB\xAC'];

        $this->db->query("INSERT INTO test_blob VALUES (3, '123\\xAA\\xAB\\xAC'), (5, '123\\xAA\\xAB\\xAC\\xAD'), (3, null);");
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_blob WHERE b = ?');
        $preparedStatement->bindParam(1, Blob::fromHexEncodedString('123\\xAA\\xAB\\xAC'));
        $result = $preparedStatement->execute();

        $row = $result->rows()->current();
        $this->assertEquals($expectedValues, $row);
    }

    public function testDecimal(): void
    {
        $this->db->query('CREATE TABLE test_decimal (i INTEGER, d DECIMAL);');
        $expectedValues = [3, 12.3];

        $this->db->query('INSERT INTO test_decimal VALUES (3, 12.3), (5, 12.4), (3, null);');
        $preparedStatement = $this->db->preparedStatement('SELECT * FROM test_decimal WHERE d = ?');
        $preparedStatement->bindParam(1, 12.3, Type::DUCKDB_TYPE_DECIMAL);
        $result = $preparedStatement->execute();

        $row = $result->rows()->current();
        $this->assertEquals($expectedValues, $row);
    }

    public function testNull(): void
    {
        $this->db->query('CREATE TABLE test_null (i INTEGER NULL);');
        $expectedValues = [null];

        $preparedStatement = $this->db->preparedStatement('INSERT INTO test_null VALUES (?);');
        $preparedStatement->bindParam(1, null);
        $preparedStatement->execute();

        $result = $this->db->query('SELECT * FROM test_null');

        $row = $result->rows()->current();
        $this->assertEquals($expectedValues, $row);
    }

    #[DataProvider('inferredTypesProvider')]
    public function testInferredType(mixed $value): void
    {
        $stmt = $this->db->preparedStatement('SELECT ?');
        $stmt->bindParam(1, $value);
        $result = $stmt->execute();

        $this->assertEquals([$value], ...$result->rows());
    }

    public static function inferredTypesProvider(): array
    {
        return [
            'bool' => [true],
            'integer' => [1],
            'float' => [1.0],
            'varchar' => ['quack'],
            'date' => [new Date(1521, 4, 23)],
            'time' => [new Time(1, 2, 3)],
            'timestamp' => [new Timestamp(new Date(1521, 4, 23), new Time(1, 2, 3))],
            'uuid' => [new UUID('00000000-0000-0000-0000-000000000000')],
            'blob' => [new Blob('bytes')],
            'null' => [null],
        ];
    }

    public function testError(): void
    {
        $this->expectException(PreparedStatementExecuteException::class);
        $this->expectExceptionMessageMatches("/^Catalog Error\: Table with name non\_existing\_table does not exist\!/");
        $this->db->preparedStatement('DROP TABLE non_existing_table');
    }

    public function testErrorNonExistingDatabase(): void
    {
        $this->expectException(PreparedStatementExecuteException::class);
        $this->expectExceptionMessageMatches("/^Catalog Error\: SET schema\: No catalog \+ schema named \"hello\" found./");
        $smtp = $this->db->preparedStatement('USE hello');
        $smtp->execute();
    }
}
