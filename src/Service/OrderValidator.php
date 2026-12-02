<?php
declare(strict_types=1);
namespace App\Services;
final class OrderValidator {
    public function validate(array $input,array $methods): array {
        $errors=[];$delivery=\input($input,'delivery');
        if(\input($input,'name')==='')$errors['name']='Укажите имя.';
        if(!filter_var(\input($input,'email'),FILTER_VALIDATE_EMAIL))$errors['email']='Укажите корректный email.';
        if(!in_array($delivery,array_column($methods,'id'),true))$errors['delivery']='Выберите способ доставки.';
        if($delivery==='courier'&&\input($input,'address')==='')$errors['address']='Укажите адрес для курьера.';
        return $errors;
    }
}
