<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuthorRepository;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class AuthorService
{
    public function __construct(private AuthorRepository $authors)
    {
    }

    public function list(): array
    {
        return $this->authors->all();
    }

    public function listWithStatus(): array
    {
        return $this->authors->allWithStatus();
    }

    public function create(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name, 'UTF-8') > 180) {
            throw new InvalidArgumentException('Author names must contain between 1 and 180 characters.');
        }
        try {
            if (!$this->authors->create($name)) {
                throw new RuntimeException('Unable to create author.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('That author already exists.');
            }
            throw $exception;
        }
    }

    public function archive(string $id): void
    {
        $authorId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($authorId === false || !$this->authors->archive($authorId)) {
            throw new InvalidArgumentException('The selected author could not be archived.');
        }
    }

    public function unarchive(string $id): void
    {
        $authorId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($authorId === false || !$this->authors->unarchive($authorId)) {
            throw new InvalidArgumentException('The selected author could not be reactivated.');
        }
    }

    public function rename(string $id, string $name): void
    {
        $authorId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim($name);
        if ($authorId === false || $name === '' || mb_strlen($name, 'UTF-8') > 180) {
            throw new InvalidArgumentException('Author names must contain between 1 and 180 characters.');
        }
        try {
            if (!$this->authors->rename($authorId, $name)) {
                throw new InvalidArgumentException('The selected author could not be updated.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('That author already exists.');
            }
            throw $exception;
        }
    }
}