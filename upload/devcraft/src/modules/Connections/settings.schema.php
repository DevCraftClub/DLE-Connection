<?php

declare(strict_types=1);

use DevCraft\Core\Application;
use DevCraft\Form\FormSchemaBuilder;
use DevCraft\Modules\Connections\ConnectionsIdentity;
use DevCraft\Modules\Connections\Models\ConnectionRelationType;

$options = [0 => '—'];

try {
	/** @var \DevCraft\Modules\Connections\Repositories\ConnectionRelationTypeRepository $repo */
	$repo = Application::instance()->database()->repository(ConnectionRelationType::class);

	foreach($repo->findAllOrdered() as $type) {
		$options[$type->id()] = $type->name;
	}
} catch(\Throwable) {
}

return FormSchemaBuilder::create(ConnectionsIdentity::code())
	->section(__('Форма новости'))
		->select('news_form_accordion_mode', __('Раскрытие сборок на вкладке «Связи»'))
			->description(__('Как ведут себя шапки сборок: только одна открыта или несколько сразу.'))
			->options([
				'single' => __('Только одна сборка открыта'),
				'multi'  => __('Несколько сборок можно открыть сразу'),
			])
			->default('multi')
	->section(__('Авто-подписи (без пары)'))
		->select('auto_label_before_id', __('Раньше focus (последовательная сборка)'))
			->description(__('Тип из каталога, если у пары нет override и target.sort_order < focus. «—» — без подписи.'))
			->options($options)
			->default(0)
		->select('auto_label_after_id', __('Позже focus (последовательная сборка)'))
			->description(__('Тип из каталога для промежуточных звеньев после focus (не последнее). «—» — без подписи.'))
			->options($options)
			->default(0)
		->select('auto_label_end_id', __('Конец цепочки (последнее звено)'))
			->description(__('Тип для последнего элемента последовательной сборки после focus. Если «—» — как «Позже focus».'))
			->options($options)
			->default(0)
		->select('auto_label_related_id', __('Произвольная сборка'))
			->description(__('Тип из каталога для не-последовательной сборки без пары. «—» — без подписи.'))
			->options($options)
			->default(0)
	->build();
