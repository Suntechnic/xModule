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
        $this->LogDirPath =
                \Bitrix\Main\Application::getDocumentRoot()
                .'/local/.logs/modules/'
                .$this->MODULE_DIR;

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
        include($this->MODULE_PATH_ABS.'/composer/vendor/autoload.php');
    }
    
    public function getSetup (string $SetupName): array
    {
        $SetupFile = '.'.strtolower($SetupName).'.php';
        if (!is_array($this->CONFIG[$SetupName])) {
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
        if ($refOptions[$Code]) $default = $refOptions[$Code]['default'];
        $Value = \Bitrix\Main\Config\Option::get(
                $this->MODULE,
                $this->getOptionKey($Code),
                $default
            );
        if ($refOptions[$Code] && $refOptions[$Code]['validate']) {
            $Value = $refOptions[$Code]['validate']($Value);
        } 
        return $Value;
    }
    
    public function setOption (string $Code, $Value)
    {
        $refOptions = $this->getOptions();
        if ($refOptions[$Code] && $refOptions[$Code]['validate']) {
            $Value = $refOptions[$Code]['validate']($Value);
        }

        return \Bitrix\Main\Config\Option::set(
                $this->MODULE,
                $this->getOptionKey($Code),
                $Value
            );
    }
    
    public function getSettings (string $Key='')
    {
        $dctSettings = $this->getSetup('settings');
        if ($Key) return $dctSettings[$Key];
        return $dctSettings;
    }
    
    public function getAjaxControllers (): array
    {
        $refControllers = $this->getSettings('controllers')['value']['namespaces'];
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
        if ($param == '') return $dctSettings[$section];
        return $dctSettings[$section][$param];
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
    public function InstallFiles () {
        
		// компоненты
		$arComponents = $this->getComponents();
		if (count($arComponents)) {
			foreach ($arComponents as $compName) {
				CopyDirFiles(
						$this->MODULE_PATH_ABS.'/install/components/'.$this->MODULE_SPACE.'/'.$compName,
						\Bitrix\Main\Application::getDocumentRoot().'/bitrix/components/'.$this->MODULE_SPACE.'/'.$compName,
						true,
						true
					);
			}
		}
        
        // установка папок
        foreach ($this::INSTALLEDFOLDERS as $FolderName) {

            $StoragePath = $this->MODULE_PATH_ABS.'/install/'.$FolderName.'/';
            $lstSubFolders = array_map(
                    function ($p) use ($StoragePath) {return str_replace($StoragePath,'',$p);}, 
                    glob($StoragePath.'[abcdefghijklmnopqrstuvwxyz\.]*')
                );
            if (is_array($lstSubFolders) && count($lstSubFolders)) {
                foreach ($lstSubFolders as $SubFolderName) {
                    $Source = $StoragePath.$SubFolderName;
                    $Target = \Bitrix\Main\Application::getDocumentRoot()
                            .'/bitrix/'
                            .$FolderName.'/'
                            .$this->MODULE_ID.'/'
                            .$SubFolderName;
                    CopyDirFiles(
                            $Source,
                            $Target,
                            true,
                            true
                        );
                }
            }
        }
        
        // файлы админки
		$arAdminFiles = $this->getAdminFiles();
		if (count($arAdminFiles)) {
			foreach ($arAdminFiles as $admFile) {
                
                $contentAdminFile = '<?
                $path = $_SERVER[\'DOCUMENT_ROOT\'].\''.$this->MODULE_PATH.'/admin/'.$admFile.'\';
                if (file_exists($path)) require($path);
                ';
                
                $pathAdminFile =\Bitrix\Main\Application::getDocumentRoot().'/bitrix/admin/'.$this->MODULE_BXCLASS.'_'.$admFile;
                
                $adminFile = new \Bitrix\Main\IO\File($pathAdminFile);
                
                if (!$adminFile->isExists()) {
                    $adminFile->putContents($contentAdminFile);
                }
			}
		}
        
        
        
        
        return true;
    }
    
    public function UnInstallFiles() {
        
		// компоненты
		$arComponents = $this->getComponents();
		if (count($arComponents)) {
			foreach ($arComponents as $CompName) {
				DeleteDirFilesEx('/bitrix/components/'.$this->MODULE_SPACE.'/'.$CompName);
			}
		}
        
        // файлы адаминки
        $arAdminFiles = $this->getAdminFiles();
		if (count($arAdminFiles)) {
			foreach ($arAdminFiles as $admFile) {
				DeleteDirFilesEx('/bitrix/admin/'.$this->MODULE_BXCLASS.'_'.$admFile);
			}
		}
        
        // деустановка папок
        foreach ($this::INSTALLEDFOLDERS as $FolderName) {
            DeleteDirFilesEx('/bitrix/'.$FolderName.'/'.$this->MODULE_ID);
        }
		
		// файлы в upload если модуль насоздавал
		DeleteDirFilesEx('/upload/'.$this->MODULE_ID);
        return true;
    }
	
	
	public function InstallTables() {
		$lstEntities = $this->getEntities();
		if (count($lstEntities)) {
			$connection = \Bitrix\Main\Application::getInstance()->getConnection();
			
			foreach ($lstEntities as $entity) {
				$tableName = $entity->getDBTableName();
				
				if (!$connection->isTableExists($tableName)) {
					$entity->createDbTable();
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
            if ($arEvent['compatible']) {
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
                \CAgent::AddAgent(
                        $dctAgent['name'], 
                        $this->MODULE_ID, 
                        $dctAgent['period']?$dctAgent['period']:'N', 
                        $dctAgent['interval']
                    );
            }
            
        }
		return true;
	}
    
    public function UnInstallAgents (): bool
    {
        \CAgent::RemoveModuleAgents($this->MODULE_ID);
		return true;
	}
    
    
    
    public function DoInstall() {
		global $DB, $APPLICATION, $step;
        
        $this->InstallFiles();
        $this->InstallTables();
        RegisterModule($this->MODULE_ID);
        $this->InstallEvents();
        $this->InstallAgents();
        
        $installScript =  new \Bitrix\Main\IO\File($this->MODULE_PATH_ABS.'/install/install.php');
        if ($installScript->isExists()) include($installScript->getPath());
        
		$APPLICATION->IncludeAdminFile(
				GetMessage($this->MODULE_SP."INSTALL_TITLE"),
				$this->MODULE_PATH_ABS.'/install/step.php'
			);
    }
    
    public function DoUninstall() 
    {
        // выбросим событие OnModuleUnInstall для всех модулей, чтобы они могли проверить свои зависимости от нашего модуля и запретить удаление, если эти зависимости есть
        $event = new \Bitrix\Main\Event($this->MODULE_ID, 'OnModuleUnInstall', ['MODULE_ID' => $this->MODULE_ID]);
        $event->send();
	    if ($event->getResults()) {
            foreach($event->getResults() as $evenResult){
                if ($evenResult->getResultType() == \Bitrix\Main\EventResult::ERROR) {
                    global $APPLICATION;
                    $APPLICATION->ThrowException($evenResult->getParameters()['message'] ?? 'Module has dependencies');
                    return false;
                }
            }
        }

		global $DB, $APPLICATION, $step;
        
        $this->UnInstallAgents();
        $this->UnInstallEvents();
        UnRegisterModule($this->MODULE_ID);
        $this->UnInstallTables();
        $this->UnInstallFiles();
        
        $unInstallScript =  new \Bitrix\Main\IO\File($this->MODULE_PATH_ABS.'/install/uninstall.php');
        if ($unInstallScript->isExists()) include($unInstallScript->getPath());
        
		$APPLICATION->IncludeAdminFile(
				GetMessage($this->MODULE_SP."UNINSTALL_TITLE"),
				$this->MODULE_PATH_ABS.'/install/unstep.php'
			);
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
    
    public function logger (string $Name='', int $Size=8388608): \Bitrix\Main\Diag\FileLogger
    {

        if (!\Bitrix\Main\IO\Directory::isDirectoryExists($this->LogDirPath)) {
            \Bitrix\Main\IO\Directory::createDirectory($this->LogDirPath);
        }
        $LogPath = $this->LogDirPath.'/'.$Name.'.log.txt';
        $logger = new \Bitrix\Main\Diag\FileLogger(
                $LogPath,
                $this->$Size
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
    
    private $parserMD;
    public function getDoc (string $FileName)
    {
        $FileName = strtoupper($FileName).'.md';
        
        if (\Bitrix\Main\IO\File::isFileExists($this->MODULE_PATH_ABS.'/'.$FileName)) {
            $file = new \Bitrix\Main\IO\File($this->MODULE_PATH_ABS.'/'.$FileName);
            
            if (!$this->parserMD) $this->parserMD = new \cebe\markdown\MarkdownExtra();
            return $this->parserMD->parse($file->getContents());
        }
        return '';
    }
    
    
}
