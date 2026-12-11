<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoryRepository;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class CategoryService
{
    public function __construct(private CategoryRepository $categories)
    {
    }

    public function list(): array
    {
        return $this->categories->all();
    }

    public function listWithStatus(): array
    {
        return $this->categories->allWithStatus();
    }

    public function create(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Category names must contain between 1 and 120 characters.');
        }
        try {
            if (!$this->categories->create($name)) {
                throw new RuntimeException('Unable to create category.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('That category already exists.');
            }
            throw $exception;
        }
    }

    public function archive(string $id): void
    {
        $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($categoryId === false || !$this->categories->archive($categoryId)) {
            throw new InvalidArgumentException('The selected category could not be archived.');
        }
    }

    public function unarchive(string $id): void
    {
        $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($categoryId === false || !$this->categories->unarchive($categoryId)) {
            throw new InvalidArgumentException('The selected category could not be reactivated.');
        }
    }

    public function rename(string $id, string $name): void
    {
        $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim($name);
        if ($categoryId === false || $name === '' || mb_strlen($name, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Category names must contain between 1 and 120 characters.');
        }
        try {
            if (!$this->categories->rename($categoryId, $name)) {
                throw new InvalidArgumentException('The selected category could not be updated.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('That category already exists.');
            }
            throw $exception;
        }
    }
}