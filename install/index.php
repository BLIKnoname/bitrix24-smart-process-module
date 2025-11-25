<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\Config\Option;

Loc::loadMessages(__FILE__);

class yourcompany_testmodule extends CModule
{
    public $MODULE_ID = 'yourcompany.testmodule';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    private $smartProcessEntityTypeId = null;

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];

        $this->MODULE_NAME = Loc::getMessage('YOURCOMPANY_TESTMODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('YOURCOMPANY_TESTMODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('YOURCOMPANY_TESTMODULE_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('YOURCOMPANY_TESTMODULE_PARTNER_URI');
    }

    public function DoInstall()
    {
        global $APPLICATION;
        
        try {
            // Проверяем минимальную версию Битрикс24
            if (!CheckVersion(ModuleManager::getVersion('main'), '24.100.0')) {
                $APPLICATION->ThrowException(Loc::getMessage('YOURCOMPANY_TESTMODULE_INSTALL_ERROR_VERSION'));
                return false;
            }

            // Регистрируем модуль
            ModuleManager::registerModule($this->MODULE_ID);

            // Загружаем необходимые модули
            Loader::includeModule('crm');

            // Создаем смарт-процесс
            $this->createSmartProcess();

            // Создаем бизнес-процесс
            $this->createBusinessProcess();

            $APPLICATION->IncludeAdminFile(
                Loc::getMessage('YOURCOMPANY_TESTMODULE_INSTALL_TITLE'),
                __DIR__ . '/step.php'
            );
        } catch (\Exception $e) {
            $APPLICATION->ThrowException($e->getMessage());
            return false;
        }

        return true;
    }

    public function DoUninstall()
    {
        global $APPLICATION;

        try {
            // Загружаем необходимые модули
            Loader::includeModule('crm');
            Loader::includeModule('bizproc');

            // Удаляем бизнес-процесс
            $this->deleteBusinessProcess();

            // Удаляем смарт-процесс
            $this->deleteSmartProcess();

            // Удаляем модуль
            ModuleManager::unRegisterModule($this->MODULE_ID);

            $APPLICATION->IncludeAdminFile(
                Loc::getMessage('YOURCOMPANY_TESTMODULE_UNINSTALL_TITLE'),
                __DIR__ . '/unstep.php'
            );
        } catch (\Exception $e) {
            $APPLICATION->ThrowException($e->getMessage());
            return false;
        }

        return true;
    }

    /**
     * Создание смарт-процесса
     */
    private function createSmartProcess()
    {
        // Получаем сервис для работы с типами
        $typeFactory = \Bitrix\Crm\Service\Container::getInstance()->getTypeFactory();

        // Создаем смарт-процесс
        $type = $typeFactory->createNewType();
        $type->setTitle('Тестовый смарт-процесс');
        $type->setIsStagesEnabled(true);
        $type->setIsAutomationEnabled(true);
        $type->setIsBizProcEnabled(true);

        $saveResult = $typeFactory->save($type);

        if (!$saveResult->isSuccess()) {
            throw new \Exception('Ошибка создания смарт-процесса: ' . implode(', ', $saveResult->getErrorMessages()));
        }

        $this->smartProcessEntityTypeId = $type->getEntityTypeId();

        // Сохраняем ID смарт-процесса в настройках модуля
        Option::set($this->MODULE_ID, 'smart_process_entity_type_id', $this->smartProcessEntityTypeId);

        // Создаем пользовательские поля
        $this->createSmartProcessFields();
    }

    /**
     * Создание полей смарт-процесса
     */
    private function createSmartProcessFields()
    {
        $entityTypeId = $this->smartProcessEntityTypeId;

        // Получаем entityName для пользовательских полей
        $entityId = 'CRM_' . $entityTypeId;

        $userFieldManager = \Bitrix\Main\UserFieldTable::getEntity();

        // Поле "Описание" (текст)
        $fields = [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => 'UF_DESCRIPTION',
            'USER_TYPE_ID' => 'string',
            'EDIT_FORM_LABEL' => ['ru' => 'Описание', 'en' => 'Description'],
            'LIST_COLUMN_LABEL' => ['ru' => 'Описание', 'en' => 'Description'],
            'LIST_FILTER_LABEL' => ['ru' => 'Описание', 'en' => 'Description'],
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
        ];

        $obUserField = new \CUserTypeEntity();
        $obUserField->Add($fields);

        // Поле "Статус" (список)
        $fields = [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => 'UF_STATUS',
            'USER_TYPE_ID' => 'enumeration',
            'EDIT_FORM_LABEL' => ['ru' => 'Статус', 'en' => 'Status'],
            'LIST_COLUMN_LABEL' => ['ru' => 'Статус', 'en' => 'Status'],
            'LIST_FILTER_LABEL' => ['ru' => 'Статус', 'en' => 'Status'],
            'MULTIPLE' => 'N',
            'MANDATORY' => 'Y',
            'LIST' => [
                ['VALUE' => 'Новый', 'DEF' => 'Y', 'SORT' => 100],
                ['VALUE' => 'В работе', 'DEF' => 'N', 'SORT' => 200],
                ['VALUE' => 'Завершен', 'DEF' => 'N', 'SORT' => 300],
            ],
        ];

        $fieldId = $obUserField->Add($fields);

        // Добавляем значения для списка
        if ($fieldId) {
            $obEnum = new \CUserFieldEnum();
            $obEnum->SetEnumValues($fieldId, $fields['LIST']);
        }

        // Произвольное поле "Приоритет" (список)
        $fields = [
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => 'UF_PRIORITY',
            'USER_TYPE_ID' => 'enumeration',
            'EDIT_FORM_LABEL' => ['ru' => 'Приоритет', 'en' => 'Priority'],
            'LIST_COLUMN_LABEL' => ['ru' => 'Приоритет', 'en' => 'Priority'],
            'LIST_FILTER_LABEL' => ['ru' => 'Приоритет', 'en' => 'Priority'],
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'LIST' => [
                ['VALUE' => 'Низкий', 'DEF' => 'N', 'SORT' => 100],
                ['VALUE' => 'Средний', 'DEF' => 'Y', 'SORT' => 200],
                ['VALUE' => 'Высокий', 'DEF' => 'N', 'SORT' => 300],
            ],
        ];

        $fieldId = $obUserField->Add($fields);

        if ($fieldId) {
            $obEnum = new \CUserFieldEnum();
            $obEnum->SetEnumValues($fieldId, $fields['LIST']);
        }
    }

    /**
     * Создание бизнес-процесса
     */
    private function createBusinessProcess()
    {
        $entityTypeId = $this->smartProcessEntityTypeId;

        // Документ для бизнес-процесса
        $documentType = ['crm', 'Bitrix\\Crm\\Integration\\BizProc\\Document\\Dynamic', 'DYNAMIC_' . $entityTypeId];

        // Получаем идентификатор модуля CRM для документа
        $moduleId = $documentType[0];

        // Шаблон бизнес-процесса
        $arFields = [
            'MODULE_ID' => $moduleId,
            'ENTITY' => $documentType[1],
            'DOCUMENT_TYPE' => $documentType[2],
            'AUTO_EXECUTE' => 1, // Запуск на создание
            'NAME' => 'Отправка письма при создании элемента',
            'DESCRIPTION' => 'Автоматически отправляет письмо пользователю с ID=1 при создании нового элемента смарт-процесса',
            'TEMPLATE' => $this->getBizProcTemplate(),
            'PARAMETERS' => [],
            'VARIABLES' => [],
            'CONSTANTS' => [],
            'USER_ID' => 1,
        ];

        $obTemplate = new \CBPDocumentEventType();
        $templateId = $obTemplate->Add($arFields);

        if (!$templateId) {
            throw new \Exception('Ошибка создания бизнес-процесса');
        }

        // Сохраняем ID шаблона бизнес-процесса
        Option::set($this->MODULE_ID, 'bp_template_id', $templateId);
    }

    /**
     * Получение шаблона бизнес-процесса
     */
    private function getBizProcTemplate()
    {
        // Шаблон бизнес-процесса с действием "Отправить письмо сотруднику"
        return [
            [
                'Type' => 'SequentialWorkflowActivity',
                'Name' => 'Template',
                'Properties' => [
                    'Title' => 'Отправка письма',
                ],
                'Children' => [
                    [
                        'Type' => 'MailActivity',
                        'Name' => 'A1',
                        'Properties' => [
                            'USER_ID' => '1', // ID пользователя, которому отправляем письмо
                            'SUBJECT' => 'Создан новый элемент: {=Document:NAME}',
                            'BODY' => 'Здравствуйте!

Был создан новый элемент смарт-процесса.

Название: {=Document:NAME}
Приоритет: {=Document:UF_PRIORITY}
Ссылка на элемент: {=Document:URL}

С уважением,
Система Битрикс24',
                            'ADDITIONAL_BODY' => '',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Удаление бизнес-процесса
     */
    private function deleteBusinessProcess()
    {
        $templateId = Option::get($this->MODULE_ID, 'bp_template_id');

        if ($templateId) {
            $obTemplate = new \CBPDocumentEventType();
            $obTemplate->Delete($templateId);

            Option::delete($this->MODULE_ID, ['name' => 'bp_template_id']);
        }
    }

    /**
     * Удаление смарт-процесса
     */
    private function deleteSmartProcess()
    {
        $entityTypeId = Option::get($this->MODULE_ID, 'smart_process_entity_type_id');

        if ($entityTypeId) {
            $typeFactory = \Bitrix\Crm\Service\Container::getInstance()->getTypeFactory();
            $type = $typeFactory->getByEntityTypeId($entityTypeId);

            if ($type) {
                $deleteResult = $typeFactory->delete($type);

                if (!$deleteResult->isSuccess()) {
                    throw new \Exception('Ошибка удаления смарт-процесса: ' . implode(', ', $deleteResult->getErrorMessages()));
                }
            }

            Option::delete($this->MODULE_ID, ['name' => 'smart_process_entity_type_id']);
        }
    }
}
