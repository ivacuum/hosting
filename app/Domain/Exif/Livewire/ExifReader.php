<?php

namespace App\Domain\Exif\Livewire;

use App\Domain\Exif\DivideExifValueAction;
use App\Domain\Exif\GetExifValueForHumansAction;
use App\Domain\Exif\GetPointFromGpsDataAction;
use App\Domain\Exif\GetSpeedInMetersPerHourFromGpsDataAction;
use App\Domain\Exif\GetTakenAtFromExifDataAction;
use App\Domain\Exif\Jobs\DeleteTempLivewireFileJob;
use App\Domain\Exif\RateLimit\ExifReaderRateLimiter;
use App\Domain\Exif\ReadExifDataAction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ExifReader extends Component
{
    use WithFileUploads;

    #[Validate([
        'required',
        'max:20480',
    ])]
    #[Validate('mimetypes:image/jpeg', message: 'Не сможем прочитать этот файл. Пожалуйста, выберите изображение в формате JPEG.')]
    public TemporaryUploadedFile|string|null $image = null;

    public int $size = 0;
    public int $width = 0;
    public int $height = 0;
    public int|null $speedInKmPerHour = null;
    public int|null $gpsImageDirection = null;
    public bool $read = false;
    public array $data = [];
    public string|null $lat = null;
    public string|null $lon = null;
    public CarbonImmutable|null $date = null;

    public function render(): View
    {
        return view('livewire.exif-reader');
    }

    public function submit(
        GetPointFromGpsDataAction $getPointFromGpsData,
        GetSpeedInMetersPerHourFromGpsDataAction $getSpeedInMetersPerHourFromGpsData,
        GetTakenAtFromExifDataAction $getTakenAtFromExifData,
        ReadExifDataAction $readExifData,
        ExifReaderRateLimiter $rateLimiter,
    ): void {
        if ($this->image instanceof TemporaryUploadedFile && !$this->image->exists()) {
            $this->resetData();
            $this->image = null;

            throw ValidationException::withMessages([
                'image' => 'Файл уже удален с сервера. Загрузите его, пожалуйста, еще раз.',
            ]);
        }

        $this->validate();

        if ($rateLimiter->tooManyAttempts()) {
            $this->resetData();
            $this->image = null;

            throw ValidationException::withMessages(['image' => __('Достигнут ежечасный лимит чтения файлов. Видимо, большой наплыв желающих воспользоваться сервисом. Продолжить читать файлы можно будет через час.')]);
        }

        try {
            $this->data = $readExifData->execute($this->image->getRealPath());
            $this->read = true;
            $this->date = $getTakenAtFromExifData->execute($this->data);
            $point = $getPointFromGpsData->execute($this->data);
            $this->lat = $point?->lat;
            $this->lon = $point?->lon;
            $gpsImageDirection = app(DivideExifValueAction::class)->execute($this->data['GPSImgDirection'] ?? '');
            $this->gpsImageDirection = $gpsImageDirection === null ? null : (int) $gpsImageDirection;
            $speedInMetersPerHour = $getSpeedInMetersPerHourFromGpsData->execute($this->data);
            $this->speedInKmPerHour = $speedInMetersPerHour === null ? null : (int) round($speedInMetersPerHour / 1000);

            unset(
                $this->data['COMPUTED'],
                $this->data['SectionsFound'],
                $this->data['MimeType'],
                $this->data['FileType'],
                $this->data['FileSize'],
                $this->data['FileDateTime'],
                $this->data['FileName'],
            );
        } catch (\Throwable $e) {
            $this->addError('image', $e->getMessage());
            $this->lat = $this->lon = null;
            $this->data = [];
            $this->date = null;
            $this->size = $this->width = $this->height = 0;
            $this->speedInKmPerHour = null;
            $this->gpsImageDirection = null;
        }

        $this->size = $this->image->getSize();
        [$this->width, $this->height] = getimagesize($this->image->getRealPath()) ?: [0, 0];
    }

    public function updatedImage(): void
    {
        $this->resetData();

        if ($this->image instanceof TemporaryUploadedFile) {
            dispatch(new DeleteTempLivewireFileJob($this->image->getFilename()));
        }
    }

    public function valueForHumans(string $key, int|array|string|null $value): string
    {
        return app(GetExifValueForHumansAction::class)->execute($key, $value);
    }

    private function resetData(): void
    {
        $this->lat = $this->lon = null;
        $this->data = [];
        $this->date = null;
        $this->read = false;
        $this->size = $this->width = $this->height = 0;
        $this->speedInKmPerHour = null;
        $this->gpsImageDirection = null;
    }
}
