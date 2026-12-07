<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Services;

use DevCraft\Core\Application;
use DevCraft\Core\Support\DataManager;
use DevCraft\Modules\Connections\ConnectionsIdentity;
use DevCraft\Modules\Connections\Models\ConnectionPairRelation;
use DevCraft\Modules\Connections\Models\ConnectionRelationType;
use DevCraft\Modules\Connections\Repositories\ConnectionRelationTypeRepository;

/**
 * Единый authority для метки связи и comment относительно focus.
 *
 * Авто-подписи (без пары / без ручного override) берутся из настроек модуля
 * (`auto_label_*_id` → имя типа из каталога). Хардкода продуктовых строк нет.
 */
final class RelationResolutionService {

	/** @var array<int, string> */
	private array $nameById = [];

	private bool $configLoaded = false;

	private int $beforeId = 0;

	private int $afterId = 0;

	private int $endId = 0;

	private int $relatedId = 0;

	/**
	 * @param ConnectionPairRelation|null $pair         null = нет override-строки
	 * @param int                         $maxSortOrder максимальный sort_order в сборке (0 = неизвестен)
	 * @return array{relation_type: string, comment: string}
	 */
	public function resolve(
		?ConnectionPairRelation $pair,
		bool $isSequential,
		int $focusSortOrder,
		int $targetSortOrder,
		int $maxSortOrder = 0,
	): array {
		$this->ensureConfig();

		$isLastAfterFocus = $isSequential
			&& $maxSortOrder > 0
			&& $targetSortOrder === $maxSortOrder
			&& $targetSortOrder > $focusSortOrder;

		if($pair !== null && $pair->is_manual_override) {
			return [
				'relation_type' => $pair->relation_type,
				'comment'       => $pair->comment,
			];
		}

		if($isLastAfterFocus) {
			$endLabel   = $this->labelById($this->endId);
			$afterLabel = $this->labelById($this->afterId);

			if($endLabel !== '') {
				$pairType = $pair !== null ? trim($pair->relation_type) : '';

				/* Пара от Automate с «позже» на последнем звене → показываем «конец». */
				if($pair === null || $pairType === '' || $pairType === $afterLabel) {
					return [
						'relation_type' => $endLabel,
						'comment'       => $pair !== null ? $pair->comment : '',
					];
				}
			}
		}

		if($pair !== null) {
			return [
				'relation_type' => $pair->relation_type,
				'comment'       => $pair->comment,
			];
		}

		if($isSequential) {
			if($targetSortOrder < $focusSortOrder) {
				return [
					'relation_type' => $this->labelById($this->beforeId),
					'comment'       => '',
				];
			}

			if($targetSortOrder > $focusSortOrder) {
				$label = $isLastAfterFocus && $this->endId > 0
					? $this->labelById($this->endId)
					: $this->labelById($this->afterId);

				if($label === '' && $isLastAfterFocus) {
					$label = $this->labelById($this->afterId);
				}

				return [
					'relation_type' => $label,
					'comment'       => '',
				];
			}

			return [
				'relation_type' => '',
				'comment'       => '',
			];
		}

		return [
			'relation_type' => $this->labelById($this->relatedId),
			'comment'       => '',
		];
	}

	/**
	 * Имена типов из настроек модуля (для сидов правил и UI).
	 *
	 * @return array{before: string, after: string, end: string, related: string}
	 */
	public function configuredAutoLabels(): array {
		$this->ensureConfig();

		return [
			'before'  => $this->labelById($this->beforeId),
			'after'   => $this->labelById($this->afterId),
			'end'     => $this->labelById($this->endId),
			'related' => $this->labelById($this->relatedId),
		];
	}

	private function ensureConfig(): void {
		if($this->configLoaded) {
			return;
		}

		$cfg = DataManager::getConfig(ConnectionsIdentity::code());
		$cfg = is_array($cfg) ? $cfg : [];

		$this->beforeId  = (int) ($cfg['auto_label_before_id'] ?? 0);
		$this->afterId   = (int) ($cfg['auto_label_after_id'] ?? 0);
		$this->endId     = (int) ($cfg['auto_label_end_id'] ?? 0);
		$this->relatedId = (int) ($cfg['auto_label_related_id'] ?? 0);
		$this->configLoaded = true;
	}

	private function labelById(int $id): string {
		if($id <= 0) {
			return '';
		}

		if(array_key_exists($id, $this->nameById)) {
			return $this->nameById[$id];
		}

		try {
			/** @var ConnectionRelationTypeRepository $repo */
			$repo = Application::instance()->database()->repository(ConnectionRelationType::class);
			$type = $repo->findOneById($id);
			$name = $type !== null ? trim($type->name) : '';
		} catch(\Throwable) {
			$name = '';
		}

		$this->nameById[$id] = $name;

		return $name;
	}

}
