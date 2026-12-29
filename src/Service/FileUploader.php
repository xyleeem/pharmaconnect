<?php
namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(
        private string $targetDirectory,
        private SluggerInterface $slugger
    ) {}

    public function upload(UploadedFile $file): string
    {
        $safe = $this->slugger->slug(
            pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)
        );
        $name = $safe . '-' . uniqid() . '.' . $file->guessExtension();
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($file->guessExtension(), $allowed)) {
            throw new FileException('Extension non autorisée');
        }
        $file->move($this->targetDirectory, $name);
        return $name;
    }
}