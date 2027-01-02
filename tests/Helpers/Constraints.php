<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Assert;

/*
| Database constraint assertions.
|
| They run a statement and expect PostgreSQL to reject it with a given SQLSTATE, optionally naming
| the constraint or index in the message. Pair them with the inserts in Inserts.php.
*/

// A failed statement aborts the transaction that RefreshDatabase keeps open on PostgreSQL.
// The nested transaction becomes a savepoint, so the test can keep using the connection.
function expectDatabaseRejection(string $sqlState, callable $statement, ?string $constraint = null): void
{
    try {
        DB::transaction(fn () => $statement());
    } catch (QueryException $exception) {
        expect($exception->getCode())->toBe($sqlState);

        if ($constraint !== null) {
            expect($exception->getMessage())->toContain($constraint);
        }

        return;
    }

    Assert::fail('The database accepted a statement that it should have rejected.');
}

function expectUniqueViolation(callable $statement, ?string $index = null): void
{
    expectDatabaseRejection('23505', $statement, $index);
}

function expectForeignKeyViolation(callable $statement): void
{
    expectDatabaseRejection('23503', $statement);
}

// ON DELETE RESTRICT (restrictOnDelete) reports 23001, not the 23503 of an insert that breaks a foreign key.
function expectRestrictViolation(callable $statement, ?string $constraint = null): void
{
    expectDatabaseRejection('23001', $statement, $constraint);
}

function expectCheckViolation(callable $statement, ?string $constraint = null): void
{
    expectDatabaseRejection('23514', $statement, $constraint);
}
