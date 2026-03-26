# Модуль-каркас

## Создание своего модуля


1 Создайте папку модуля  
2 Создайте в ней файо install/index.php, основываясь на аналогичном файле текущего модуля, например для модуля x.relations:  
```php
<?php
if (!class_exists('X\Relations\Module')) include __DIR__.'/../lib/module.php';
if (!class_exists('X\Relations\Module')) return;
class x_relations extends \X\Relations\Module
// class x_relations extends CModule
{
    /*
    public $MODULE_ID = 'x.relations';
    
    function __construct() {
        $this->PARTNER_NAME = 'x';
        $this->PARTNER_URI = 'https://x.ru';
        parent::__construct();
    }
    */
}

/*
public function DoInstall () {}
public function DoUninstall () {}
*/
```
3 Создайте файл lib/module.php:
```php
<?php
namespace X\Relations;

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

class Module extends \X\Module\Module
{
    
}

```
4 Скопируйте файл include.php и расскоментируйте в нем строку ```\Bitrix\Main\Loader::includeModule('x.module');```.  
5 Скоприутйе файл .dependencies.php (раскоментируйте в нем строку ```'x.module'```) в папку модуля.  
6 Скопируйте файл перевода local/modules/x.relations/lang/ru/lib/module.php и замените в нем имя модуля в контстантах.  




## Файлы настроек модуля

Файлы настроек модуля расположены в папке модуля и начинаются с точки. Файлы должны возвращать архив при подключении.

### .settings.php

Штатный файл для конфигурации контроллеров и сервисов модуля. Подробнее смотрите в документации Bitrix Framework.


### .env.php

Файл определяющий окружение модуля. Должен возвращать массив со следующими ключами:
```php
return [
        'PATH_ABS' => абсолютный путь к папке модуля
        'PATH' => путь к папке модуля от корня сайта (/local/modules/x.moduel)
        'DIR' => имя папки модуля (x.moduel)
        'ID' => id модуля (x.moduel)
        'SPACE' => пространство модуля, то же что и код партнера (x)
        'UID' => индентификатор модуля (module)
        'CODE' =>  код модуля, то же что идентификатор в верхнем регистра (MODULE)
        'NS' => пространство имен модуля (\X\Module)
        'CLASS' => класс модуля (\X\Module\Module)
    ];
```

### .agents.php

Файл конфигурации агентов. Должен возвращать список где для каждого агент опредён массив конфигурации:
```php
return [
        [
                'title' => название агента (Итератор),
                'name' => функция агента (\X\Module\Agent::Iterator();),
                'period' => периодический агент (N|Y),
                'interval' => интервал запуска в секундах (3600)
            ]
    ];
```
Все агенты описанные в этом файле будут автоматичеки зарегистрированы при установке модуля, а так же выведены на вкладке Агенты, настрое модуля, для запуска вручную.


### .config.php

Параметры конфигурации модуля недоступные для изменения через интерфей административной части сайта.
```php
return [
        'optionspage' => [ На странице настроек модуля:
                'showlogs' => Показывать вкладку с логами (true)
                'showagents' => Показывать вкладку с агентами (true)
                'showtechoptins' => Показывать технические опции модуля, не описанные в .options.php (true)
                'showreadme' => Показывать содержимое файла README.md (true)
                'showchangelog' => Показывать содержимое файла CHANGELOG.md (true)
            ]
    ];
```


### .handlers.php

Файл с описанием перехватчиков событий которые необходимо зарегистрировать при установке модуля:
```php
return [
        [
                'module' => модуль в котором происходит событие (main),
                'event' => событие (OnBuildGlobalMenu),
                'class' => класс метода перехватчика (\X\Module\Admin),
                'method' => имя метода перехватчика (buildMenu)
            ],
    ];
```


### .options.php

Файл с параметрами модуля:
```php
return [
        'debug' => [
                'title' => название параметра (Отладка)
                'value' => если задан этот ключ параметр будет представлен чекбоксом (Y)
            ],
		'option_text' => [
                'title' => название параметра (Отладка)
                'default' => значение параметра если он не установлен в БД (Текст)
            ],
        'option_checkbox' => [
                'title' => название параметра (Отладка)
                'default' => значение параметра если он не установлен в БД доступно и для чекбоксов
                'value' => значение которое будет установлено если чекбокс отмечен (92)
            ],
		'option_select' => [
                'title' => название параметра (Отладка)
                'default' => значение параметра если он не установлен в БД доступно и для списков
                'options' => [ если установлен этот ключ параметр будет представлен селектом
                    1 => 'Один',
                    2 => 'Два',
                    3 => 'Три'
                ]
            ]
    ];
```