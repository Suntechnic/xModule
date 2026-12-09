<?php
namespace X\Module;

class Modules implements \Iterator
{
    protected array $lstModules = [];

    protected array $lstBitrixModuleDirs = [
            '/local/modules',
            '/bitrix/modules',
        ];
    
    function __construct()
    {
        $this->lstModules = [];
        
        $lstModulesDirsPathes = [];
        foreach ($this->lstBitrixModuleDirs as $BxModuleFolder) {
            array_push($lstModulesDirsPathes, ...glob(\Bitrix\Main\Application::getDocumentRoot().$BxModuleFolder.'/*'));
        }
        
        foreach ($lstModulesDirsPathes as $ModuleDirPath) {
            if (\Bitrix\Main\IO\File::isFileExists($ModuleDirPath.'/lib/module.php')) {
                $MODULE_ID = basename($ModuleDirPath);
                if ($MODULE_ID === 'x.module' || isset($this->lstModules[$MODULE_ID])) continue;
                $dctProps = self::getModuleProps($MODULE_ID);
                if (!$dctProps || !\Bitrix\Main\ModuleManager::isModuleInstalled($MODULE_ID)
                        || !\Bitrix\Main\Loader::includeModule($MODULE_ID)) continue;

                $ModuleObjectClass = $dctProps['CLASS'].'\Module';
                if (is_subclass_of($ModuleObjectClass, Module::class)) {
                    $this->lstModules[$MODULE_ID] = new $ModuleObjectClass();
                }
            }
        }
    }
    
    
    public function current(): mixed
    {
        return current($this->lstModules);
    }

    public function key(): mixed
    {
        return key($this->lstModules);
    }

    public function next(): void
    {
        next($this->lstModules);
    }

    public function rewind(): void
    {
        reset($this->lstModules);
    }

    public function valid(): bool
    {
        return null !== key($this->lstModules);
    }
    
    public function count(): int
    {
        return count($this->lstModules);
    }
    
    
    //
    private static array $refProps = [];
    public static function getModuleProps (string $MODULE_ID): array
    {
        if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\.[a-zA-Z_][a-zA-Z0-9_]*\z/', $MODULE_ID)) return [];

        if (!isset(self::$refProps[$MODULE_ID])) {
            $dctProps['MODULE_DIR'] = $MODULE_ID;
		
            $lstDebris = explode('.',$dctProps['MODULE_DIR']);

            $dctProps['MODULE_PNS'] = $lstDebris[0];
            $dctProps['MODULE_NAME'] = $lstDebris[1];
            $dctProps['MODULE_ID'] = $dctProps['MODULE_PNS'].'.'.$dctProps['MODULE_NAME'];
            
            $dctProps['MODULE_CLASS'] = $dctProps['MODULE_PNS'].'_'.$dctProps['MODULE_NAME'];
            $dctProps['MODULE_SP'] = strtoupper($dctProps['MODULE_PNS']).'_'.strtoupper($dctProps['MODULE_NAME']).'_';
            
            $dctProps['PNS'] = ucfirst($dctProps['MODULE_PNS']);
            $dctProps['NAME'] = ucfirst($dctProps['MODULE_NAME']);
            $dctProps['CLASS'] = $dctProps['PNS'].'\\'.$dctProps['NAME'];
            self::$refProps[$MODULE_ID] = $dctProps;
        }
        
        return self::$refProps[$MODULE_ID];
    }

    //
    public static function getModule (string $MODULE_ID)
    {
        $dctProps = self::getModuleProps($MODULE_ID);
        if (!$dctProps) return null;
        
        return new ($dctProps['CLASS'].'\Module');
    }
    
}
