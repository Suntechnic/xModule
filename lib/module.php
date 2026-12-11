<?php
namespace X\Module;

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

class Module extends \CModule
{
    public string $MODULE_SPACE; // пространство размещения модуля (x)
	public string $MODULE_UID; // идентификатора модуля (module)
    public string $MODULE_CODE; // код модуля - идентификатор в апперкейсе (MODULE)

    public string $MODULE; // deprecated
    /** @var string */
    public $MODULE_ID; // id модуля (x.module)
    
    public string $MODULE_BXCLASS; // bitrix-класс модуля (x_module)
    
    public string $MODULE_NS; // неймспейс классов модуля (\X\Module)
    public string $MODULE_SP; // строковой префикс модуля
	
	public string $MODULE_DIR; // имя папки модуля == MODULE или MODULE_ID
    public string $MODULE_PATH; // путь к папке модуля
	public string $MODULE_PATH_ABS; // абсолютный путь к папке модуля
    
    /** @var string */
    public $MODULE_VERSION;
    /** @var string */
    public $MODULE_VERSION_DATE;
    /** @var string */
    public $MODULE_NAME;
    /** @var string */
    public $MODULE_DESCRIPTION;
    
    // конфиги для загрузки
    private array $CONFIG = [];

    /** @var list<\Closure> | null Действия отката текущей установки. */
    private ?array $installRollback = null;
    
    
    private string $LogDirPath = '';
    private bool $debug = false;
    
    function __construct() {

        ////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        // определения окружения
        $tmpClass = get_class($this);
        $tmpClassFile = (new \ReflectionClass($tmpClass))->getFileName();
        $tmpMODULE_PATH_ABS = dirname(dirname($tmpClassFile));
        $tmpMODULE_DIR = basename($tmpMODULE_PATH_ABS);
        $tmpMODULE_SPACE = explode('.',$tmpMODULE_DIR)[0];
        $tmpMODULE_UID = explode('.',$tmpMODULE_DIR)[1];

        // переопределение путей для обхода мультисайтовости со ссылками 
        $tmpDebrisMODULE_PATH_ABS = explode('/',$tmpMODULE_PATH_ABS);
        $tmpMODULE_PATH = '/'.implode('/',array_slice($tmpDebrisMODULE_PATH_ABS,count($tmpDebrisMODULE_PATH_ABS)-3));
        $tmpMODULE_PATH_ABS = \Bitrix\Main\Application::getDocumentRoot().$tmpMODULE_PATH;

        $dctEnvModule = [
                'PATH_ABS' => $tmpMODULE_PATH_ABS, // абсолютный путь к папке модуля
                'PATH' => $tmpMODULE_PATH, // путь к папке модуля от корня сайта
                'DIR' => $tmpMODULE_DIR, // имя папки модуля
                'ID' => $tmpMODULE_DIR, // id модуля
                'SPACE' => $tmpMODULE_SPACE, // пространство модуля (код партнера)
                'UID' => $tmpMODULE_UID, // индентификатор модуля
                'CODE' => strtoupper($tmpMODULE_UID), // код модуля (идентификатор в верхнем регистра)
                'NS' => '\\'.ucfirst($tmpMODULE_SPACE).'\\'.ucfirst($tmpMODULE_UID), // пространство имен модуля
                'CLASS' => '\\'.ucfirst($tmpMODULE_SPACE).'\\'.ucfirst($tmpMODULE_UID).'\Module', // класс модуля
            ];
        unset($tmpClass,$tmpClassFile,$tmpMODULE_PATH_ABS,$tmpMODULE_DIR,$tmpMODULE_SPACE,$tmpMODULE_UID,$tmpDebrisMODULE_PATH_ABS,$tmpMODULE_PATH);

        // стэк вызовов
        // $dctEnvModule['CALLSTACK'] = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 10);
        // $dctEnvModule['CALLSTACK'] = array_map(
        //         function ($a) {return [
        //                 'file' => $a['file']??'',
        //                 'line' => $a['line']??'',
        //                 'function' => $a['function']??'',
        //                 'class' => $a['class']??'',
        //                 'type' => $a['type']??'',
        //             ];}, 
        //         $dctEnvModule['CALLSTACK']
        //     );
        // print_r($dctEnvModule['CALLSTACK']);
        ////////////////////////////////////////////////////////////////////////////////////////////////////////////////


        // определение путей
        $this->MODULE_PATH_ABS = $dctEnvModule['PATH_ABS'];
        $this->MODULE_PATH = $dctEnvModule['PATH'];
        $this->MODULE_DIR = $dctEnvModule['DIR'];
        
        // именование модуля
        $this->MODULE_ID = $dctEnvModule['ID'];
        $this->MODULE = $dctEnvModule['ID'];
        
        $this->MODULE_SPACE = $dctEnvModule['SPACE'];
        $this->MODULE_UID = $dctEnvModule['UID'];
        $this->MODULE_CODE = $dctEnvModule['CODE'];
        
        $this->MODULE_BXCLASS = $this->MODULE_SPACE.'_'.$this->MODULE_UID;
        
        // пространство имен
        $this->MODULE_NS = $dctEnvModule['NS'];
		
        // строковй префикс
		$this->MODULE_SP = strtoupper($this->MODULE_SPACE).'_'.$this->MODULE_CODE."_";
        
        // загрузка данных о модуле
        $this->loadVersion();
        $this->loadDdscription();
        
        // отладка
        $this->LogDirPath = self::logDirectory($this->MODULE_DIR);

        if ($this->getOption('debug') == 'Y') $this->debug = 1;
    }

