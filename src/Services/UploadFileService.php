<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadFileService
{
    private string $directoryImage;
    private EntityManagerInterface $entityManager;

    public function __construct(string $directoryImage, EntityManagerInterface $entityManager)
    {
        $this->directoryImage = $directoryImage;
        $this->entityManager = $entityManager;
    }

    public function upload(UploadedFile $file)
    {
        $fileName = md5(uniqid()) . '.' . $file->guessExtension();
        $file->move($this->directoryImage, $fileName);
        return $fileName;
    }

    public function removeImage($image)
    {
        $filename = $this->directoryImage . '/' . $image->getUrl();
        if (file_exists($filename)) {
            unlink($filename);
        }

        $this->entityManager->remove($image);
    }
}
