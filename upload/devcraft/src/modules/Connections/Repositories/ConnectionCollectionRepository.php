<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Repositories;

use DevCraft\Core\Abstracts\AbstractRepository;
use DevCraft\Modules\Connections\Models\ConnectionCollection;

/**
 * Репозиторий сборок связей.
 */
final class ConnectionCollectionRepository extends AbstractRepository {

	public function findOneById(int $id): ?ConnectionCollection {
		/** @var ConnectionCollection|null $entity */
		$entity = $this->select()->where('id', $id)->fetchOne();

		return $entity;
	}

	/**
	 * Сборки по списку id (один запрос).
	 *
	 * @param list<int> $ids
	 * @return array<int, ConnectionCollection>
	 */
	public function mapByIds(array $ids): array {
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

		if($ids === []) {
			return [];
		}

		/** @var list<ConnectionCollection> $rows */
		$rows = $this->select()->where('id', 'in', $ids)->fetchAll();
		$map  = [];

		foreach($rows as $row) {
			$map[$row->id()] = $row;
		}

		return $map;
	}

	/**
	 * @return list<ConnectionCollection>
	 */
	public function findAllOrdered(): array {
		/** @var list<ConnectionCollection> $items */
		$items = $this->select()
			->orderBy('sort_order', 'ASC')
			->orderBy('id', 'ASC')
			->fetchAll();

		return $items;
	}

	/**
	 * Поиск сборок по названию (пустой запрос — первые N по порядку).
	 *
	 * @return list<ConnectionCollection>
	 */
	public function searchByTitle(string $query, int $limit = 50): array {
		$limit = max(1, min(100, $limit));
		$query = trim($query);

		if($query === '') {
			/** @var list<ConnectionCollection> $ordered */
			$ordered = $this->select()
				->orderBy('sort_order', 'ASC')
				->orderBy('id', 'ASC')
				->limit($limit)
				->fetchAll();

			return $ordered;
		}

		$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';

		/** @var list<ConnectionCollection> $items */
		$items = $this->select()
			->where('title', 'like', $like)
			->orderBy('sort_order', 'ASC')
			->orderBy('id', 'ASC')
			->limit($limit)
			->fetchAll();

		return $items;
	}

	public function nextSortOrder(): int {
		$max = 0;

		foreach($this->findAllOrdered() as $row) {
			$max = max($max, $row->sort_order);
		}

		return $max + 1;
	}

}
