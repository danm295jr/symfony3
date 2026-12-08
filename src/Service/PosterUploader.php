<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Работа с файловой системой: сохранение и удаление постеров.
 * Файлы лежат в public/uploads/posters, в БД хранится только имя файла.
 */
class PosterUploader
{
    public function __construct(
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%/public/uploads/posters')]
        private readonly string $targetDirectory,
    ) {
    }

    /**
     * Сохраняет файл под случайным именем и возвращает это имя.
     * Оригинальное имя не используется — так нет коллизий и небезопасных символов.
     *
     * @throws \Symfony\Component\HttpFoundation\File\Exception\FileException
     */
    public function upload(UploadedFile $file): string
    {
        $this->filesystem->mkdir($this->targetDirectory);

        $extension = $file->guessExtension() ?: 'bin';
        $fileName = bin2hex(random_bytes(12)) . '.' . $extension;

        $file->move($this->targetDirectory, $fileName);

        return $fileName;
    }

    /** Удаляет файл постера, если он существует. */
    public function remove(?string $fileName): void
    {
        if ($fileName === null || $fileName === '') {
            return;
        }

        // basename() защищает от выхода за пределы папки загрузок
        $path = $this->targetDirectory . '/' . basename($fileName);

        if ($this->filesystem->exists($path)) {
            $this->filesystem->remove($path);
        }
    }
}
