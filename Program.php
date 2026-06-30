<?php
declare(strict_types=1);


interface StorageContract
{
    public function getAll(): array;
    public function set(int $data): void;
}

final class Storage implements StorageContract
{
    private array $storage = [];

    public function getAll(): array
    {
        return $this->storage;
    }

    public function set(int $data): void
    {
        $this->storage[] = $data;
    }
}

//==============Не редактировать
final class DataBase
{
    private bool $isConnected = false;

    public function __construct(
        private StorageContract $storage
    ) {
    }

    public function connect(): bool
    {
        $this->isConnected = true;
        return true;
    }

    public function random()
    {
        $this->isConnected = rand(0, 3) ? $this->isConnected : false;
    }

    public function fetch($id): string
    {
        $this->random();
        if (!$this->isConnected) {
            throw new Exception('No connection');
        }

        return 'fetched - ' . $id;
    }

    public function insert($data): string
    {
        $this->random();
        if (!$this->isConnected) {
            throw new Exception('No connection');
        }

        $this->storage->set((int)$data);

        return 'inserted - ' . $data;
    }

    public function batchInsert($data): string
    {
        $this->random();
        if (!$this->isConnected) {
            throw new Exception('No connection');
        }
        usleep(900000);
        return 'batch inserted';
    }
}
//==============

class DataBaseHelper
{
    private ?DataBase $dataBase = null;
    private int $maxRetries = 5;

    public function __construct(private StorageContract $storage)
    {
    }

    private function getConnection(): ?DataBase
    {
        try {
            if (!$this->dataBase) {
                $this->dataBase = new DataBase($this->storage);
                $this->dataBase->connect();
            }
        } catch (Throwable $e) {
           //Игнорируем ошибки подключения, т.к. connect возвращает строку, хотя объявлен bool
        }

        return $this->dataBase;
    }


    private function retry(callable $callback) :?string
    {
        $result = null;

        for ($i = 0; $i < $this->maxRetries; $i++) {
            try {
                $result = $callback($this->getConnection());
                break;
            } catch (Exception $e) {
                $this->dataBase = null;

                if ($i === $this->maxRetries - 1) {
                    throw new Exception(
                        'Max retries exceeded',
                        0,
                        $e
                    );
                }
            }
        }

        return $result;
    }

    public function connectAndFetch($id) :?string
    {
        return $this->retry(fn(DataBase $db) => $db->fetch($id));
    }

    public function connectAndInsert($data) :?string
    {

        if($data === null)
        {
            return null;
        }

        return $this->retry(fn(DataBase $db) => $db->insert($data));
    }

    public function getAll() :array
    {
       return $this->storage->getAll();
    }
}

function step1(DataBaseHelper $dataBaseHelper, $dataToFetch)
{
    for ($i = 0; $i < count($dataToFetch); $i++) {
        print($dataBaseHelper->connectAndFetch($dataToFetch[$i]));
        print(PHP_EOL);
    }
}

function step2(DataBaseHelper $dataBaseHelper, $dataToInsert)
{

    for ($i = 0; $i < count($dataToInsert); $i++) {

        print($dataBaseHelper->connectAndInsert($dataToInsert[$i]));
        print(PHP_EOL);
    }

    printSorageData($dataBaseHelper->getAll());
}

function printSorageData(array $data)
{
    if(!$data)
    {
        exit("Noting's here");
    }

    echo "All stored data\n";

    foreach($data as $key=>$value) {
        echo "$key: $value\n";
    }
}

//==============Не редактировать
$dataToFetch = [1, 2, 3, 4, 5, 6];
$dataToInsert = [7, 8, 9, 10, 11, 12];

$storage = new Storage();
$helper = new DataBaseHelper($storage);

step1($helper, $dataToFetch);
step2($helper, $dataToInsert);
print("Success");
//==============