    public function getMessage (string $Code, array $dct=[]): string
    {
        return (string)\Bitrix\Main\Localization\Loc::getMessage($this->MODULE_SP.$Code, $dct);
    }
    
    private function loadDdscription ()
    {
        $this->MODULE_NAME = GetMessage($this->MODULE_SP.'INSTALL_NAME');
		$this->MODULE_DESCRIPTION = GetMessage($this->MODULE_SP.'INSTALL_DESCRIPTION');
		$this->PARTNER_NAME = GetMessage($this->MODULE_SP.'PARTNER');
		$this->PARTNER_URI = GetMessage($this->MODULE_SP.'PARTNER_URI');
    }
    
    private function loadVersion ()
    {
        $arModuleVersion = array();
        include($this->MODULE_PATH_ABS.'/install/version.php');
        if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }
    }
    
    public function loadComposerLibs ()
    {
        $Autoload = $this->MODULE_PATH_ABS.'/composer/vendor/autoload.php';
        if (is_file($Autoload)) require_once $Autoload;
    }
    
    public function getSetup (string $SetupName): array
    {
        $SetupFile = '.'.strtolower($SetupName).'.php';
        if (!isset($this->CONFIG[$SetupName])) {
            if (\Bitrix\Main\IO\File::isFileExists($this->MODULE_PATH_ABS.'/'.$SetupFile))
                $this->CONFIG[$SetupName] = include($this->MODULE_PATH_ABS.'/'.$SetupFile);
            if (!is_array($this->CONFIG[$SetupName])) $this->CONFIG[$SetupName] = [];
        }
        return $this->CONFIG[$SetupName];
    }
    
    
    /*
     * возвращает масив перехватчиков
    */
    public function getHandlers (): array
    {
        $lstHandlers = $this->getSetup('handlers');
        $lstDependencies = $this->getDependencies(); // дополянем массив перехватчиков зависимостями
        foreach ($lstDependencies as $ModuleName) {
            $lstHandlers[] = [
                    'module' => $ModuleName,
                    'event' => 'OnModuleUnInstall',
                    'class' => $this->MODULE_NS.'\Module',
                    'method' => 'stopUnInstallDependence',
                    'compatible' => false
                ];
        }

        return $lstHandlers;
    }

    /*
     * возвращает список зависимостей
    */
    public function getDependencies (): array
    {
        return $this->getSetup('dependencies');
    }
    
    /*
     * возвращает масив настроек модуля
    */
    public function getOptions (): array
    {
        return $this->getSetup('options');
    }
    
    
    /*
     * возвращает опции установленные для модуля
    */
    public function getOptionsSets (): array
    {
        return \Bitrix\Main\Config\Option::getForModule($this->MODULE_ID);
    }
    
    
    /*
     * возвращает ключ хранения опции в БД по коду опции
    */
    public function getOptionKey (string $Code): string
    {
        return $Code;
    }
    
    
    public function getOption (string $Code)
    {
        $refOptions = $this->getOptions();
        $Default = (string)($refOptions[$Code]['default'] ?? '');
        $Value = \Bitrix\Main\Config\Option::get(
                $this->MODULE,
                $this->getOptionKey($Code),
                 $Default
            );
        $Validate = $refOptions[$Code]['validate'] ?? null;
        if (is_callable($Validate)) $Value = $Validate($Value);
        return $Value;
    }
    
    public function setOption (string $Code, $Value)
    {
        $refOptions = $this->getOptions();
        $Validate = $refOptions[$Code]['validate'] ?? null;
        if (is_callable($Validate)) $Value = $Validate($Value);

        return \Bitrix\Main\Config\Option::set(
                $this->MODULE,
                $this->getOptionKey($Code),
                 (string)($Value ?? '')
            );
    }
    
    public function getSettings (string $Key='')
    {
        $dctSettings = $this->getSetup('settings');
        if ($Key) return $dctSettings[$Key] ?? null;
        return $dctSettings;
    }
    
    public function getAjaxControllers (): array
    {
        $refControllers = $this->getSettings('controllers')['value']['namespaces'] ?? null;
        if (!is_array($refControllers)) return [];
        return $refControllers;
    }
    
    /*
     * возвращает параметр конфигурации, или секуцию конфигурации, или полностью конфигурационный массив
    */
	public function getConfig (string $section='', string $param='')
    {
        $dctSettings = $this->getSetup('config');
        if ($section == '') return $dctSettings;
        if ($param == '') return $dctSettings[$section] ?? null;
        return $dctSettings[$section][$param] ?? null;
    }
    
	
    

    /*
     * вовзрващает компоненты модуля
    */
	public function getComponents ()
    {
		return array_map(
				function ($p) {return str_replace($this->MODULE_PATH_ABS.'/install/components/'.$this->MODULE_SPACE.'/','',$p);}, 
				glob($this->MODULE_PATH_ABS.'/install/components/'.$this->MODULE_SPACE.'/[abcdefghijklmnopqrstuvwxyz\.]*')
			);
    }
    

    
    /*
     * возвращает список файлов из папки /admin/
    */
    public function getAdminFiles ()
    {
		return array_map(
				function ($p) {return basename($p);}, 
				glob($this->MODULE_PATH_ABS.'/admin/[-_abcdefghijklmnopqrstuvwxyz\.]*.php')
			);
    }
    



    /*
     * вовзрващает папки для установки
    */
	public function getFolders4Install (string $FolderName)
    {
        $StoragePath = $this->MODULE_PATH_ABS.'/install/'.$FolderName.'/';
		return array_map(
				function ($p) use ($StoragePath) {return str_replace($StoragePath,'',$p);}, 
				glob($StoragePath.'[abcdefghijklmnopqrstuvwxyz\.]*')
			);
    }
    

     /*
     * возвращает список библиотек модуля
    */
    public function getJs() {
		return array_map(
				function ($p) {return str_replace($this->MODULE_PATH_ABS.'/install/js/'.$this->MODULE_SPACE.'/','',$p);}, 
				glob($this->MODULE_PATH_ABS.'/install/js/'.$this->MODULE_SPACE.'/[abcdefghijklmnopqrstuvwxyz\.]*')
			);
    }
    #
    
    /*
     * возвращает список папок с изображениями для модуля
     * обычно /install/images/{MODULE_SPACE}/{MODULE_UID}
    */
    public function getImg () {
		return array_map(
				function ($p) {return str_replace($this->MODULE_PATH_ABS.'/install/images/'.$this->MODULE_SPACE.'/','',$p);}, 
				glob($this->MODULE_PATH_ABS.'/install/images/'.$this->MODULE_SPACE.'/[abcdefghijklmnopqrstuvwxyz\.]*')
			);
    }
    #
	
    #TODO: придумать обобщенный способ автозагрузки сущностьей - просто переместить /tables/ в lib?
    /** @var array */
    private $regEntities = false;
    /** @var array */
    private $lstEntities = false;
    public function regEntities (): array
    {
        if ($this->regEntities === false) {
            $this->regEntities = [];
            
            $arFilesEntity = glob($this->MODULE_PATH_ABS.'/tables/[abcdefghijklmnopqrstuvwxyz]*.php');
            if (count($arFilesEntity)) {
                foreach ($arFilesEntity as $file) {
                    $entityName = '\\'.ucfirst($this->MODULE_SPACE)
                            .'\\'.ucfirst($this->MODULE_UID)
                            .'\\'.ucfirst(str_replace('.php','',basename($file))).'Table';
                    $this->regEntities[$entityName] = str_replace(\Bitrix\Main\Application::getDocumentRoot(),'',$file);
                }
                
                \Bitrix\Main\Loader::registerAutoLoadClasses(null, $this->regEntities);
            }
        }
        return $this->regEntities;
    }

	public function getEntities (): array
    {
        if ($this->lstEntities === false) {
            $this->lstEntities = [];
            foreach ($this->regEntities() as $entityName=>$_) {
                $this->lstEntities[] = $entityName::getEntity();
            }
        }
		
        return $this->lstEntities;
    }
    
    
    ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // методы установки
    ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    const INSTALLEDFOLDERS = ['services','js','tools','images'];
    /** Возвращает исходные файлы и каталоги по путям установки. */
    private function getInstallAssets (): array
    {
        $refSources = [];
        foreach ($this->getComponents() as $Name) {
            $Path = '/components/'.$this->MODULE_SPACE.'/'.$Name;
            $refSources['/bitrix'.$Path] = $this->MODULE_PATH_ABS.'/install'.$Path;
        }
        foreach ($this::INSTALLEDFOLDERS as $FolderName) {
            foreach ($this->getFolders4Install($FolderName) as $Name) {
                $refSources['/bitrix/'.$FolderName.'/'.$this->MODULE_ID.'/'.$Name] =
                    $this->MODULE_PATH_ABS.'/install/'.$FolderName.'/'.$Name;
            }
        }
        return $refSources;
    }

    /** Загружает маршруты установленных модулей x.* в стабильном порядке. */
    public static function registerRoutes (\Bitrix\Main\Routing\RoutingConfigurator $routes): void
    {
        $ulModules = array_keys(\Bitrix\Main\ModuleManager::getInstalledModules());
        sort($ulModules, SORT_STRING);
        foreach ($ulModules as $ModuleId) {
            if (!preg_match('/^x\.[a-z0-9_]+$/D', $ModuleId)) continue;
            $ModulePath = \Bitrix\Main\Loader::getLocal('modules/'.$ModuleId);
            if ($ModulePath === false) continue;
            $Directory = $ModulePath.'/routes';
            if (!is_dir($Directory) || is_link($Directory)) continue;
            $ulFiles = glob($Directory.'/*.php') ?: [];
            sort($ulFiles, SORT_STRING);
            foreach ($ulFiles as $File) {
                if (!is_file($File) || is_link($File)) continue;
                self::loadRouteFile($routes, $File);
            }
        }
    }

    /** Изолирует переменные подключаемого файла от обхода модулей. */
    private static function loadRouteFile (\Bitrix\Main\Routing\RoutingConfigurator $routes, string $File): void
    {
        $callback = include $File;
        if (!is_callable($callback)) throw new \RuntimeException('Файл маршрутов должен вернуть функцию: '.$File);
        $callback($routes);
    }

    private const ROUTE_STUB = '/local/routes/x.php';

    /** Размещает общую точку входа и подключает её, если настройки не управляются проектом. */
    private function installRoutes (): void
    {
        $Root = \Bitrix\Main\Application::getDocumentRoot();
        $Target = $Root.self::ROUTE_STUB;
        $this->assertSafeParent($Root, self::ROUTE_STUB);
        if (file_exists($Root.'/bitrix/routes/x.php') || is_link($Root.'/bitrix/routes/x.php')) {
            throw new \RuntimeException('Имя bitrix/routes/x.php уже занято.');
        }
        if (is_link($Target) || (file_exists($Target) && !self::matchesRouteStub($Target))) {
            throw new \RuntimeException('Путь local/routes/x.php уже занят.');
        }
        if (!is_file($Target)) {
            $Dir = dirname($Target);
            if (!is_dir($Dir) && !@mkdir($Dir, BX_DIR_PERMISSIONS, true) && !is_dir($Dir)) return;
            $Content = file_get_contents(dirname(__DIR__).'/install/routes/x.php');
            if ($Content === false) throw new \RuntimeException('Не удалось прочитать шаблон маршрутов x.module.');
            $file = @fopen($Target, 'xb');
            if ($file === false) return;
            $this->installRollback[] = static fn () => unlink($Target);
            try {
                if (fwrite($file, $Content) !== strlen($Content)) {
                    throw new \RuntimeException('Не удалось записать local/routes/x.php.');
                }
            } finally {
                fclose($file);
            }
            $this->recordRouteOwnership('owns_route_stub');
        }

        $config = \Bitrix\Main\Config\Configuration::getInstance();
        $dctPrevious = $config->get('routing');
        if (in_array('x.php', $dctPrevious['config'] ?? [], true) || !self::canEditRouting()) return;
        $dctRouting = $dctPrevious ?? [];
        $dctRouting['config'][] = 'x.php';
        $this->installRollback[] = static function () use ($config, $dctPrevious): void {
            if ($dctPrevious === null) {
                $config->delete('routing')->saveConfiguration();
            } else {
                $config->add('routing', $dctPrevious)->saveConfiguration();
            }
        };
        $config->add('routing', $dctRouting)->saveConfiguration();
        $this->recordRouteOwnership('owns_route_setting');
    }

    /** Помечает только созданные установщиком файл и настройку. */
    private function recordRouteOwnership (string $Name): void
    {
        $Previous = \Bitrix\Main\Config\Option::getRealValue('x.module', $Name, '');
        $this->installRollback[] = static function () use ($Name, $Previous): void {
            if ($Previous === null) {
                \Bitrix\Main\Config\Option::delete('x.module', ['name' => $Name, 'site_id' => '']);
            } else {
                \Bitrix\Main\Config\Option::set('x.module', $Name, $Previous, '');
            }
        };
        \Bitrix\Main\Config\Option::set('x.module', $Name, 'Y', '');
    }

    private static function canEditRouting (): bool
    {
        $SettingsPath = \Bitrix\Main\Loader::getLocal('.settings.php');
        $config = \Bitrix\Main\Config\Configuration::getInstance();
        if (!$SettingsPath || !is_writable($SettingsPath) || is_link($SettingsPath)
            || \Bitrix\Main\Loader::getLocal('.settings_extra.php')
            || (method_exists($config, 'isReadonly') && $config->isReadonly('routing'))) return false;
        for ($Dir = dirname($SettingsPath); $Dir !== dirname($Dir); $Dir = dirname($Dir)) {
            if (file_exists($Dir.'/.git')) return false;
        }
        return !file_exists(\Bitrix\Main\Loader::getDocumentRoot().'/local/.git');
    }

    private static function matchesRouteStub (string $Target): bool
    {
        return is_file($Target) && !is_link($Target)
            && hash_file('sha256', $Target) === hash_file('sha256', dirname(__DIR__).'/install/routes/x.php');
    }

    /** Сообщает только о недостающих шагах подключения. */
    public static function routeConfigurationNotice (): ?string
    {
        $lstMissing = [];
        if (!self::matchesRouteStub(\Bitrix\Main\Loader::getDocumentRoot().self::ROUTE_STUB)) {
            $lstMissing[] = 'Разместите install/routes/x.php из x.module в local/routes/.';
        }
        if (!in_array('x.php', \Bitrix\Main\Config\Configuration::getValue('routing')['config'] ?? [], true)) {
            $lstMissing[] = 'Добавьте x.php в routing.config сайта, сохранив остальные файлы.';
        }
        return $lstMissing ? implode(' ', $lstMissing) : null;
    }

    /** Удаляет только принадлежащую x.module точку подключения. */
    private function uninstallRoutes (): void
    {
        $Root = \Bitrix\Main\Application::getDocumentRoot();
        $Target = $Root.self::ROUTE_STUB;
        $this->assertSafeParent($Root, self::ROUTE_STUB);
        if (\Bitrix\Main\Config\Option::get('x.module', 'owns_route_setting', 'N', '') === 'Y' && self::canEditRouting()) {
            $dctRouting = \Bitrix\Main\Config\Configuration::getValue('routing') ?? [];
            if (in_array('x.php', $dctRouting['config'] ?? [], true)) {
                $dctRouting['config'] = array_values(array_diff($dctRouting['config'], ['x.php']));
                \Bitrix\Main\Config\Configuration::setValue('routing', $dctRouting);
            }
        }
        if (\Bitrix\Main\Config\Option::get('x.module', 'owns_route_stub', 'N', '') === 'Y'
            && self::matchesRouteStub($Target) && !unlink($Target)) {
            throw new \RuntimeException('Не удалось удалить local/routes/x.php.');
        }
        foreach (['owns_route_stub', 'owns_route_setting'] as $Name) {
            \Bitrix\Main\Config\Option::delete('x.module', ['name' => $Name, 'site_id' => '']);
        }
    }

    /** Сбрасывает скомпилированные маршруты Bitrix. */
    public static function clearRouteCache (): void
    {
        \Bitrix\Main\Data\Cache::createInstance()->cleanDir('routing');
    }

    /** Возвращает содержимое переходника для новой установки или старого релиза. */
    private function getAdminStub (string $Name, bool $Legacy = false): string
    {
        $Path = var_export($this->MODULE_PATH.'/admin/'.$Name, true);
        if ($Legacy) {
            return '<'.'?'."\n                "
                .'$path = $_SERVER[\'DOCUMENT_ROOT\'].'.$Path.";\n                "
                .'if (file_exists($path)) require($path);'."\n                ";
        }
        return "<?php\n"
            .'$path = $_SERVER[\'DOCUMENT_ROOT\'] . '.$Path.";\n"
            .'if (file_exists($path)) { require($path); }'."\n";
    }

    /** Проверяет, что запись или удаление не пройдут через символьную ссылку. */
    private function assertSafeParent (string $Root, string $Path): void
    {
        if (!str_starts_with($Path, '/') || str_contains($Path, '\\')
                || array_intersect(['.', '..'], explode('/', $Path))) {
            throw new \RuntimeException('Некорректный путь установки: '.$Path);
        }
        $Parent = dirname($Path);
        while ($Parent !== '/') {
            if (is_link($Root.$Parent)) {
                throw new \RuntimeException('Символьная ссылка в пути установки: '.$Parent);
            }
            $Parent = dirname($Parent);
        }
    }

    /** Регистрирует созданные каталоги для отката, не затрагивая существующие. */
    private function prepareInstallParent (string $Root, string $Path): void
    {
        $this->assertSafeParent($Root, $Path);
        $lstParents = [];
        for ($Parent = dirname($Path); $Parent !== '/' && !is_dir($Root.$Parent); $Parent = dirname($Parent)) {
            $lstParents[] = $Root.$Parent;
        }
        foreach (array_reverse($lstParents) as $Directory) {
            if (!@mkdir($Directory, BX_DIR_PERMISSIONS)) {
                throw new \RuntimeException('Не удалось создать каталог для '.$Path);
            }
            $this->installRollback[] = static fn () => @rmdir($Directory);
        }
    }

    /** Сверяет результат копирования: Bitrix не возвращает ошибки вложенных операций. */
    private function verifyCopy (string $Source, string $Target): void
    {
        if (is_dir($Source)) {
            if (!is_dir($Target)) throw new \RuntimeException('Каталог не скопирован: '.$Target);
            foreach (new \FilesystemIterator($Source) as $entry) {
                $this->verifyCopy($entry->getPathname(), $Target.'/'.$entry->getFilename());
            }
        } else {
            $Hash = is_file($Source) ? hash_file('sha256', $Source) : false;
            if ($Hash === false || !is_file($Target) || $Hash !== hash_file('sha256', $Target)) {
                throw new \RuntimeException('Файл не скопирован: '.$Target);
            }
        }
    }

    /** Не позволяет копировать ссылки, циклические деревья и специальные файлы. */
    private function assertCopySource (string $Source): void
    {
        if (is_link($Source) || (!is_file($Source) && !is_dir($Source))) {
            throw new \RuntimeException('Неподдерживаемый источник установки: '.$Source);
        }
        if (is_dir($Source)) {
            foreach (new \FilesystemIterator($Source) as $entry) {
                $this->assertCopySource($entry->getPathname());
            }
        }
    }

    /** Устанавливает файлы, не перезаписывая существующие ресурсы. */
    public function InstallFiles ()
    {
        $Standalone = $this->installRollback === null;
        if ($Standalone) $this->installRollback = [];

        $Root = \Bitrix\Main\Application::getDocumentRoot();
        try {
            foreach ($this->getInstallAssets() as $Path => $Source) {
                $this->prepareInstallParent($Root, $Path);
                if (file_exists($Root.$Path) || is_link($Root.$Path)) {
                    throw new \RuntimeException('Путь установки уже занят: '.$Path);
                }
                $this->assertCopySource($Source);
                $this->installRollback[] = fn () => $this->deleteInstalledPath($Root, $Path);
                if (!CopyDirFiles($Source, $Root.$Path, false, true)) {
                    throw new \RuntimeException('Не удалось скопировать: '.$Path);
                }
                $this->verifyCopy($Source, $Root.$Path);
            }

            foreach ($this->getAdminFiles() as $Name) {
                $Path = '/bitrix/admin/'.$this->MODULE_BXCLASS.'_'.$Name;
                $this->prepareInstallParent($Root, $Path);
                $file = @fopen($Root.$Path, 'xb');
                if ($file === false) throw new \RuntimeException('Не удалось создать: '.$Path);

                $this->installRollback[] = fn () => $this->deleteInstalledPath($Root, $Path);
                try {
                    $Content = $this->getAdminStub($Name);
                    $Written = fwrite($file, $Content);
                } finally {
                    fclose($file);
                }
                if ($Written !== strlen($Content)) throw new \RuntimeException('Не удалось записать: '.$Path);
            }
        } catch (\Throwable $error) {
            if (!$Standalone) throw $error;
            $this->rollbackInstall();
            return false;
        } finally {
            if ($Standalone) $this->installRollback = null;
        }
        return true;
    }

    /** Удаляет установленные ресурсы, сохраняя пользовательские загрузки. */
    public function UnInstallFiles ()
    {
        $Root = \Bitrix\Main\Application::getDocumentRoot();
        foreach ($this->getInstallAssets() as $Path => $_) {
            $this->deleteInstalledPath($Root, $Path);
        }
        foreach ($this->getAdminFiles() as $Name) {
            $Path = '/bitrix/admin/'.$this->MODULE_BXCLASS.'_'.$Name;
            $this->assertSafeParent($Root, $Path);
            if (is_link($Root.$Path) || !is_file($Root.$Path)) continue;
            $Content = file_get_contents($Root.$Path);
            if ($Content === $this->getAdminStub($Name) || $Content === $this->getAdminStub($Name, true)) {
                $this->deleteInstalledPath($Root, $Path);
            }
        }
        return true;
    }

    /** Удаляет путь модуля и сообщает об ошибке файловой операции. */
    private function deleteInstalledPath (string $Root, string $Path): void
    {
        $this->assertSafeParent($Root, $Path);
        if ((is_link($Root.$Path) || file_exists($Root.$Path)) && !DeleteDirFilesEx($Path, $Root)) {
            throw new \RuntimeException('Не удалось удалить: '.$Path);
        }
    }
	
	
	public function InstallTables() {
		$lstEntities = $this->getEntities();
		if (count($lstEntities)) {
			$connection = \Bitrix\Main\Application::getInstance()->getConnection();
			
			foreach ($lstEntities as $entity) {
				$tableName = $entity->getDBTableName();
				
				if (!$connection->isTableExists($tableName)) {
					$entity->createDbTable();
                    if ($this->installRollback !== null) {
                        $this->installRollback[] = static fn () => $connection->dropTable($tableName);
                    }
				}
			}
		}
		
        return true;
    }
    
    public function UnInstallTables() {
		$lstEntities = $this->getEntities();
		if (count($lstEntities)) {
			$connection = \Bitrix\Main\Application::getInstance()->getConnection();
			
			foreach ($lstEntities as $entity) {
				$tableName = $entity->getDBTableName();
				
				if ($connection->isTableExists($tableName)) $connection->dropTable($tableName);
			}
		}
        return true;
    }
	
	public function InstallEvents () {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
		foreach ($this->getHandlers() as $arEvent) {
            if ($arEvent['compatible'] ?? false) {
                $eventManager->registerEventHandlerCompatible(
                        $arEvent['module'],
                        $arEvent['event'],
                        $this->MODULE_ID,
                        $arEvent['class'], 
                        $arEvent['method']
                    );
            } else $eventManager->registerEventHandler(
                    $arEvent['module'],
					$arEvent['event'],
					$this->MODULE_ID,
					$arEvent['class'], 
					$arEvent['method']
                );
		}

		return true;
	}

	public function UnInstallEvents () {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
		foreach ($this->getHandlers() as $arEvent) {
			$eventManager->unRegisterEventHandler(
					$arEvent['module'],
					$arEvent['event'],
					$this->MODULE_ID,
					$arEvent['class'], 
					$arEvent['method']
				);
		}


		return true;
	}
    

    // агенты
    public function getAgents ()
    {
        return $this->getSetup('agents');
	}
    
    public function InstallAgents (): bool
    {
        foreach ($this->getAgents() as $dctAgent) {
            if ($dctAgent['name'] && $dctAgent['interval']) {
                $AgentId = \CAgent::AddAgent(
                        $dctAgent['name'], 
                        $this->MODULE_ID, 
                        $dctAgent['period'] ?? 'N',
                        $dctAgent['interval']
                    );
                if (!$AgentId) return false;
            }
            
        }
		return true;
	}
    
    public function UnInstallAgents (): bool
    {
        \CAgent::RemoveModuleAgents($this->MODULE_ID);
		return true;
	}
    
    
    
    /** Отменяет выполненные шаги, даже если отдельное действие отката завершилось ошибкой. */
    private function rollbackInstall (): bool
    {
        $Success = true;
        foreach (array_reverse($this->installRollback) as $Undo) {
            try {
                if ($Undo() === false) $Success = false;
            } catch (\Throwable $error) {
                $Success = false;
                error_log($error->getMessage());
            }
        }
        return $Success;
    }

    /** Проверяет зависимости и устанавливает модуль с откатом штатных шагов. */
    public function DoInstall ()
    {
        global $DB, $APPLICATION, $step;

        if (\Bitrix\Main\ModuleManager::isModuleInstalled($this->MODULE_ID)) return true;
        foreach ($this->getDependencies() as $ModuleId) {
            if (!\Bitrix\Main\ModuleManager::isModuleInstalled($ModuleId)) {
                $APPLICATION->ThrowException('Не установлен необходимый модуль: '.htmlspecialcharsbx($ModuleId));
                return false;
            }
        }

        $this->installRollback = [];
        try {
            if ($this->InstallFiles() === false || $this->InstallTables() === false) {
                throw new \RuntimeException('Не удалось установить файлы или таблицы модуля');
            }
            $this->installRollback[] = function () {
                if (\Bitrix\Main\ModuleManager::isModuleInstalled($this->MODULE_ID)) {
                    \Bitrix\Main\ModuleManager::delete($this->MODULE_ID);
                    if ($this->MODULE_SPACE === 'x') self::clearRouteCache();
                }
            };
            RegisterModule($this->MODULE_ID);
            if (!\Bitrix\Main\ModuleManager::isModuleInstalled($this->MODULE_ID)) {
                throw new \RuntimeException('Не удалось зарегистрировать модуль');
            }
            if ($this->MODULE_ID === 'x.module') $this->installRoutes();

            $this->installRollback[] = fn () => $this->UnInstallEvents();
            if ($this->InstallEvents() === false) throw new \RuntimeException('Не удалось установить обработчики');
            $this->installRollback[] = fn () => $this->UnInstallAgents();
            if ($this->InstallAgents() === false) throw new \RuntimeException('Не удалось установить агентов');

            $Path = $this->MODULE_PATH_ABS.'/install/install.php';
            if (is_file($Path) && (include $Path) === false) {
                throw new \RuntimeException('Ошибка дополнительного сценария установки');
            }
            if ($this->MODULE_SPACE === 'x') self::clearRouteCache();
        } catch (\Throwable $error) {
            $Message = $error->getMessage();
            if (!$this->rollbackInstall()) $Message .= ' (откат выполнен не полностью)';
            $APPLICATION->ThrowException(htmlspecialcharsbx($Message));
            return false;
        } finally {
            $this->installRollback = null;
        }

        $APPLICATION->IncludeAdminFile($this->getMessage('INSTALL_TITLE'), $this->MODULE_PATH_ABS.'/install/step.php');
        return true;
    }

    /** В административном интерфейсе запрашивает подтверждение; по умолчанию сохраняет данные. */
    public function DoUninstall ()
    {
        global $DB, $APPLICATION, $step, $USER;

        $request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
        $IsAdminPage = defined('ADMIN_SECTION') && ADMIN_SECTION === true;
        $Confirmed = $IsAdminPage && $request->isPost() && check_bitrix_sessid()
            && $USER instanceof \CUser && $USER->CanDoOperation('edit_other_settings')
            && $request->getPost('x_module_uninstall') === $this->MODULE_ID;
        $Path = dirname(__DIR__).'/install/unstep.php';
        if ($IsAdminPage && !$Confirmed) {
            $APPLICATION->IncludeAdminFile($this->getMessage('UNINSTALL_TITLE'), $Path);
            return false;
        }

        // выбросим событие OnModuleUnInstall для всех модулей, чтобы они могли проверить свои зависимости от нашего модуля и запретить удаление, если эти зависимости есть
        $event = new \Bitrix\Main\Event($this->MODULE_ID, 'OnModuleUnInstall', ['MODULE_ID' => $this->MODULE_ID]);
        $event->send();
        foreach ($event->getResults() as $eventResult) {
            if ($eventResult->getResultType() === \Bitrix\Main\EventResult::ERROR) {
                $Message = $eventResult->getParameters()['message'] ?? 'Module has dependencies';
                $APPLICATION->ThrowException(htmlspecialcharsbx($Message));
                return false;
            }
        }

        $SaveData = !$Confirmed || $request->getPost('savedata') !== 'N';
        try {
            $Root = \Bitrix\Main\Application::getDocumentRoot();
            if (!$SaveData) $this->assertSafeParent($Root, '/upload/'.$this->MODULE_ID);
            if ($this->UnInstallFiles() === false) throw new \RuntimeException('Не удалось удалить файлы модуля');
            if (!$SaveData) {
                if ($this->UnInstallTables() === false) throw new \RuntimeException('Не удалось удалить таблицы модуля');
                $this->deleteInstalledPath($Root, '/upload/'.$this->MODULE_ID);
            }
            if ($this->UnInstallAgents() === false || $this->UnInstallEvents() === false) {
                throw new \RuntimeException('Не удалось удалить агентов или обработчики модуля');
            }

            $UninstallScript = $this->MODULE_PATH_ABS.'/install/uninstall.php';
            if (is_file($UninstallScript) && (include $UninstallScript) === false) {
                throw new \RuntimeException('Ошибка дополнительного сценария удаления');
            }
            if ($this->MODULE_ID === 'x.module') $this->uninstallRoutes();
            UnRegisterModule($this->MODULE_ID);
            if ($this->MODULE_SPACE === 'x') self::clearRouteCache();
        } catch (\Throwable $error) {
            $APPLICATION->ThrowException(htmlspecialcharsbx($error->getMessage()));
            return false;
        }

        if ($IsAdminPage) $APPLICATION->IncludeAdminFile($this->getMessage('UNINSTALL_TITLE'), $Path);
        return true;
    }


    public static function stopUnInstallDependence(\Bitrix\Main\Event $event) 
    {
        $UninstallModuleId = $event->getParameter('MODULE_ID');

        $module = new static;
        $lstDependencies = $module->getDependencies();

        if (!is_array($lstDependencies) || !in_array($UninstallModuleId, $lstDependencies)) return;

        $ErrorMessage = $module->getMessage('DEPENDENCE_ERROR', ['#MODULE#' => $UninstallModuleId]);
        if (!$ErrorMessage) $ErrorMessage = 'Module has dependencies: '.$module->MODULE_ID.' depends on '.$UninstallModuleId;

        return new \Bitrix\Main\EventResult(
                \Bitrix\Main\EventResult::ERROR,
                ['message' => $ErrorMessage]
            );
    }
	
    
    ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // debug
    
    /*
     * корневая папка логов модулей: абсолютный путь из настройки log_dir модуля x.module
     * или <корень сайта>/local/.logs/modules
    */
    public static function logRoot (): string
    {
        $Root = self::normalizeLogDir(\Bitrix\Main\Config\Option::get('x.module', 'log_dir', ''));
        if ($Root === '') $Root = \Bitrix\Main\Application::getDocumentRoot().'/local/.logs/modules';
        return $Root;
    }

    /*
     * папка логов конкретного модуля (по имени папки модуля, например x.immcp)
    */
    public static function logDirectory (string $ModuleDir): string
    {
        return self::logRoot().'/'.$ModuleDir;
    }

    /*
     * приводит значение настройки к абсолютному пути без хвостового слеша;
     * относительные пути, '..' и управляющие символы отбрасываются (возвращается пустая строка)
    */
    public static function normalizeLogDir ($Value): string
    {
        $Value = rtrim(trim((string)$Value), '/');
        if ($Value === '' || $Value[0] !== '/') return '';
        if (preg_match('/[\x00-\x1f]/', $Value) || in_array('..', explode('/', $Value), true)) return '';
        return $Value;
    }

    public function logger (string $Name='', int $Size=8388608): \Bitrix\Main\Diag\FileLogger
    {

        if (!\Bitrix\Main\IO\Directory::isDirectoryExists($this->LogDirPath)) {
            \Bitrix\Main\IO\Directory::createDirectory($this->LogDirPath);
        }
        $LogPath = $this->LogDirPath.'/'.$Name.'.log.txt';
        $logger = new \Bitrix\Main\Diag\FileLogger(
                $LogPath,
                 $Size
            );

        return $logger;
    }
    
    /*
     * возвращает список объектов io файлов-логов
    */
    public function getLogs (): array
    {
        if (!$this->LogDirPath) return [];
        
        $lstLogsFiles = [];

        $logDirectory = new \Bitrix\Main\IO\Directory($this->LogDirPath);
        if ($logDirectory->isExists() && $logDirectory->isDirectory()) {
            foreach ($logDirectory->getChildren() as $logFile) {
                if ($logFile->isFile()
                        && $logFile->getExtension() == 'log'
                    ) {
                    $lstLogsFiles[] = $logFile;
                }
            }
        }
        
        return $lstLogsFiles;
    }
    
    ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // файлы документации
    
    private $parsedown;
    public function getDoc (string $FileName)
    {
        $FileName = strtoupper($FileName).'.md';
        
        if (\Bitrix\Main\IO\File::isFileExists($this->MODULE_PATH_ABS.'/'.$FileName)) {
            $file = new \Bitrix\Main\IO\File($this->MODULE_PATH_ABS.'/'.$FileName);
            
            if (!$this->parsedown) {
                $this->parsedown = new \Parsedown();
            }
            return $this->parsedown->text($file->getContents());
        }
        return '';
    }
    
    
}
