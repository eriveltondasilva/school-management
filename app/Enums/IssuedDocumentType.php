<?php

declare(strict_types=1);

namespace App\Enums;

enum IssuedDocumentType: string
{
    case ReportCard = 'report_card';
    case Transcript = 'transcript';
}
