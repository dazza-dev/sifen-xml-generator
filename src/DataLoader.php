<?php

namespace DazzaDev\SifenXmlGenerator;

use DazzaDev\SifenXmlGenerator\Exceptions\CodeNotFoundException;
use DazzaDev\SifenXmlGenerator\Exceptions\InvalidDataException;

class DataLoader
{
    /**
     * Data folder
     */
    private string $dataFolder;

    /**
     * Data filename
     */
    private string $filename;

    /**
     * Catalogs already loaded, indexed by filename and code
     *
     * @var array<string, array<string, array>>
     */
    private static array $dataCache = [];

    /**
     * DataLoader constructor
     */
    public function __construct(string $filename)
    {
        $this->dataFolder = __DIR__.'/Data';
        $this->filename = $filename.'.json';
    }

    /**
     * Load data from JSON file
     */
    private function loadData(): void
    {
        $filePath = $this->dataFolder.DIRECTORY_SEPARATOR.$this->filename;

        if (! file_exists($filePath)) {
            throw new InvalidDataException("El archivo '{$this->filename}' no existe en el directorio '{$this->dataFolder}'.");
        }

        $fileContents = file_get_contents($filePath);

        if ($fileContents === false) {
            throw new InvalidDataException("No se pudo leer el archivo '{$this->filename}'.");
        }

        $data = json_decode($fileContents, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidDataException("Error al decodificar el archivo JSON '{$this->filename}': ".json_last_error_msg());
        }

        if (! is_array($data)) {
            throw new InvalidDataException("El archivo '{$this->filename}' debe contener un array JSON.");
        }

        self::$dataCache[$this->filename] = [];
        foreach ($data as $item) {
            if (! isset($item['code']) || ! isset($item['name'])) {
                throw new InvalidDataException("Cada elemento en '{$this->filename}' debe contener las claves 'code' y 'name'.");
            }
            self::$dataCache[$this->filename][$item['code']] = $item;
        }
    }

    /**
     * Names of the available catalogs
     *
     * @return string[]
     */
    public static function catalogs(): array
    {
        $names = array_map(fn (string $path) => basename($path, '.json'), glob(__DIR__.'/Data/*.json') ?: []);
        sort($names);

        return $names;
    }

    /**
     * Get every item of the catalog
     *
     * @return array<int, array>
     */
    public function all(): array
    {
        if (! isset(self::$dataCache[$this->filename])) {
            $this->loadData();
        }

        return array_values(self::$dataCache[$this->filename]);
    }

    /**
     * Get data by code
     */
    public function getByCode(int|string $code): array
    {
        if (! isset(self::$dataCache[$this->filename])) {
            $this->loadData();
        }

        $code = (string) $code;
        $data = self::$dataCache[$this->filename];

        if (! array_key_exists($code, $data)) {
            throw new CodeNotFoundException("No se encontró el código '{$code}' en el archivo '{$this->filename}'.");
        }

        return $data[$code];
    }
}
