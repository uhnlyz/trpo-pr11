<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Models\OrderData;
final class JsonOrderRepository {
    public function __construct(private string $file,private string $seed) {}
    public function create(OrderData $order): int {
        $dir=dirname($this->file);if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new \RuntimeException('Не удалось создать каталог');
        $lock=fopen($this->file.'.lock','c');if(!$lock)throw new \RuntimeException('Не удалось открыть блокировку');
        try {
            if(!flock($lock,LOCK_EX))throw new \RuntimeException('Не удалось заблокировать хранилище');
            $rows=\jsonData(is_file($this->file)?$this->file:$this->seed);
            $id=max([0,...array_column($rows,'id')])+1;
            $rows[]=['id'=>$id,'name'=>$order->name,'email'=>$order->email,'address'=>$order->address,'delivery_id'=>$order->delivery,'items'=>$order->items,'total'=>$order->total];
            $temp=tempnam($dir,'order-');if(!$temp)throw new \RuntimeException('Не удалось создать временный файл');
            try { if(file_put_contents($temp,json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))===false||!rename($temp,$this->file))throw new \RuntimeException('Не удалось сохранить заказ'); }
            finally { if(is_file($temp))unlink($temp); }
            return $id;
        } finally { flock($lock,LOCK_UN);fclose($lock); }
    }
    public function find(int $id): ?array {
        foreach(\jsonData(is_file($this->file)?$this->file:$this->seed) as $row)if($row['id']===$id)return $row;
        return null;
    }
}
