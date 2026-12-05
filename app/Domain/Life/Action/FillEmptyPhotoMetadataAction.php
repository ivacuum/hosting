<?php

namespace App\Domain\Life\Action;

use App\Domain\Life\Models\Photo;
use App\Domain\Life\PhotoMetadataField;

class FillEmptyPhotoMetadataAction
{
    /**
     * @param  array<value-of<PhotoMetadataField>, mixed>  $values
     * @return array<value-of<PhotoMetadataField>, mixed>
     */
    public function execute(Photo $photo, array $values): array
    {
        $filled = [];

        foreach (PhotoMetadataField::cases() as $field) {
            $value = $values[$field->value] ?? null;

            if ($value === null || $photo->getAttribute($field->column()) !== null) {
                continue;
            }

            $photo->setAttribute($field->column(), $value);
            $filled[$field->value] = $value;
        }

        if ($filled !== []) {
            $photo->save();
        }

        return $filled;
    }
}
