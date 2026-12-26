<?php

namespace App\Jobs;

use App\Models\RecruitmentDocument;
use App\Services\Recruitment\CvExtractionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExtractRecruitmentDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 20;

    public function __construct(
        public int $documentId
    ) {}

    public function handle(CvExtractionService $extractionService): void
    {
        $document = RecruitmentDocument::query()->find($this->documentId);
        if (!$document) {
            return;
        }

        $extractionService->extract($document);
    }
}
