<?php

namespace App\Services;

use App\DTO\CategoryCreateDTO;
use App\Models\Category;
use App\Repositories\CategoryRepository;
use Illuminate\Support\Collection;

class CategoryService
{

    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    )
    {
    }

    public function create(CategoryCreateDTO $categoryCreateDTO): Category
    {
        return $this->categoryRepository->create($categoryCreateDTO->name, $categoryCreateDTO->number, $categoryCreateDTO->isTeam, $categoryCreateDTO->competitionId, $categoryCreateDTO->disciplineId);
    }

    public function get(int $competitionId, array $categoryWords): Collection
    {
        return $this->categoryRepository->getByName($competitionId, $categoryWords);
    }
}
