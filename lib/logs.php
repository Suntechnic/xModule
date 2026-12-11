<?php

namespace X\Module;

final class Logs
{
    private const PAGE_LINES = 200;
    private const PAGE_BYTES = 262144;
    private const BLOCK_BYTES = 8192;

    private string $Root;

    public function __construct (string $Root)
    {
        $this->Root = !is_link($Root) ? (realpath($Root) ?: '') : '';
    }

    /** Возвращает каталоги модулей x.* в общем каталоге логов. */
    public function getModules (): array
    {
        if ($this->Root === '') return [];

        $lstModules = [];
        foreach (@scandir($this->Root) ?: [] as $ModuleId) {
            if (str_starts_with($ModuleId, 'x.') && $this->getDirectory($ModuleId) !== '') {
                $lstModules[] = $ModuleId;
            }
        }

        return $lstModules;
    }

    /** Возвращает метаданные обычных файлов лога в каталоге модуля. */
    public function getFiles (string $ModuleId): array
    {
        $Directory = $this->getDirectory($ModuleId);
        if ($Directory === '') return [];

        $lstFiles = [];
        foreach (array_diff(@scandir($Directory) ?: [], ['.', '..']) as $Name) {
            $dctFile = $this->getFile($ModuleId, $Name);
            if ($dctFile !== null) {
                $lstFiles[] = $dctFile;
            }
        }

        return $lstFiles;
    }

    /** Возвращает страницу, заканчивающуюся перед указанным байтом, или свежий хвост. */
    public function readPage (string $ModuleId, string $Name, ?int $Before): ?array
    {
        $dctFile = $this->getFile($ModuleId, $Name);
        if ($dctFile === null) return null;

        $stream = @fopen($dctFile['PATH'], 'rb');
        if ($stream === false) return null;

        try {
            $dctStat = fstat($stream);
            $dctCurrent = $this->getFile($ModuleId, $Name);
            if ($dctStat === false || $dctCurrent === null
                || [$dctStat['dev'], $dctStat['ino']] !== [$dctCurrent['DEV'], $dctCurrent['INO']]
                || [$dctFile['DEV'], $dctFile['INO']] !== [$dctCurrent['DEV'], $dctCurrent['INO']]) {
                return null;
            }

            $End = $Before !== null && $Before > 0 && $Before <= $dctStat['size'] ? $Before : $dctStat['size'];
            $Start = $End;
            $Text = '';
            $LineBreaks = 0;
            while ($Start > 0 && $End - $Start < self::PAGE_BYTES && $LineBreaks <= self::PAGE_LINES) {
                $Length = min(self::BLOCK_BYTES, $Start, self::PAGE_BYTES - ($End - $Start));
                $Start -= $Length;
                if (fseek($stream, $Start) !== 0) return null;
                $Block = fread($stream, $Length);
                if ($Block === false || strlen($Block) !== $Length) return null;

                $Text = $Block.$Text;
                $LineBreaks += substr_count($Block, "\n");
            }
        } finally {
            fclose($stream);
        }

        $lstLines = explode("\n", $Text);
        $EndsWithBreak = str_ends_with($Text, "\n");
        if ($EndsWithBreak) {
            array_pop($lstLines);
        }
        $Page = implode("\n", array_slice($lstLines, -self::PAGE_LINES)).($EndsWithBreak ? "\n" : '');
        $Offset = $End - strlen($Page);

        return [
            'TEXT' => $Page,
            'BEFORE' => $Offset > 0 ? $Offset : null,
            'LIMITED' => $End - $Start === self::PAGE_BYTES && $Start > 0 && $Offset === $Start,
        ];
    }

    /** Возвращает путь прямого дочернего каталога без символьных ссылок. */
    private function getDirectory (string $ModuleId): string
    {
        if ($this->Root === '' || !preg_match('/\A[a-z0-9_][a-z0-9_-]*(?:\.[a-z0-9_][a-z0-9_-]*)+\z/i', $ModuleId)) {
            return '';
        }

        $Directory = rtrim($this->Root, '/').'/'.$ModuleId;
        clearstatcache(true, $Directory);

        return !is_link($Directory) && is_dir($Directory) && realpath($Directory) === $Directory ? $Directory : '';
    }

    /** Проверяет имя, тип и расположение файла перед использованием. */
    private function getFile (string $ModuleId, string $Name): ?array
    {
        if (str_contains($Name, '/') || str_contains($Name, '\\') || preg_match('/[\x00-\x1f\x7f]/', $Name)
            || !preg_match('/\.log(?:\.txt)?(?:\.old|\.legacy)?\z/i', $Name)) {
            return null;
        }

        $Directory = $this->getDirectory($ModuleId);
        if ($Directory === '') return null;

        $Path = $Directory.'/'.$Name;
        clearstatcache(true, $Path);
        $dctStat = @lstat($Path);
        if ($dctStat === false || ($dctStat['mode'] & 0170000) !== 0100000 || realpath($Path) !== $Path) return null;

        return [
            'MODULE' => $ModuleId,
            'NAME' => $Name,
            'PATH' => $Path,
            'SIZE' => $dctStat['size'],
            'MTIME' => $dctStat['mtime'],
            'DEV' => $dctStat['dev'],
            'INO' => $dctStat['ino'],
        ];
    }
}
