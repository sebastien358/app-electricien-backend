<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadFileService
{
    private string $directoryImage;

    public function __construct(string $directoryImage)
    {
        $this->directoryImage = $directoryImage;
    }

    public function upload(UploadedFile $file)
    {
        $fileName = md5(uniqid()) . '.' . $file->guessExtension();
        $file->move($this->directoryImage, $fileName);
        return $fileName;
    }
}
