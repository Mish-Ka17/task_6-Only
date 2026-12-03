<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock'))
{
    return;
}
$arComponentParameters = [
    'PARAMETERS' => [

        'IBLOCK_TYPE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Тип инфоблока',
            'TYPE' => 'STRING',
            'DEFAULT' => 'news',
            'REQUIRED' => 'Y'
        ],

        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'ID инфоблока (необязательно)',
            'TYPE' => 'STRING',
            'DEFAULT' => ''
        ],

        'NEWS_COUNT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Количество элементов',
            'TYPE' => 'STRING',
            'DEFAULT' => '20'
        ],

        'ACTIVE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Только активные элементы',
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y'
        ],

        'CHECK_DATES' => [
            'PARENT' => 'BASE',
            'NAME' => 'Проверять даты активности',
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y'
        ],

        'SORT_BY1' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Поле первой сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ACTIVE_FROM' => 'Дата начала активности',
                'DATE_CREATE' => 'Дата создания',
                'TIMESTAMP_X' => 'Дата изменения',
                'SORT' => 'Индекс сортировки',
                'NAME' => 'Название',
                'ID' => 'ID'
            ],
            'DEFAULT' => 'ACTIVE_FROM'
        ],

        'SORT_ORDER1' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Направление первой сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ASC' => 'По возрастанию',
                'DESC' => 'По убыванию'
            ],
            'DEFAULT' => 'DESC'
        ],

        'SORT_BY2' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Поле второй сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ID' => 'ID',
                'SORT' => 'Индекс сортировки',
                'NAME' => 'Название',
                'DATE_CREATE' => 'Дата создания'
            ],
            'DEFAULT' => 'ID'
        ],

        'SORT_ORDER2' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Направление второй сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ASC' => 'По возрастанию',
                'DESC' => 'По убыванию'
            ],
            'DEFAULT' => 'DESC'
        ],

        'FILTER_NAME' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Имя глобального массива фильтра',
            'TYPE' => 'STRING',
            'DEFAULT' => ''
        ],

		'FIELD_CODE' => CIBlockParameters::GetFieldCode(GetMessage("IBLOCK_FIELD"), "DATA_SOURCE"),


        'PROPERTY_CODE' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Свойства элементов',
            'TYPE' => 'STRING',
            'MULTIPLE' => 'Y'
        ],

        'CACHE_TIME' => [
            'DEFAULT' => 3600
        ]
    ]
];