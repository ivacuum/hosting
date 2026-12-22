<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class AcpThumbnailStoreForm extends FormRequest
{
    public readonly UploadedFile $file;

    public function rules(): array
    {
        return [
            'file' => ['required', 'file'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $file = $this->file('file');

        if (!$file instanceof UploadedFile) {
            throw new \UnexpectedValueException('Expected a single uploaded file.');
        }

        $this->file = $file;
    }
}
