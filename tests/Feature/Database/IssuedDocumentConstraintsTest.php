<?php

declare(strict_types=1);

use App\Models\Enrollment;
use App\Models\IssuedDocument;
use App\Support\CurrentTeam;
use App\Support\VerificationCode;
use Illuminate\Support\Facades\DB;

function insertIssuedDocument(int $teamId, int $studentId, array $overrides = []): int
{
    return DB::table('issued_documents')->insertGetId([
        'team_id' => $teamId,
        'type' => 'transcript',
        'student_id' => $studentId,
        'issued_by' => $overrides['issued_by'] ?? insertUser(),
        'issued_at' => now(),
        'snapshot' => '{}',
        'verification_code' => VerificationCode::generate(),
        'file_path' => 'documents/example.pdf',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertDocumentScenario(): array
{
    $scenario = insertClassroomScenario();
    $scenario['studentId'] = (int) DB::table('enrollments')->where('id', $scenario['enrollmentId'])->value('student_id');

    return $scenario;
}

test('aceita histórico, boletim anual e boletim de período', function (): void {
    ['teamId' => $teamId, 'studentId' => $studentId, 'enrollmentId' => $enrollmentId, 'periodId' => $periodId] = insertDocumentScenario();

    insertIssuedDocument($teamId, $studentId);
    insertIssuedDocument($teamId, $studentId, ['type' => 'report_card', 'enrollment_id' => $enrollmentId]);
    insertIssuedDocument($teamId, $studentId, [
        'type' => 'report_card',
        'enrollment_id' => $enrollmentId,
        'academic_period_id' => $periodId,
    ]);

    expect(DB::table('issued_documents')->count())->toBe(3);
});

test('boletim exige matrícula e histórico não a aceita', function (): void {
    ['teamId' => $teamId, 'studentId' => $studentId, 'enrollmentId' => $enrollmentId] = insertDocumentScenario();

    expectCheckViolation(
        fn () => insertIssuedDocument($teamId, $studentId, ['type' => 'report_card']),
        'issued_documents_enrollment_check',
    );
    expectCheckViolation(
        fn () => insertIssuedDocument($teamId, $studentId, ['enrollment_id' => $enrollmentId]),
        'issued_documents_enrollment_check',
    );
});

test('histórico não tem período', function (): void {
    ['teamId' => $teamId, 'studentId' => $studentId, 'periodId' => $periodId] = insertDocumentScenario();

    expectCheckViolation(
        fn () => insertIssuedDocument($teamId, $studentId, ['academic_period_id' => $periodId]),
        'issued_documents_period_check',
    );
});

test('a matrícula precisa ser do mesmo aluno', function (): void {
    ['teamId' => $teamId, 'enrollmentId' => $enrollmentId] = insertDocumentScenario();
    $otherStudentId = insertStudent($teamId);

    expectForeignKeyViolation(fn () => insertIssuedDocument($teamId, $otherStudentId, [
        'type' => 'report_card',
        'enrollment_id' => $enrollmentId,
    ]));
});

test('aluno e período precisam ser da mesma escola', function (): void {
    $school = insertDocumentScenario();
    $otherSchool = insertDocumentScenario();

    expectForeignKeyViolation(fn () => insertIssuedDocument($school['teamId'], $otherSchool['studentId']));
    expectForeignKeyViolation(fn () => insertIssuedDocument($school['teamId'], $school['studentId'], [
        'type' => 'report_card',
        'enrollment_id' => $school['enrollmentId'],
        'academic_period_id' => $otherSchool['periodId'],
    ]));
});

test('o código de verificação é único entre escolas', function (): void {
    $school = insertDocumentScenario();
    $otherSchool = insertDocumentScenario();
    insertIssuedDocument($school['teamId'], $school['studentId'], ['verification_code' => '7K3M9QXD2HVA']);

    expectUniqueViolation(
        fn () => insertIssuedDocument($otherSchool['teamId'], $otherSchool['studentId'], ['verification_code' => '7K3M9QXD2HVA']),
        'issued_documents_verification_code_unique',
    );
});

test('o código de verificação segue o alfabeto de Crockford', function (): void {
    ['teamId' => $teamId, 'studentId' => $studentId] = insertDocumentScenario();

    expectCheckViolation(
        fn () => insertIssuedDocument($teamId, $studentId, ['verification_code' => 'ILOU00000000']),
        'issued_documents_verification_code_check',
    );
});

test('o model gera o código e a factory monta o boletim na escola da matrícula', function (): void {
    ['teamId' => $teamId, 'enrollmentId' => $enrollmentId] = insertDocumentScenario();

    app(CurrentTeam::class)->runAs($teamId, function () use ($teamId, $enrollmentId): void {
        $enrollment = Enrollment::query()->findOrFail($enrollmentId);
        $document = IssuedDocument::factory()->reportCard($enrollment)->create();

        expect($document->team_id)->toBe($teamId)
            ->and($document->verification_code)->toMatch('/^[0-9A-HJKMNP-TV-Z]{12}$/');
    });
});

test('o tipo do documento é válido e quem emitiu não pode ser apagado', function (): void {
    ['teamId' => $teamId, 'studentId' => $studentId] = insertDocumentScenario();

    expectCheckViolation(fn () => insertIssuedDocument($teamId, $studentId, ['type' => 'diploma']), 'issued_documents_type_check');

    $userId = insertUser();
    insertIssuedDocument($teamId, $studentId, ['issued_by' => $userId]);

    expectRestrictViolation(fn () => DB::table('users')->where('id', $userId)->delete(), 'issued_documents_issued_by_foreign');
});
