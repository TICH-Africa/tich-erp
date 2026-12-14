<?php

declare(strict_types=1);

use App\Models\Student;
use App\Services\StudentExamCardService;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$student = Student::query()->with(['applicant', 'program'])->first();
if (! $student) {
    fwrite(STDERR, "No student in database — skip PDF generation test.\n");
    exit(2);
}

$semesterId = (int) ($student->current_semester_id ?? 0);
if ($semesterId < 1) {
    fwrite(STDERR, "Student has no current_semester_id — skip.\n");
    exit(2);
}

$fakePdf = '%PDF-1.4 fake '.chr(0).chr(255).chr(192);
try {
    Cache::driver('database')->put('exam-card-smoke-test', $fakePdf, 60);
    $roundTrip = Cache::driver('database')->get('exam-card-smoke-test');
    echo 'db_cache_binary_intact='.(($roundTrip === $fakePdf) ? 'yes' : 'no').PHP_EOL;
} catch (Throwable $e) {
    echo 'db_cache_binary_intact=skipped ('.$e->getMessage().')'.PHP_EOL;
}

try {
    $bytes = app(StudentExamCardService::class)->cachedPdfBinary($student, $semesterId);
    echo 'pdf_bytes='.strlen($bytes).PHP_EOL;
    echo 'pdf_valid_header='.(str_starts_with($bytes, '%PDF') ? 'yes' : 'no').PHP_EOL;
    exit(str_starts_with($bytes, '%PDF') ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'pdf_error: '.$e->getMessage().PHP_EOL);
    exit(1);
}