<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class DevNewsListComponent extends CBitrixComponent
{
    //Подготовка параметров
    public function onPrepareComponentParams($params)
    {
        $params['IBLOCK_TYPE'] = trim($params['IBLOCK_TYPE'] ?? '');

        $params['IBLOCK_ID'] = (int)($params['IBLOCK_ID'] ?? 0);

        $params['NEWS_COUNT'] = (int)($params['NEWS_COUNT'] ?? 20);

        $params['ACTIVE'] = ($params['ACTIVE'] ?? 'Y') === 'Y'
            ? 'Y'
            : 'N';

        $params['CHECK_DATES'] = ($params['CHECK_DATES'] ?? 'Y') === 'Y'
            ? 'Y'
            : 'N';

        $params['SORT_BY1'] = $params['SORT_BY1'] ?? 'ACTIVE_FROM';
        $params['SORT_ORDER1'] = strtoupper($params['SORT_ORDER1'] ?? 'DESC');

        $params['SORT_BY2'] = $params['SORT_BY2'] ?? 'ID';
        $params['SORT_ORDER2'] = strtoupper($params['SORT_ORDER2'] ?? 'DESC');

        $params['FILTER_NAME'] = trim($params['FILTER_NAME'] ?? '');

        $params['FIELD_CODE'] = (array)($params['FIELD_CODE'] ?? []);
        $params['PROPERTY_CODE'] = (array)($params['PROPERTY_CODE'] ?? []);

		//$params['DETAIL_URL'] = trim($params['DETAIL_URL'] ?? '');

        return $params;
    }

    
    //Основной метод исполнения компонента
    public function executeComponent()
    {
        //Проверка параметров
        $error = $this->validateParams();
        if ($error) {
            ShowError($error);
            return;
        }

        //подключение модуля инфоблоков
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            ShowError('Не удалось подключить модуль iblock');
            return;
        }

        //внешний фильтр (фильтрация по полям)
        $externalFilter = $this->getExternalFilter();
        $this->arParams['__FILTER'] = $externalFilter;

/****************************/
        global $USER;

        $cacheGroups = (
            is_object($USER) && method_exists($USER, 'GetGroups')
        )
            ? $USER->GetGroups()
            : [];

        if ($this->startResultCache(false, $cacheGroups))
        {

        // получение инфоблоков
        $iblocks = $this->getIblocks();

        if (empty($iblocks)) {
            $this->abortResultCache();

            ShowError('Не найдены инфоблоки с указанными параметрами');
            return;
        }

        $allItems = [];

        $this->arResult = [
            'ITEMS' => [],
            'IBLOCKS' => []
        ];

        //элементы каждого инфоблока
        foreach ($iblocks as $iblock) {

            $iblockId = (int)$iblock['ID'];

            $this->arResult['IBLOCKS'][$iblockId] = $iblock;

            $items = $this->getElements(
                $iblockId,
                $externalFilter
            );

            foreach ($items as $item) {
                $allItems[] = $item;
            }
        }

        // сортировка общая
        usort(
            $allItems,
            [$this, 'compareItems']
        );

        //ограничение общего количества элементов
        if ($this->arParams['NEWS_COUNT'] > 0) {
            $allItems = array_slice(
                $allItems,
                0,
                $this->arParams['NEWS_COUNT']
            );
        }

        // группировка элементов по ID инфоблоков
        foreach ($allItems as $item) {

            $iblockId = (int)$item['IBLOCK_ID'];

            $this->arResult['ITEMS'][$iblockId][] = $item;
        }

        $this->includeComponentTemplate();
        }
    }
    
    // мметод проверки параметров компонента
    private function validateParams()
    {
        if ($this->arParams['IBLOCK_TYPE'] === '') {
            return 'Не указан тип инфоблока IBLOCK_TYPE';
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $this->arParams['IBLOCK_TYPE'])) {
            return 'Некорректный тип инфоблока';
        }

        if ($this->arParams['IBLOCK_ID'] < 0) {
            return 'Некорректный ID инфоблока';
        }

        if ($this->arParams['NEWS_COUNT'] <= 0) {
            return 'Количество элементов должно быть больше нуля';
        }

        $allowedSortFields = [
            'ACTIVE_FROM',
            'DATE_CREATE',
            'TIMESTAMP_X',
            'SORT',
            'NAME',
            'ID'
        ];

        if (
            !in_array($this->arParams['SORT_BY1'], $allowedSortFields, true) ||
            !in_array($this->arParams['SORT_BY2'], $allowedSortFields, true)
        ) {
            return 'Указано недопустимое поле сортировки';
        }

        if (
            !in_array($this->arParams['SORT_ORDER1'], ['ASC', 'DESC'], true) ||
            !in_array($this->arParams['SORT_ORDER2'], ['ASC', 'DESC'], true)
        ) {
            return 'Некорректное направление сортировки';
        }

        if (
            $this->arParams['FILTER_NAME'] !== '' &&
            !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $this->arParams['FILTER_NAME'])
        ) {
            return 'Некорректное имя массива фильтра';
        }

        return '';
    }

    //получение массива внешнего фильтра
    private function getExternalFilter()
    {
        $filterName = $this->arParams['FILTER_NAME'];

        if ($filterName === '') {
            return [];
        }

        if (!isset($GLOBALS[$filterName])) {
            return [];
        }

        if (!is_array($GLOBALS[$filterName])) {
            return [];
        }

        $filter = $GLOBALS[$filterName];

        unset(
            $filter['IBLOCK_ID'],
            $filter['IBLOCK_TYPE'],
            $filter['IBLOCK_TYPE_ID'],
            $filter['CHECK_PERMISSIONS'],
            $filter['MIN_PERMISSION']
        );

        return $filter;
    }


    //получение инфоблоков по типу или конкретному ID
    private function getIblocks()
    {
        $filter = [
            'TYPE' => $this->arParams['IBLOCK_TYPE'],
            'ACTIVE' => 'Y'
        ];

        if ($this->arParams['IBLOCK_ID'] > 0) {
            $filter['ID'] = $this->arParams['IBLOCK_ID'];
        }

        $result = \CIBlock::GetList(
            [
                'SORT' => 'ASC',
                'ID' => 'ASC'
            ],
            $filter
        );

        $iblocks = [];

        while ($iblock = $result->Fetch()) {
            $iblocks[] = $iblock;
        }

        return $iblocks;
    }

    //получение элементов конкретного инфоблока
    private function getElements($iblockId, $externalFilter)
    {
        $filter = $externalFilter;

        $filter['IBLOCK_ID'] = $iblockId;
        $filter['CHECK_PERMISSIONS'] = 'Y';

        if ($this->arParams['ACTIVE'] === 'Y') {
            $filter['ACTIVE'] = 'Y';
        }

        if ($this->arParams['CHECK_DATES'] === 'Y') {
            $filter['ACTIVE_DATE'] = 'Y';
        }

        $sort = [
            $this->arParams['SORT_BY1'] => $this->arParams['SORT_ORDER1'],
            $this->arParams['SORT_BY2'] => $this->arParams['SORT_ORDER2']
        ];

        $select = [
            'ID',
            'IBLOCK_ID',
            'IBLOCK_NAME',
            'NAME',
            'SORT',
            'ACTIVE_FROM',
            'DATE_CREATE',
            'TIMESTAMP_X',
            'DETAIL_PAGE_URL'
        ];

        $allowedFields = [
            'CODE',
            'ACTIVE_TO',
            'PREVIEW_TEXT',
            'PREVIEW_TEXT_TYPE',
            'PREVIEW_PICTURE',
            'DETAIL_TEXT',
            'DETAIL_TEXT_TYPE',
            'DETAIL_PICTURE',
            'XML_ID',
            'TAGS',
            'IBLOCK_SECTION_ID'
        ];

        foreach ($this->arParams['FIELD_CODE'] as $field) {

            if (
                in_array($field, $allowedFields, true) &&
                !in_array($field, $select, true)
            ) {
                $select[] = $field;
            }
        }

        $result = \CIBlockElement::GetList(
            $sort,
            $filter,
            false,
            false,
            $select
        );

        $items = [];

        while ($element = $result->GetNextElement()) {

            $fields = $element->GetFields();
			// Обрабатываем изображение анонса
			$fields['PREVIEW_PICTURE'] = $this->getPicture(
				$fields['PREVIEW_PICTURE'] ?? 0,
				$fields['NAME'] ?? ''
			);

//	$fields['DETAIL_PAGE_URL'] = '';

			//if (!empty($this->arParams['DETAIL_URL'])) {
			//$fields['DETAIL_PAGE_URL'] = \CIBlock::ReplaceDetailUrl(
			//$this->arParams['DETAIL_URL'],
			//$fields,
			//true,
			//'E'
			//);
			//}

            if (!empty($fields['DETAIL_PAGE_URL'])) {
                $fields['DETAIL_PAGE_URL'] = \CIBlock::ReplaceDetailUrl(
                    $fields['DETAIL_PAGE_URL'],
                    $fields,
                    true,
                    'E'
                );
            }


            //ссылки для панели управления элементом
            $panelButtons = \CIBlock::GetPanelButtons(
                (int)$fields['IBLOCK_ID'],
                (int)$fields['ID'],
                0,
                [
                    'SECTION_BUTTONS' => false,
                    'SESSID' => false,
                ]
            );

            //редактирование
            $fields['EDIT_LINK'] =
                $panelButtons['edit']['edit_element']['ACTION_URL'] ?? '';

            // удаление
            $fields['DELETE_LINK'] =
                $panelButtons['edit']['delete_element']['ACTION_URL'] ?? '';


            // получаем свойства (если они запрошены)
            if (!empty($this->arParams['PROPERTY_CODE'])) {

                $properties = $element->GetProperties();

                $selectedProperties = [];

                foreach ($this->arParams['PROPERTY_CODE'] as $propertyCode) {

                    if (
                        $propertyCode === '*' ||
                        isset($properties[$propertyCode])
                    ) {

                        if ($propertyCode === '*') {
                            $selectedProperties = $properties;
                            break;
                        }

                        $selectedProperties[$propertyCode] =
                            $properties[$propertyCode];
                    }
                }

                $fields['PROPERTIES'] = $selectedProperties;

            } else {
                $fields['PROPERTIES'] = [];
            }

            $items[] = $fields;
        }

        return $items;
    }

    //Сравнение элементов для общей сортировки.
    public function compareItems($a, $b)
    {
        $sortFields = [
            [
                'FIELD' => $this->arParams['SORT_BY1'],
                'ORDER' => $this->arParams['SORT_ORDER1']
            ],
            [
                'FIELD' => $this->arParams['SORT_BY2'],
                'ORDER' => $this->arParams['SORT_ORDER2']
            ]
        ];

        foreach ($sortFields as $sort) {

            $field = $sort['FIELD'];

            $valueA = $a[$field] ?? '';
            $valueB = $b[$field] ?? '';

            if ($valueA == $valueB) {
                continue;
            }

            if (in_array($field, [
                'ACTIVE_FROM',
                'DATE_CREATE',
                'TIMESTAMP_X'
            ], true)) {

                $valueA = $valueA ? strtotime($valueA) : 0;
                $valueB = $valueB ? strtotime($valueB) : 0;

            } elseif (is_numeric($valueA) && is_numeric($valueB)) {

                $valueA = (float)$valueA;
                $valueB = (float)$valueB;

            } else {

                $valueA = (string)$valueA;
                $valueB = (string)$valueB;
            }

            $comparison = $valueA <=> $valueB;

            return $sort['ORDER'] === 'DESC'
                ? -$comparison
                : $comparison;
        }

        return 0;
    }

	/* Подготавливает изображение анонса элемента.
	 */
	protected function getPicture($fileId, string $elementName): ?array
	{
		if ((int)$fileId <= 0) {
			return null;
		}
	
		$picture = \CFile::GetFileArray((int)$fileId);

		if (!$picture || empty($picture['SRC'])) {
			return null;
		}
	
		return [
			'ID' => (int)$fileId,
			'SRC' => $picture['SRC'],
			'WIDTH' => (int)$picture['WIDTH'],
			'HEIGHT' => (int)$picture['HEIGHT'],
			'ALT' => $elementName,
			'TITLE' => $elementName,
		];
	}

}
