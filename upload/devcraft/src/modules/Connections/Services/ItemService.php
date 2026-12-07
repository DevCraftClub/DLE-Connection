<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Services;

use DevCraft\Core\Application;
use DevCraft\Core\Http\JsonResponse;
use DevCraft\Modules\Connections\Models\ConnectionItem;

/**
 * Доменная логика элементов сборок.
 */
final class ItemService {

	/** Временный collection_id при обмене слотов (без FK в схеме). */
	private const PARK_COLLECTION_BASE = 2_100_000_000;

	public function __construct(
		private readonly CollectionService $collections = new CollectionService(),
	) {}

	public function add(
		int $collectionId,
		int $newsId,
		string $relationType = '',
		bool $isVisible = true,
	): ConnectionItem {
		if($collectionId <= 0 || $newsId <= 0) {
			JsonResponse::abort(
				__('Ошибка'),
				__('Некорректные параметры элемента'),
				'validation_failed',
				422,
			);
		}

		$collection = $this->collections->collectionsRepo()->findOneById($collectionId);

		if($collection === null) {
			JsonResponse::abort(
				__('Ошибка'),
				__('Сборка не найдена'),
				'not_found',
				404,
			);
		}

		if($this->collections->itemsRepo()->findByCollectionAndNews($collectionId, $newsId) !== null) {
			JsonResponse::abort(
				__('Ошибка'),
				__('Новость уже есть в этой сборке'),
				'duplicate',
				409,
			);
		}

		$item                 = new ConnectionItem();
		$item->collection_id  = $collectionId;
		$item->news_id        = $newsId;
		$item->relation_type  = trim($relationType);
		$item->is_visible     = $isVisible;
		$item->sort_order     = $this->collections->itemsRepo()->nextSortOrder($collectionId);
		$this->collections->itemsRepo()->saveEntity($item);

		return $item;
	}

	public function update(
		ConnectionItem $item,
		?string $relationType = null,
		?bool $isVisible = null,
		?int $newsId = null,
	): ConnectionItem {
		if($newsId !== null) {
			$newsId = (int) $newsId;

			if($newsId <= 0) {
				JsonResponse::abort(
					__('Ошибка'),
					__('Некорректный идентификатор новости'),
					'validation_failed',
					422,
				);
			}

			if($newsId !== $item->news_id) {
				$exists = $this->collections->itemsRepo()->findByCollectionAndNews(
					$item->collection_id,
					$newsId,
				);

				if($exists !== null && $exists->id() !== $item->id()) {
					JsonResponse::abort(
						__('Ошибка'),
						__('Новость уже есть в этой сборке'),
						'duplicate',
						409,
					);
				}

				$item->news_id = $newsId;
			}
		}

		if($relationType !== null) {
			$item->relation_type = trim($relationType);
		}

		if($isVisible !== null) {
			$item->is_visible = $isVisible;
		}

		$this->collections->itemsRepo()->saveEntity($item);

		return $item;
	}

	public function delete(ConnectionItem $item): void {
		$this->collections->itemsRepo()->deleteEntity($item);
	}

	public function toggleVisibility(ConnectionItem $item): ConnectionItem {
		$item->is_visible = !$item->is_visible;
		$this->collections->itemsRepo()->saveEntity($item);

		return $item;
	}

	/**
	 * Клонирует элемент в целевую сборку (по умолчанию — та же, если нет конфликта уникальности).
	 */
	public function duplicate(ConnectionItem $source, ?int $targetCollectionId = null): ConnectionItem {
		$target = $targetCollectionId ?? $source->collection_id;

		return $this->add(
			$target,
			$source->news_id,
			$source->relation_type,
			$source->is_visible,
		);
	}

	/**
	 * Перестановка / перенос элементов.
	 *
	 * @param list<array{id:int, collection_id:int}> $rows
	 * @return list<int> Затронутые collection_id (источник и цель)
	 */
	public function reorder(array $rows): array {
		$orderByCollection = [];
		$touched           = [];
		$batchTargets      = [];
		$prepared          = [];
		$claimedNews       = [];

		foreach($rows as $row) {
			$id           = (int) ($row['id'] ?? 0);
			$collectionId = (int) ($row['collection_id'] ?? 0);

			if($id <= 0 || $collectionId <= 0) {
				continue;
			}

			$item = $this->collections->itemsRepo()->findOneById($id);

			if($item === null) {
				continue;
			}

			$batchTargets[$id] = $collectionId;
			$prepared[]        = [
				'item'          => $item,
				'collection_id' => $collectionId,
			];
		}

		foreach($prepared as $entry) {
			$item         = $entry['item'];
			$collectionId = $entry['collection_id'];
			$newsId       = (int) $item->news_id;

			$touched[$item->collection_id] = true;
			$touched[$collectionId]        = true;

			$prevClaim = $claimedNews[$collectionId][$newsId] ?? null;

			if($prevClaim !== null && $prevClaim !== $item->id()) {
				JsonResponse::abort(
					__('Ошибка'),
					__('Новость уже есть в целевой сборке'),
					'duplicate',
					409,
				);
			}

			$claimedNews[$collectionId][$newsId] = $item->id();

			if($item->collection_id === $collectionId) {
				continue;
			}

			$exists = $this->collections->itemsRepo()->findByCollectionAndNews(
				$collectionId,
				$newsId,
			);

			if($exists === null || $exists->id() === $item->id()) {
				continue;
			}

			$existsTarget = $batchTargets[$exists->id()] ?? $exists->collection_id;

			if($existsTarget === $collectionId) {
				JsonResponse::abort(
					__('Ошибка'),
					__('Новость уже есть в целевой сборке'),
					'duplicate',
					409,
				);
			}
		}

		$itemsRepo = $this->collections->itemsRepo();

		Application::instance()->database()->connection()->transaction(function () use (
			$prepared,
			&$orderByCollection,
			$itemsRepo,
		): void {
			foreach($prepared as $entry) {
				$item         = $entry['item'];
				$collectionId = $entry['collection_id'];

				if($item->collection_id === $collectionId) {
					continue;
				}

				// Парковка: уникальный (parkId, news_id), чтобы обмен не бил индекс.
				$item->collection_id = self::PARK_COLLECTION_BASE + $item->id();
				$itemsRepo->saveEntity($item);
			}

			foreach($prepared as $entry) {
				$item         = $entry['item'];
				$collectionId = $entry['collection_id'];

				$item->collection_id = $collectionId;

				if(!isset($orderByCollection[$collectionId])) {
					$orderByCollection[$collectionId] = 1;
				}

				$item->sort_order = $orderByCollection[$collectionId]++;
				$itemsRepo->saveEntity($item);
			}
		});

		return array_map('intval', array_keys($touched));
	}

}
