<?php

namespace App\Observers;

use App\Models\PdfFile;
use App\Services\UniFlowAiSync;

class PdfFileObserver
{
    public function __construct(private UniFlowAiSync $sync) {}

    public function saved(PdfFile $file): void
    {
        if ($file->wasRecentlyCreated || $file->wasChanged('path')) {
            $this->sync->ingestFile($file);
        }
    }

    public function deleted(PdfFile $file): void
    {
        $this->sync->removeFile($file);
    }
}
