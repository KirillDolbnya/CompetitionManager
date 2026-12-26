<?php

namespace App\Exceptions;

use App\Enums\ImportFileType;
use Exception;

class CompetitionImportException extends Exception
{
    public function __construct(
        private readonly ImportFileType $fileType,
        private readonly array $errors,
    )
    {
        parent::__construct('Эксель файл содержит ошибки');
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function fileType(): ImportFileType
    {
        return $this->fileType;
    }
}
